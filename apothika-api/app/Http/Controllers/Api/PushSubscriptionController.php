<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\PushSubscription;
use App\Services\WebPushService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class PushSubscriptionController extends Controller
{
    public function __construct(
        private WebPushService $webPushService
    ) {}

    /**
     * [B2C] Devuelve la clave pública VAPID y el estado de suscripciones del cliente.
     */
    public function config(Request $request): JsonResponse
    {
        return response()->json([
            'enabled' => $this->webPushService->isConfigured(),
            'public_key' => $this->webPushService->getPublicKey(),
            'subscribed_devices' => $request->user()->pushSubscriptions()->count(),
        ], 200);
    }

    /**
     * [B2C] Registra o actualiza la suscripción Web Push del dispositivo actual.
     */
    public function store(Request $request): JsonResponse
    {
        if (!$this->webPushService->isConfigured()) {
            return response()->json([
                'message' => 'Las notificaciones push todavía no están configuradas en el servidor.',
            ], 503);
        }

        $validated = $request->validate([
            'endpoint' => ['required', 'url:https', 'max:2048'],
            'keys' => ['required', 'array'],
            'keys.p256dh' => ['required', 'string', 'max:255'],
            'keys.auth' => ['required', 'string', 'max:255'],
            'content_encoding' => ['nullable', 'string', 'in:aes128gcm,aesgcm'],
        ], [
            'endpoint.required' => 'Falta el endpoint de suscripción del navegador.',
            'endpoint.url' => 'El endpoint de notificación debe utilizar HTTPS.',
            'keys.p256dh.required' => 'Faltan las claves criptográficas de suscripción.',
            'keys.auth.required' => 'Falta el token de autenticación del navegador.',
        ]);

        $endpoint = trim($validated['endpoint']);
        $hash = hash('sha256', $endpoint);

        $subscription = PushSubscription::where('endpoint_hash', $hash)->first()
            ?? new PushSubscription();

        // Asignación explícita de campos críticos fuera de $fillable
        $subscription->user_id = $request->user()->id;
        $subscription->endpoint = $endpoint;
        $subscription->endpoint_hash = $hash;
        $subscription->public_key = $validated['keys']['p256dh'];
        $subscription->auth_token = $validated['keys']['auth'];
        $subscription->content_encoding = $validated['content_encoding'] ?? 'aes128gcm';
        $subscription->user_agent = mb_substr((string) $request->userAgent(), 0, 255) ?: null;
        $subscription->last_used_at = now();
        $subscription->save();

        return response()->json([
            'message' => '¡Notificaciones activadas en este dispositivo!',
            'subscribed_devices' => $request->user()->pushSubscriptions()->count(),
        ], 201);
    }

    /**
     * [B2C] Elimina la suscripción del dispositivo actual (o todas si no se envía endpoint).
     */
    public function destroy(Request $request): JsonResponse
    {
        $endpoint = is_string($request->input('endpoint')) ? trim($request->input('endpoint')) : '';

        $query = PushSubscription::where('user_id', $request->user()->id);

        if ($endpoint !== '') {
            $query->where('endpoint_hash', hash('sha256', $endpoint));
        }

        $query->delete();

        return response()->json([
            'message' => 'Notificaciones desactivadas correctamente.',
            'subscribed_devices' => $request->user()->pushSubscriptions()->count(),
        ], 200);
    }

    /**
     * [B2C] Envía una notificación de prueba al instante a los dispositivos suscriptos.
     */
    public function sendTest(Request $request): JsonResponse
    {
        if (!$this->webPushService->isConfigured()) {
            return response()->json([
                'message' => 'Las claves VAPID no están configuradas en el servidor.',
            ], 503);
        }

        $user = $request->user()->load('pharmacy');
        $pharmacyName = $user->pharmacy?->name ?? 'APOTHIKA';

        $stats = $this->webPushService->sendToUser($user, [
            'title' => "Avisos activos en {$pharmacyName}",
            'body' => 'Te avisaremos al instante cuando sumes puntos OTC o tu grupo familiar use su llavero QR.',
            'url' => '/cliente',
            'tag' => 'apothika-test',
        ]);

        if ($stats['sent'] < 1) {
            return response()->json([
                'message' => 'No pudimos entregar la notificación de prueba. Probá reactivar los avisos en este dispositivo.',
            ], 422);
        }

        return response()->json([
            'message' => 'Notificación de prueba enviada. Revisá la barra de avisos de tu dispositivo.',
            'stats' => $stats,
        ], 200);
    }
}