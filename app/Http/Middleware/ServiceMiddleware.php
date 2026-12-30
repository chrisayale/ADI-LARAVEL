<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

/** Closes the pages of a service the FC did not choose. Several services: one of them is enough. */
class ServiceMiddleware
{
    public function handle(Request $request, Closure $next, string ...$services)
    {
        abort_unless(collect($services)->contains(fn (string $service) => offers($service)), 403, __('fs_not_offered'));

        return $next($request);
    }
}
