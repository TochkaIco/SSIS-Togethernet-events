<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['name', 'donkenrun_id'])]
class EventDonkenrunCategory extends Model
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
     * @return HasMany<EventDonkenrunArticle, $this>
     */
    public function articles(): HasMany
    {
        return $this->hasMany(EventDonkenrunArticle::class, 'category_id');
    }
}
