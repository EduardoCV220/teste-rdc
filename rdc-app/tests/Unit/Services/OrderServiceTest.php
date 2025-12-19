<?php

namespace Tests\Unit\Domain\Services;

use App\Domain\Services\OrderService;
use App\Domain\Repositories\OrderRepository;
use App\Domain\Entities\Order;
use App\Domain\ValueObjects\Name;
use App\Domain\ValueObjects\Status;
use App\Domain\ValueObjects\Price;
use App\Domain\ValueObjects\Decimal;
use App\Domain\ValueObjects\Json;
use App\Domain\ValueObjects\Uuid;
use PHPUnit\Framework\TestCase;
use Mockery;

class OrderServiceTest extends TestCase
{
    protected function tearDown(): void
    {
        Mockery::close();
    }

    /** @test */
    public function createsOrderAndPersistsIt()
    {
        $repository = Mockery::mock(OrderRepository::class);

        $repository->shouldReceive('save')
            ->once()
            ->with(Mockery::type(Order::class));

        $service = new OrderService($repository);

        $order = $service->createOrder(
            'Eduardo Silva',
            'pending',
            10,
            5,
            ["name" => "Desk", "price" => 100, "quantity" => 2],
            [
                [
                    'product_name' => 'Produto A',
                    'price' => 100,
                    'quantity' => 2,
                ],
                [
                    'product_name' => 'Produto B',
                    'price' => 50,
                    'quantity' => 1,
                ],
            ]
        );

        $this->assertInstanceOf(Order::class, $order);
        $this->assertEquals('pending', $order->getStatus()->getValue());
        $this->assertEquals(250, $order->getSubtotal()->getValue());
        $this->assertEquals(245, $order->getTotal()->getValue());
    }

    /** @test */
    public function updatesOrderStatus()
    {
        $this->expectNotToPerformAssertions();

        $orderId = new Uuid('11111111-1111-1111-1111-111111111111');

        $existingOrder = Order::create(
            $orderId,
            new Name('Cliente'),
            new Status('pending'),
            new Decimal(0),
            new Decimal(0),
            null,
            null,
            new \DateTimeImmutable(),
            null
        );

        $repository = Mockery::mock(OrderRepository::class);
        $repository->shouldReceive('findByUId')
            ->once()
            ->with(Mockery::on(
                fn(Uuid $uuid) =>
                $uuid->getValue() === $orderId->getValue()
            ))
            ->andReturn($existingOrder);

        $repository->shouldReceive('update')
            ->once()
            ->with(Mockery::type(Order::class));

        $service = new OrderService($repository);

        $service->updateOrderStatus($orderId->getValue(), 'paid');
    }

    /** @test */
    public function throwsExceptionWhenOrderNotFound()
    {

        $this->expectException(\DomainException::class);
        $this->expectExceptionMessage('Pedido nnão encontrado.');

        $repository = Mockery::mock(OrderRepository::class);

        $repository->shouldReceive('findByUId')
            ->once()
            ->andReturn(null);

        $service = new OrderService($repository);

        $service->updateOrderStatus(
            '11111111-1111-1111-1111-111111111111',
            'paid'
        );
    }

    /** @test */
    public function deletsAnOrder()
    {
        $this->expectNotToPerformAssertions();

        $order = Mockery::mock(Order::class);
        $orderId = new Uuid('22222222-2222-2222-2222-222222222222');

        $repository = Mockery::mock(OrderRepository::class);

        $repository->shouldReceive('findByUId')
            ->once()
            ->with(Mockery::on(
                fn(Uuid $uuid) =>
                $uuid->getValue() === $orderId->getValue()
            ))
            ->andReturn($order);

        $repository->shouldReceive('delete')
            ->once()
            ->with($order);

        $service = new OrderService($repository);

        $service->deleteOrder($orderId->getValue());
    }

    /** @test */
    public function returnsAllOrders()
    {
        $orders = [
            Mockery::mock(Order::class),
            Mockery::mock(Order::class),
        ];

        $repository = Mockery::mock(OrderRepository::class);

        $repository->shouldReceive('findAll')
            ->once()
            ->andReturn($orders);

        $service = new OrderService($repository);

        $result = $service->getAllOrders(null, null, null, null);

        $this->assertCount(2, $result);
    }

    /** @test */
    /** @test */
    public function returnsOrderById()
    {
        $orderIdValue = '33333333-3333-3333-3333-333333333333';
        $orderId = new Uuid($orderIdValue);

        $order = Mockery::mock(Order::class);
        $order->shouldReceive('toArray')
            ->once()
            ->andReturn(['id' => $orderIdValue]);

        $repository = Mockery::mock(OrderRepository::class);

        $repository->shouldReceive('findByUId')
            ->once()
            ->with(Mockery::on(
                fn(Uuid $uuid) =>
                $uuid->getValue() === $orderIdValue
            ))
            ->andReturn($order);

        $service = new OrderService($repository);

        $result = $service->getOrderById($orderIdValue);

        $this->assertEquals(['id' => $orderIdValue], $result);
    }
}
