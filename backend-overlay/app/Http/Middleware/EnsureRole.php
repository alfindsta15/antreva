<?php

namespace App\Http\Middleware;

use App\Exceptions\ApiException;
use Closure;
use Illuminate\Http\Request;

class EnsureRole
{
    public function handle(Request $request, Closure $next, string ...$roles)
    {
        $user = $request->user();
        if (! $user || ! $user->hasRole(...$roles)) {
            throw new ApiException('Anda tidak memiliki akses ke sumber daya ini.', 403);
        }

        return $next($request);
    }
}
