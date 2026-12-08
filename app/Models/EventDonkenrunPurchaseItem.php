<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'purchase_id',
    'article_id',
    'amount',
    'cost',
])]
class EventDonkenrunPurchaseItem extends Model
{
    /**
     * @return BelongsTo<EventDonkenrunPurchase, $this>
     */
    public function purchase(): BelongsTo
    {
        return $this->belongsTo(EventDonkenrunPurchase::class, 'purchase_id');
    }

    /**
     * @return BelongsTo<EventDonkenrunArticle, $this>
     */
    public function article(): BelongsTo
    {
        return $this->belongsTo(EventDonkenrunArticle::class, 'article_id');
    }

    protected function casts(): array
    {
        return [
            'amount' => 'integer',
            'cost' => 'decimal:2',
        ];
    }
}
