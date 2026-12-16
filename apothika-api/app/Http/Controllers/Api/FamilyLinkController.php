<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\FamilyLink;
use App\Models\Transaction;
use App\Models\User;
use App\Services\PointsService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class FamilyLinkController extends Controller
{
    public function __construct(
        private PointsService $pointsService
    ) {}

    /**
     * [B2C] Lista los familiares a cargo vinculados a la cuenta del cliente autenticado.
     */
    public function index(Request $request): JsonResponse
    {
        $caretaker = $request->user();

        $links = FamilyLink::with('dependent:id,pharmacy_id,name,dni,qr_code,points_balance,has_physical_keychain')
            ->where('caretaker_id', $caretaker->id)
            ->orderBy('created_at')
            ->get()
            ->filter(fn (FamilyLink $link) => $link->dependent && $link->dependent->pharmacy_id === $caretaker->pharmacy_id)
            ->map(fn (FamilyLink $link) => $this->formatFamilyMember($link))
            ->values();

        return response()->json([
            'members' => $links,
        ], 200);
    }

    /**
     * [B2C] Vincula un familiar de la misma farmacia verificando DNI + código QR del pase/llavero
     * y registrando la conformidad del titular (Ley 25.326).
     */
    public function store(Request $request): JsonResponse
    {
        $caretaker = $request->user();

        if (is_string($request->input('dni'))) {
            $request->merge([
                'dni' => preg_replace('/\D+/', '', $request->input('dni')),
            ]);
        }

        if (is_string($request->input('qr_code'))) {
            $request->merge([
                'qr_code' => Str::upper(trim($request->input('qr_code'))),
            ]);
        }

        if (is_string($request->input('relationship'))) {
            $request->merge([
                'relationship' => trim($request->input('relationship')),
            ]);
        }

        $validated = $request->validate([
            'dni' => ['required', 'string', 'regex:/^[0-9]{7,9}$/'],
            'qr_code' => ['required', 'string', 'min:6', 'max:80'],
            'relationship' => ['required', 'string', 'min:2', 'max:40'],
            'titular_consent_confirmed' => ['required', 'accepted'],
        ], [
            'dni.required' => 'Ingresá el DNI de tu familiar (sin puntos ni espacios).',
            'dni.regex' => 'El DNI debe contener entre 7 y 9 dígitos numéricos sin puntos.',
            'qr_code.required' => 'Escaneá o ingresá el código del pase o llavero QR de tu familiar.',
            'qr_code.min' => 'El código QR ingresado no tiene un formato válido.',
            'relationship.required' => 'Indicá el vínculo familiar (por ejemplo: Madre, Padre, Abuela).',
            'titular_consent_confirmed.required' => 'Debés confirmar que tu familiar autorizó esta vinculación.',
            'titular_consent_confirmed.accepted' => 'Por normativa de protección de datos (Ley 25.326), debés confirmar la autorización del titular.',
        ]);

        // Doble verificación: mismo padrón de farmacia + coincidencia exacta de DNI y QR
        $dependent = User::query()
            ->where('pharmacy_id', $caretaker->pharmacy_id)
            ->where('role', 'patient')
            ->where('dni', $validated['dni'])
            ->where('qr_code', $validated['qr_code'])
            ->first();

        if (!$dependent) {
            return response()->json([
                'message' => 'No encontramos un familiar en tu farmacia donde coincidan ese DNI y código QR. Revisá los datos del llavero o pase.',
            ], 404);
        }

        if ($dependent->id === $caretaker->id) {
            return response()->json([
                'message' => 'No podés vincular tu propia cuenta como familiar a cargo.',
            ], 422);
        }

        $alreadyLinked = FamilyLink::where('caretaker_id', $caretaker->id)
            ->where('dependent_id', $dependent->id)
            ->exists();

        if ($alreadyLinked) {
            return response()->json([
                'message' => "{$dependent->name} ya forma parte de tu grupo familiar.",
            ], 422);
        }

        $link = new FamilyLink([
            'relationship' => $validated['relationship'],
        ]);
        $link->caretaker_id = $caretaker->id;
        $link->dependent_id = $dependent->id;
        $link->consent_confirmed_at = now();
        $link->save();

        $link->setRelation('dependent', $dependent);

        return response()->json([
            'message' => "¡Vinculaste a {$dependent->name} ({$link->relationship}) a tu grupo familiar!",
            'member' => $this->formatFamilyMember($link),
        ], 201);
    }

    /**
     * [B2C] Devuelve saldo, nivel, código QR de respaldo e historial paginado del familiar seleccionado.
     */
    public function summary(Request $request, FamilyLink $familyLink): JsonResponse
    {
        $caretaker = $request->user();

        if ($familyLink->caretaker_id !== $caretaker->id) {
            return response()->json([
                'message' => 'No tenés permiso para consultar este vínculo familiar.',
            ], 404);
        }

        $dependent = $familyLink->dependent()->with('pharmacy')->first();

        if (!$dependent || !$dependent->isPatient() || $dependent->pharmacy_id !== $caretaker->pharmacy_id) {
            return response()->json([
                'message' => 'El familiar vinculado ya no se encuentra disponible en tu farmacia.',
            ], 404);
        }

        $transactionsQuery = Transaction::query()
            ->where('patient_id', $dependent->id)
            ->latest();

        $type = $request->query('type');
        if (in_array($type, ['purchase', 'trivia', 'redemption'], true)) {
            $transactionsQuery->where('type', $type);
        }

        $transactions = $transactionsQuery->paginate(10);

        return response()->json([
            'member' => $this->formatFamilyMember($familyLink->setRelation('dependent', $dependent)),
            'points_balance' => $dependent->points_balance,
            'qr_code' => $dependent->qr_code,
            'dni' => $dependent->dni,
            'points_per_1000_ars' => $dependent->pharmacy?->points_per_1000_ars ?? 10,
            'tier' => $this->pointsService->getPatientTier($dependent),
            'transactions' => $transactions,
        ], 200);
    }

    /**
     * [B2C] Desvincula un familiar del grupo sin alterar su cuenta ni sus puntos acumulados.
     */
    public function destroy(Request $request, FamilyLink $familyLink): JsonResponse
    {
        if ($familyLink->caretaker_id !== $request->user()->id) {
            return response()->json([
                'message' => 'No se encontró ese vínculo en tu grupo familiar.',
            ], 404);
        }

        $memberName = $familyLink->dependent?->name ?? 'el familiar';
        $familyLink->delete();

        return response()->json([
            'message' => "Desvinculaste a {$memberName} de tu grupo familiar. Su cuenta y puntos siguen intactos.",
        ], 200);
    }

    /**
     * Formatea el resumen de un familiar vinculado para el selector de la PWA.
     */
    private function formatFamilyMember(FamilyLink $link): array
    {
        $dependent = $link->dependent;

        return [
            'link_id' => $link->id,
            'id' => $dependent->id,
            'name' => $dependent->name,
            'dni' => $dependent->dni,
            'qr_code' => $dependent->qr_code,
            'points_balance' => $dependent->points_balance,
            'has_physical_keychain' => (bool) $dependent->has_physical_keychain,
            'relationship' => $link->relationship,
            'consent_confirmed_at' => $link->consent_confirmed_at?->toISOString(),
        ];
    }
}