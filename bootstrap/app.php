<?php

use App\Exceptions\Otp\OtpException;
use App\Helpers\ApiResponse;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        //
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );

        $exceptions->render(function (Throwable $exception, Request $request) {
            if (! $request->is('api/*')) {
                return null;
            }

            if ($exception instanceof OtpException) {
                return ApiResponse::sendResponse($exception->statusCode, $exception->getMessage());
            }

            if ($exception instanceof HttpResponseException) {
                return $exception->getResponse();
            }

            if ($exception instanceof ValidationException) {
                return ApiResponse::sendResponse(422, 'Validation failed.', $exception->errors());
            }

            if ($exception instanceof AuthenticationException) {
                return ApiResponse::sendResponse(401, 'Unauthenticated.');
            }

            if ($exception instanceof AuthorizationException) {
                return ApiResponse::sendResponse(403, 'This action is unauthorized.');
            }

            if ($exception instanceof ModelNotFoundException) {
                return ApiResponse::sendResponse(404, 'Resource not found.');
            }

            if ($exception instanceof HttpExceptionInterface) {
                $statusCode = $exception->getStatusCode();
                $message = match ($statusCode) {
                    429 => 'Too many requests. Please try again later.',
                    default => $statusCode >= 500
                        ? 'Server error.'
                        : (Response::$statusTexts[$statusCode] ?? 'Request failed.'),
                };

                return ApiResponse::sendResponse($statusCode, $message);
            }

            return ApiResponse::sendResponse(500, 'Server error.');
        });
    })->create();
