<?php

namespace App\Services;

use App\Models\FinancialLedger;
use App\Models\Order;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

class OrderService
{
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
}
