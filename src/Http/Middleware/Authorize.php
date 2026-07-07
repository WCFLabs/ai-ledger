<?php

namespace WCFLabs\AiLedger\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;
use WCFLabs\AiLedger\AiLedger;

final class Authorize
{
    public function handle(Request $request, Closure $next): Response
    {
        if (! AiLedger::check($request)) {
            abort(403, 'Unauthorized. Define Gate::define(\'viewAiLedger\', ...) to grant access in non-local environments.');
        }

        return $next($request);
    }
}
