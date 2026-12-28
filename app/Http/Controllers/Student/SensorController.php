<?php

namespace App\Http\Controllers\Student;

use App\Http\Controllers\Controller;
use App\Models\SensorDevice;
use App\Services\SensorService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

/** Readings from the school's own fields, for every student of the practice hub. */
class SensorController extends Controller
{
    public function index(): Response
    {
        return Inertia::render('Student/PracticeLab/Sensors', ['devices' => $this->devices()]);
    }

    public function now(): JsonResponse
    {
        return response()->json(['devices' => $this->devices()]);
    }

    public function readings(Request $request, int $device): JsonResponse
    {
        return response()->json(SensorService::history($this->find($device), $request));
    }

    public function export(int $device): StreamedResponse
    {
        return SensorService::csv($this->find($device));
    }

    private function devices(): array
    {
        SensorService::ready();

        return SensorDevice::where('in_setup', false)->orderBy('name')->limit(100)->get()->map(fn (SensorDevice $device) => SensorService::row($device))->all();
    }

    private function find(int $device): SensorDevice
    {
        SensorService::ready();

        return SensorDevice::where('in_setup', false)->findOrFail($device);
    }
}
