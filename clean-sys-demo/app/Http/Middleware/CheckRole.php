<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class CheckRole
{
    /**
     * Handle an incoming request.
     *
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(
        Request $request, 
        Closure $next,
        string $role
    ): Response
    {
        $userType = $request->user()?->role?->type;
        if (($role==='customer')&&($userType === null)){
            return $next($request);
        }
        if ($userType !== $role) {
            abort(403);
        }
        return $next($request);
    }
}
