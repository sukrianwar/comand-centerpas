<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class RestrictGuardToMemberArea
{
    /**
     * Security Guard hanya boleh mengakses route /member.
     */
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if ($user && $user->hasRole('Security Guard')) {
            if (! $request->is('member*')) {
                return redirect()
                    ->route('member.dashboard')
                    ->with('error', 'Anda tidak memiliki akses ke halaman ini.');
            }

            return $next($request);
        }

        abort_unless(
            $user?->canManageMasterData() ?? false,
            403,
            'Anda tidak memiliki akses ke area member.'
        );

        return $next($request);
    }
}
