<?php

namespace App\Models;

use App\Enums\RoleName;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;

class User extends Authenticatable
{
    use HasApiTokens, HasFactory, Notifiable, SoftDeletes;

    // role_id, business_id, status TIDAK mass-assignable (mencegah mass assignment / privilege escalation).
    protected $fillable = ['name', 'email', 'phone', 'password', 'locale'];

    protected $hidden = ['password', 'remember_token'];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'last_login_at' => 'datetime',
            'password' => 'hashed',
        ];
    }

    public function role(): BelongsTo
    {
        return $this->belongsTo(Role::class);
    }

    public function business(): BelongsTo
    {
        return $this->belongsTo(Business::class);
    }

    public function staffProfiles(): HasMany
    {
        return $this->hasMany(StaffProfile::class);
    }

    public function hasRole(RoleName|string ...$roles): bool
    {
        $current = $this->role?->name;
        if ($current === null) {
            return false;
        }
        $names = array_map(fn ($r) => $r instanceof RoleName ? $r->value : $r, $roles);

        return in_array($current, $names, true);
    }

    public function isAssignedToBranch(int $branchId): bool
    {
        return $this->staffProfiles()->where('branch_id', $branchId)->where('active', true)->exists();
    }

    public function canOperateBranch(Branch $branch): bool
    {
        if ($this->hasRole(RoleName::SuperAdmin)) {
            return true;
        }
        if ($this->hasRole(RoleName::BranchAdmin, RoleName::BusinessAdmin)) {
            return (int) $this->business_id === (int) $branch->business_id;
        }

        return $this->hasRole(RoleName::Staff) && $this->isAssignedToBranch((int) $branch->id);
    }

    public function toApi(): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'email' => $this->email,
            'phone' => $this->phone,
            'locale' => $this->locale,
            'role' => $this->role?->name,
            'business_id' => $this->business_id,
        ];
    }
}
