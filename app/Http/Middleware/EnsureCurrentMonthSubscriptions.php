<?php

namespace App\Http\Middleware;

use App\Services\SubscriptionService;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureCurrentMonthSubscriptions
{
    public function handle(Request $request, Closure $next): Response
    {
        app(SubscriptionService::class)->ensureCurrentMonthSubscriptions();

        return $next($request);
    }
}
