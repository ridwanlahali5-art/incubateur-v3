<?php

use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__ . '/../routes/web.php',
        api: __DIR__ . '/../routes/api.php',
        commands: __DIR__ . '/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        //
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $isApi = fn (Request $request): bool => $request->is('api/*') || $request->expectsJson();

        $exceptions->shouldRenderJsonWhen(fn (Request $request, Throwable $e): bool => $isApi($request));

        $exceptions->render(function (AuthenticationException $e, Request $request) use ($isApi) {
            if (! $isApi($request)) {
                return null;
            }

            return response()->json(['message' => 'Non authentifié.'], 401);
        });

        // Laravel convertit AuthorizationException en AccessDeniedHttpException
        // avant le rendu : les deux cas sont couverts.
        $accessDenied = function ($e, Request $request) use ($isApi) {
            if (! $isApi($request)) {
                return null;
            }

            return response()->json(['message' => "Cette action n'est pas autorisée."], 403);
        };

        $exceptions->render(fn (AuthorizationException $e, Request $request) => $accessDenied($e, $request));
        $exceptions->render(fn (AccessDeniedHttpException $e, Request $request) => $accessDenied($e, $request));

        $exceptions->render(function (ModelNotFoundException $e, Request $request) use ($isApi) {
            if (! $isApi($request)) {
                return null;
            }

            return response()->json(['message' => 'Ressource introuvable.'], 404);
        });

        $exceptions->render(function (NotFoundHttpException $e, Request $request) use ($isApi) {
            if (! $isApi($request)) {
                return null;
            }

            return response()->json(['message' => 'Ressource introuvable.'], 404);
        });

        // Les erreurs de base de données ne doivent jamais fuiter la requête SQL,
        // mais doivent rester tracées côté serveur.
        $exceptions->render(function (QueryException $e, Request $request) use ($isApi) {
            if (! $isApi($request)) {
                return null;
            }

            Log::error('Erreur de base de données.', [
                'path' => $request->path(),
                'user_id' => optional($request->user())->id,
                'exception' => $e,
            ]);

            if (config('app.debug')) {
                return null;
            }

            return response()->json([
                'message' => 'Une erreur est survenue lors du traitement de votre demande.',
            ], 500);
        });

        $exceptions->render(function (Throwable $e, Request $request) use ($isApi) {
            if (! $isApi($request) || $e instanceof HttpExceptionInterface || config('app.debug')) {
                return null;
            }

            Log::error('Erreur inattendue.', [
                'path' => $request->path(),
                'user_id' => optional($request->user())->id,
                'exception' => $e,
            ]);

            return response()->json([
                'message' => 'Une erreur interne est survenue.',
            ], 500);
        });
    })->create();
