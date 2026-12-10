<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class DirectorSession
{
    public function handle(Request $request, Closure $next): Response
    {
        if ($request->is('director-report', 'director-report/*')) {
            config([
                'session.cookie' => 'uga_director_session',
                'session.path' => '/director-report',
            ]);
        }

        return $next($request);
    }
}
