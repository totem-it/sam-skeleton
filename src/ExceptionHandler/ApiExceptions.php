<?php

declare(strict_types=1);

namespace Totem\SamSkeleton\ExceptionHandler;

use Illuminate\Auth\AuthenticationException;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use Illuminate\Validation\ValidationException;
use InvalidArgumentException;
use PDOException;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Throwable;
use Totem\SamSkeleton\Bundles\Resource\ApiResource;

final class ApiExceptions
{
    public static function register(Exceptions $exceptions): void
    {
        $exceptions->context(static fn (): array => [
            'route' => [
                'uri' => Route::current()?->uri(),
                'params' => Route::current()?->parameters(),
            ],
        ]);

        $exceptions->render(
            static fn (Throwable $e, Request $request): ?JsonResponse => $request->is('api/*') ? self::toJson($e) : null,
        );
    }

    private static function toJson(Throwable $e): ?JsonResponse
    {
        return match (true) {
            $e instanceof HttpResponseException => null,
            $e instanceof ValidationException => self::json($e->errors(), Response::HTTP_UNPROCESSABLE_ENTITY),
            $e instanceof AuthenticationException => self::json($e->getMessage(), Response::HTTP_UNAUTHORIZED),
            $e instanceof NotFoundHttpException => self::json($e->getPrevious()?->getMessage() ?? 'Invalid URL Path', Response::HTTP_NOT_FOUND),
            $e instanceof HttpExceptionInterface => self::json($e->getMessage(), $e->getStatusCode()),
            $e instanceof InvalidArgumentException => self::json($e->getMessage(), Response::HTTP_UNPROCESSABLE_ENTITY),
            $e instanceof PDOException => self::json(...HandlerPDOError::from($e)->toArray()),
            default => self::json(
                message: config('app.debug') === true ? $e->getMessage() : 'Server Error',
                statusCode: Response::HTTP_INTERNAL_SERVER_ERROR,
            ),
        };
    }

    private static function json(mixed $message, int $statusCode): JsonResponse
    {
        $resource = new class (['code' => $statusCode, 'message' => $message]) extends ApiResource {
            public static $wrap = 'error';
        };

        return $resource->response()->setStatusCode($statusCode);
    }
}
