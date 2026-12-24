<?php

namespace App\Http\Middleware;

use App\Models\User;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureAdministrator
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user('web');
        $ids = config('admin.user_ids', []);

        abort_unless(
            $user instanceof User
                && is_array($ids)
                && in_array((string) $user->getAuthIdentifier(), $ids, true),
            403,
        );

        $response = $next($request);
        $response->headers->set('Cache-Control', 'private, no-store, max-age=0');

        return $response;
    }
}
