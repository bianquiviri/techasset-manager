<?php

declare(strict_types=1);

use App\Engine\EventStore\Application\AppendEventsHandler;
use App\Engine\EventStore\Domain\Exception\ExpectedVersionMismatch;
use App\Engine\EventStore\Domain\Model\AppendEvents;
use App\Engine\EventStore\Domain\Model\EventEnvelope;
use App\Engine\EventStore\Domain\Model\EventId;
use App\Engine\EventStore\Domain\Model\EventType;
use App\Engine\EventStore\Domain\Model\ExpectedVersion;
use App\Engine\EventStore\Domain\Model\IdempotencyKey;
use App\Engine\EventStore\Domain\Model\StreamId;
use App\Engine\EventStore\Infrastructure\Clock\SystemClock;
use App\Engine\EventStore\Infrastructure\Persistence\Pdo\PdoPostgresEventStore;
use App\Engine\EventStore\Infrastructure\Persistence\Pdo\PdoTransactionManager;
use Dotenv\Dotenv;

function esConcConnection(): PDO
{
    $envPath = base_path('.env');

    if (! is_file($envPath)) {
        throw new RuntimeException('The local .env file is required for PostgreSQL integration tests.');
    }

    $env = Dotenv::parse((string) file_get_contents($envPath));
    $dsn = sprintf(
        'pgsql:host=%s;port=%s;dbname=%s;sslmode=%s',
        $env['DB_HOST'] ?? '127.0.0.1',
        $env['DB_PORT'] ?? '5432',
        $env['DB_DATABASE'] ?? 'laravel',
        $env['DB_SSLMODE'] ?? 'prefer',
    );

    return new PDO($dsn, $env['DB_USERNAME'] ?? 'root', $env['DB_PASSWORD'] ?? '', [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
    ]);
}

function esConcStream(string $name): StreamId
{
    return StreamId::fromParts('fixture', $name.'-'.bin2hex(random_bytes(6)));
}

function esConcEvent(string $id, StreamId $stream, array $payload = []): EventEnvelope
{
    return new EventEnvelope(
        EventId::fromString($id),
        $stream,
        EventType::fromString('fixture.recorded'),
        $payload,
        ['source' => 'fixture-simulator'],
        '2026-01-01T00:00:00Z',
    );
}

function esConcCommand(
    StreamId $stream,
    string $key,
    ExpectedVersion $expected,
    array $events,
): AppendEvents {
    return new AppendEvents($stream, $expected, IdempotencyKey::fromString($key), $events);
}

function esConcIdempotencyExists(PDO $pdo, string $key): bool
{
    $statement = $pdo->prepare(
        'SELECT 1 FROM event_store_idempotency WHERE idempotency_key = :key',
    );
    $statement->execute(['key' => $key]);

    return $statement->fetchColumn() !== false;
}

function esConcStreamVersion(PDO $pdo, string $streamKey): int
{
    $statement = $pdo->prepare(
        'SELECT current_version FROM event_store_streams WHERE stream_key = :key',
    );
    $statement->execute(['key' => $streamKey]);

    return (int) $statement->fetchColumn();
}

function esConcTempDirectory(): string
{
    $directory = sys_get_temp_dir().DIRECTORY_SEPARATOR.'opencode';

    if (! is_dir($directory) && ! @mkdir($directory, 0700, true) && ! is_dir($directory)) {
        throw new RuntimeException('Unable to create the temporary directory: '.$directory);
    }

    if (! is_dir($directory) || ! is_writable($directory)) {
        throw new RuntimeException('The temporary directory is not writable: '.$directory);
    }

    return $directory;
}

function esConcWriteResult(string $path, array $result): void
{
    $written = @file_put_contents($path, json_encode($result, JSON_THROW_ON_ERROR | JSON_UNESCAPED_SLASHES));

    if ($written === false) {
        throw new RuntimeException('Unable to write the concurrent writer result to: '.$path);
    }
}

function esConcReadResult(string $path): array
{
    $contents = @file_get_contents($path);

    if ($contents === false) {
        throw new RuntimeException('A concurrent writer did not produce a result at: '.$path);
    }

    $result = json_decode($contents, true, 512, JSON_THROW_ON_ERROR);

    if (! is_array($result)) {
        throw new RuntimeException('A concurrent writer produced an invalid result at: '.$path);
    }

    return $result;
}

function esConcWaitForSignal(mixed $stream): void
{
    stream_set_timeout($stream, 5);

    if (fgets($stream) === false) {
        $timedOut = stream_get_meta_data($stream)['timed_out'] ?? false;

        throw new RuntimeException(
            $timedOut
                ? 'A concurrent writer did not signal readiness before the timeout.'
                : 'A concurrent writer did not signal readiness.',
        );
    }
}

function esConcWaitForChild(int $pid): void
{
    $waited = pcntl_waitpid($pid, $status);

    if ($waited === -1) {
        throw new RuntimeException('Unable to wait for concurrent writer process '.$pid.'.');
    }

    if (pcntl_wifsignaled($status)) {
        throw new RuntimeException(sprintf(
            'Concurrent writer process %d was terminated by signal %d.',
            $pid,
            pcntl_wtermsig($status),
        ));
    }

    if (! pcntl_wifexited($status) || pcntl_wexitstatus($status) !== 0) {
        $exitCode = pcntl_wifexited($status) ? pcntl_wexitstatus($status) : -1;

        throw new RuntimeException(sprintf(
            'Concurrent writer process %d exited with status %d.',
            $pid,
            $exitCode,
        ));
    }
}

function esConcExpectSuccess(array $result): void
{
    if (($result['ok'] ?? false) !== true) {
        throw new RuntimeException(sprintf(
            'A concurrent writer failed with %s: %s',
            (string) ($result['exception'] ?? 'unknown error'),
            (string) ($result['message'] ?? 'no error details'),
        ));
    }
}

function esConcPrimary(
    AppendEvents $command,
    mixed $readyWrite,
    mixed $goRead,
    string $resultPath,
): never {
    $pdo = esConcConnection();
    $pdo->beginTransaction();

    $signalled = false;

    try {
        $result = (new PdoPostgresEventStore($pdo, new SystemClock))->append($command);

        if (fwrite($readyWrite, "ready\n") === false) {
            throw new RuntimeException('Unable to signal readiness from the primary concurrent writer.');
        }

        $signalled = true;

        if (fgets($goRead) === false) {
            throw new RuntimeException('The primary concurrent writer did not receive the go signal.');
        }

        $pdo->commit();

        esConcWriteResult($resultPath, [
            'ok' => true,
            'replayed' => $result->wasReplayed(),
            'first' => $result->firstVersion->value,
            'last' => $result->lastVersion->value,
            'ids' => array_map(static fn ($id): string => $id->toString(), $result->eventIds),
        ]);
    } catch (Throwable $exception) {
        if (! $signalled && fwrite($readyWrite, "ready\n") === false) {
            throw new RuntimeException(
                'Unable to signal readiness from the primary concurrent writer after a failure: '.$exception->getMessage(),
                0,
                $exception,
            );
        }

        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }

        esConcWriteResult($resultPath, [
            'ok' => false,
            'exception' => get_class($exception),
            'message' => $exception->getMessage(),
        ]);
    }

    exit(0);
}

function esConcSecondary(
    AppendEvents $command,
    mixed $startedWrite,
    string $resultPath,
): never {
    $pdo = esConcConnection();
    $pdo->beginTransaction();

    if (fwrite($startedWrite, "started\n") === false) {
        throw new RuntimeException('Unable to signal startup from the secondary concurrent writer.');
    }

    try {
        $result = (new PdoPostgresEventStore($pdo, new SystemClock))->append($command);

        esConcWriteResult($resultPath, [
            'ok' => true,
            'replayed' => $result->wasReplayed(),
            'first' => $result->firstVersion->value,
            'last' => $result->lastVersion->value,
            'ids' => array_map(static fn ($id): string => $id->toString(), $result->eventIds),
        ]);
    } catch (Throwable $exception) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }

        esConcWriteResult($resultPath, [
            'ok' => false,
            'exception' => get_class($exception),
            'message' => $exception->getMessage(),
        ]);
    }

    exit(0);
}

function esConcRunWrites(AppendEvents $primary, AppendEvents $secondary): array
{
    if (! extension_loaded('pcntl')) {
        throw new RuntimeException('The pcntl extension is required for the PostgreSQL concurrency tests.');
    }

    $directory = esConcTempDirectory();
    $suffix = getmypid().'-'.bin2hex(random_bytes(8));
    $primaryPath = $directory.DIRECTORY_SEPARATOR.'es-conc-primary-'.$suffix.'.json';
    $secondaryPath = $directory.DIRECTORY_SEPARATOR.'es-conc-secondary-'.$suffix.'.json';

    [$readyRead, $readyWrite] = stream_socket_pair(STREAM_PF_UNIX, STREAM_SOCK_STREAM, 0);
    [$goRead, $goWrite] = stream_socket_pair(STREAM_PF_UNIX, STREAM_SOCK_STREAM, 0);
    [$startedRead, $startedWrite] = stream_socket_pair(STREAM_PF_UNIX, STREAM_SOCK_STREAM, 0);

    $primaryPid = -1;
    $secondaryPid = -1;

    try {
        $primaryPid = pcntl_fork();

        if ($primaryPid === 0) {
            esConcPrimary($primary, $readyWrite, $goRead, $primaryPath);
        }

        if ($primaryPid === -1) {
            throw new RuntimeException('Unable to fork the primary PostgreSQL writer.');
        }

        esConcWaitForSignal($readyRead);

        $secondaryPid = pcntl_fork();

        if ($secondaryPid === 0) {
            esConcSecondary($secondary, $startedWrite, $secondaryPath);
        }

        if ($secondaryPid === -1) {
            esConcWaitForChild($primaryPid);

            throw new RuntimeException('Unable to fork the secondary PostgreSQL writer.');
        }

        esConcWaitForSignal($startedRead);
        usleep(200_000);

        if (fwrite($goWrite, "go\n") === false) {
            throw new RuntimeException('Unable to send the go signal to the primary concurrent writer.');
        }

        esConcWaitForChild($primaryPid);
        esConcWaitForChild($secondaryPid);

        return [
            esConcReadResult($primaryPath),
            esConcReadResult($secondaryPath),
        ];
    } finally {
        fclose($readyRead);
        fclose($readyWrite);
        fclose($goRead);
        fclose($goWrite);
        fclose($startedRead);
        fclose($startedWrite);

        foreach ([$primaryPath, $secondaryPath] as $path) {
            if (is_file($path)) {
                @unlink($path);
            }
        }
    }
}

it('allows only one of two independent connections to append at the same expected version', function (): void {
    $stream = esConcStream('concurrent-version');
    $suffix = bin2hex(random_bytes(4));

    [$primary, $secondary] = esConcRunWrites(
        esConcCommand(
            $stream,
            'concurrent-version-primary-'.$suffix,
            ExpectedVersion::noStream(),
            [esConcEvent('concurrent-version-1-'.$suffix, $stream)],
        ),
        esConcCommand(
            $stream,
            'concurrent-version-secondary-'.$suffix,
            ExpectedVersion::noStream(),
            [esConcEvent('concurrent-version-2-'.$suffix, $stream)],
        ),
    );

    esConcExpectSuccess($primary);

    expect($primary['ok'])->toBeTrue()
        ->and($primary['replayed'])->toBeFalse()
        ->and($primary['first'])->toBe(1)
        ->and($primary['last'])->toBe(1)
        ->and($secondary['ok'])->toBeFalse()
        ->and($secondary['exception'])->toBe(ExpectedVersionMismatch::class);

    $verificationPdo = esConcConnection();
    $verificationStore = new PdoPostgresEventStore($verificationPdo, new SystemClock);

    expect($verificationStore->loadStream($stream))->toHaveCount(1)
        ->and(esConcStreamVersion($verificationPdo, $stream->toString()))->toBe(1);
});

it('persists one result and replays when two connections use the same idempotency key', function (): void {
    $stream = esConcStream('concurrent-idempotency');
    $suffix = bin2hex(random_bytes(4));
    $key = 'concurrent-idempotency-'.$suffix;

    $command = fn (): AppendEvents => esConcCommand(
        $stream,
        $key,
        ExpectedVersion::noStream(),
        [esConcEvent('concurrent-idempotency-1-'.$suffix, $stream, ['fixture' => true])],
    );

    [$primary, $secondary] = esConcRunWrites($command(), $command());

    esConcExpectSuccess($primary);
    esConcExpectSuccess($secondary);

    expect($primary['ok'])->toBeTrue()
        ->and($primary['replayed'])->toBeFalse()
        ->and($secondary['ok'])->toBeTrue()
        ->and($secondary['replayed'])->toBeTrue()
        ->and($secondary['first'])->toBe($primary['first'])
        ->and($secondary['last'])->toBe($primary['last'])
        ->and($secondary['ids'])->toBe($primary['ids']);

    $verificationPdo = esConcConnection();
    $verificationStore = new PdoPostgresEventStore($verificationPdo, new SystemClock);

    expect($verificationStore->loadStream($stream))->toHaveCount(1)
        ->and(esConcIdempotencyExists($verificationPdo, $key))->toBeTrue();
});

it('does not commit a transaction owned by the caller', function (): void {
    $stream = esConcStream('external-transaction');
    $suffix = bin2hex(random_bytes(4));
    $pdo = esConcConnection();
    $store = new PdoPostgresEventStore($pdo, new SystemClock);
    $handler = new AppendEventsHandler($store, new PdoTransactionManager($pdo));

    $pdo->beginTransaction();

    $handler->handle(esConcCommand(
        $stream,
        'external-transaction-'.$suffix,
        ExpectedVersion::noStream(),
        [esConcEvent('external-transaction-1-'.$suffix, $stream)],
    ));

    expect($pdo->inTransaction())->toBeTrue();
    expect($store->loadStream($stream))->toHaveCount(1);

    $pdo->rollBack();

    $freshStore = new PdoPostgresEventStore(esConcConnection(), new SystemClock);

    expect($pdo->inTransaction())->toBeFalse()
        ->and($freshStore->loadStream($stream)->isEmpty())->toBeTrue();
});

it('recovers the caller transaction after an internal savepoint failure', function (): void {
    $source = esConcStream('external-source');
    $target = esConcStream('external-target');
    $suffix = bin2hex(random_bytes(4));
    $duplicateId = 'external-duplicate-'.$suffix;
    $failedKey = 'external-failed-'.$suffix;

    $pdo = esConcConnection();
    $store = new PdoPostgresEventStore($pdo, new SystemClock);
    $handler = new AppendEventsHandler($store, new PdoTransactionManager($pdo));

    $pdo->beginTransaction();

    $handler->handle(esConcCommand(
        $source,
        'external-source-'.$suffix,
        ExpectedVersion::noStream(),
        [esConcEvent($duplicateId, $source)],
    ));

    expect($store->loadStream($source))->toHaveCount(1);

    try {
        $handler->handle(esConcCommand(
            $target,
            $failedKey,
            ExpectedVersion::noStream(),
            [
                esConcEvent('external-first-'.$suffix, $target),
                esConcEvent($duplicateId, $target),
            ],
        ));
        $this->fail('The duplicate event id must abort the append.');
    } catch (Throwable) {
        $this->assertTrue(true);
    }

    expect($pdo->inTransaction())->toBeTrue()
        ->and($store->loadStream($source))->toHaveCount(1)
        ->and($store->loadStream($target)->isEmpty())->toBeTrue()
        ->and(esConcIdempotencyExists($pdo, $failedKey))->toBeFalse();

    $recovery = $handler->handle(esConcCommand(
        $target,
        'external-recovery-'.$suffix,
        ExpectedVersion::noStream(),
        [esConcEvent('external-recovery-event-'.$suffix, $target)],
    ));

    expect($recovery->lastVersion->value)->toBe(1)
        ->and($store->loadStream($target))->toHaveCount(1)
        ->and($pdo->inTransaction())->toBeTrue();

    $pdo->rollBack();

    $freshStore = new PdoPostgresEventStore(esConcConnection(), new SystemClock);

    expect($freshStore->loadStream($source)->isEmpty())->toBeTrue()
        ->and($freshStore->loadStream($target)->isEmpty())->toBeTrue();
});
