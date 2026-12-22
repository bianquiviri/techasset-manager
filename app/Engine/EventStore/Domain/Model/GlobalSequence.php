<?php

declare(strict_types=1);

namespace App\Engine\EventStore\Domain\Model;

use App\Engine\EventStore\Domain\Exception\EventStoreException;

final readonly class GlobalSequence
{
    private function __construct(public int $value) {}

    public static function fromInt(int $value): self
    {
        if ($value < 1) {
            throw new EventStoreException('Global sequence must be positive.');
        }

        return new self($value);
    }
}
