<?php

declare(strict_types=1);

namespace App\Models;

use Database\Factories\DeviceFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Laravel\Sanctum\HasApiTokens;

/**
 * A non-user principal that can own API tokens.
 *
 * Devices represent server-side integrations such as IoT sensors or
 * background services. They authenticate against the API with their own
 * tokens and are intentionally not tied to any user account.
 */
#[Fillable(['name', 'description', 'room_name', 'created_by'])]
class Device extends Authenticatable
{
    /** @use HasFactory<DeviceFactory> */
    use HasApiTokens, HasFactory;

    /**
     * The user that registered the device, if any.
     *
     * @return BelongsTo<User, $this>
     */
    public function createdBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /**
     * @return HasMany<AirQualitySample, $this>
     */
    public function airQualitySamples(): HasMany
    {
        return $this->hasMany(AirQualitySample::class);
    }
}
