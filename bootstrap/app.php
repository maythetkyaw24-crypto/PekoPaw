<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware) {
        $middleware->alias([
            'admin' => \App\Http\Middleware\AdminMiddleware::class,
        ]);
        $middleware->redirectGuestsTo(fn () => route('login'));
        // Signed-in users who open /login or /register: admins → admin panel, customers → home.
        $middleware->redirectUsersTo(fn ($request) => $request->user()?->isAdmin() ? route('admin.dashboard') : route('home'));
        // v2.3.1 – admins never see the customer website (every customer page sends them to the admin dashboard).
        $middleware->appendToGroup('web', \App\Http\Middleware\AdminStaysInAdmin::class);
        // Payment gateway webhooks come from the gateway's server, not a browser form: the HMAC signature
        // (checked in PaymentWebhookController) protects them instead of a CSRF token.
        $middleware->validateCsrfTokens(except: ['payments/webhook/*']);
    })
    ->withExceptions(function (Exceptions $exceptions) {
        //
    })->create();
