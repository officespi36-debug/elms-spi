<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\SensorService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Validator;

/** Where the ESP32 devices send what they measured. */
class SensorController extends Controller
{
    /**
     * The limits are counted here, not with "throttle": that one keeps a single count per address for all
     * guests, so a device would use up the sign-in attempts of everybody in the same school.
     */
    public function store(Request $request): JsonResponse
    {
        SensorService::ready();
        $device = SensorService::byKey((string) $request->header('X-Device-Key'));
        if (! $device) {
            // Only wrong keys are counted: a device with an old key must not stop the others behind the same address.
            $few = RateLimiter::attempt('sensor-wrong:'.$request->ip(), 60, fn () => true, 600);

            return $few ? response()->json(['ok' => false, 'error' => 'wrong key'], 401) : response()->json(['ok' => false, 'error' => 'too many wrong keys'], 429);
        }
        if (! RateLimiter::attempt("sensor:{$device->id}", 40, fn () => true)) {
            return response()->json(['ok' => false, 'error' => 'too many requests', 'interval' => $device->interval()], 429);
        }
        $check = Validator::make($request->json()->all(), [
            'boot' => ['required', 'integer', 'between:0,4294967295'],
            'readings' => ['required', 'array', 'min:1', 'max:50'],
            'readings.*' => ['array'],
            'readings.*.n' => ['required', 'integer', 'between:0,4294967295'],
            'readings.*.age' => ['required', 'integer', 'between:0,1209600'],
            'readings.*.soil' => ['nullable', 'integer', 'between:0,4095'],
            'readings.*.t' => ['nullable', 'numeric', 'between:-40,85'],
            'readings.*.h' => ['nullable', 'numeric', 'between:0,100'],
        ]);
        if ($check->fails()) {
            return response()->json(['ok' => false, 'error' => $check->errors()->first()], 422);
        }
        $data = $check->validated();

        return response()->json(['ok' => true, 'saved' => SensorService::receive($device, (int) $data['boot'], array_values($data['readings'])), 'interval' => $device->interval()]);
    }
}
