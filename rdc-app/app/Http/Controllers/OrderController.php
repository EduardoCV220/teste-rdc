<?php

/**
 * @OA\Info(
 *  title="Orders API", * version="1.0.0" *
 * ) *
 *
 * @OA\Server(
 * url="http://localhost:8000/api" *
 *
 */

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Domain\Services\OrderService;

class OrderController extends Controller
{
    private OrderService $orderService;

    public function __construct(OrderService $orderService)
    {
        $this->orderService = $orderService;
    }

    /**
     * @OA\Post(
     *   path="/orders",
     *   summary="Criar pedido",
     *   @OA\RequestBody(
     *     required=true,
     *     @OA\JsonContent(
     *       required={"customer_name","status","items"},
     *       @OA\Property(property="customer_name", type="string"),
     *       @OA\Property(property="status", type="string"),
     *       @OA\Property(property="discount", type="number", nullable=true),
     *       @OA\Property(property="tax", type="number", nullable=true),
     *       @OA\Property(property="notes", type="string", nullable=true),
     *       @OA\Property(
     *         property="items",
     *         type="array",
     *         @OA\Items(type="object")
     *       )
     *     )
     *   ),
     *   @OA\Response(response=201, description="Order created successfully")
     * )
     */

    public function saveOrder(Request $request)
    {
        $order = $this->orderService->createOrder(
            customerName: $request['customer_name'],
            status: $request['status'] ?? 'pending',
            discount: $request['discount'] ?? null,
            tax: $request['tax'] ?? null,
            notes: $request['notes'] ?? null,
            items: $request['items']
        );

        return response()->json(['message' => 'Order created successfully', 'order' => $order], 201);
    }

    /**
     * @OA\Get(
     *   path="/orders",
     *   summary="Listar pedidos",
     *   @OA\Parameter(name="status", in="query", @OA\Schema(type="string")),
     *   @OA\Parameter(name="customer_name", in="query", @OA\Schema(type="string")),
     *   @OA\Parameter(name="cursor", in="query", @OA\Schema(type="string")),
     *   @OA\Parameter(name="per_page", in="query", @OA\Schema(type="integer")),
     *   @OA\Response(response=200, description="OK")
     * )
     */

    public function listAllOrders(Request $request)
    {
        $status = $request->query('status');
        $customerName = $request->query('customer_name');
        $lastCreatedAt = $request->query('last_created_at');
        $perPage = $request->query('per_page');
        $lastCreatedAtObj = $lastCreatedAt ? new \DateTimeImmutable($lastCreatedAt) : null;


        $orders = $this->orderService->getAllOrders($status, $customerName, $lastCreatedAtObj, $perPage);

        return response()->json($orders, 200);
    }



    /**
     *   @OA\Put(
     *   path="/order/{id}/status",
     *     summary="Atualizar status",
     *     @OA\Parameter(
     *       name="id",
     *       in="path",
     *       required=true,
     *       @OA\Schema(type="string")
     *     ),
     *     @OA\RequestBody(
     *       required=true,
     *       @OA\JsonContent(
     *         required={"status"},
     *         @OA\Property(property="status", type="string")
     *       )
     *     ),
     *     @OA\Response(
     *       response=200,
     *       description="Order status updated successfully"
     *    )
     * )
     */

    public function updateOrderStatus(Request $request, $id)
    {
        $newStatus = $request->input('status');
        $updated = $this->orderService->updateOrderStatus($id, $newStatus);

        return response()->json(['message' => 'Order status updated successfully'], 200);
    }

    /**
     * @OA\Get(
     *   path="/order/{id}",
     *   summary="Buscar pedido",
     *   @OA\Parameter(
     *     name="id",
     *     in="path",
     *     required=true,
     *     @OA\Schema(type="string")
     *   ),
     *   @OA\Response(response=200, description="OK"),
     *   @OA\Response(response=404, description="Order not found")
     * )
     */

    public function getOrderById($id)
    {
        $order = $this->orderService->getOrderById($id);
        if ($order) {
            return response()->json($order, 200);
        }
        return response()->json(['message' => 'Order not found'], 404);
    }

    /**
     * @OA\Delete(
     *   path="/order/{id}",
     *   summary="Remover pedido",
     *   @OA\Parameter(
     *     name="id",
     *     in="path",
     *     required=true,
     *     @OA\Schema(type="string")
     *   ),
     *   @OA\Response(response=200, description="Order deleted successfully")
     * )
     */


    public function deleteOrder($id)
    {
        $this->orderService->deleteOrder($id);

        return response()->json(['message' => 'Order deleted successfully'], 200);
    }
}
