<?php

declare(strict_types=1);

use App\Models\AirQualitySample;
use App\Models\Device;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

Route::get('v1/user', function (Request $request) {
    return $request->user()->only([
        'id', 'name', 'email', 'locale', 'class', 'last_activity_at', 'created_at', 'updated_at', 'tos_accepted_at',
    ]);
})->middleware('auth:sanctum', 'ability:view-self', 'throttle:60,1');

Route::get('v1/air-quality-state', function (Request $request) {
    $device = $request->user();

    if (! $device instanceof Device) {
        abort(403, 'Only device API keys may post air quality data.');
    }

    $samples = AirQualitySample::where('created_at', '>', now()->subHour())->get();

    if (! $samples->count()) {
        return response()->json(status: 404);
    }

    return response()->json([
        'temp' => round($samples->avg('temp'), 2),
        'pressure' => round($samples->avg('pressure'), 2),
        'carbon_dioxide' => round($samples->avg('carbon_dioxide'), 2),
        'carbon_monoxide' => round($samples->avg('carbon_monoxide'), 2),
    ], 200);
})->middleware('auth:sanctum', 'ability:check-air-quality', 'throttle:40,1');

Route::post('v1/air-quality-data', function (Request $request) {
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
})->middleware('auth:sanctum', 'ability:send-air-quality-data', 'throttle:60,1');

Route::post('v1/get-member', function (Request $request) {
    if ($request['user_email']) {
        $user = User::where('email', '=', $request['user_email'])->first();
        if ($user !== null) {
            return response()->json([$user->only([
                'name', 'email', 'locale', 'class', 'last_activity_at', 'created_at', 'updated_at', 'tos_accepted_at',
            ])], 200);
        }

        return response()->json([], 200);
    }
    if ($request['user_name']) {
        $user = User::where('name', '=', $request['user_name'])->first();
        if ($user !== null) {
            return response()->json([$user->only([
                'name', 'email', 'locale', 'class', 'last_activity_at', 'created_at', 'updated_at', 'tos_accepted_at',
            ])], 200);
        }

        return response()->json([], 404);
    }

    return response()->json([], status: 422);
})->middleware('auth:sanctum', 'ability:view-members', 'throttle:60,1');
