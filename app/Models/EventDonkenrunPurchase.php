<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['operator_id', 'donkenrun_id', 'cost'])]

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
     * @return HasMany<EventDonkenrunPurchaseItem, $this>
     */
    public function items(): HasMany
    {
        return $this->hasMany(EventDonkenrunPurchaseItem::class, 'purchase_id');
    }

    protected function casts(): array
    {
        return [
            'cost' => 'decimal:2',
        ];
    }
}
