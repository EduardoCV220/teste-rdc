<?php

namespace App\Domain\Services;

use App\Domain\Entities\Order;
use App\Domain\Entities\Items;
use App\Domain\Repositories\OrderRepository;
use App\Domain\ValueObjects\Decimal;
use App\Domain\ValueObjects\Status;
use App\Domain\ValueObjects\Uuid;
use App\Domain\ValueObjects\Name;
use App\Domain\ValueObjects\Price;
use App\Domain\ValueObjects\Json;
use App\Domain\ValueObjects\Quantity;
use Ramsey\Uuid\Uuid as RamseyUuid;

class OrderService
{
    private OrderRepository $orderRepository;

    public function __construct(OrderRepository $orderRepository)
    {
        $this->orderRepository = $orderRepository;
    }

    public function createOrder(
        string $customerName,
        string $status,
        ?float $discount,
        ?float $tax,
        ?array $notes,
        array $items
    ): Order {

        $orderId = RamseyUuid::uuid4()->toString();

        $order = Order::create(
            new Uuid($orderId),
            new Name($customerName),
            new Status($status),
            ($discount ? new Decimal($discount) : new Decimal(0)),
            ($tax ? new Decimal($tax) : new Decimal(0)),
            ($notes ? new Json($notes) : null),
            null,
            new \DateTimeImmutable(),
            null
        );

        foreach ($items as $item) {
            $itemE = Items::create(
                null,
                new Uuid($orderId),
                new Name($item['product_name']),
                new Price($item['price']),
                new Quantity($item['quantity']),
                new \DateTimeImmutable(),
                null,
                null
            );

            $order->addItem($itemE);
        }


        $order->recalculateTotals();


        $this->orderRepository->save($order);

        return $order;
    }

    public function updateOrderStatus(string $orderId, string $newStatus): void
    {
        $order = $this->orderRepository->findByUId(new Uuid($orderId));

        if (!$order) {
            throw new \DomainException("Pedido nnão encontrado.");
        }

        if (!$order->getStatus()->canTransitionTo(new Status($newStatus))) {
            throw new \DomainException(
                "Transição invalida de " . $order->getStatus()->getValue() . " para " . $newStatus . "."
            );
        }

        $updateOrder = Order::create(
            $order->getId(),
            $order->getCustomerName(),
            $order->getStatus(),
            $order->getDiscount(),
            $order->getTax(),
            $order->getNotes(),
            $order->getDeletedAt(),
            $order->getCreatedAt(),
            new \DateTimeImmutable(),
            false
        );

        $updateOrder->setStatus(new Status($newStatus));

        $this->orderRepository->update($updateOrder);
    }

    public function deleteOrder(string $orderId): void
    {
        $order = $this->orderRepository->findByUId(new Uuid($orderId));

        if (!$order) {
            throw new \DomainException("Pedido não encontrado.");
        }

        $this->orderRepository->delete($order);
    }

    public function getAllOrders(
        ?string $status = null,
        ?string $customerName = null,
        ?\DateTimeImmutable $lastCreatedAt = null,
        ?int $pageSize = null
    ): array {
        return $this->orderRepository->findAll(
            ($status ? new Status($status) : null),
            ($customerName ? new Name($customerName) : null),
            $lastCreatedAt,
            $pageSize
        );
    }

    public function getOrderById(string $orderId): ?array
    {
        $order = $this->orderRepository->findByUId(new Uuid($orderId));

        return $order->toArray();
    }
}
