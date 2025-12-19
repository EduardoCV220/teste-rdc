<?php

namespace App\Infrastructure\Repositories;

use App\Domain\Entities\Items;
use App\Domain\Entities\Order;
use App\Domain\ValueObjects\Uuid;
use App\Domain\ValueObjects\Name;
use App\Domain\ValueObjects\Price;
use App\Domain\ValueObjects\Decimal;
use App\Domain\ValueObjects\Status;
use App\Domain\ValueObjects\Quantity;
use App\Domain\ValueObjects\Json;
use App\Domain\Repositories\OrderRepository;
use App\Models\Order as EloquentOrder;
use App\Models\Items as EloquentItems;
use Illuminate\Support\Facades\DB;

class EloquentOrderRepository implements OrderRepository
{
    public function save(Order $order): void
    {
        DB::transaction(function () use ($order) {


            $eloquentOrder = new EloquentOrder();
            $eloquentOrder->id = $order->getId()->getValue();
            $eloquentOrder->customer_name = $order->getCustomerName()->getValue();
            $eloquentOrder->status = $order->getStatus()->getValue();
            $eloquentOrder->discount = $order->getDiscount()->getValue();
            $eloquentOrder->tax = $order->getTax()->getValue();
            $eloquentOrder->notes = ($order->getNotes() ? json_encode($order->getNotes()->getValue()) : null);
            $eloquentOrder->save();

            foreach ($order->getItems() as $item) {
                $eloquentItem = new EloquentItems();
                $eloquentItem->order_id = $order->getId()->getValue();
                $eloquentItem->product_name = $item->getProductName()->getValue();
                $eloquentItem->quantity = $item->getProductQuantity()->getValue();
                $eloquentItem->unit_price = $item->getUnitPrice()->getValue();
                $eloquentItem->save();
            }
        });
    }

    public function findByUId(Uuid $uid): ?Order
    {
        $eloquentOrder = EloquentOrder::where('id', $uid->getValue())->first();

        if (!$eloquentOrder) {
            return null;
        }

        $order =  Order::create(
            new Uuid($eloquentOrder->id),
            new Name($eloquentOrder->customer_name),
            new Status($eloquentOrder->status),
            new Decimal($eloquentOrder->discount),
            new Decimal($eloquentOrder->tax),
            ($eloquentOrder->notes ? new Json(json_decode(json_decode($eloquentOrder->notes, true), true)) : null),
            ($eloquentOrder->deleted_at ? new \DateTimeImmutable($eloquentOrder->deleted_at) : null),
            ($eloquentOrder->created_at ? new \DateTimeImmutable($eloquentOrder->created_at) : null),
            ($eloquentOrder->updated_at ? new \DateTimeImmutable($eloquentOrder->updated_at) : null),
            false
        );

        $eloquentItems = EloquentItems::where('order_id', $eloquentOrder->id)->get();


        foreach ($eloquentItems as $eloquentItem) {
            $item = Items::create(
                $eloquentItem->id,
                new Uuid($eloquentOrder->id),
                new Name($eloquentItem->product_name),
                new Price($eloquentItem->unit_price),
                new Quantity($eloquentItem->quantity),
                ($eloquentItem->created_at ? new \DateTimeImmutable($eloquentItem->created_at) : null),
                ($eloquentItem->updated_at ? new \DateTimeImmutable($eloquentItem->updated_at) : null),
                ($eloquentItem->deleted_at ? new \DateTimeImmutable($eloquentItem->deleted_at) : null),
            );

            $order->addItem($item);
        }

        $order->recalculateTotals();
        return $order;
    }

    public function findAll(
        ?Status $status = null,
        ?Name $customerName = null,
        ?\DateTimeImmutable $lastCreatedAt = null,
        ?int $pageSize = null
    ): array {

        $totalOrders = EloquentOrder::query()
            ->when($status, fn($query) => $query->where('status', $status->getValue()))
            ->when(
                $customerName,
                fn($query) => $query->where('customer_name', 'like', "%{$customerName->getValue()}%")
            )
            ->when(
                $lastCreatedAt,
                fn($query) => $query->where('created_at', '>', $lastCreatedAt->format('Y-m-d H:i:s'))
            )
            ->count();

        $eloquentOrders = EloquentOrder::query()
            ->when($status, fn($query) => $query->where('status', $status->getValue()))
            ->when($customerName, fn($query) => $query->where('customer_name', 'like', "%{$customerName->getValue()}%"))
            ->orderBy('created_at', 'asc')
            ->cursorPaginate($pageSize);

        $nextCursor = $eloquentOrders->nextCursor()?->encode();
        $previousCursor = $eloquentOrders->previousCursor()?->encode();


        $orders = [];
        $items = [];

        foreach ($eloquentOrders as $eloquentOrder) {
            $order =  Order::create(
                new Uuid($eloquentOrder->id),
                new Name($eloquentOrder->customer_name),
                new Status($eloquentOrder->status),
                new Decimal($eloquentOrder->discount),
                new Decimal($eloquentOrder->tax),
                ($eloquentOrder->note ? new Json(json_decode(json_decode($eloquentOrder->notes, true), true)) : null),
                ($eloquentOrder->deleted_at ? new \DateTimeImmutable($eloquentOrder->deleted_at) : null),
                ($eloquentOrder->created_at ? new \DateTimeImmutable($eloquentOrder->created_at) : null),
                ($eloquentOrder->updated_at ? new \DateTimeImmutable($eloquentOrder->updated_at) : null),
                false
            );

            $eloquentItems = EloquentItems::where('order_id', $eloquentOrder->id)->get();

            foreach ($eloquentItems as $eloquentItem) {
                $item = Items::create(
                    $eloquentItem->id,
                    new Uuid($eloquentOrder->id),
                    new Name($eloquentItem->product_name),
                    new Price($eloquentItem->unit_price),
                    new Quantity($eloquentItem->quantity),
                    ($eloquentItem->created_at ?   new \DateTimeImmutable($eloquentItem->created_at) : null),
                    ($eloquentItem->updated_at ?  new \DateTimeImmutable($eloquentItem->updated_at) : null),
                    ($eloquentItem->deleted_at ?   new \DateTimeImmutable($eloquentItem->deleted_at) : null)
                );
                $items[] = $item;
                $order->addItem($item);
            }

            $order->recalculateTotals();

            $orders[] = $order->toArray();
        }

        return [
            'orders' => $orders,
            'next_cursor' => $nextCursor,
            'previous_cursor' => $previousCursor,
            'total_orders' => $totalOrders
        ];
    }

    public function delete(Order $order): void
    {
        $eloquentOrder = EloquentOrder::where('id', $order->getId()->getValue())->first();
        if ($eloquentOrder) {
            $eloquentOrder->delete();
        }
    }

    public function update(Order $order): void
    {

        $eloquentOrder = EloquentOrder::where('id', $order->getId()->getValue())->first();

        if ($eloquentOrder) {
            $eloquentOrder->customer_name = $order->getCustomerName()->getValue();
            $eloquentOrder->status = $order->getStatus()->getValue();
            $eloquentOrder->discount = $order->getDiscount()->getValue();
            $eloquentOrder->tax = $order->getTax()->getValue();
            $eloquentOrder->notes = ($order->getNotes() ? json_encode($order->getNotes()->getValue()) : null);
            $eloquentOrder->save();
        }
    }
}
