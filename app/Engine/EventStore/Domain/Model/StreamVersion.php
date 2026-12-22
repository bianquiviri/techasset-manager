<?php

declare(strict_types=1);

namespace App\Engine\EventStore\Domain\Model;

use App\Engine\EventStore\Domain\Exception\InvalidStreamVersion;

final readonly class StreamVersion
{
    private function __construct(public int $value) {}

    public static function zero(): self
    {
        return new self(0);
    }

    public static function fromInt(int $value): self
    {
        if ($value < 0) {
            throw new InvalidStreamVersion('Stream version cannot be negative.');
        }

        return new self($value);
    }

    public function next(): self
    {
        return new self($this->value + 1);
    }

    public function equals(self $other): bool
    {
        return $this->value === $other->value;
    }
}
