<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/** Usage: ->middleware('user.type:STAFF') or 'user.type:BUYER,SELLER' */
class EnsureUserType
{
    public function handle(Request $request, Closure $next, string ...$types): Response
    {
        $user = $request->user();

        if (! $user || ! in_array($user->user_type->value, $types, true)) {
            abort(403, 'You are not allowed to access this area.');
        }

        return $next($request);
    }
}
