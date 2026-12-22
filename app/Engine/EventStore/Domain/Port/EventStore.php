<?php

declare(strict_types=1);

namespace App\Engine\EventStore\Domain\Port;

use App\Engine\EventStore\Domain\Model\AppendEvents;
use App\Engine\EventStore\Domain\Model\AppendResult;
use App\Engine\EventStore\Domain\Model\EventStream;
use App\Engine\EventStore\Domain\Model\StreamId;

interface EventStore
{
    public function append(AppendEvents $command): AppendResult;

    public function loadStream(StreamId $streamId): EventStream;
}
