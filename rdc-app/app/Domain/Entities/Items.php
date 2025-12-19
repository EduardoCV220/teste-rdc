<?php

namespace App\Domain\Entities;

use App\Domain\ValueObjects\Uuid;
use App\Domain\ValueObjects\Name;
use App\Domain\ValueObjects\Price;
use App\Domain\ValueObjects\Quantity;

class Items
{
    private ?int $id;
    private Uuid $orderId;
    private Name $productName;
    private Price $unitPrice;
    private Quantity $productQuantity;
    private Price $totalPrice;
    private \DateTimeImmutable $createdAt;
    private ?\DateTimeImmutable $updatedAt;
    private ?\DateTimeImmutable $deletedAt;

    private function __construct(
        ?int $id,
        Uuid $orderId,
        Name $productName,
        Price $unitPrice,
        Quantity $productQuantity,
        \DateTimeImmutable $createdAt,
        ?\DateTimeImmutable $updatedAt,
        ?\DateTimeImmutable $deletedAt
    ) {
        $this->id = $id;
        $this->orderId = $orderId;
        $this->productName = $productName;
        $this->unitPrice = $unitPrice;
        $this->productQuantity = $productQuantity;
        $this->createdAt = $createdAt;
        $this->updatedAt = $updatedAt;
        $this->deletedAt = $deletedAt;
        $this->totalPrice = new Price($unitPrice->getValue() * $productQuantity->getValue());
    }

    public static function create(
        ?int $id,
        Uuid $orderId,
        Name $productName,
        Price $unitPrice,
        Quantity $productQuantity,
        \DateTimeImmutable $createdAt,
        ?\DateTimeImmutable $updatedAt,
        ?\DateTimeImmutable $deletedAt
    ): Items {
        return new self(
            $id,
            $orderId,
            $productName,
            $unitPrice,
            $productQuantity,
            $createdAt,
            $updatedAt,
            $deletedAt
        );
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getOrderId(): Uuid
    {
        return $this->orderId;
    }

    public function getProductName(): Name
    {
        return $this->productName;
    }

    public function getUnitPrice(): Price
    {
        return $this->unitPrice;
    }
    public function getProductQuantity(): Quantity
    {
        return $this->productQuantity;
    }

    public function getTotalPrice(): Price
    {
        return $this->totalPrice;
    }

    public function getCreatedAt(): \DateTimeImmutable
    {
        return $this->createdAt;
    }

    public function getUpdateddAt(): \DateTimeImmutable
    {
        return $this->updatedAt;
    }

    public function getDeletedAt(): \DateTimeImmutable
    {
        return $this->deletedAt;
    }

    public function toArray(): array
    {
        return [
            'id' => $this->id,
            'order_id' => $this->orderId->getValue(),
            'product_name' => $this->productName->getValue(),
            'unit_price' => $this->unitPrice->getValue(),
            'quantity' => $this->productQuantity->getValue(),
            'total_price' => $this->totalPrice->getValue(),
            'created_at' => $this->createdAt->format('Y-m-d H:i:s'),
            'updated_at' => $this->updatedAt ? $this->updatedAt->format('Y-m-d H:i:s') : null,
            'deleted_at' => $this->deletedAt ? $this->deletedAt->format('Y-m-d H:i:s') : null,
        ];
    }
}
