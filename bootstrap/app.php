<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Request as RequestAlias;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware) {
        // Trust X-Forwarded-* only from the reverse proxy: set TRUSTED_PROXIES to its
        // address(es), comma separated. '*' is only safe when the app port is not
        // reachable except through the proxy (e.g. published on 127.0.0.1).
        $trustedProxies = env('TRUSTED_PROXIES', '');

        $middleware->trustProxies(
            at: $trustedProxies === '*' ? '*' : array_values(array_filter(array_map('trim', explode(',', (string) $trustedProxies)))),
            // X-Forwarded-Host is not trusted: it would let a client choose the host in emailed links
            headers: RequestAlias::HEADER_X_FORWARDED_FOR |
            RequestAlias::HEADER_X_FORWARDED_PROTO |
            RequestAlias::HEADER_X_FORWARDED_PORT
        );

        $middleware->redirectGuestsTo(fn (Request $request) => route('login.user'));

        $middleware->redirectUsersTo(fn (Request $request) => route('user.dashboard'));
    })
    ->withExceptions(function (Exceptions $exceptions) {
        //
    })->create();
