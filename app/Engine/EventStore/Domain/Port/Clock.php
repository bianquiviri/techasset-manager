<?php

declare(strict_types=1);

namespace App\Engine\EventStore\Domain\Port;

use DateTimeImmutable;

interface Clock
{
    public function now(): DateTimeImmutable;
}
