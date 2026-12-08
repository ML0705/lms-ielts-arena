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
    ->withCommands([
        \App\Console\Commands\ActivateDueAssignments::class,
        \App\Console\Commands\SendDueNotifications::class,
        \App\Console\Commands\CancelExpiredReservations::class,
        \App\Console\Commands\ProcessOverdueSubmissions::class,
    ])
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->alias([
        'role' => \App\Http\Middleware\CheckRole::class,
        'student' => \App\Http\Middleware\CheckStudent::class,
        'class.access' => \App\Http\Middleware\EnsureClassAccess::class,
        'class.assigned' => \App\Http\Middleware\EnsureAssignedToClass::class,
    ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        //
    })->create();
