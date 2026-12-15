<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class ProfileController extends Controller
{
    /**
     * [B2C] Permite al cliente autenticado rectificar sus propios datos de registro.
     */
    public function updateOwnProfile(Request $request): JsonResponse
    {
        $client = $request->user();

        $this->normalizeProfileInputs($request);

        $validated = $request->validate([
            'name' => ['required', 'string', 'min:2', 'max:120'],
            'dni' => [
                'required',
                'string',
                'regex:/^[0-9]{7,9}$/',
                Rule::unique('users', 'dni')->ignore($client->id),
            ],
            'email' => [
                'required',
                'string',
                'email',
                'max:255',
                Rule::unique('users', 'email')->ignore($client->id),
            ],
            'phone' => [
                'nullable',
                'string',
                'max:30',
                'regex:/^[0-9+\-\s()]{6,30}$/',
            ],
        ], [
            'name.required' => 'Ingresá tu nombre y apellido.',
            'name.min' => 'El nombre debe tener al menos :min caracteres.',
            'dni.required' => 'Ingresá tu DNI (sin puntos ni espacios).',
            'dni.regex' => 'El DNI debe contener entre 7 y 9 dígitos numéricos sin puntos.',
            'dni.unique' => 'Ya existe otra cuenta registrada con ese DNI.',
            'email.required' => 'Ingresá tu correo electrónico.',
            'email.email' => 'El correo electrónico no tiene un formato válido.',
            'email.unique' => 'Ya existe otra cuenta registrada con ese correo.',
            'phone.regex' => 'Ingresá un teléfono válido (solo números, espacios, guiones o signo +).',
        ]);

        $client->fill([
            'name' => $validated['name'],
            'dni' => $validated['dni'],
            'email' => $validated['email'],
            'phone' => $validated['phone'] ?? null,
        ]);

        // Auditoría explícita fuera de $fillable
        $client->profile_updated_by = $client->id;
        $client->profile_updated_at = now();
        $client->profile_update_reason = 'Rectificación realizada directamente por el titular desde su cuenta';
        $client->save();

        $client->load(['pharmacy', 'profileUpdatedBy:id,name,role']);

        return response()->json([
            'message' => 'Tus datos personales fueron actualizados correctamente.',
            'user' => $client,
        ], 200);
    }

    /**
     * [B2B] Permite a la farmacia asistir la corrección de datos de un cliente de su padrón
     * (por ejemplo, adultos mayores) dejando constancia de consentimiento presencial (Ley 25.326).
     */
    public function updateClientByPharmacy(Request $request, User $patient): JsonResponse
    {
        $pharmacyUser = $request->user();

        // Control estricto de propiedad y rol para evitar acceso horizontal entre farmacias
        if (!$patient->isPatient() || $patient->pharmacy_id !== $pharmacyUser->pharmacy_id) {
            return response()->json([
                'message' => 'No se encontró el cliente dentro de tu farmacia.',
            ], 404);
        }

        $this->normalizeProfileInputs($request);

        // Si el cliente tiene cuenta con email, sigue siendo obligatorio; si es cliente sin email (llavero), queda opcional
        $emailRules = $patient->email !== null
            ? ['required', 'string', 'email', 'max:255', Rule::unique('users', 'email')->ignore($patient->id)]
            : ['nullable', 'string', 'email', 'max:255', Rule::unique('users', 'email')->ignore($patient->id)];

        $validated = $request->validate([
            'name' => ['required', 'string', 'min:2', 'max:120'],
            'dni' => [
                'required',
                'string',
                'regex:/^[0-9]{7,9}$/',
                Rule::unique('users', 'dni')->ignore($patient->id),
            ],
            'email' => $emailRules,
            'phone' => [
                'nullable',
                'string',
                'max:30',
                'regex:/^[0-9+\-\s()]{6,30}$/',
            ],
            'titular_consent_confirmed' => ['required', 'accepted'],
            'reason' => ['nullable', 'string', 'max:180'],
        ], [
            'name.required' => 'Ingresá el nombre y apellido del cliente.',
            'name.min' => 'El nombre debe tener al menos :min caracteres.',
            'dni.required' => 'Ingresá el DNI del cliente (sin puntos ni espacios).',
            'dni.regex' => 'El DNI debe contener entre 7 y 9 dígitos numéricos sin puntos.',
            'dni.unique' => 'Ya existe otro cliente registrado con ese DNI.',
            'email.required' => 'El correo electrónico es obligatorio para clientes con acceso a la app.',
            'email.email' => 'El correo electrónico no tiene un formato válido.',
            'email.unique' => 'Ya existe otra cuenta registrada con ese correo.',
            'phone.regex' => 'Ingresá un teléfono válido (solo números, espacios, guiones o signo +).',
            'titular_consent_confirmed.required' => 'Debés confirmar que el cliente titular solicitó presencialmente la rectificación.',
            'titular_consent_confirmed.accepted' => 'Por normativa de protección de datos (Ley 25.326), debés confirmar la solicitud presencial del titular.',
        ]);

        $patient->fill([
            'name' => $validated['name'],
            'dni' => $validated['dni'],
            'email' => $validated['email'] ?? null,
            'phone' => $validated['phone'] ?? null,
        ]);

        // Registro de auditoría legal fuera de $fillable (nunca modifica clave, rol ni saldo)
        $customReason = trim((string) ($validated['reason'] ?? ''));
        $patient->profile_updated_by = $pharmacyUser->id;
        $patient->profile_updated_at = now();
        $patient->profile_update_reason = $customReason !== ''
            ? $customReason
            : 'Rectificación presencial asistida en mostrador con conformidad del titular';
        $patient->save();

        $patient->load('profileUpdatedBy:id,name,role');

        return response()->json([
            'message' => "Datos de {$patient->name} actualizados con registro de conformidad presencial.",
            'patient' => [
                'id' => $patient->id,
                'name' => $patient->name,
                'email' => $patient->email,
                'dni' => $patient->dni,
                'phone' => $patient->phone,
                'qr_code' => $patient->qr_code,
                'points_balance' => $patient->points_balance,
                'profile_updated_at' => $patient->profile_updated_at?->toISOString(),
                'profile_update_reason' => $patient->profile_update_reason,
                'profile_updated_by' => $patient->profileUpdatedBy ? [
                    'id' => $patient->profileUpdatedBy->id,
                    'name' => $patient->profileUpdatedBy->name,
                    'role' => $patient->profileUpdatedBy->role,
                ] : null,
            ],
        ], 200);
    }

    /**
     * Limpia y normaliza inputs antes de validar para evitar falsos rechazos por espacios o puntos.
     */
    private function normalizeProfileInputs(Request $request): void
    {
        $normalized = [];

        if ($request->has('name') && is_string($request->input('name'))) {
            $normalized['name'] = trim($request->input('name'));
        }

        if ($request->has('dni') && is_string($request->input('dni'))) {
            $normalized['dni'] = preg_replace('/\D+/', '', $request->input('dni'));
        }

        if ($request->has('email')) {
            $email = is_string($request->input('email')) ? Str::lower(trim($request->input('email'))) : null;
            $normalized['email'] = $email === '' ? null : $email;
        }

        if ($request->has('phone')) {
            $phone = is_string($request->input('phone')) ? trim($request->input('phone')) : null;
            $normalized['phone'] = $phone === '' ? null : $phone;
        }

        if (!empty($normalized)) {
            $request->merge($normalized);
        }
    }
}