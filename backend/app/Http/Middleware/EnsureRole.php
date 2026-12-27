<?php
namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

class EnsureRole
{
    public function handle(Request $request, Closure $next, string $role)
    {
        abort_unless(in_array($role, $request->user()->roles(), true), 403, 'Accès refusé.');
        return $next($request);
    }
}
