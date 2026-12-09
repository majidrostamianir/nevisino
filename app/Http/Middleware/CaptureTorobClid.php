<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class CaptureTorobClid
{
    public function handle(Request $request, Closure $next): Response
    {
        if (!$request->filled('torob_clid')) {
            return $next($request);
        }

        $clid    = substr((string) $request->query('torob_clid'), 0, 100);
        $host = strtolower(preg_replace('/^www\./', '', $request->getHost()));

        $allowedHosts = [
            'nevisino.ir',
            'ghesti.nevisino.ir',
        ];

        if (!in_array($host, $allowedHosts, true)) {
            return $next($request);
        }

        $domain = config('session.domain');
        $secure  = $request->isSecure();
        $minutes = 60 * 24 * 7 ;

        $existingClid   = $request->cookie('torob_clid');
        $existingDomain = $request->cookie('torob_shop_domain');

        $shouldSetDomain = !$existingDomain || $existingClid !== $clid;

        cookie()->queue(cookie(
            name:     'torob_clid',
            value:    $clid,
            minutes:  $minutes,
            path:     '/',
            domain:   $domain,
            secure:   $secure,
            httpOnly: true,
            raw:      false,
            sameSite: 'lax',
        ));

        if ($shouldSetDomain) {
            cookie()->queue(cookie(
                name:     'torob_shop_domain',
                value:    $host,
                minutes:  $minutes,
                path:     '/',
                domain:   $domain,
                secure:   $secure,
                httpOnly: true,
                raw:      false,
                sameSite: 'lax',
            ));
        }

        return $next($request);
    }
}