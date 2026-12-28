<?php

namespace App\Services;

use App\Models\Device;
use Illuminate\Support\Facades\Log;

/**
 * Mengirim push FCM ke perangkat milik pengguna. OPSIONAL: aktif hanya bila paket
 * kreait/firebase-php terpasang dan FCM_CREDENTIALS menunjuk file service account
 * (simpan di server, jangan di Git). Bila tidak, method ini tidak melakukan apa pun.
 */
class PushService
{
    public function send(int $userId, string $title, string $body, array $data = []): void
    {
        $path = config('antreva.fcm_credentials');
        if (! $path || ! is_file($path) || ! class_exists(\Kreait\Firebase\Factory::class)) {
            return;
        }

        try {
            $messaging = (new \Kreait\Firebase\Factory())->withServiceAccount($path)->createMessaging();
            $payload = array_map('strval', $data);

            foreach (Device::where('user_id', $userId)->pluck('fcm_token') as $token) {
                try {
                    $messaging->send(
                        \Kreait\Firebase\Messaging\CloudMessage::withTarget('token', $token)
                            ->withNotification(\Kreait\Firebase\Messaging\Notification::create($title, $body))
                            ->withData($payload)
                    );
                } catch (\Throwable $e) {
                    Log::warning('FCM gagal untuk satu token: '.$e->getMessage());
                }
            }
        } catch (\Throwable $e) {
            Log::warning('FCM tidak dapat diinisialisasi: '.$e->getMessage());
        }
    }
}
