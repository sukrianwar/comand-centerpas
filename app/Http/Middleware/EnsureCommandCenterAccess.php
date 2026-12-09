<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureCommandCenterAccess
{
    /**
     * Command Center memakai allowlist role, bukan denylist.
     */
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if (! $user) {
            abort(401);
        }

        if ($user->hasRole('Security Guard')) {
            return redirect()
                ->route('member.dashboard')
                ->with('error', 'Anda tidak memiliki akses ke halaman ini.');
        }

        abort_unless(
            $user->canManageMasterData(),
            403,
            'Anda tidak memiliki akses ke Command Center.'
        );

        return $next($request);
    }
}
