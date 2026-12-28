<?php

namespace App\Http\Controllers\Teacher;

use App\Http\Controllers\Controller;
use App\Models\SensorDevice;
use App\Services\SensorService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

/** A teacher adds field devices, gets their program and sets the soil probe. */
class SensorController extends Controller
{
    private const MAX = 20;

    public function index(Request $request): Response
    {
        SensorService::ready();

        return Inertia::render('Teacher/Sensors/Index', [
            'devices' => $this->own($request)->orderBy('name')->get()->map(fn (SensorDevice $device) => SensorService::full($device)),
        ]);
    }

    public function show(Request $request, int $device): JsonResponse
    {
        return $this->answer($this->find($request, $device));
    }

    public function readings(Request $request, int $device): JsonResponse
    {
        return response()->json(SensorService::history($this->find($request, $device), $request));
    }

    public function export(Request $request, int $device): StreamedResponse
    {
        return SensorService::csv($this->find($request, $device));
    }

    public function store(Request $request): JsonResponse
    {
        SensorService::ready();
        $data = $this->validated($request);
        $this->refuseIf($this->own($request)->count() >= self::MAX, 'អ្នកមានឧបករណ៍ '.self::MAX.' រួចហើយ (You have reached the limit of devices).');
        [$key, $hash] = SensorService::newKey();
        $device = SensorDevice::create($data + ['user_id' => $request->user()->id, 'key_hash' => $hash])->refresh();

        return $this->answer($device, ['sketch' => SensorService::sketch($device, $key)], 201);
    }

    public function update(Request $request, int $device): JsonResponse
    {
        $found = $this->find($request, $device);
        $found->update($this->validated($request));

        return $this->answer($found);
    }

    public function destroy(Request $request, int $device): JsonResponse
    {
        $this->find($request, $device)->delete();

        return response()->json(['deleted' => true]);
    }

    /** The key is shown once, inside the program. A lost one is replaced, and the old one stops working. */
    public function key(Request $request, int $device): JsonResponse
    {
        $found = $this->find($request, $device);
        [$key, $hash] = SensorService::newKey();
        $found->update(['key_hash' => $hash]);

        return $this->answer($found, ['sketch' => SensorService::sketch($found, $key)]);
    }

    public function setup(Request $request, int $device): JsonResponse
    {
        $found = $this->find($request, $device);
        $found->update(['in_setup' => true, 'new_dry' => null, 'new_wet' => null]);

        return $this->answer($found);
    }

    /** Takes the probe's present value as its dry or wet point. With both, measuring begins. */
    public function point(Request $request, int $device): JsonResponse
    {
        $data = $request->validate(['point' => ['required', 'in:dry,wet']]);
        $found = $this->find($request, $device);
        $this->refuseIf(! ($found->in_setup && $found->seen_at > time() - 45), 'ឧបករណ៍មិនទាន់ផ្ញើទិន្នន័យថ្មីទេ (The device has not sent a new value yet).');
        $this->refuseIf($found->last_raw === null, 'រកមិនឃើញសេនស័រដី។ សូមពិនិត្យខ្សែទៅ GPIO 34 (No soil probe found. Check the wire to GPIO 34).');
        $found->{"new_{$data['point']}"} = $found->last_raw;
        if ($found->new_dry !== null && $found->new_wet !== null) {
            $this->refuseIf($found->new_dry - $found->new_wet < 200, 'តម្លៃស្ងួត និងសើមជិតគ្នាពេក។ សូមជូតសេនស័រឲ្យស្ងួត ហើយធ្វើម្តងទៀត (The dry and wet values are too close. Wipe the probe dry and try again).');
            $found->fill(['dry' => $found->new_dry, 'wet' => $found->new_wet, 'new_dry' => null, 'new_wet' => null, 'in_setup' => false]);
        }
        $found->save();

        return $this->answer($found);
    }

    /** Begins, or goes on, without setting the soil probe again. */
    public function start(Request $request, int $device): JsonResponse
    {
        $found = $this->find($request, $device);
        $found->update(['in_setup' => false, 'new_dry' => null, 'new_wet' => null]);

        return $this->answer($found);
    }

    private function refuseIf(bool $wrong, string $message): void
    {
        if ($wrong) {
            throw ValidationException::withMessages(['device' => $message]);
        }
    }

    private function own(Request $request)
    {
        return SensorDevice::where('user_id', $request->user()->id);
    }

    private function find(Request $request, int $device): SensorDevice
    {
        SensorService::ready();

        return $this->own($request)->findOrFail($device);
    }

    private function answer(SensorDevice $device, array $more = [], int $status = 200): JsonResponse
    {
        return response()->json(['device' => SensorService::full($device)] + $more, $status)->header('Cache-Control', 'no-store');
    }

    private function validated(Request $request): array
    {
        return $request->validate([
            'name' => ['required', 'string', 'max:80'],
            'place' => ['nullable', 'string', 'max:120'],
            'minutes' => ['required', 'integer', 'in:1,5,10,30,60'],
            'low' => ['nullable', 'integer', 'between:1,99'],
        ], ['name.required' => 'សូមដាក់ឈ្មោះឧបករណ៍ (Give the device a name).']);
    }
}
