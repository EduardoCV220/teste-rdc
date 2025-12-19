<?php

namespace App\Domain\Entities;

use App\Domain\ValueObjects\Name;
use App\Domain\ValueObjects\Price;
use App\Domain\ValueObjects\Status;
use App\Domain\ValueObjects\Json;
use App\Domain\ValueObjects\Decimal;
use App\Domain\Entities\Items;
use App\Domain\ValueObjects\Uuid;

class Order
{
    private Uuid $id;
    private Name $customerName;
    private Status $status;
    private Price $subtotal;
    private Decimal $discount;
    private Decimal $tax;
    private Price $total;
    private ?Json $notes;
    private ?\DateTimeImmutable $deletedAt;
    private \DateTimeImmutable $createdAt;
    private ?\DateTimeImmutable $updatedAt;
    private array $items;

    private function __construct(
        Uuid $id,
        Name $customerName,
        Status $status,
        Decimal $discount,
        Decimal $tax,
        ?Json $notes,
        ?\DateTimeImmutable $deletedAt,
        \DateTimeImmutable $createdAt,
        ?\DateTimeImmutable $updatedAt
    ) {


        $this->id = $id;
        $this->customerName = $customerName;
        $this->status = $status;
        $this->discount = $discount;
        $this->tax = $tax;
        $this->notes = $notes;
        $this->deletedAt = $deletedAt;
        $this->createdAt = $createdAt;
        $this->updatedAt = $updatedAt;
    }

    public static function create(
        Uuid $id,
        Name $customerName,
        Status $status,
        Decimal $discount,
        Decimal $tax,
        ?Json $notes,
        ?\DateTimeImmutable $deletedAt,
        \DateTimeImmutable $createdAt,
        ?\DateTimeImmutable $updatedAt,
        bool $validatePaid = true
    ): Order {

        if ($status->getValue() === 'paid' && $validatePaid) {
            throw new \InvalidArgumentException('Novo pedido não pode estar com status Pago.');
        }

        return new self(
            $id,
            $customerName,
            $status,
            $discount,
            $tax,
            $notes,
            $deletedAt,
            $createdAt,
            $updatedAt
        );
    }
    private function calculateTotal(array $items): Price
    {
        $total = array_reduce(
            $items,
            fn(int $carry, Items $item) =>
            $carry + $item->getTotalPrice()->getValue(),
            0
        );


        return new Price($total);
    }

    public function getId(): ?Uuid
    {
        return $this->id;
    }

    public function getCustomerName(): Name
    {
        return $this->customerName;
    }

    public function getStatus(): Status
    {
        return $this->status;
    }

    public function getSubtotal(): Price
    {
        return $this->subtotal;
    }

    public function getDiscount(): Decimal
    {
        return $this->discount;
    }

    public function getTax(): Decimal
    {
        return $this->tax;
    }

    public function getTotal(): Price
    {
        return $this->total;
    }

    public function getNotes(): ?Json
    {
        return $this->notes;
    }

    public function getDeletedAt(): ?\DateTimeImmutable
    {
        return $this->deletedAt;
    }

    public function getCreatedAt(): \DateTimeImmutable
    {
        return $this->createdAt;
    }

    public function getItems(): array
    {
        return $this->items;
    }

    public function addItem(Items $item): void
    {
        $this->items[] = $item;
    }

    public function recalculateTotals(): void
    {
        if (!isset($this->items)) {
            throw new \DomainException("Não é possível recalcular o total de um pedido sem itens.");
        }
        $this->subtotal = $this->calculateTotal($this->items);
        $total = $this->subtotal->getValue()
            - ($this->discount ? $this->discount->getValue() : 0)
            + ($this->tax ? $this->tax->getValue() : 0);
        $this->total = new Price($total);
    }

    public function setStatus(Status $status): void
    {
        $this->transitionTo($status);
    }


    private function transitionTo(Status $next): void
    {
        if (!$this->status->canTransitionTo($next)) {
            throw new \DomainException(
                "Transição inválida: {$this->status->getValue()} → {$next->getValue()}"
            );
        }
        $this->status = $next;
    }

    public function toArray(): array
    {
        return [
            'id' => $this->id->getValue(),
            'customer_name' => $this->customerName->getValue(),
            'status' => $this->status->getValue(),
            'discount' => $this->discount?->getValue(),
            'tax' => $this->tax?->getValue(),
            'notes' => $this->notes?->getValue(),
            'subtotal' => $this->subtotal->getValue(),
            'total' => $this->total->getValue(),
            'items' => array_map(fn(Items $item) => $item->toArray(), $this->items),
            'created_at' => ($this->createdAt ? $this->createdAt->format('Y-m-d H:i:s') : null),
            'updated_at' => ($this->updatedAt ? $this->updatedAt->format('Y-m-d H:i:s') : null),
            'deleted_at' => ($this->deletedAt ? $this->deletedAt->format('Y-m-d H:i:s') : null),

        ];
    }
}
