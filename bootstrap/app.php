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
        channels: __DIR__.'/../routes/channels.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware) {
        // Trust X-Forwarded-* only from the reverse proxy: set TRUSTED_PROXIES to its
        // address(es), comma separated. '*' is only safe when the app port is not
        // reachable except through the proxy (e.g. published on 127.0.0.1).
        $trustedProxies = env('TRUSTED_PROXIES', '*');

        $middleware->trustProxies(
            at: $trustedProxies === '*' ? '*' : array_map('trim', explode(',', $trustedProxies)),
            headers: RequestAlias::HEADER_X_FORWARDED_FOR |
            RequestAlias::HEADER_X_FORWARDED_HOST |
            RequestAlias::HEADER_X_FORWARDED_PROTO |
            RequestAlias::HEADER_X_FORWARDED_PORT
        );

        $middleware->redirectGuestsTo(fn (Request $request) => route('login.user'));

        $middleware->redirectUsersTo(fn (Request $request) => route('user.dashboard'));
    })
    ->withExceptions(function (Exceptions $exceptions) {
        //
    })->create();
