<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** An ESP32 with sensors in a field. It signs its readings with a key that only the device knows. */
class SensorDevice extends Model
{
    /** While the teacher sets the soil probe, the device answers quickly and nothing goes into the history. */
    public const SETUP_SECONDS = 10;

    protected $fillable = ['user_id', 'name', 'place', 'key_hash', 'minutes', 'low', 'dry', 'wet', 'new_dry', 'new_wet', 'in_setup', 'last_raw', 'last_temperature', 'last_humidity', 'last_at', 'seen_at'];

    protected $hidden = ['key_hash'];

    protected $attributes = ['minutes' => 10, 'in_setup' => true];

    protected function casts(): array
    {
        return ['in_setup' => 'boolean', 'minutes' => 'integer', 'low' => 'integer', 'dry' => 'integer', 'wet' => 'integer', 'new_dry' => 'integer', 'new_wet' => 'integer', 'last_raw' => 'integer', 'last_temperature' => 'float', 'last_humidity' => 'float', 'last_at' => 'integer', 'seen_at' => 'integer'];
    }

    public function readings(): HasMany
    {
        return $this->hasMany(SensorReading::class, 'device_id');
    }

    public function interval(): int
    {
        return $this->in_setup ? self::SETUP_SECONDS : $this->minutes * 60;
    }

    /** Three readings missed in a row, with a little time for a slow connection. */
    public function online(): bool
    {
        return $this->seen_at !== null && $this->seen_at > time() - 3 * $this->interval() - 60;
    }

    /** How wet the soil is between this probe's own dry and wet points; null before it was set. */
    public function moisture(int|float|null $raw): ?float
    {
        if ($raw === null || $this->dry === null || $this->wet === null || $this->dry === $this->wet) {
            return null;
        }

        return round(max(0, min(100, ($this->dry - $raw) / ($this->dry - $this->wet) * 100)), 1);
    }
}
