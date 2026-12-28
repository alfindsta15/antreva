<?php

namespace App\Http\Controllers\Api\V1;

use App\Models\AppNotification;
use App\Models\Device;
use App\Support\ApiResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;

class NotificationController extends Controller
{
    public function index(Request $request)
    {
        $p = AppNotification::where('user_id', $request->user()->id)->orderByDesc('id')->paginate(30);

        return ApiResponse::paginated($p, fn ($n) => $n->only(['id', 'type', 'title', 'body', 'data', 'read_at', 'created_at']));
    }

    public function markRead(Request $request, int $id)
    {
        AppNotification::where('user_id', $request->user()->id)->whereKey($id)->update(['read_at' => now()]);

        return ApiResponse::ok(null, 'Ditandai sudah dibaca.');
    }

    public function registerDevice(Request $request)
    {
        $data = $request->validate([
            'platform' => ['required', 'in:android,ios'],
            'fcm_token' => ['required', 'string', 'max:512'],
        ]);
        Device::updateOrCreate(['fcm_token' => $data['fcm_token']], ['user_id' => $request->user()->id, 'platform' => $data['platform'], 'last_seen_at' => now()]);

        return ApiResponse::ok(null, 'Perangkat terdaftar.', 201);
    }
}
