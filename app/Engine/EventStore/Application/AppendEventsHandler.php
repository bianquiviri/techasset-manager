<?php

declare(strict_types=1);

namespace App\Engine\EventStore\Application;

use App\Engine\EventStore\Application\Port\TransactionManager;
use App\Engine\EventStore\Domain\Model\AppendEvents;
use App\Engine\EventStore\Domain\Model\AppendResult;
use App\Engine\EventStore\Domain\Port\EventStore;

final readonly class AppendEventsHandler
{
    public function __construct(
        private EventStore $eventStore,
        private TransactionManager $transactions,
    ) {}

    public function handle(AppendEvents $command): AppendResult
    {
        return $this->transactions->transactional(
            fn (): AppendResult => $this->eventStore->append($command),
        );
    }
}
