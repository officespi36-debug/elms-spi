<?php

namespace App\Services;

use App\Models\SensorDevice;
use App\Models\SensorReading;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\StreamedResponse;

/** Field sensors: keys, readings sent by the devices, and what the pages show. */
class SensorService
{
    /** Length of one point of the chart in seconds, for each period in days. */
    public const PERIODS = [1 => 600, 7 => 3600, 30 => 21600];

    public static function createSchema(): void
    {
        if (! Schema::hasTable('sensor_devices')) {
            Schema::create('sensor_devices', function (Blueprint $table) {
                $table->id();
                $table->foreignId('user_id')->constrained()->cascadeOnDelete();
                $table->string('name', 80);
                $table->string('place', 120)->nullable();
                $table->char('key_hash', 64)->unique();
                $table->unsignedSmallInteger('minutes')->default(10);
                $table->unsignedTinyInteger('low')->nullable(); // below this soil moisture the field needs water
                $table->unsignedSmallInteger('dry')->nullable(); // raw value of the probe in air
                $table->unsignedSmallInteger('wet')->nullable(); // raw value of the probe in water
                $table->unsignedSmallInteger('new_dry')->nullable();
                $table->unsignedSmallInteger('new_wet')->nullable();
                $table->boolean('in_setup')->default(true);
                $table->unsignedSmallInteger('last_raw')->nullable();
                $table->decimal('last_temperature', 5, 2)->nullable();
                $table->decimal('last_humidity', 5, 2)->nullable();
                $table->unsignedInteger('last_at')->nullable();
                $table->unsignedInteger('seen_at')->nullable();
                $table->timestamps();
            });
        }
        if (! Schema::hasTable('sensor_readings')) {
            Schema::create('sensor_readings', function (Blueprint $table) {
                $table->id();
                $table->foreignId('device_id')->constrained('sensor_devices')->cascadeOnDelete();
                $table->unsignedInteger('boot'); // a new number each time the device starts
                $table->unsignedInteger('n');
                $table->unsignedInteger('taken_at');
                $table->unsignedSmallInteger('soil')->nullable();
                $table->decimal('temperature', 5, 2)->nullable();
                $table->decimal('humidity', 5, 2)->nullable();
                $table->unique(['device_id', 'boot', 'n']); // a reading sent twice is kept once
                $table->index(['device_id', 'taken_at']);
            });
        }
    }

    public static function ready(): void
    {
        StoredFiles::ensure('sensors', fn () => Schema::hasTable('sensor_readings'), fn () => self::createSchema());
    }

    public static function any(): bool
    {
        self::ready();

        return SensorDevice::where('in_setup', false)->exists();
    }

    /** @return array{0: string, 1: string} The key for the device and what the database keeps of it. */
    public static function newKey(): array
    {
        $key = 'spi_'.Str::random(40);

        return [$key, hash('sha256', $key)];
    }

    public static function byKey(string $key): ?SensorDevice
    {
        return str_starts_with($key, 'spi_') ? SensorDevice::where('key_hash', hash('sha256', $key))->first() : null;
    }

    /** @param list<array<string, mixed>> $rows Checked readings; "age" is how many seconds ago each was taken. */
    public static function receive(SensorDevice $device, int $boot, array $rows): int
    {
        $now = time();
        $rows = array_map(fn (array $row) => [
            'device_id' => $device->id,
            'boot' => $boot,
            'n' => (int) $row['n'],
            'taken_at' => $now - (int) $row['age'],
            // At either end of the scale nothing is connected to the pin.
            'soil' => isset($row['soil']) && $row['soil'] > 5 && $row['soil'] < 4090 ? (int) $row['soil'] : null,
            'temperature' => $row['t'] ?? null,
            'humidity' => $row['h'] ?? null,
        ], $rows);
        $saved = $device->in_setup ? 0 : SensorReading::insertOrIgnore($rows);
        $newest = collect($rows)->sortByDesc('taken_at')->first();
        $device->seen_at = $now;
        // Readings kept while the connection was down must not replace a newer one.
        if ($newest['taken_at'] >= (int) $device->last_at) {
            $device->fill(['last_raw' => $newest['soil'], 'last_temperature' => $newest['temperature'], 'last_humidity' => $newest['humidity'], 'last_at' => $newest['taken_at']]);
        }
        $device->save();

        return $saved;
    }

    /** @return array<string, mixed> What everybody may see of a device. */
    public static function row(SensorDevice $device): array
    {
        return [
            'id' => $device->id,
            'name' => $device->name,
            'place' => $device->place,
            'minutes' => $device->minutes,
            'low' => $device->low,
            'online' => $device->online(),
            'in_setup' => $device->in_setup,
            'soil_set' => $device->dry !== null,
            'soil' => $device->moisture($device->last_raw),
            'temperature' => $device->last_temperature,
            'humidity' => $device->last_humidity,
            'at' => $device->last_at ? gmdate('c', $device->last_at) : null,
        ];
    }

    /** @return array<string, mixed> With what only its teacher needs. */
    public static function full(SensorDevice $device): array
    {
        return self::row($device) + ['raw' => $device->last_raw, 'new_dry' => $device->new_dry, 'new_wet' => $device->new_wet, 'seen' => $device->seen_at !== null, 'fresh' => $device->seen_at !== null && $device->seen_at > time() - 45];
    }

    /** @return list<array<string, mixed>> Averages over equal stretches of time, oldest first. */
    public static function points(SensorDevice $device, int $days): array
    {
        $slot = self::PERIODS[$days];

        return $device->readings()->toBase()->where('taken_at', '>=', time() - $days * 86400)
            ->selectRaw("taken_at - (taken_at % {$slot}) as slot, avg(soil) as soil, avg(temperature) as temperature, avg(humidity) as humidity, count(*) as total")
            ->groupBy('slot')->orderBy('slot')->get()
            ->map(fn ($row) => [
                'at' => (int) $row->slot,
                'soil' => $device->moisture($row->soil === null ? null : (float) $row->soil),
                'temperature' => $row->temperature === null ? null : round((float) $row->temperature, 1),
                'humidity' => $row->humidity === null ? null : round((float) $row->humidity, 1),
                'total' => (int) $row->total,
            ])->all();
    }

    /** @return array<string, mixed> */
    public static function history(SensorDevice $device, Request $request): array
    {
        $days = (int) $request->validate(['days' => ['required', 'integer', 'in:1,7,30']])['days'];

        return ['device' => self::row($device), 'slot' => self::PERIODS[$days], 'points' => self::points($device, $days)];
    }

    /** Every reading of the last 30 days, for a spreadsheet or a Python lab. */
    public static function csv(SensorDevice $device): StreamedResponse
    {
        return response()->streamDownload(function () use ($device) {
            $out = fopen('php://output', 'w');
            fputcsv($out, ['time_cambodia', 'soil_percent', 'soil_raw', 'temperature_c', 'humidity_percent'], escape: '');
            foreach ($device->readings()->toBase()->where('taken_at', '>=', time() - 30 * 86400)->orderBy('taken_at')->cursor() as $row) {
                fputcsv($out, [gmdate('Y-m-d H:i:s', $row->taken_at + 7 * 3600), $device->moisture($row->soil), $row->soil, $row->temperature, $row->humidity], escape: '');
            }
            fclose($out);
        }, "sensor-{$device->id}.csv", ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    /** The program for the device, with its address and key filled in. */
    public static function sketch(SensorDevice $device, string $key): string
    {
        return strtr(file_get_contents(resource_path('practice-lab/esp32/field-sensor.ino')), [
            '{{URL}}' => rtrim((string) config('app.url'), '/').'/api/sensors/readings',
            '{{KEY}}' => $key,
            '{{ROOTS}}' => trim(file_get_contents(resource_path('practice-lab/esp32/roots.pem'))),
        ]);
    }
}
