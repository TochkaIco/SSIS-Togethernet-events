<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'name',
    'image_url',
    'image_path',
    'cost',
    'category_id',
    'donkenrun_id',
])]
class EventDonkenrunArticle extends Model
{
    use HasFactory;

    /**
     * @return BelongsTo<EventDonkenrun, $this>
     */
    public function donkenrun(): BelongsTo
    {
        return $this->belongsTo(EventDonkenrun::class, 'donkenrun_id');
    }

    /**
     * @return BelongsTo<EventDonkenrunCategory, $this>
     */
    public function category(): BelongsTo
    {
        return $this->belongsTo(EventDonkenrunCategory::class, 'category_id');
    }

    protected function casts(): array
    {
        return [
            'cost' => 'decimal:2',
        ];
    }
}
