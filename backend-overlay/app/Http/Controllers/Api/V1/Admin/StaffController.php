<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Enums\RoleName;
use App\Exceptions\ApiException;
use App\Models\Branch;
use App\Models\Role;
use App\Models\StaffProfile;
use App\Models\User;
use App\Support\ApiResponse;
use App\Support\AuditLogger;
use App\Support\ResolvesBusiness;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rules\Password;

class StaffController extends Controller
{
    use ResolvesBusiness;

    public function index(Request $request)
    {
        $bid = $this->businessId($request);
        $users = User::with('staffProfiles')->where('business_id', $bid)
            ->whereHas('role', fn ($q) => $q->where('name', RoleName::Staff->value))->orderBy('id')->get();

        return ApiResponse::ok($users->map(fn ($u) => $this->present($u))->values());
    }

    public function store(Request $request)
    {
        $bid = $this->businessId($request);
        $data = $request->validate([
            'name' => ['required', 'string', 'min:2', 'max:120'],
            'email' => ['required', 'email', 'max:190', 'unique:users,email'],
            'password' => ['required', Password::min(8)],
            'branch_id' => ['required', 'integer', 'exists:branches,id'],
        ]);
        $branch = Branch::findOrFail($data['branch_id']);
        $this->ensureOwned($branch, $bid);

        $user = DB::transaction(function () use ($data, $bid, $branch) {
            $u = new User(['name' => $data['name'], 'email' => $data['email'], 'password' => $data['password']]);
            $u->role_id = Role::firstOrCreate(['name' => RoleName::Staff->value])->id;
            $u->business_id = $bid;
            $u->save();
            StaffProfile::create(['user_id' => $u->id, 'branch_id' => $branch->id, 'active' => true]);

            return $u;
        });
        AuditLogger::record($request, 'staff.create', 'user', $user->id, [], ['email' => $user->email, 'branch_id' => $branch->id], $bid);

        return ApiResponse::ok($this->present($user->load('staffProfiles')), 'Staf ditambahkan.', 201);
    }

    public function toggle(Request $request, User $user)
    {
        $bid = $this->businessId($request);
        $this->ensureStaff($user, $bid);
        $active = $user->status !== 'active';
        $user->forceFill(['status' => $active ? 'active' : 'inactive'])->save();
        StaffProfile::where('user_id', $user->id)->update(['active' => $active]);
        if (! $active) {
            $user->tokens()->delete();
        }
        AuditLogger::record($request, $active ? 'staff.activate' : 'staff.deactivate', 'user', $user->id, [], [], $bid);

        return ApiResponse::ok($this->present($user->load('staffProfiles')), 'Status staf diperbarui.');
    }

    /** Menghapus staf = menonaktifkan akun dan mencabut token (riwayat tetap utuh). */
    public function destroy(Request $request, User $user)
    {
        $bid = $this->businessId($request);
        $this->ensureStaff($user, $bid);
        $user->forceFill(['status' => 'inactive'])->save();
        StaffProfile::where('user_id', $user->id)->update(['active' => false]);
        $user->tokens()->delete();
        AuditLogger::record($request, 'staff.remove', 'user', $user->id, [], [], $bid);

        return ApiResponse::ok(null, 'Staf dihapus.');
    }

    private function ensureStaff(User $user, int $bid): void
    {
        if ((int) $user->business_id !== $bid || ! $user->hasRole(RoleName::Staff)) {
            throw new ApiException('Data tidak ditemukan.', 404);
        }
    }

    private function present(User $u): array
    {
        $p = $u->staffProfiles->first();

        return ['id' => $u->id, 'name' => $u->name, 'email' => $u->email, 'branch_id' => $p?->branch_id, 'active' => $u->status === 'active'];
    }
}
