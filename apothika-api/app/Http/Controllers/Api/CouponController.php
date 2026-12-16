<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\RedeemedCoupon;
use App\Models\Reward;
use App\Models\User;
use App\Services\PointsService;
use App\Services\WebPushService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use InvalidArgumentException;

class CouponController extends Controller
{
    public function __construct(
        private PointsService $pointsService,
        private WebPushService $webPushService
    ) {}

    /**
     * [B2C] Lista los cupones canjeados por el cliente autenticado (disponibles y usados).
     */
    public function indexForPatient(Request $request): JsonResponse
    {
        $coupons = RedeemedCoupon::with('reward:id,title,description,points_cost,image_path')
            ->where('patient_id', $request->user()->id)
            ->latest()
            ->get();

        return response()->json([
            'coupons' => $coupons,
        ], 200);
    }

    /**
     * [B2C] Canjea puntos del cliente por un cupón con código único/QR.
     */
    public function redeem(Request $request, Reward $reward): JsonResponse
    {
        $patient = $request->user()->load('pharmacy');

        if ($reward->pharmacy_id !== $patient->pharmacy_id || !$reward->is_active) {
            return response()->json([
                'message' => 'Este beneficio no se encuentra disponible para canje.',
            ], 404);
        }

        if ($patient->points_balance < $reward->points_cost) {
            return response()->json([
                'message' => 'No tenés puntos suficientes para canjear este beneficio.',
            ], 422);
        }

        try {
            $result = DB::transaction(function () use ($patient, $reward) {
                $coupon = RedeemedCoupon::create([
                    'patient_id' => $patient->id,
                    'pharmacy_id' => $patient->pharmacy_id,
                    'reward_id' => $reward->id,
                    'redeem_code' => $this->generateUniqueCode(),
                ]);

                $movement = $this->pointsService->debitCouponRedemption(
                    pharmacy: $patient->pharmacy,
                    patient: $patient,
                    pointsCost: $reward->points_cost,
                    couponId: $coupon->id,
                    rewardTitle: $reward->title
                );

                return [
                    'coupon' => $coupon->load('reward:id,title,description,points_cost,image_path'),
                    'points_balance' => $movement['patient']->points_balance,
                ];
            });
        } catch (InvalidArgumentException $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        }

        return response()->json([
            'message' => "¡Canje exitoso! Presentá el código {$result['coupon']->redeem_code} en el mostrador.",
            'coupon' => $result['coupon'],
            'points_balance' => $result['points_balance'],
        ], 201);
    }

    /**
     * [B2B] Canjea y aplica un beneficio directamente en mostrador para un cliente identificado
     * (ideal para clientes con llavero físico QR sin celular).
     */
    public function redeemInCounter(Request $request, User $patient): JsonResponse
    {
        $pharmacy = $request->user()->pharmacy;

        // Control de pertenencia y rol (sin acceso horizontal entre farmacias)
        if (!$patient->isPatient() || $patient->pharmacy_id !== $pharmacy->id) {
            return response()->json([
                'message' => 'No se encontró el cliente dentro de tu farmacia.',
            ], 404);
        }

        $validated = $request->validate([
            'reward_id' => ['required', 'integer'],
            'titular_consent_confirmed' => ['required', 'accepted'],
        ], [
            'reward_id.required' => 'Seleccioná un beneficio del catálogo para canjear.',
            'titular_consent_confirmed.required' => 'Debés confirmar que el cliente solicitó presencialmente este canje.',
            'titular_consent_confirmed.accepted' => 'Confirmá la solicitud presencial del cliente antes de descontar sus puntos.',
        ]);

        $reward = Reward::where('id', $validated['reward_id'])
            ->where('pharmacy_id', $pharmacy->id)
            ->where('is_active', true)
            ->first();

        if (!$reward) {
            return response()->json([
                'message' => 'El beneficio seleccionado no existe o está pausado en tu catálogo.',
            ], 404);
        }

        if ($patient->points_balance < $reward->points_cost) {
            $missing = $reward->points_cost - $patient->points_balance;

            return response()->json([
                'message' => "{$patient->name} no tiene puntos suficientes para este beneficio (le faltan {$missing} pts).",
            ], 422);
        }

        try {
            $result = DB::transaction(function () use ($pharmacy, $patient, $reward) {
                $coupon = RedeemedCoupon::create([
                    'patient_id' => $patient->id,
                    'pharmacy_id' => $pharmacy->id,
                    'reward_id' => $reward->id,
                    'redeem_code' => $this->generateUniqueCode(),
                ]);

                // Se aplica de inmediato en caja: asignación explícita fuera de $fillable
                $coupon->status = 'used';
                $coupon->used_at = now();
                $coupon->save();

                $movement = $this->pointsService->debitCouponRedemption(
                    pharmacy: $pharmacy,
                    patient: $patient,
                    pointsCost: $reward->points_cost,
                    couponId: $coupon->id,
                    rewardTitle: $reward->title,
                    inCounter: true
                );

                return [
                    'coupon' => $coupon->load([
                        'reward:id,title,description,points_cost,image_path',
                        'patient:id,name,dni,email',
                    ]),
                    'points_balance' => $movement['patient']->points_balance,
                    'transaction' => $movement['transaction'],
                ];
            });
        } catch (InvalidArgumentException $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        }

        // Notificación Web Push post-commit al cliente y a sus cuidadores familiares
        $patient->refresh();
        $this->webPushService->notifyCouponApplied(
            pharmacy: $pharmacy,
            client: $patient,
            rewardTitle: $reward->title,
            inCounter: true
        );

        return response()->json([
            'message' => "¡Beneficio aplicado en caja para {$patient->name}! Se descontaron {$reward->points_cost} pts (comprobante {$result['coupon']->redeem_code}).",
            'coupon' => $result['coupon'],
            'points_balance' => $result['points_balance'],
            'transaction' => $result['transaction'],
        ], 201);
    }

    /**
     * [B2B] Valida y marca como "usado" un cupón presentado en caja.
     */
    public function validateInCounter(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'redeem_code' => ['required', 'string', 'max:32'],
        ], [
            'redeem_code.required' => 'Escaneá o ingresá el código del cupón.',
        ]);

        $code = Str::upper(trim($validated['redeem_code']));

        $coupon = RedeemedCoupon::with([
            'reward:id,title,description,points_cost',
            'patient:id,pharmacy_id,name,dni,email,points_balance,has_physical_keychain',
        ])
            ->where('pharmacy_id', $request->user()->pharmacy_id)
            ->where('redeem_code', $code)
            ->first();

        if (!$coupon) {
            return response()->json([
                'message' => 'No encontramos ningún cupón con ese código en tu farmacia.',
            ], 404);
        }

        if ($coupon->status === 'used') {
            return response()->json([
                'message' => 'Este cupón ya fue utilizado anteriormente.',
                'coupon' => $coupon,
            ], 422);
        }

        // Asignación explícita (fuera de $fillable por seguridad)
        $coupon->status = 'used';
        $coupon->used_at = now();
        $coupon->save();

        // Notificación Web Push post-commit al cliente y a sus cuidadores familiares
        if ($coupon->patient && $coupon->reward) {
            $this->webPushService->notifyCouponApplied(
                pharmacy: $request->user()->pharmacy,
                client: $coupon->patient,
                rewardTitle: $coupon->reward->title,
                inCounter: false
            );
        }

        return response()->json([
            'message' => '¡Cupón validado correctamente! Beneficio aplicado en caja.',
            'coupon' => $coupon,
        ], 200);
    }

    /**
     * Genera un código corto y legible para QR o dictado en mostrador (ej: CUP-A7K9P2).
     */
    private function generateUniqueCode(): string
    {
        do {
            $code = 'CUP-' . Str::upper(Str::random(6));
        } while (RedeemedCoupon::where('redeem_code', $code)->exists());

        return $code;
    }
}