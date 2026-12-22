<?php

declare(strict_types=1);

namespace App\Engine\EventStore\Application\Port;

interface TransactionManager
{
    public function transactional(callable $operation): mixed;
}
