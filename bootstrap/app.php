<?php

use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware) {
        //
    })
    ->withExceptions(function (Exceptions $exceptions) {
        $exceptions->render(function (ModelNotFoundException $e, Request $request) {
            if ($request->is('api/*') || $request->expectsJson()) {
                $modelName = class_basename($e->getModel());
                if ($modelName === 'Refund') {
                    $message = 'Refund not found.';
                } elseif ($modelName === 'ExchangeRequest') {
                    $message = 'Exchange request not found';
                } else {
                    $readable = trim(preg_replace('/([A-Z])/', ' $1', $modelName));
                    $message = ucfirst(strtolower($readable)) . ' not found';
                }

                return response()->json([
                    'success' => false,
                    'message' => $message,
                    'errors'  => null,
                ], 404);
            }
        });

        $exceptions->render(function (NotFoundHttpException $e, Request $request) {
            if ($request->is('api/*') || $request->expectsJson()) {
                $previous = $e->getPrevious();
                $message = 'Resource not found';

                if ($previous instanceof ModelNotFoundException) {
                    $modelName = class_basename($previous->getModel());
                    if ($modelName === 'Refund') {
                        $message = 'Refund not found.';
                    } elseif ($modelName === 'ExchangeRequest') {
                        $message = 'Exchange request not found';
                    } else {
                        $readable = trim(preg_replace('/([A-Z])/', ' $1', $modelName));
                        $message = ucfirst(strtolower($readable)) . ' not found';
                    }
                }

                return response()->json([
                    'success' => false,
                    'message' => $message,
                    'errors'  => null,
                ], 404);
            }
        });
    })->create();
