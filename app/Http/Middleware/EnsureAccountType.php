<?php

namespace App\Http\Middleware;

use App\Models\BusinessOwners;
use App\Models\SuperAdmin;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Lets the request through only for one kind of account.
 * Use in routes as  ->middleware('account:root')  or  ->middleware('account:owner').
 * Runs after auth:sanctum, so $request->user() is the logged-in account.
 */
class EnsureAccountType
{
    private const TYPES = [
        'root' => SuperAdmin::class,
        'owner' => BusinessOwners::class,
    ];

    public function handle(Request $request, Closure $next, string $type): Response
    {
        $user = $request->user();
        $class = self::TYPES[$type] ?? null;

        if ($class === null || ! $user instanceof $class) {
            abort(403, 'Your account cannot use this.');
        }

        // A suspended or deactivated business cannot use business functions
        if ($user instanceof BusinessOwners && ! $user->isActive()) {
            abort(403, 'This business account is not active.');
        }

        return $next($request);
    }
}
