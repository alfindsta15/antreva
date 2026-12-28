<?php

namespace App\Support;

use App\Enums\RoleName;
use App\Exceptions\ApiException;
use Illuminate\Http\Request;

trait ResolvesBusiness
{
    /** Admin klinik: bisnisnya sendiri. Super admin: wajib menyebut business_id. */
    protected function businessId(Request $request): int
    {
        $user = $request->user();
        if ($user->hasRole(RoleName::SuperAdmin)) {
            $id = (int) $request->input('business_id', $request->query('business_id'));
            if ($id < 1) {
                throw new ApiException('business_id wajib diisi untuk super admin.', 422);
            }

            return $id;
        }

        return (int) $user->business_id;
    }

    /** Pastikan model milik bisnis yang sedang dikelola (404 bila bukan, agar tidak membocorkan keberadaan). */
    protected function ensureOwned(object $model, int $businessId): void
    {
        if ((int) $model->business_id !== $businessId) {
            throw new ApiException('Data tidak ditemukan.', 404);
        }
    }
}
