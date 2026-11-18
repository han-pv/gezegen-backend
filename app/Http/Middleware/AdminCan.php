<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class AdminCan
{
    /**
     * Usage in a route:  ->middleware('admin.can:cities,view')
     * Without that permission the admin gets a 403 page.
     */
    public function handle(Request $request, Closure $next, string $section, string $action): Response
    {
        $admin = Auth::guard('admin')->user();

        if ($admin === null || ! $admin->hasPermission($section, $action)) {
            abort(403, 'Your role does not allow this.');
        }

        return $next($request);
    }
}
