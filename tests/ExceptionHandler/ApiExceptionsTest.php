<?php

declare(strict_types=1);

namespace Totem\SamSkeleton\Tests\ExceptionHandler;

use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Database\RecordsNotFoundException;
use Illuminate\Http\Request;
use Illuminate\Session\TokenMismatchException;
use Illuminate\Support\Facades\Route;
use InvalidArgumentException;
use PDOException;
use RuntimeException;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Throwable;
use Totem\SamSkeleton\ExceptionHandler\ApiExceptions;
use Totem\SamSkeleton\Tests\TestCase;
use TypeError;

uses(TestCase::class);

covers(ApiExceptions::class);

beforeEach(function (): void {
    config(['app.debug' => false]);
});

it('renders api exceptions in the error envelope', function (Throwable $exception, int $status, string $message): void {
    Route::get('api/__exception-test', /** @throws Throwable */ fn (): never => throw $exception);

    $this->getJson('api/__exception-test')
        ->assertStatus($status)
        ->assertExactJson(['error' => ['code' => $status, 'message' => $message], 'apiVersion' => config('app.api')]);
})->with([
    'authentication' => [new AuthenticationException(), 401, 'Unauthenticated.'],
    'authorization' => [new AuthorizationException(), 403, 'This action is unauthorized.'],
    'csrf' => [new TokenMismatchException('CSRF token mismatch.'), 419, 'CSRF token mismatch.'],
    'records not found' => [new RecordsNotFoundException('Record missing.'), 404, 'Record missing.'],
    'http exception' => [new HttpException(409, 'Conflict.'), 409, 'Conflict.'],
    'invalid argument' => [new InvalidArgumentException('Invalid.'), 422, 'Invalid.'],
    'pdo' => [new PDOException('Connection lost.'), 500, 'Database Error'],
    'type error' => [new TypeError('Bad type.'), 500, 'Server Error'],
    'runtime' => [new RuntimeException('Boom.'), 500, 'Server Error'],
]);

it('shows the real message of unhandled exceptions in debug mode', function (Throwable $exception): void {
    config(['app.debug' => true]);

    Route::get('api/__exception-test', /** @throws Throwable */ fn (): never => throw $exception);

    $this->getJson('api/__exception-test')
        ->assertStatus(500)
        ->assertJsonPath('error.message', $exception->getMessage());
})->with([
    'type error' => [new TypeError('Bad type.')],
    'runtime' => [new RuntimeException('Boom.')],
]);

it('renders validation errors as message bag', function (): void {
    Route::get('api/__exception-test', fn (Request $request) => $request->validate(['name' => 'required']));

    $this->getJson('api/__exception-test')
        ->assertStatus(422)
        ->assertJsonPath('error.code', 422)
        ->assertJsonStructure(['error' => ['message' => ['name']], 'apiVersion']);
});

it('renders unknown api route as invalid url path', function (): void {
    $this->getJson('api/__missing-route')
        ->assertStatus(404)
        ->assertJsonPath('error.message', 'Invalid URL Path');
});

it('passes through HttpResponseException response', function (): void {
    Route::get('api/__exception-test', fn (): never => abort(response()->json(['ok' => true], 202)));

    $this->getJson('api/__exception-test')->assertStatus(202)->assertExactJson(['ok' => true]);
});

it('does not wrap non-api routes in the error envelope', function (): void {
    Route::post('__exception-test', fn (): never => throw new RuntimeException('Boom.'));

    $this->postJson('__exception-test')
        ->assertStatus(500)
        ->assertJsonMissingPath('error')
        ->assertJsonPath('message', 'Server Error');
});
