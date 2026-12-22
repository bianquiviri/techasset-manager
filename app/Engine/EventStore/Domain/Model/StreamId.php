<?php

declare(strict_types=1);

namespace App\Engine\EventStore\Domain\Model;

use App\Engine\EventStore\Domain\Exception\InvalidStreamId;

final readonly class StreamId
{
    private function __construct(
        public string $category,
        public string $identifier,
    ) {}

    public static function fromParts(string $category, string $identifier): self
    {
        if (! preg_match('/^[a-z][a-z0-9_-]{0,99}$/', $category)) {
            throw new InvalidStreamId('Invalid stream category.');
        }

        if (! preg_match('/^[A-Za-z0-9][A-Za-z0-9_-]{0,254}$/', $identifier)) {
            throw new InvalidStreamId('Invalid stream identifier.');
        }

        return new self($category, $identifier);
    }

    public static function fromString(string $value): self
    {
        $parts = explode(':', $value, 2);

        if (count($parts) !== 2) {
            throw new InvalidStreamId('Stream id must use the category:identifier format.');
        }

        return self::fromParts($parts[0], $parts[1]);
    }

    public function toString(): string
    {
        return $this->category.':'.$this->identifier;
    }

    public function equals(self $other): bool
    {
        return $this->category === $other->category && $this->identifier === $other->identifier;
    }
}
