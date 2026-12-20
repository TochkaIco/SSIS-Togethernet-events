<?php

declare(strict_types=1);

use App\Models\AirQualitySample;
use App\Models\Device;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

Route::get('v1/user', function (Request $request) {
    return $request->user();
})->middleware('auth:sanctum', 'ability:view-self', 'throttle:60,1');

Route::get('v1/event-air-quality-state', function (Request $request) {})->middleware('auth:sanctum', 'ability:check-event-air-quality', 'throttle:60,1');

Route::post('v1/event-air-quality-data', function (Request $request) {
    $device = $request->user();

    if (! $device instanceof Device) {
        abort(403, 'Only device API keys may post air quality data.');
    }

    $data = $request->validate([
        'temp' => ['sometimes', 'numeric'],
        'pressure' => ['sometimes', 'numeric'],
        'carbon_dioxide' => ['sometimes', 'numeric'],
        'carbon_monoxide' => ['sometimes', 'numeric'],
        'sample_taken_at' => ['required', 'date'],
    ]);

    AirQualitySample::create($data + [
        'device_id' => $device->id,
    ]);

    return response()->json(['created' => true], 201);
})->middleware('auth:sanctum', 'ability:send-event-air-quality-data', 'throttle:60,1');

Route::get('v1/get-member', function (Request $request) {})->middleware('auth:sanctum', 'ability:view-members', 'throttle:60,1');
