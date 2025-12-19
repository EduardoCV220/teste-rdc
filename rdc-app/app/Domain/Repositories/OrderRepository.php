<?php

namespace App\Domain\Repositories;

use App\Domain\Entities\Order;
use App\Domain\ValueObjects\Status;
use App\Domain\ValueObjects\Uuid;
use App\Domain\ValueObjects\Name;

interface OrderRepository
{
    public function save(Order $item): void;
    public function findByUId(Uuid $uid): ?Order;
    public function findAll(
        ?Status $status = null,
        ?Name $customerName = null,
        ?\DateTimeImmutable $lastCreatedAt = null,
        ?int $pageSize = null
    ): array;
    public function delete(Order $item): void;
    public function update(Order $item): void;
}
