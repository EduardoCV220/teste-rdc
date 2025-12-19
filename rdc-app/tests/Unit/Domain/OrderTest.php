<?php

namespace Tests\Unit;

use PHPUnit\Framework\TestCase;
use App\Domain\Entities\Order;
use App\Domain\ValueObjects\Uuid;
use Ramsey\Uuid\Uuid as RamseyUuid;
use App\Domain\Entities\Items;
use App\Domain\ValueObjects\Json;

class OrderTest extends TestCase
{
    /**
     * A basic unit test example.
     */
    public function testCanCreateOrder(): void
    {
        $order = Order::create(
            new Uuid(RamseyUuid::uuid4()->toString()),
            new \App\Domain\ValueObjects\Name("John Doe"),
            new \App\Domain\ValueObjects\Status("pending"),
            new \App\Domain\ValueObjects\Decimal(0),
            new \App\Domain\ValueObjects\Decimal(0),
            new Json(json_decode('{"name":"Desk","price":100,"quantity":2}', true)),
            null,
            new \DateTimeImmutable(),
            null
        );

        $items = [
            Items::create(
                null,
                $order->getId(),
                new \App\Domain\ValueObjects\Name("Table"),
                new \App\Domain\ValueObjects\Price(200),
                new \App\Domain\ValueObjects\Quantity(1),
                new \DateTimeImmutable(),
                null,
                null
            )
        ];

        $order->addItem($items[0]);
        $order->recalculateTotals();

        $this->assertInstanceOf(Order::class, $order);
    }


    public function testCanootCreateOrderWithoutItens(): void
    {

        $this->expectException(\DomainException::class);
        $this->expectExceptionMessage('Não é possível recalcular o total de um pedido sem itens.');

        $order = Order::create(
            new Uuid(RamseyUuid::uuid4()->toString()),
            new \App\Domain\ValueObjects\Name("John Doe"),
            new \App\Domain\ValueObjects\Status("pending"),
            new \App\Domain\ValueObjects\Decimal(0),
            new \App\Domain\ValueObjects\Decimal(0),
            new Json(json_decode('{"name":"Desk","price":100,"quantity":2}', true)),
            null,
            new \DateTimeImmutable(),
            null
        );

        $order->recalculateTotals();
    }
    public function testCannotCreateOrderWithPaidStatus(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('Novo pedido não pode estar com status Pago.');

        $order = Order::create(
            new Uuid(RamseyUuid::uuid4()->toString()),
            new \App\Domain\ValueObjects\Name("Jane Doe"),
            new \App\Domain\ValueObjects\Status("paid"),
            new \App\Domain\ValueObjects\Decimal(0),
            new \App\Domain\ValueObjects\Decimal(0),

            new Json(json_decode('{"name":"Desk","price":100,"quantity":2}', true)),
            null,
            new \DateTimeImmutable(),
            null
        );

        $items = [
            Items::create(
                null,
                $order->getId(),
                new \App\Domain\ValueObjects\Name("Table"),
                new \App\Domain\ValueObjects\Price(200),
                new \App\Domain\ValueObjects\Quantity(1),
                new \DateTimeImmutable(),
                null,
                null
            )
        ];

        $order->addItem($items[0]);
        $order->recalculateTotals();
    }

    public function testCalculateTotal(): void
    {
        $order = Order::create(
            new Uuid(RamseyUuid::uuid4()->toString()),
            new \App\Domain\ValueObjects\Name("Alice"),
            new \App\Domain\ValueObjects\Status("pending"),
            new \App\Domain\ValueObjects\Decimal(10),
            new \App\Domain\ValueObjects\Decimal(5),

            new Json(json_decode('{"name":"Desk","price":100,"quantity":2}', true)),
            null,
            new \DateTimeImmutable(),
            null
        );

        $items = [
            Items::create(
                null,
                $order->getId(),
                new \App\Domain\ValueObjects\Name("Table"),
                new \App\Domain\ValueObjects\Price(200),
                new \App\Domain\ValueObjects\Quantity(1),
                new \DateTimeImmutable(),
                null,
                null
            )
        ];

        $order->addItem($items[0]);
        $order->recalculateTotals();
        // Simula a adição de itens ao pedido
        $reflection = new \ReflectionClass($order);
        $itemsProperty = $reflection->getProperty('items');
        $itemsProperty->setAccessible(true);
        $itemsProperty->setValue($order, $items);

        $subtotal = $order->getSubtotal();

        $this->assertEquals(200, $subtotal->getValue());

        $total = $order->getTotal();

        $this->assertEquals(195, $total->getValue()); // 200 - 10 + 5
    }

    public function testCannotTransferPaidToOtherStatus(): void
    {
        $statusPaid = new \App\Domain\ValueObjects\Status("paid");
        $statusPending = new \App\Domain\ValueObjects\Status("pending");

        $this->assertFalse($statusPaid->canTransitionTo($statusPending));
    }
}
