<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * @property Carbon|null $received_at
 */
#[Fillable(['operator_id', 'user_id', 'donkenrun_id', 'cost', 'received_at'])]

class EventDonkenrunPurchase extends Model
{
    /**
     * @return BelongsTo<EventDonkenrun, $this>
     */
    public function donkenrun(): BelongsTo
    {
        return $this->belongsTo(EventDonkenrun::class, 'donkenrun_id');
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function operator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'operator_id');
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    /**
     * @return HasMany<EventDonkenrunPurchaseItem, $this>
     */
    public function items(): HasMany
    {
        return $this->hasMany(EventDonkenrunPurchaseItem::class, 'purchase_id');
    }

    /**
     * Check whether the order has been received (picked up) by the customer.
     */
    public function isReceived(): bool
    {
        return $this->received_at !== null;
    }

    protected function casts(): array
    {
        return [
            'cost' => 'decimal:2',
            'received_at' => 'datetime',
        ];
    }
}
