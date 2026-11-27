<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Order extends Model
{
    use HasFactory;

    /**
     * The attributes that are mass assignable.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'order_number',
        'user_id',
        'seller_id',
        'customer_name',
        'source',
        'total_amount',
        'payment_method',
        'cash_received',
        'cash_change',
        'status',
        'paid_at',
        'notes',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'total_amount' => 'decimal:2',
            'cash_received' => 'decimal:2',
            'cash_change' => 'decimal:2',
            'paid_at' => 'datetime',
        ];
    }

    /**
     * Order items relationship.
     *
     * @return HasMany<OrderItem, $this>
     */
    public function items(): HasMany
    {
        return $this->hasMany(OrderItem::class);
    }

    /**
     * Customer who placed order (nullable for POS walk-in).
     *
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Seller / Cashier who processed order.
     *
     * @return BelongsTo<User, $this>
     */
    public function seller(): BelongsTo
    {
        return $this->belongsTo(User::class, 'seller_id');
    }

    /**
     * Financial ledger entry linked to this order.
     *
     * @return HasOne<FinancialLedger, $this>
     */
    public function ledger(): HasOne
    {
        return $this->hasOne(FinancialLedger::class);
    }

    /**
     * Build structured receipt payload for thermal printing and UI actions.
     *
     * @return array<string, mixed>
     */
    public function toReceiptPayload(): array
    {
        return [
            'id' => $this->id,
            'order_number' => $this->order_number,
            'customer_name' => $this->customer_name ?: ($this->user?->name ?? 'Pelanggan'),
            'seller_name' => $this->seller?->name ?? ($this->status === 'paid' ? 'Online Self-Checkout' : 'Menunggu Seller'),
            'payment_method' => strtoupper($this->payment_method),
            'total_amount' => (float) $this->total_amount,
            'cash_received' => $this->cash_received !== null ? (float) $this->cash_received : null,
            'cash_change' => $this->cash_change !== null ? (float) $this->cash_change : null,
            'status' => $this->status,
            'created_at' => $this->created_at?->format('d/m/Y H:i') ?? '',
            'items' => $this->items->map(static fn (OrderItem $item): array => [
                'name' => $item->product_name,
                'quantity' => (int) $item->quantity,
                'unit_price' => (float) $item->unit_price,
                'subtotal' => (float) $item->subtotal,
            ])->values()->all(),
        ];
    }
}
