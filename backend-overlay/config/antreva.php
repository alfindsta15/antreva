<?php

return [
    // Batas waktu check-in bagi nomor yang terlewati (menit). Bisa diubah per klinik lewat businesses.settings.grace_minutes.
    'grace_minutes' => 15,
    // Kapasitas booking per slot (bisa diubah per klinik lewat businesses.settings.slot_capacity).
    'slot_capacity' => 2,
    // Path file service account Firebase (di server, jangan di Git). Kosong = push dimatikan.
    'fcm_credentials' => env('FCM_CREDENTIALS'),
];
