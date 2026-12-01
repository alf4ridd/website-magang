<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

class CheckRole
{
    public function handle(Request $request, Closure $next, string ...$roles)
    {
        $user = $request->user();

        if (!$user) {
            return response()->json([
                'status'  => false,
                'message' => 'Belum login.',
                'data'    => null,
            ], 401);
        }

        if (!in_array($user->role, $roles, true)) {
            return response()->json([
                'status'  => false,
                'message' => 'Anda tidak memiliki akses.',
                'data'    => null,
            ], 403);
        }

        return $next($request);
    }
}