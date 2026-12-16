<?php

namespace App\Services;

use App\Models\FamilyLink;
use App\Models\Pharmacy;
use App\Models\PushSubscription;
use App\Models\User;
use Illuminate\Support\Facades\Log;
use Minishlink\WebPush\Subscription;
use Minishlink\WebPush\WebPush;
use Throwable;

class WebPushService
{
    public function isConfigured(): bool
    {
        return filled(config('services.webpush.public_key'))
            && filled(config('services.webpush.private_key'));
    }

    public function getPublicKey(): ?string
    {
        $key = config('services.webpush.public_key');

        return is_string($key) && trim($key) !== '' ? trim($key) : null;
    }

    /**
     * Envía una notificación Web Push a todos los dispositivos suscriptos de un usuario.
     * Nunca lanza excepciones hacia el flujo principal (resiliencia post-commit).
     *
     * @return array{sent: int, failed: int, expired_removed: int}
     */
    public function sendToUser(User $user, array $payload): array
    {
        $stats = ['sent' => 0, 'failed' => 0, 'expired_removed' => 0];

        if (!$this->isConfigured()) {
            return $stats;
        }

        $subscriptions = $user->pushSubscriptions()->get();
        if ($subscriptions->isEmpty()) {
            return $stats;
        }

        try {
            $webPush = new WebPush(
                [
                    'VAPID' => [
                        'subject' => config('services.webpush.subject', 'mailto:soporte@apothika.app'),
                        'publicKey' => config('services.webpush.public_key'),
                        'privateKey' => config('services.webpush.private_key'),
                    ],
                ],
                [
                    'TTL' => 3600,
                    'urgency' => 'normal',
                ],
                4
            );

            $encodedPayload = json_encode([
                'title' => $payload['title'] ?? 'APOTHIKA',
                'body' => $payload['body'] ?? '',
                'url' => $payload['url'] ?? '/cliente',
                'tag' => $payload['tag'] ?? 'apothika-general',
                'icon' => $payload['icon'] ?? '/pwa-icon/192',
            ], JSON_UNESCAPED_UNICODE);

            $byEndpoint = [];
            foreach ($subscriptions as $sub) {
                $byEndpoint[$sub->endpoint] = $sub;

                $webPush->queueNotification(
                    Subscription::create([
                        'endpoint' => $sub->endpoint,
                        'publicKey' => $sub->public_key,
                        'authToken' => $sub->auth_token,
                        'contentEncoding' => $sub->content_encoding ?: 'aes128gcm',
                    ]),
                    $encodedPayload
                );
            }

            foreach ($webPush->flush() as $report) {
                $endpoint = $report->getRequest()->getUri()->__toString();
                $model = $byEndpoint[$endpoint] ?? null;

                if ($report->isSuccess()) {
                    $stats['sent']++;
                    if ($model) {
                        $model->last_used_at = now();
                        $model->save();
                    }
                } elseif ($report->isSubscriptionExpired()) {
                    $stats['expired_removed']++;
                    $model?->delete();
                } else {
                    $stats['failed']++;
                    Log::warning('WebPush delivery failed', [
                        'user_id' => $user->id,
                        'reason' => $report->getReason(),
                    ]);
                }
            }
        } catch (Throwable $e) {
            Log::warning('WebPush unexpected error', [
                'user_id' => $user->id,
                'error' => $e->getMessage(),
            ]);
        }

        return $stats;
    }

    /**
     * Dispara avisos tras acreditar puntos OTC en mostrador:
     * 1) Al cliente titular (si tiene dispositivos suscriptos).
     * 2) A sus cuidadores vinculados en Grupo Familiar (ej. Camila cuando Beatriz usa su llavero 3D).
     */
    public function notifyOtcPointsAwarded(
        Pharmacy $pharmacy,
        User $client,
        int $points,
        ?string $categoryLabel = null
    ): void {
        if (!$this->isConfigured()) {
            return;
        }

        $formattedPoints = number_format($points, 0, ',', '.');
        $formattedBalance = number_format($client->points_balance, 0, ',', '.');
        $categoryText = $categoryLabel ? " ({$categoryLabel})" : '';

        // 1. Notificación al titular
        $this->sendToUser($client, [
            'title' => "¡Sumaste +{$formattedPoints} pts en {$pharmacy->name}!",
            'body' => "Compra de venta libre acreditada{$categoryText}. Tu saldo actual es de {$formattedBalance} pts.",
            'url' => '/cliente',
            'tag' => "otc-{$client->id}",
        ]);

        // 2. Notificación a cuidadores vinculados en la misma farmacia
        $caretakers = $this->getLinkedCaretakers($pharmacy, $client);
        foreach ($caretakers as $caretaker) {
            $sourceText = $client->has_physical_keychain ? ' con su llavero QR' : '';
            $this->sendToUser($caretaker, [
                'title' => "{$client->name} sumó +{$formattedPoints} pts",
                'body' => "Compra en {$pharmacy->name}{$sourceText}{$categoryText}. Saldo de tu familiar: {$formattedBalance} pts.",
                'url' => '/cliente',
                'tag' => "family-otc-{$client->id}",
            ]);
        }
    }

    /**
     * Dispara avisos cuando un beneficio es canjeado o validado en caja.
     */
    public function notifyCouponApplied(
        Pharmacy $pharmacy,
        User $client,
        string $rewardTitle,
        bool $inCounter = false
    ): void {
        if (!$this->isConfigured()) {
            return;
        }

        $formattedBalance = number_format($client->points_balance, 0, ',', '.');

        // 1. Notificación al titular
        $this->sendToUser($client, [
            'title' => "Beneficio aplicado en {$pharmacy->name}",
            'body' => "Se aplicó «{$rewardTitle}» en caja. Saldo actual: {$formattedBalance} pts.",
            'url' => '/cliente/cupones',
            'tag' => "coupon-{$client->id}",
        ]);

        // 2. Notificación a cuidadores vinculados
        $caretakers = $this->getLinkedCaretakers($pharmacy, $client);
        foreach ($caretakers as $caretaker) {
            $modeText = $inCounter ? 'en mostrador' : 'en caja';
            $this->sendToUser($caretaker, [
                'title' => "{$client->name} usó un beneficio",
                'body' => "Se aplicó «{$rewardTitle}» {$modeText} en {$pharmacy->name}. Saldo restante: {$formattedBalance} pts.",
                'url' => '/cliente',
                'tag' => "family-coupon-{$client->id}",
            ]);
        }
    }

    /**
     * Obtiene los cuidadores vinculados al cliente dentro de la misma farmacia.
     *
     * @return \Illuminate\Support\Collection<int, User>
     */
    private function getLinkedCaretakers(Pharmacy $pharmacy, User $client)
    {
        return FamilyLink::with('caretaker')
            ->where('dependent_id', $client->id)
            ->get()
            ->pluck('caretaker')
            ->filter(fn (?User $user) => $user && $user->isPatient() && $user->pharmacy_id === $pharmacy->id)
            ->unique('id')
            ->values();
    }
}