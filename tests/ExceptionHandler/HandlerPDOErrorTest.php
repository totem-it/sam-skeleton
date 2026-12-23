<?php

declare(strict_types=1);

namespace Totem\SamSkeleton\Tests\ExceptionHandler;

use Illuminate\Database\QueryException;
use PDOException;
use Totem\SamSkeleton\ExceptionHandler\HandlerPDOError;
use Totem\SamSkeleton\Tests\TestCase;

uses(TestCase::class);

covers(HandlerPDOError::class);

beforeEach(function (): void {
    config(['app.debug' => false]);
});

it('maps database errors', function (string $sqlState, int $driverCode, string $raw, string $message, int $status): void {
    $exception = new PDOException($raw);
    $exception->errorInfo = [$sqlState, $driverCode, $raw];

    expect(HandlerPDOError::from($exception)->toArray())
        ->toBe(['message' => $message, 'statusCode' => $status]);
})->with([
    'sqlsrv unique key' => ['23000', 2627, 'SQLSTATE[23000]: [Microsoft][ODBC Driver 18 for SQL Server][SQL Server]Violation of UNIQUE KEY constraint \'UQ_users_email\'. Cannot insert duplicate key in object \'dbo.users\'. The duplicate key value is (a@b.pl).', 'Value (a@b.pl) already exists in database', 409],
    'sqlsrv unique index' => ['23000', 2601, 'SQLSTATE[23000]: [Microsoft][ODBC Driver 18 for SQL Server][SQL Server]Cannot insert duplicate key row in object \'dbo.users\' with unique index \'IX_users_email\'. The duplicate key value is (a@b.pl).', 'Value (a@b.pl) already exists in database', 409],
    'mysql duplicate' => ['23000', 1062, 'SQLSTATE[23000]: Integrity constraint violation: 1062 Duplicate entry \'a@b.pl\' for key \'users_email_unique\'', 'Value \'a@b.pl\' already exists in database', 409],
    'sqlsrv foreign key' => ['23000', 547, 'SQLSTATE[23000]: [Microsoft][ODBC Driver 18 for SQL Server][SQL Server]The DELETE statement conflicted with the REFERENCE constraint "FK_orders_users". The conflict occurred in database "sam", table "dbo.orders", column \'user_id\'.', 'Operation conflicts with related records', 409],
    'mysql foreign key' => ['23000', 1451, 'SQLSTATE[23000]: Integrity constraint violation: 1451 Cannot delete or update a parent row: a foreign key constraint fails', 'Operation conflicts with related records', 409],
    'sqlsrv truncated column' => ['22001', 2628, 'SQLSTATE[22001]: [Microsoft][ODBC Driver 18 for SQL Server][SQL Server]String or binary data would be truncated in table \'sam.dbo.users\', column \'name\'. Truncated value: \'abc\'.', 'Value too long for column name', 422],
    'sqlsrv truncated' => ['22001', 8152, 'SQLSTATE[22001]: [Microsoft][ODBC Driver 18 for SQL Server][SQL Server]String or binary data would be truncated.', 'Value too long', 422],
    'mysql too long' => ['22001', 1406, 'SQLSTATE[22001]: General error: 1406 Data too long for column \'name\' at row 1', 'Value too long for column name', 422],
    'sqlsrv conversion' => ['22007', 241, 'SQLSTATE[22007]: [Microsoft][ODBC Driver 18 for SQL Server][SQL Server]Conversion failed when converting date and/or time from character string.', 'Incorrect value', 422],
    'mysql incorrect value' => ['22007', 1292, 'SQLSTATE[22007]: General error: 1292 Incorrect datetime value: \'x\' for column \'created_at\' at row 1', 'Incorrect value for column created_at', 422],
    'sqlsrv invalid column' => ['42S22', 207, 'SQLSTATE[42S22]: [Microsoft][ODBC Driver 18 for SQL Server][SQL Server]Invalid column name \'foo\'.', 'Field foo not exists in database', 500],
    'mysql unknown column' => ['42S22', 1054, 'SQLSTATE[42S22]: General error: 1054 Unknown column \'foo\' in \'field list\'', 'Field foo not exists in database', 500],
    'sqlsrv invalid object' => ['42S02', 208, 'SQLSTATE[42S02]: [Microsoft][ODBC Driver 18 for SQL Server][SQL Server]Invalid object name \'dbo.missing\'.', 'Unknown table', 500],
    'mysql unknown table' => ['42S02', 1146, 'SQLSTATE[42S02]: General error: 1146 Table \'sam.missing\' doesn\'t exist', 'Unknown table', 500],
    'sqlsrv deadlock' => ['40001', 1205, 'SQLSTATE[40001]: [Microsoft][ODBC Driver 18 for SQL Server][SQL Server]Transaction (Process ID 52) was deadlocked on lock resources with another process and has been chosen as the deadlock victim. Rerun the transaction.', 'Deadlock found on transaction', 503],
    'mysql deadlock' => ['40001', 1213, 'SQLSTATE[40001]: General error: 1213 Deadlock found when trying to get lock; try restarting transaction', 'Deadlock found on transaction', 503],
    'mysql lock wait timeout is not a deadlock' => ['HY000', 1205, 'SQLSTATE[HY000]: General error: 1205 Lock wait timeout exceeded; try restarting transaction', 'Database Error', 500],
    'sqlsrv timeout' => ['HYT00', 0, 'SQLSTATE[HYT00]: [Microsoft][ODBC Driver 18 for SQL Server]Query timeout expired', 'Server Timeout expired.', 503],
    'sqlsrv login failed' => ['28000', 18456, 'SQLSTATE[28000]: [Microsoft][ODBC Driver 18 for SQL Server][SQL Server]Login failed for user \'sam\'.', 'Unknown database authorization', 503],
    'mysql access denied' => ['28000', 1045, 'SQLSTATE[28000]: Invalid authorization specification: 1045 Access denied for user \'sam\'@\'localhost\'', 'Unknown database authorization', 503],
    'sqlsrv cannot open database' => ['42000', 4060, 'SQLSTATE[42000]: [Microsoft][ODBC Driver 18 for SQL Server][SQL Server]Cannot open database "sam" requested by the login. The login failed.', 'Unknown database localization', 503],
    'mysql unknown database' => ['HY000', 1049, 'SQLSTATE[HY000] [1049] Unknown database \'sam\'', 'Unknown database localization', 503],
    'sqlsrv connection' => ['08001', 258, 'SQLSTATE[08001]: [Microsoft][ODBC Driver 18 for SQL Server]TCP Provider: Timeout error [258].', 'Can\'t connect to database', 503],
    'mysql connection refused' => ['HY000', 2002, 'SQLSTATE[HY000] [2002] Connection refused', 'Can\'t connect to database', 503],
]);

it('parses QueryException messages with connection and SQL suffix', function (): void {
    $raw = 'SQLSTATE[23000]: [Microsoft][ODBC Driver 18 for SQL Server][SQL Server]Violation of UNIQUE KEY constraint \'UQ_users_email\'. Cannot insert duplicate key in object \'dbo.users\'. The duplicate key value is (a@b.pl).';
    $pdo = new PDOException($raw);
    $pdo->errorInfo = ['23000', 2627, $raw];

    $exception = new QueryException('optima', 'insert into users (email) values (?)', ['a@b.pl'], $pdo);

    expect(HandlerPDOError::from($exception)->toArray())
        ->toBe(['message' => 'Value (a@b.pl) already exists in database', 'statusCode' => 409]);
});

it('hides unknown database errors outside debug mode', function (): void {
    $exception = new PDOException('Something odd with SQL select * from secret');

    expect(HandlerPDOError::from($exception)->toArray())
        ->toBe(['message' => 'Database Error', 'statusCode' => 500]);
});

it('shows unknown database errors in debug mode', function (): void {
    config(['app.debug' => true]);

    $exception = new PDOException('Something odd with SQL select * from secret');

    expect(HandlerPDOError::from($exception)->toArray())
        ->toBe(['message' => 'Something odd with SQL select * from secret', 'statusCode' => 500]);
});
