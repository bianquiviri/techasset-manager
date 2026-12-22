<?php

declare(strict_types=1);

namespace App\Engine\EventStore\Infrastructure\Clock;

use App\Engine\EventStore\Domain\Port\Clock;
use DateTimeImmutable;
use DateTimeZone;

final readonly class SystemClock implements Clock
{
    public function now(): DateTimeImmutable
    {
        return new DateTimeImmutable('now', new DateTimeZone('UTC'));
    }
}
