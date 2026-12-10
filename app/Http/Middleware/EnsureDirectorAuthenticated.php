<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureDirectorAuthenticated
{
    public function handle(Request $request, Closure $next): Response
    {
        if (! $request->session()->get('director_authenticated')) {
            return redirect()->guest(route('director.login'));
        }

        return $next($request);
    }
}
