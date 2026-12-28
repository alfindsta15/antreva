<?php

namespace App\Services;

use App\Models\AppNotification;
use App\Models\User;

/**
 * Menyimpan notifikasi in-app lalu meneruskannya ke PushService (FCM, opsional).
 */
class NotificationService
{
    public function __construct(private PushService $push)
    {
    }

    public function send(User|int $user, string $type, string $title, string $body = '', array $data = []): AppNotification
    {
        $userId = $user instanceof User ? $user->id : $user;
        $n = AppNotification::create([
            'user_id' => $userId,
            'type' => $type,
            'title' => $title,
            'body' => $body,
            'data' => $data,
        ]);
        $this->push->send($userId, $title, $body, $data + ['type' => $type]);

        return $n;
    }
}
