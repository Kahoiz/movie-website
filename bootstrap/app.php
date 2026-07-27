<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        // Trust reverse proxies (e.g. the Tailscale serve sidecar) so X-Forwarded-Proto/Host are
        // honoured — without this the app treats proxied HTTPS requests as HTTP and emits http://
        // asset URLs on an https:// page, which the browser blocks as mixed content.
        //
        // Scoped to private/loopback ranges (the Docker bridge the sidecar connects from) rather
        // than '*', so a direct client can't spoof X-Forwarded-* (host-header injection, faked IP).
        $middleware->trustProxies(at: [
            '127.0.0.1',
            '10.0.0.0/8',
            '172.16.0.0/12',
            '192.168.0.0/16',
        ]);

        // Where the auth/guest middleware send people: guests hitting a protected page go to login,
        // already-authenticated users hitting login/register go to the frontpage.
        $middleware->redirectGuestsTo(fn () => route('login'));
        $middleware->redirectUsersTo('/');
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*'),
        );
    })->create();
