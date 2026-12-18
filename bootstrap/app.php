<?php

use App\Http\Middleware\EnsureUserIsAdmin;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Tymon\JWTAuth\Exceptions\JWTException;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware) {
        $middleware->alias([
            'admin' => EnsureUserIsAdmin::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions) {
        $isApiRequest = static fn (Request $request): bool => $request->is('api') || $request->is('api/*');

        $exceptions->shouldRenderJsonWhen(
            static fn (Request $request, Throwable $exception): bool => $isApiRequest($request) || $request->expectsJson()
        );

        $exceptions->render(function (ModelNotFoundException $exception, Request $request) use ($isApiRequest) {
            if (! $isApiRequest($request)) {
                return null;
            }

            return response()->json([
                'success' => false,
                'message' => 'Data yang diminta tidak ditemukan.',
                'data' => null,
            ], 404);
        });

        $exceptions->render(function (NotFoundHttpException $exception, Request $request) use ($isApiRequest) {
            if (! $isApiRequest($request)) {
                return null;
            }

            $message = $exception->getPrevious() instanceof ModelNotFoundException
                ? 'Data yang diminta tidak ditemukan.'
                : 'Endpoint yang diminta tidak ditemukan.';

            return response()->json([
                'success' => false,
                'message' => $message,
                'data' => null,
            ], 404);
        });

        $exceptions->render(function (ValidationException $exception, Request $request) use ($isApiRequest) {
            if (! $isApiRequest($request)) {
                return null;
            }

            return response()->json([
                'success' => false,
                'message' => 'Data yang dikirim tidak valid.',
                'data' => null,
                'errors' => $exception->errors(),
            ], 422);
        });

        $exceptions->render(function (AuthenticationException $exception, Request $request) use ($isApiRequest) {
            if (! $isApiRequest($request)) {
                return null;
            }

            return response()->json([
                'success' => false,
                'message' => 'Unauthenticated.',
                'data' => null,
            ], 401);
        });

        $exceptions->render(function (JWTException $exception, Request $request) use ($isApiRequest) {
            if (! $isApiRequest($request)) {
                return null;
            }

            return response()->json([
                'success' => false,
                'message' => 'Token tidak valid atau telah kedaluwarsa.',
                'data' => null,
            ], 401);
        });

        $renderAuthorizationError = static function (Request $request) use ($isApiRequest) {
            if (! $isApiRequest($request)) {
                return null;
            }

            return response()->json([
                'success' => false,
                'message' => 'Anda tidak memiliki izin untuk melakukan tindakan ini.',
                'data' => null,
            ], 403);
        };

        $exceptions->render(function (AuthorizationException $exception, Request $request) use ($renderAuthorizationError) {
            return $renderAuthorizationError($request);
        });

        $exceptions->render(function (AccessDeniedHttpException $exception, Request $request) use ($renderAuthorizationError) {
            return $renderAuthorizationError($request);
        });

        $exceptions->render(function (Throwable $exception, Request $request) use ($isApiRequest) {
            if (! $isApiRequest($request)) {
                return null;
            }

            if ($exception instanceof HttpExceptionInterface) {
                $status = $exception->getStatusCode();

                return response()->json([
                    'success' => false,
                    'message' => $status >= 500 ? 'Terjadi kesalahan pada server.' : 'Permintaan tidak dapat diproses.',
                    'data' => null,
                ], $status, $exception->getHeaders());
            }

            $response = [
                'success' => false,
                'message' => 'Terjadi kesalahan pada server.',
                'data' => null,
            ];

            if (config('app.debug')) {
                $response['detail'] = $exception->getMessage();
            }

            return response()->json($response, 500);
        });
    })->create();
