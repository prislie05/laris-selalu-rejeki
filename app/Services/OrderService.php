<?php

namespace App\Services;

use App\Models\Cart;
use App\Models\FinancialLedger;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use InvalidArgumentException;

class OrderService
{
    /**
     * Create a customer checkout order atomically with pessimistic product row locks.
     *
     * @param array<string, mixed> $validated
     * @throws InvalidArgumentException
     */
    public function createUserOrder(User $user, array $validated): Order
    {
        $paymentMethod = (string) $validated['payment_method'];
        $notes = isset($validated['notes']) ? (string) $validated['notes'] : null;

        return DB::transaction(function () use ($user, $validated, $paymentMethod, $notes): Order {
            $itemsToProcess = [];
            $cartIdsToDelete = [];

            if (!empty($validated['product_id'])) {
                $qty = max(1, (int) ($validated['quantity'] ?? 1));
                $product = Product::where('id', (int) $validated['product_id'])
                    ->lockForUpdate()
                    ->firstOrFail();

                if (!$product->is_active || $product->stock < $qty || $product->stock <= 0) {
                    throw new InvalidArgumentException("Stok {$product->name} tidak mencukupi (tersisa {$product->stock}).");
                }

                $itemsToProcess[] = [
                    'product' => $product,
                    'quantity' => $qty,
                ];
            } else {
                $selectedCarts = Cart::where('user_id', $user->id)
                    ->where('is_selected', true)
                    ->orderBy('product_id', 'asc')
                    ->lockForUpdate()
                    ->get();

                if ($selectedCarts->isEmpty()) {
                    throw new InvalidArgumentException('Tidak ada barang yang dipilih di keranjang untuk dibeli.');
                }

                foreach ($selectedCarts as $cart) {
                    $product = Product::where('id', $cart->product_id)
                        ->lockForUpdate()
                        ->first();

                    if (!$product || !$product->is_active || $product->stock < $cart->quantity || $product->stock <= 0) {
                        $productName = $product ? $product->name : 'Produk';
                        throw new InvalidArgumentException("Stok barang {$productName} tidak mencukupi atau habis.");
                    }

                    $itemsToProcess[] = [
                        'product' => $product,
                        'quantity' => (int) $cart->quantity,
                    ];
                    $cartIdsToDelete[] = $cart->id;
                }
            }

            $totalAmount = 0.0;
            foreach ($itemsToProcess as $item) {
                $totalAmount += ((float) $item['product']->price * (float) $item['quantity']);
            }

            $orderNumber = 'ORD-' . date('Ymd') . '-' . strtoupper(Str::random(6));

            $order = Order::create([
                'order_number' => $orderNumber,
                'user_id' => $user->id,
                'seller_id' => null,
                'customer_name' => $user->name,
                'source' => 'user_checkout',
                'total_amount' => $totalAmount,
                'payment_method' => $paymentMethod,
                'cash_received' => null,
                'cash_change' => null,
                'status' => 'pending',
                'paid_at' => null,
                'notes' => $notes,
            ]);

            foreach ($itemsToProcess as $item) {
                /** @var Product $product */
                $product = $item['product'];
                $qty = (int) $item['quantity'];
                $subtotal = (float) $product->price * (float) $qty;

                OrderItem::create([
                    'order_id' => $order->id,
                    'product_id' => $product->id,
                    'product_name' => $product->name,
                    'unit_price' => $product->price,
                    'quantity' => $qty,
                    'subtotal' => $subtotal,
                ]);

                $product->decrement('stock', $qty);
            }

            if (!empty($cartIdsToDelete)) {
                Cart::whereIn('id', $cartIdsToDelete)->delete();
            }

            AuditLogger::log(
                action: 'CHECKOUT_USER',
                model: $order,
                newValues: [
                    'order_number' => $order->order_number,
                    'total_amount' => $totalAmount,
                    'payment_method' => $paymentMethod,
                    'status' => 'pending',
                ],
                customUserId: $user->id,
                customRole: $user->role
            );

            return $order;
        });
    }

    /**
     * Create a POS cashier transaction atomically with pessimistic product row locks.
     *
     * @param array<string, mixed> $validated
     * @throws InvalidArgumentException
     */
    public function createPosOrder(User $seller, array $validated): Order
    {
        $paymentMethod = (string) $validated['payment_method'];
        $customerName = !empty($validated['customer_name']) ? (string) $validated['customer_name'] : 'Pelanggan Walk-In';
        $itemsInput = $validated['items'];
        $notes = !empty($validated['notes']) ? (string) $validated['notes'] : 'Transaksi Kasir POS';

        return DB::transaction(function () use ($seller, $validated, $paymentMethod, $customerName, $itemsInput, $notes): Order {
            $requestedQtyByProduct = [];
            foreach ($itemsInput as $input) {
                $pid = (int) $input['product_id'];
                $qty = (int) $input['quantity'];
                $requestedQtyByProduct[$pid] = ($requestedQtyByProduct[$pid] ?? 0) + $qty;
            }

            $productIds = array_keys($requestedQtyByProduct);
            sort($productIds);

            $lockedProducts = [];
            foreach ($productIds as $pid) {
                $product = Product::where('id', $pid)->lockForUpdate()->firstOrFail();
                $totalRequested = $requestedQtyByProduct[$pid];

                if (!$product->is_active || $product->stock < $totalRequested) {
                    throw new InvalidArgumentException(
                        "Stok tidak mencukupi untuk {$product->name} (tersisa {$product->stock}, permintaan: {$totalRequested})."
                    );
                }

                $lockedProducts[$pid] = $product;
            }

            $totalAmount = 0.0;
            $itemsToProcess = [];

            foreach ($itemsInput as $input) {
                $pid = (int) $input['product_id'];
                $qty = (int) $input['quantity'];
                $product = $lockedProducts[$pid];
                $unitPrice = (float) $product->price;
                $subtotal = $unitPrice * (float) $qty;
                $totalAmount += $subtotal;

                $itemsToProcess[] = [
                    'product' => $product,
                    'quantity' => $qty,
                    'unit_price' => $unitPrice,
                    'subtotal' => $subtotal,
                ];
            }

            $cashReceived = null;
            $cashChange = null;

            if ($paymentMethod === 'cash') {
                $cashReceived = (float) ($validated['cash_received'] ?? 0);
                if ($cashReceived < $totalAmount) {
                    throw new InvalidArgumentException(
                        'Uang yang diterima (Rp ' . number_format($cashReceived, 0, ',', '.') .
                        ') kurang dari total belanja (Rp ' . number_format($totalAmount, 0, ',', '.') . ').'
                    );
                }
                $cashChange = $cashReceived - $totalAmount;
            }

            $orderNumber = 'POS-' . date('Ymd') . '-' . strtoupper(Str::random(6));

            $order = Order::create([
                'order_number' => $orderNumber,
                'user_id' => null,
                'seller_id' => $seller->id,
                'customer_name' => $customerName,
                'source' => 'pos_cashier',
                'total_amount' => $totalAmount,
                'payment_method' => $paymentMethod,
                'cash_received' => $cashReceived,
                'cash_change' => $cashChange,
                'status' => 'paid',
                'paid_at' => Carbon::now(),
                'notes' => $notes,
            ]);

            foreach ($itemsToProcess as $item) {
                OrderItem::create([
                    'order_id' => $order->id,
                    'product_id' => $item['product']->id,
                    'product_name' => $item['product']->name,
                    'unit_price' => $item['unit_price'],
                    'quantity' => $item['quantity'],
                    'subtotal' => $item['subtotal'],
                ]);
            }

            foreach ($lockedProducts as $pid => $product) {
                $product->decrement('stock', $requestedQtyByProduct[$pid]);
            }

            FinancialLedger::create([
                'user_id' => $seller->id,
                'order_id' => $order->id,
                'type' => 'income',
                'category' => 'Penjualan Kasir POS',
                'amount' => $totalAmount,
                'description' => "Kasir POS {$order->order_number} ({$customerName})",
                'transaction_date' => Carbon::today()->toDateString(),
            ]);

            AuditLogger::log(
                action: 'POS_SALE',
                model: $order,
                newValues: [
                    'order_number' => $order->order_number,
                    'total_amount' => $totalAmount,
                    'payment_method' => $paymentMethod,
                    'cash_received' => $cashReceived,
                    'cash_change' => $cashChange,
                ],
                customUserId: $seller->id,
                customRole: $seller->role
            );

            return $order;
        });
    }

    /**
     * Mark an unpaid order as paid (settled) by a seller and record store income.
     */
    public function markAsPaid(Order $order, User $seller, ?float $cashReceived = null): Order
    {
        return DB::transaction(function () use ($order, $seller, $cashReceived): Order {
            $lockedOrder = Order::where('id', $order->id)->lockForUpdate()->firstOrFail();

            if ($lockedOrder->status === 'paid') {
                throw new InvalidArgumentException("Pesanan #{$lockedOrder->order_number} sudah berstatus Lunas sebelumnya.");
            }

            if ($lockedOrder->status === 'cancelled') {
                throw new InvalidArgumentException("Pesanan #{$lockedOrder->order_number} telah dibatalkan.");
            }

            $oldStatus = $lockedOrder->status;

            if ($lockedOrder->payment_method === 'cash') {
                $received = $cashReceived ?? (float) $lockedOrder->total_amount;

                if ($received < (float) $lockedOrder->total_amount) {
                    throw new InvalidArgumentException(
                        'Uang yang diterima (Rp ' . number_format($received, 0, ',', '.') .
                        ') kurang dari total tagihan (Rp ' . number_format((float) $lockedOrder->total_amount, 0, ',', '.') . ').'
                    );
                }

                $lockedOrder->cash_received = $received;
                $lockedOrder->cash_change = $received - (float) $lockedOrder->total_amount;
            }

            $lockedOrder->status = 'paid';
            $lockedOrder->paid_at = Carbon::now();
            $lockedOrder->seller_id = $seller->id;
            $lockedOrder->save();

            if (!FinancialLedger::where('order_id', $lockedOrder->id)->exists()) {
                $customerLabel = $lockedOrder->customer_name ?: ($lockedOrder->user?->name ?? 'Pelanggan');
                $category = $lockedOrder->source === 'pos_cashier' ? 'Penjualan Kasir POS' : 'Penjualan Etalase';

                FinancialLedger::create([
                    'user_id' => $seller->id,
                    'order_id' => $lockedOrder->id,
                    'type' => 'income',
                    'category' => $category,
                    'amount' => $lockedOrder->total_amount,
                    'description' => "Pelunasan pesanan {$lockedOrder->order_number} ({$customerLabel})",
                    'transaction_date' => Carbon::today()->toDateString(),
                ]);
            }

            AuditLogger::log(
                action: 'ORDER_PAID_SELLER',
                model: $lockedOrder,
                oldValues: ['status' => $oldStatus],
                newValues: [
                    'status' => 'paid',
                    'seller_id' => $seller->id,
                    'order_number' => $lockedOrder->order_number,
                    'total_amount' => (float) $lockedOrder->total_amount,
                    'cash_received' => $lockedOrder->cash_received !== null ? (float) $lockedOrder->cash_received : null,
                    'cash_change' => $lockedOrder->cash_change !== null ? (float) $lockedOrder->cash_change : null,
                ]
            );

            return $lockedOrder;
        });
    }

    /**
     * Cancel an unpaid (pending) order by its owner and restore product stock.
     */
    public function cancelByUser(Order $order, User $user): Order
    {
        return DB::transaction(function () use ($order, $user): Order {
            $lockedOrder = Order::with('items')
                ->where('id', $order->id)
                ->lockForUpdate()
                ->firstOrFail();

            if ((int) $lockedOrder->user_id !== (int) $user->id) {
                throw new InvalidArgumentException('Anda tidak memiliki izin untuk membatalkan pesanan ini.');
            }

            if ($lockedOrder->status === 'paid') {
                throw new InvalidArgumentException("Pesanan #{$lockedOrder->order_number} sudah berstatus Lunas dan tidak dapat dibatalkan.");
            }

            if ($lockedOrder->status === 'cancelled') {
                throw new InvalidArgumentException("Pesanan #{$lockedOrder->order_number} sudah dibatalkan sebelumnya.");
            }

            if ($lockedOrder->status !== 'pending') {
                throw new InvalidArgumentException("Pesanan #{$lockedOrder->order_number} tidak dapat dibatalkan.");
            }

            $oldStatus = $lockedOrder->status;

            foreach ($lockedOrder->items as $item) {
                if ($item->product_id !== null) {
                    $product = Product::where('id', $item->product_id)->lockForUpdate()->first();
                    if ($product) {
                        $product->increment('stock', (int) $item->quantity);
                    }
                }
            }

            $lockedOrder->status = 'cancelled';
            $lockedOrder->save();

            AuditLogger::log(
                action: 'ORDER_CANCELLED_USER',
                model: $lockedOrder,
                oldValues: ['status' => $oldStatus],
                newValues: [
                    'status' => 'cancelled',
                    'order_number' => $lockedOrder->order_number,
                    'user_id' => $user->id,
                ],
                customUserId: $user->id,
                customRole: $user->role
            );

            return $lockedOrder;
        });
    }
}
