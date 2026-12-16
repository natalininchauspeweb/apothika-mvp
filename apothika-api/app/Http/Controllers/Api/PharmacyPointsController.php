<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\FamilyLink;
use App\Models\RedeemedCoupon;
use App\Models\Reward;
use App\Models\Transaction;
use App\Models\User;
use App\Services\PointsService;
use App\Services\WebPushService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class PharmacyPointsController extends Controller
{
    /**
     * Inyección de Dependencias mediante el Service Container de Laravel.
     */
    public function __construct(
        private PointsService $pointsService,
        private WebPushService $webPushService
    ) {}

    /**
     * Métricas ejecutivas, rankings comerciales y actividad reciente para el panel B2B.
     * Soporta filtro de período: ?period=7d | 30d | all
     */
    public function dashboard(Request $request): JsonResponse
    {
        $pharmacy = $request->user()->pharmacy;

        $period = (string) $request->query('period', 'all');
        if (!in_array($period, ['7d', '30d', 'all'], true)) {
            $period = 'all';
        }

        $since = match ($period) {
            '7d' => now()->subDays(7),
            '30d' => now()->subDays(30),
            default => null,
        };

        // --- 1. Base de transacciones filtrada por período ---
        $txQuery = Transaction::where('pharmacy_id', $pharmacy->id);
        if ($since) {
            $txQuery->where('created_at', '>=', $since);
        }
        $periodTransactions = $txQuery->get([
            'id',
            'type',
            'otc_category',
            'points',
            'amount_ars',
            'description',
            'created_at',
        ]);

        $otcTransactions = $periodTransactions->where('type', 'purchase');
        $triviaTransactions = $periodTransactions->where('type', 'trivia');
        $redemptionTransactions = $periodTransactions->where('type', 'redemption');

        $pointsFromOtc = (int) $otcTransactions->sum('points');
        $pointsFromTrivia = (int) $triviaTransactions->sum('points');
        $pointsIssued = $pointsFromOtc + $pointsFromTrivia;
        $pointsRedeemed = (int) abs($redemptionTransactions->sum('points'));

        // --- 2. Ranking de rubros OTC más vendidos (qué se vende más) ---
        $categoryBuckets = [];
        $totalOtcSalesCount = 0;
        $totalOtcVolumeArs = 0;
        $otcSalesWithAmountCount = 0;

        foreach ($otcTransactions as $tx) {
            $slug = $this->resolveOtcCategorySlug($tx);
            $amount = $this->resolveOtcAmountArs($tx);

            if (!isset($categoryBuckets[$slug])) {
                $categoryBuckets[$slug] = [
                    'slug' => $slug,
                    'label' => PointsService::OTC_CATEGORIES[$slug] ?? 'Otros venta libre',
                    'sales_count' => 0,
                    'total_amount_ars' => 0,
                    'points_awarded' => 0,
                ];
            }

            $categoryBuckets[$slug]['sales_count']++;
            $categoryBuckets[$slug]['points_awarded'] += (int) $tx->points;
            $totalOtcSalesCount++;

            if ($amount !== null && $amount > 0) {
                $categoryBuckets[$slug]['total_amount_ars'] += $amount;
                $totalOtcVolumeArs += $amount;
                $otcSalesWithAmountCount++;
            }
        }

        $topOtcCategories = collect($categoryBuckets)
            ->sort(function (array $a, array $b) {
                if ($b['sales_count'] !== $a['sales_count']) {
                    return $b['sales_count'] <=> $a['sales_count'];
                }

                return $b['total_amount_ars'] <=> $a['total_amount_ars'];
            })
            ->map(function (array $row) use ($totalOtcSalesCount) {
                $row['share_percent'] = $totalOtcSalesCount > 0
                    ? (int) round(($row['sales_count'] * 100) / $totalOtcSalesCount)
                    : 0;

                return $row;
            })
            ->values();

        $avgOtcTicketArs = $otcSalesWithAmountCount > 0
            ? intdiv($totalOtcVolumeArs, $otcSalesWithAmountCount)
            : 0;

        // --- 3. Cupones y ranking de beneficios más canjeados (qué cambia más la gente) ---
        $couponsQuery = RedeemedCoupon::where('pharmacy_id', $pharmacy->id);
        if ($since) {
            $couponsQuery->where('created_at', '>=', $since);
        }
        $periodCoupons = $couponsQuery->get(['id', 'reward_id', 'status', 'created_at', 'used_at']);

        $couponsAvailable = $periodCoupons->where('status', 'available')->count();
        $couponsUsed = $periodCoupons->where('status', 'used')->count();
        $totalCoupons = $periodCoupons->count();
        $couponConversionRate = $totalCoupons > 0
            ? (int) round(($couponsUsed * 100) / $totalCoupons)
            : 0;

        $rewards = Reward::where('pharmacy_id', $pharmacy->id)
            ->get(['id', 'title', 'points_cost', 'is_active']);

        $couponsByReward = $periodCoupons->groupBy('reward_id');

        $topRewards = $rewards
            ->map(function (Reward $reward) use ($couponsByReward, $totalCoupons) {
                $items = $couponsByReward->get($reward->id, collect());
                $total = $items->count();
                $used = $items->where('status', 'used')->count();
                $available = $items->where('status', 'available')->count();

                return [
                    'id' => $reward->id,
                    'title' => $reward->title,
                    'points_cost' => (int) $reward->points_cost,
                    'is_active' => (bool) $reward->is_active,
                    'total_redeemed' => $total,
                    'used_count' => $used,
                    'available_count' => $available,
                    'points_burned' => $total * (int) $reward->points_cost,
                    'share_percent' => $totalCoupons > 0
                        ? (int) round(($total * 100) / $totalCoupons)
                        : 0,
                ];
            })
            ->sort(function (array $a, array $b) {
                if ($b['total_redeemed'] !== $a['total_redeemed']) {
                    return $b['total_redeemed'] <=> $a['total_redeemed'];
                }

                return $a['points_cost'] <=> $b['points_cost'];
            })
            ->values();

        // --- 4. Padrón, inclusión digital (app vs. llavero físico QR) y grupo familiar ---
        $totalPatients = User::where('pharmacy_id', $pharmacy->id)
            ->where('role', 'patient')
            ->count();

        $keychainPatients = User::where('pharmacy_id', $pharmacy->id)
            ->where('role', 'patient')
            ->where('has_physical_keychain', true)
            ->count();

        $appPatients = max(0, $totalPatients - $keychainPatients);

        $familyLinksCount = FamilyLink::whereHas('caretaker', function ($query) use ($pharmacy) {
            $query->where('pharmacy_id', $pharmacy->id);
        })->count();

        // --- 5. Actividad reciente (eager loading para evitar N+1) ---
        $recentTransactions = Transaction::with('patient:id,name,dni,email,has_physical_keychain')
            ->where('pharmacy_id', $pharmacy->id)
            ->latest()
            ->limit(10)
            ->get()
            ->map(function (Transaction $tx) {
                $data = $tx->toArray();
                $data['otc_category_label'] = $tx->otc_category
                    ? (PointsService::OTC_CATEGORIES[$tx->otc_category] ?? null)
                    : null;

                return $data;
            });

        return response()->json([
            'period' => $period,
            'pharmacy' => $pharmacy,
            'metrics' => [
                'points_issued' => $pointsIssued,
                'points_redeemed' => $pointsRedeemed,
                'coupons_used' => $couponsUsed,
                'coupons_available' => $couponsAvailable,
                'coupon_conversion_rate' => $couponConversionRate,
                'total_patients' => $totalPatients,
                'app_patients' => $appPatients,
                'keychain_patients' => $keychainPatients,
                'family_links_count' => $familyLinksCount,
                'otc_sales_count' => $totalOtcSalesCount,
                'otc_volume_ars' => $totalOtcVolumeArs,
                'avg_otc_ticket_ars' => $avgOtcTicketArs,
            ],
            'analytics' => [
                'top_rewards' => $topRewards,
                'top_otc_categories' => $topOtcCategories,
                'points_breakdown' => [
                    'otc_points' => $pointsFromOtc,
                    'otc_count' => $otcTransactions->count(),
                    'trivia_points' => $pointsFromTrivia,
                    'trivia_count' => $triviaTransactions->count(),
                    'redeemed_points' => $pointsRedeemed,
                    'redemption_count' => $redemptionTransactions->count(),
                ],
                'otc_categories_catalog' => collect(PointsService::OTC_CATEGORIES)
                    ->map(fn (string $label, string $slug) => ['slug' => $slug, 'label' => $label])
                    ->values(),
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
        $tier = $this->pointsService->getPatientTier($patient);

        return response()->json([
            'patient' => $this->formatPatientForCounter($patient, $tier),
            'conversion_rate' => [
                'points_per_1000_ars' => $pharmacy->points_per_1000_ars,
                'multiplier_percent' => $tier['multiplier_percent'],
                'multiplier_label' => $tier['multiplier_label'],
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
        $tier = $this->pointsService->getPatientTier($client);

        return response()->json([
            'message' => "Cliente {$client->name} registrado con éxito. Ya podés imprimir su llavero QR y acreditar puntos.",
            'patient' => $this->formatPatientForCounter($client, $tier),
            'conversion_rate' => [
                'points_per_1000_ars' => $pharmacy->points_per_1000_ars,
                'multiplier_percent' => $tier['multiplier_percent'],
                'multiplier_label' => $tier['multiplier_label'],
            ],
        ], 201);
    }

    /**
     * Acredita puntos a un cliente por compra de productos de venta libre (OTC) en mostrador.
     * Permite enviar el monto en ARS (cálculo automático con nivel) o puntos manuales, más rubro OTC.
     */
    public function awardPurchasePoints(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'identifier' => ['required', 'string', 'max:120'],
            'amount_ars' => ['required_without:points', 'nullable', 'integer', 'min:100', 'max:10000000'],
            'points' => ['required_without:amount_ars', 'nullable', 'integer', 'min:1', 'max:100000'],
            'otc_category' => ['nullable', 'string', Rule::in(array_keys(PointsService::OTC_CATEGORIES))],
            'otc_confirmed' => ['required', 'accepted'],
            'notes' => ['nullable', 'string', 'max:120'],
        ], [
            'identifier.required' => 'Debés escanear el QR o indicar el DNI/email del cliente.',
            'amount_ars.required_without' => 'Ingresá el monto de la compra de venta libre en pesos (ARS) o los puntos a acreditar.',
            'amount_ars.integer' => 'El monto en ARS debe ser un número entero sin centavos.',
            'amount_ars.min' => 'El monto mínimo para sumar puntos es de $:min ARS.',
            'points.required_without' => 'Ingresá los puntos a acreditar o el monto de compra en ARS.',
            'points.min' => 'Debés acreditar al menos :min punto.',
            'otc_category.in' => 'El rubro de venta libre seleccionado no es válido.',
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

        $tierBefore = $this->pointsService->getPatientTier($patient);

        // Si se envió monto en ARS, aplicamos la tasa de la farmacia + multiplicador de nivel
        $amountArs = isset($validated['amount_ars']) ? (int) $validated['amount_ars'] : null;
        $pointsToAward = $amountArs !== null
            ? $this->pointsService->calculatePointsFromOtcAmount($pharmacy, $amountArs, $patient)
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
            notes: $validated['notes'] ?? null,
            appliedTier: $amountArs !== null ? $tierBefore : null,
            otcCategory: $validated['otc_category'] ?? null
        );

        $updatedPatient = $result['patient']->load('profileUpdatedBy:id,name,role');
        $tierAfter = $this->pointsService->getPatientTier($updatedPatient);

        // Notificación Web Push post-commit al cliente y a sus cuidadores familiares
        $categorySlug = $validated['otc_category'] ?? null;
        $categoryLabel = $categorySlug ? (PointsService::OTC_CATEGORIES[$categorySlug] ?? null) : null;
        $this->webPushService->notifyOtcPointsAwarded(
            pharmacy: $pharmacy,
            client: $updatedPatient,
            points: $pointsToAward,
            categoryLabel: $categoryLabel
        );

        return response()->json([
            'message' => "Se acreditaron +{$pointsToAward} puntos a {$updatedPatient->name} por compra de venta libre.",
            'patient' => $this->formatPatientForCounter($updatedPatient, $tierAfter),
            'transaction' => $result['transaction'],
        ], 201);
    }

    /**
     * Formatea la ficha del cliente para el mostrador manteniendo consistencia entre endpoints.
     */
    private function formatPatientForCounter(User $patient, ?array $tier = null): array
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
            'tier' => $tier ?? $this->pointsService->getPatientTier($patient),
            'profile_updated_at' => $patient->profile_updated_at?->toISOString(),
            'profile_update_reason' => $patient->profile_update_reason,
            'profile_updated_by' => $patient->profileUpdatedBy ? [
                'id' => $patient->profileUpdatedBy->id,
                'name' => $patient->profileUpdatedBy->name,
                'role' => $patient->profileUpdatedBy->role,
            ] : null,
        ];
    }

    /**
     * Resuelve el rubro OTC de una compra (usa la columna nativa o infiere sobre historial previo).
     */
    private function resolveOtcCategorySlug(Transaction $tx): string
    {
        if ($tx->otc_category && array_key_exists($tx->otc_category, PointsService::OTC_CATEGORIES)) {
            return $tx->otc_category;
        }

        $text = Str::lower(Str::ascii((string) $tx->description));

        if (Str::contains($text, ['solar', 'protector', 'bronceador', 'fps'])) {
            return 'proteccion_solar';
        }
        if (Str::contains($text, ['dermo', 'crema', 'serum', 'facial', 'hidratante', 'rostro', 'piel'])) {
            return 'dermocosmetica';
        }
        if (Str::contains($text, ['perfum', 'fragancia', 'colonia'])) {
            return 'perfumeria';
        }
        if (Str::contains($text, ['vitamin', 'suplement', 'magnesio', 'colageno', 'omega', 'probiot'])) {
            return 'suplementos';
        }
        if (Str::contains($text, ['bebe', 'infantil', 'panal', 'chupete', 'mamadera'])) {
            return 'infantil';
        }
        if (Str::contains($text, ['shampoo', 'higiene', 'desodorante', 'dental', 'bucal', 'cepillo', 'jabon'])) {
            return 'cuidado_personal';
        }

        return 'otros_otc';
    }

    /**
     * Resuelve el monto en ARS de una compra OTC (usa la columna nativa o parsea el historial previo).
     */
    private function resolveOtcAmountArs(Transaction $tx): ?int
    {
        if ($tx->amount_ars !== null) {
            return (int) $tx->amount_ars;
        }

        if (preg_match('/\$([0-9.]+)\s*ARS/i', (string) $tx->description, $matches)) {
            $clean = (int) str_replace('.', '', $matches[1]);

            return $clean > 0 ? $clean : null;
        }

        return null;
    }
}