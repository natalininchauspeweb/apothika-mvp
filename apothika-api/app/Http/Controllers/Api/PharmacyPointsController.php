<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\RedeemedCoupon;
use App\Models\Transaction;
use App\Models\User;
use App\Services\PointsService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class PharmacyPointsController extends Controller
{
    /**
     * Inyección de Dependencias mediante el Service Container de Laravel.
     */
    public function __construct(
        private PointsService $pointsService
    ) {}

    /**
     * Métricas rápidas y actividad reciente para el panel principal de la Farmacia (B2B).
     */
    public function dashboard(Request $request): JsonResponse
    {
        $pharmacy = $request->user()->pharmacy;

        // Puntos totales emitidos por la farmacia (solo movimientos positivos: compras OTC y trivias)
        $pointsIssued = (int) Transaction::where('pharmacy_id', $pharmacy->id)
            ->where('points', '>', 0)
            ->sum('points');

        $couponsAvailable = RedeemedCoupon::where('pharmacy_id', $pharmacy->id)
            ->where('status', 'available')
            ->count();

        $couponsUsed = RedeemedCoupon::where('pharmacy_id', $pharmacy->id)
            ->where('status', 'used')
            ->count();

        $totalPatients = User::where('pharmacy_id', $pharmacy->id)
            ->where('role', 'patient')
            ->count();

        // Eager loading de patient para evitar el problema de N+1 queries
        $recentTransactions = Transaction::with('patient:id,name,dni,email')
            ->where('pharmacy_id', $pharmacy->id)
            ->latest()
            ->limit(10)
            ->get();

        return response()->json([
            'pharmacy' => $pharmacy,
            'metrics' => [
                'points_issued' => $pointsIssued,
                'coupons_used' => $couponsUsed,
                'coupons_available' => $couponsAvailable,
                'total_patients' => $totalPatients,
            ],
            'recent_transactions' => $recentTransactions,
        ], 200);
    }

    /**
     * Identifica a un cliente en mostrador por código QR escaneado, DNI o email.
     * Ejemplo: GET /api/pharmacy/patients/lookup?q=38456123
     */
    public function lookupPatient(Request $request): JsonResponse
    {
        $query = trim((string) $request->query('q', ''));

        if ($query === '') {
            return response()->json([
                'message' => 'Ingresá o escaneá un código QR, DNI o email para buscar al cliente.',
            ], 422);
        }

        $pharmacy = $request->user()->pharmacy;
        $patient = $this->pointsService->findPatientForPharmacy($pharmacy, $query);

        if (!$patient) {
            return response()->json([
                'message' => 'No encontramos ningún cliente registrado con ese QR, DNI o correo.',
            ], 404);
        }

        $patient->load('profileUpdatedBy:id,name,role');

        return response()->json([
            'patient' => $this->formatPatientForCounter($patient),
            'conversion_rate' => [
                'points_per_1000_ars' => $pharmacy->points_per_1000_ars,
            ],
        ], 200);
    }

    /**
     * [B2B] Alta rápida presencial de un cliente sin celular (llavero físico con QR).
     * No requiere correo ni contraseña y deja constancia de conformidad (Ley 25.326).
     */
    public function registerOfflineClient(Request $request): JsonResponse
    {
        $pharmacyUser = $request->user();
        $pharmacy = $pharmacyUser->pharmacy;

        if (is_string($request->input('dni'))) {
            $request->merge([
                'dni' => preg_replace('/\D+/', '', $request->input('dni')),
            ]);
        }

        if (is_string($request->input('name'))) {
            $request->merge(['name' => trim($request->input('name'))]);
        }

        if ($request->has('phone')) {
            $phone = is_string($request->input('phone')) ? trim($request->input('phone')) : null;
            $request->merge(['phone' => $phone === '' ? null : $phone]);
        }

        $validated = $request->validate([
            'name' => ['required', 'string', 'min:2', 'max:120'],
            'dni' => ['required', 'string', 'regex:/^[0-9]{7,9}$/', 'unique:users,dni'],
            'phone' => ['nullable', 'string', 'max:30', 'regex:/^[0-9+\-\s()]{6,30}$/'],
            'titular_consent_confirmed' => ['required', 'accepted'],
        ], [
            'name.required' => 'Ingresá el nombre y apellido del cliente.',
            'name.min' => 'El nombre debe tener al menos :min caracteres.',
            'dni.required' => 'Ingresá el DNI del cliente (sin puntos ni espacios).',
            'dni.regex' => 'El DNI debe contener entre 7 y 9 dígitos numéricos sin puntos.',
            'dni.unique' => 'Ya existe un cliente registrado con ese DNI. Buscalo en mostrador para imprimir su llavero.',
            'phone.regex' => 'Ingresá un teléfono válido (solo números, espacios, guiones o signo +).',
            'titular_consent_confirmed.required' => 'Debés confirmar la conformidad presencial del cliente.',
            'titular_consent_confirmed.accepted' => 'Por normativa de protección de datos (Ley 25.326), debés confirmar la conformidad presencial del titular.',
        ]);

        $prefix = Str::upper(Str::substr(Str::slug($pharmacy->name, ''), 0, 3));

        $client = new User([
            'pharmacy_id' => $pharmacy->id,
            'name' => $validated['name'],
            'dni' => $validated['dni'],
            'phone' => $validated['phone'] ?? null,
            'email' => null,
            'password' => null,
        ]);

        // Asignación explícita fuera de $fillable
        $client->role = 'patient';
        $client->points_balance = 0;
        $client->qr_code = "APO-{$prefix}-{$pharmacy->id}-{$validated['dni']}";
        $client->has_physical_keychain = true;
        $client->keychain_issued_at = now();
        $client->profile_updated_by = $pharmacyUser->id;
        $client->profile_updated_at = now();
        $client->profile_update_reason = 'Alta presencial en mostrador con emisión de llavero físico QR';
        $client->save();

        $client->load('profileUpdatedBy:id,name,role');

        return response()->json([
            'message' => "Cliente {$client->name} registrado con éxito. Ya podés imprimir su llavero QR y acreditar puntos.",
            'patient' => $this->formatPatientForCounter($client),
            'conversion_rate' => [
                'points_per_1000_ars' => $pharmacy->points_per_1000_ars,
            ],
        ], 201);
    }

    /**
     * Acredita puntos a un cliente por compra de productos de venta libre (OTC) en mostrador.
     * Permite enviar el monto en ARS (cálculo automático) o una cantidad manual de puntos.
     */
    public function awardPurchasePoints(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'identifier' => ['required', 'string', 'max:120'],
            'amount_ars' => ['required_without:points', 'nullable', 'integer', 'min:100', 'max:10000000'],
            'points' => ['required_without:amount_ars', 'nullable', 'integer', 'min:1', 'max:100000'],
            'otc_confirmed' => ['required', 'accepted'],
            'notes' => ['nullable', 'string', 'max:120'],
        ], [
            'identifier.required' => 'Debés escanear el QR o indicar el DNI/email del cliente.',
            'amount_ars.required_without' => 'Ingresá el monto de la compra de venta libre en pesos (ARS) o los puntos a acreditar.',
            'amount_ars.integer' => 'El monto en ARS debe ser un número entero sin centavos.',
            'amount_ars.min' => 'El monto mínimo para sumar puntos es de $:min ARS.',
            'points.required_without' => 'Ingresá los puntos a acreditar o el monto de compra en ARS.',
            'points.min' => 'Debés acreditar al menos :min punto.',
            'otc_confirmed.required' => 'Debés confirmar que la compra corresponde a productos de venta libre (OTC).',
            'otc_confirmed.accepted' => 'Por normativa sanitaria, solo las compras de productos de venta libre (OTC) y dermocosmética suman puntos.',
        ]);

        $pharmacy = $request->user()->pharmacy;
        $patient = $this->pointsService->findPatientForPharmacy($pharmacy, $validated['identifier']);

        if (!$patient) {
            return response()->json([
                'message' => 'No se encontró un cliente válido para el identificador ingresado.',
            ], 404);
        }

        // Si se envió monto en ARS, calculamos con la tasa de la farmacia; si no, usamos los puntos manuales
        $amountArs = isset($validated['amount_ars']) ? (int) $validated['amount_ars'] : null;
        $pointsToAward = $amountArs !== null
            ? $this->pointsService->calculatePointsFromOtcAmount($pharmacy, $amountArs)
            : (int) $validated['points'];

        if ($pointsToAward < 1) {
            return response()->json([
                'message' => 'El monto ingresado no alcanza para acreditar al menos 1 punto con la tasa actual.',
            ], 422);
        }

        $result = $this->pointsService->creditOtcPurchase(
            pharmacy: $pharmacy,
            patient: $patient,
            points: $pointsToAward,
            amountArs: $amountArs,
            notes: $validated['notes'] ?? null
        );

        $updatedPatient = $result['patient']->load('profileUpdatedBy:id,name,role');

        return response()->json([
            'message' => "Se acreditaron +{$pointsToAward} puntos a {$updatedPatient->name} por compra de venta libre.",
            'patient' => $this->formatPatientForCounter($updatedPatient),
            'transaction' => $result['transaction'],
        ], 201);
    }

    /**
     * Formatea la ficha del cliente para el mostrador manteniendo consistencia entre endpoints.
     */
private function formatPatientForCounter(User $patient): array
    {
        return [
            'id' => $patient->id,
            'name' => $patient->name,
            'email' => $patient->email,
            'dni' => $patient->dni,
            'phone' => $patient->phone,
            'qr_code' => $patient->qr_code,
            'has_physical_keychain' => (bool) $patient->has_physical_keychain,
            'keychain_issued_at' => $patient->keychain_issued_at?->toISOString(),
            'points_balance' => $patient->points_balance,
            'profile_updated_at' => $patient->profile_updated_at?->toISOString(),
            'profile_update_reason' => $patient->profile_update_reason,
            'profile_updated_by' => $patient->profileUpdatedBy ? [
                'id' => $patient->profileUpdatedBy->id,
                'name' => $patient->profileUpdatedBy->name,
                'role' => $patient->profileUpdatedBy->role,
            ] : null,
        ];
    }
}