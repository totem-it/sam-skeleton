<?php

declare(strict_types=1);

namespace Totem\SamSkeleton\ExceptionHandler;

use Illuminate\Support\Str;
use PDOException;
use Symfony\Component\HttpFoundation\Response;

readonly class HandlerPDOError
{
    private function __construct(
        private string $sqlState,
        private ?int $driverCode,
        private string $message,
    ) {
    }

    public static function from(PDOException $exception): self
    {
        return new self(
            sqlState: (string) ($exception->errorInfo[0] ?? $exception->getCode()),
            driverCode: isset($exception->errorInfo[1]) ? (int) $exception->errorInfo[1] : null,
            message: $exception->getMessage(),
        );
    }

    /**
     * @return array{message: string, statusCode: int}
     */
    public function toArray(): array
    {
        [$message, $statusCode] = match (true) {
            $this->is(2627, 2601, 1062) => [
                $this->duplicate(),
                Response::HTTP_CONFLICT,
            ],
            $this->is(547, 1451, 1452) => [
                'Operation conflicts with related records',
                Response::HTTP_CONFLICT,
            ],
            $this->is(2628, 8152, 1406) => [
                'Value too long' . $this->forColumn(),
                Response::HTTP_UNPROCESSABLE_ENTITY,
            ],
            $this->is(241, 245, 8114, 1292) => [
                'Incorrect value' . $this->forColumn(),
                Response::HTTP_UNPROCESSABLE_ENTITY,
            ],
            $this->is(207, 1054) => [
                'Field ' . $this->column() . ' not exists in database',
                Response::HTTP_INTERNAL_SERVER_ERROR,
            ],
            $this->is(208, 1146) => [
                'Unknown table',
                Response::HTTP_INTERNAL_SERVER_ERROR,
            ],
            $this->sqlState === '40001' => [
                'Deadlock found on transaction',
                Response::HTTP_SERVICE_UNAVAILABLE,
            ],
            in_array($this->sqlState, ['HYT00', 'HYT01'], true) => [
                'Server Timeout expired.',
                Response::HTTP_SERVICE_UNAVAILABLE,
            ],
            $this->is(18456, 1045) => [
                'Unknown database authorization',
                Response::HTTP_SERVICE_UNAVAILABLE,
            ],
            $this->is(4060, 1049) => [
                'Unknown database localization',
                Response::HTTP_SERVICE_UNAVAILABLE,
            ],
            $this->is(2002) || str_starts_with($this->sqlState, '08') => [
                'Can\'t connect to database',
                Response::HTTP_SERVICE_UNAVAILABLE,
            ],
            default => [
                config('app.debug') === true ? $this->message : 'Database Error',
                Response::HTTP_INTERNAL_SERVER_ERROR,
            ],
        };

        return ['message' => $message, 'statusCode' => $statusCode];
    }

    private function is(int ...$codes): bool
    {
        return in_array($this->driverCode, $codes, true);
    }

    private function duplicate(): string
    {
        $value = Str::match("/(?:duplicate key value is |Duplicate entry )(\(.*?\)|'.*?')/", $this->message);

        return Str::squish('Value ' . $value . ' already exists in database');
    }

    private function column(): string
    {
        return Str::match("/column(?: name)? '(.*?)'/", $this->message);
    }

    private function forColumn(): string
    {
        $column = $this->column();

        return $column === '' ? '' : ' for column ' . $column;
    }
}
