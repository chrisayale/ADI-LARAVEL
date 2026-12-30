<?php
// app/Http/Middleware/RoleMiddleware.php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class RoleMiddleware
{
    /**
     * Handle an incoming request.
     */
    public function handle(Request $request, Closure $next, string $role): Response
    {
        if (!$request->user()) {
            return redirect()->route('login');
        }

        $roles = explode('|', $role);
        if (!$request->user()->hasRole($roles)) {
            abort(403, __('msg_this_page_is_reserved_for_another_role_role', ['role' => implode(', ', array_map(translate_status(...), $roles))]));
        }

        return $next($request);
    }
}