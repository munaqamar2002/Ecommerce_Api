<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__ . '/../routes/web.php',
        commands: __DIR__ . '/../routes/console.php',
        api: __DIR__ . '/../routes/api.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->alias([
            'cms.optional.auth' => \HMsoft\Cms\Http\Middleware\CmsOptionalAuth::class,
            'checkType' => \App\Http\Middleware\CheckUserType::class,
        ]);
        $middleware->prepend([
            \HMsoft\Cms\Http\Middleware\SetLocale::class,
            \HMsoft\Cms\Http\Middleware\CmsOptionalAuth::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        //
    })->create();
