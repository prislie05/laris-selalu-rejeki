<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Requests\UserCheckoutRequest;
use App\Http\Resources\OrderResource;
use App\Models\Order;
use App\Services\OrderService;
use App\Services\ReceiptService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use InvalidArgumentException;

class OrderController extends BaseApiController
{
    /**
     * User checkout (either selected cart items or buy-now direct).
     */
    public function checkout(UserCheckoutRequest $request, OrderService $orderService): JsonResponse
    {
        try {
            $order = $orderService->createUserOrder($request->user(), $request->validated());
        } catch (InvalidArgumentException $e) {
            return $this->errorResponse($e->getMessage(), [
                'stock' => [$e->getMessage()],
            ], 422);
        }

        $order->load(['items', 'user']);

        return $this->successResponse('Pesanan berhasil dibuat dengan status Belum Lunas. Menunggu pelunasan oleh seller.', [
            'order' => new OrderResource($order),
        ], 201);
    }

    /**
     * Mark an unpaid order as paid (settled) by Seller.
     */
    public function markPaid(Request $request, int $id, OrderService $orderService): JsonResponse
    {
        $validated = $request->validate([
            'cash_received' => ['nullable', 'numeric', 'min:0'],
        ]);

        $order = Order::with('user')->findOrFail($id);
        $cashReceived = isset($validated['cash_received']) ? (float) $validated['cash_received'] : null;

        try {
            $settled = $orderService->markAsPaid($order, $request->user(), $cashReceived);
        } catch (InvalidArgumentException $e) {
            return $this->errorResponse($e->getMessage(), [], 422);
        }

        $settled->load(['items', 'seller', 'user']);

        return $this->successResponse('Pesanan berhasil dilunaskan oleh seller.', [
            'order' => new OrderResource($settled),
        ]);
    }

    /**
     * Cancel an unpaid (pending) order owned by the authenticated user.
     */
    public function cancel(Request $request, int $id, OrderService $orderService): JsonResponse
    {
        $order = Order::where('user_id', $request->user()->id)->findOrFail($id);

        try {
            $cancelled = $orderService->cancelByUser($order, $request->user());
        } catch (InvalidArgumentException $e) {
            return $this->errorResponse($e->getMessage(), [], 422);
        }

        $cancelled->load(['items', 'user']);

        return $this->successResponse("Pesanan #{$cancelled->order_number} berhasil dibatalkan.", [
            'order' => new OrderResource($cancelled),
        ]);
    }

    /**
     * List order history.
     */
    public function index(Request $request): JsonResponse
    {
        $user = $request->user();
        $query = Order::with(['items', 'seller', 'user'])->orderBy('id', 'desc');

        if ($user->isUser()) {
            $query->where('user_id', $user->id);
        }

        if ($request->filled('source')) {
            $query->where('source', $request->input('source'));
        }

        if ($request->filled('status') && in_array($request->input('status'), ['pending', 'paid', 'cancelled'], true)) {
            $query->where('status', $request->input('status'));
        }

        $orders = $query->paginate(20);

        return $this->successResponse('Riwayat transaksi.', [
            'orders' => OrderResource::collection($orders),
            'pagination' => [
                'current_page' => $orders->currentPage(),
                'last_page' => $orders->lastPage(),
                'total' => $orders->total(),
            ],
        ]);
    }

    /**
     * Show single order detail.
     */
    public function show(Request $request, int $id): JsonResponse
    {
        $user = $request->user();
        $query = Order::with(['items', 'seller', 'user']);

        if ($user->isUser()) {
            $query->where('user_id', $user->id);
        }

        $order = $query->findOrFail($id);

        return $this->successResponse('Detail pesanan.', [
            'order' => new OrderResource($order),
        ]);
    }

    /**
     * Download or stream PDF receipt, or render print view.
     */
    public function downloadReceipt(Request $request, int $id, ReceiptService $receiptService): mixed
    {
        $user = $request->user();
        $query = Order::query();

        if ($user && $user->isUser()) {
            $query->where('user_id', $user->id);
        }

        $order = $query->findOrFail($id);

        return $receiptService->buildReceiptResponse($order, $request->query('mode'));
    }
}
