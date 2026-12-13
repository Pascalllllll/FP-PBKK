<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class ProxyPbkk
{
    public function handle(Request $request, Closure $next): Response
    {
        $token = $request->headers->get('X-PBKK-Proxy-Token');
        if ($token === null) {
            return $next($request);
        }

        $request->headers->remove('X-PBKK-Proxy-Token');
        $secret = (string) config('pbkk.proxy_secret');
        abort_unless($secret !== '' && hash_equals($secret, $token), 403);

        $url = parse_url((string) config('pbkk.public_url'));
        $prefix = rtrim($url['path'] ?? '', '/');
        $host = $url['host'] ?? '';
        abort_unless(($url['scheme'] ?? '') === 'https' && $host !== '' && $prefix !== '', 503);

        // Build the public request URL from deployment config after authenticating the Worker.
        $request->headers->set('X-Forwarded-Host', $host);
        $request->headers->set('X-Forwarded-Prefix', $prefix);
        $request->headers->set('X-Forwarded-Proto', 'https');
        $request->headers->set('X-Forwarded-Port', '443');

        $client = $request->headers->get('X-PBKK-Client-IP');
        $request->headers->remove('X-PBKK-Client-IP');
        $request->headers->remove('X-Forwarded-For');
        if (filter_var($client, FILTER_VALIDATE_IP)) {
            $request->headers->set('X-Forwarded-For', $client);
        }

        $proxies = Request::getTrustedProxies();
        $headers = Request::getTrustedHeaderSet();
        $sessionPath = config('session.path');
        $secureCookie = config('session.secure');
        Request::setTrustedProxies([$request->server->get('REMOTE_ADDR')], Request::HEADER_X_FORWARDED_HOST
            | Request::HEADER_X_FORWARDED_PREFIX | Request::HEADER_X_FORWARDED_PROTO
            | Request::HEADER_X_FORWARDED_PORT | Request::HEADER_X_FORWARDED_FOR);
        config(['session.path' => $prefix, 'session.secure' => true]);
        $request->attributes->set('pbkk_proxy', true);

        try {
            return $next($request);
        } finally {
            Request::setTrustedProxies($proxies, $headers);
            config(['session.path' => $sessionPath, 'session.secure' => $secureCookie]);
        }
    }
}
