<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Requests\PosCheckoutRequest;
use App\Http\Resources\OrderResource;
use App\Services\OrderService;
use Illuminate\Http\JsonResponse;
use InvalidArgumentException;

class PosController extends BaseApiController
{
    /**
     * Process POS cashier transaction.
     */
    public function checkout(PosCheckoutRequest $request, OrderService $orderService): JsonResponse
    {
        try {
            $order = $orderService->createPosOrder($request->user(), $request->validated());
        } catch (InvalidArgumentException $e) {
            return $this->errorResponse($e->getMessage(), [
                'checkout' => [$e->getMessage()],
            ], 422);
        }

        $order->load(['items', 'seller']);

        return $this->successResponse('Transaksi POS berhasil! Struk telah diterbitkan.', [
            'order' => new OrderResource($order),
            'receipt_url' => route('orders.receipt', $order->id),
        ], 201);
    }
}
