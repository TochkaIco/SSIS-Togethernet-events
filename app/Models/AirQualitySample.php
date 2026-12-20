<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property int $device_id
 * @property float|null $temp
 * @property float|null $pressure
 * @property float|null $carbon_dioxide
 * @property float|null $carbon_monoxide
 * @property Carbon $sample_taken_at
 * @property Carbon $created_at
 * @property Carbon $updated_at
 */
#[Fillable(['device_id', 'temp', 'pressure', 'carbon_dioxide', 'carbon_monoxide', 'sample_taken_at'])]
class AirQualitySample extends Model
{
    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'temp' => 'float',
            'pressure' => 'float',
            'carbon_dioxide' => 'float',
            'carbon_monoxide' => 'float',
            'sample_taken_at' => 'datetime',
        ];
    }

    /**
     * @return BelongsTo<Device, $this>
     */
    public function device(): BelongsTo
    {
        return $this->belongsTo(Device::class);
    }
}
