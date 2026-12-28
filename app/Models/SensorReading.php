<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** One measurement. "taken_at" is in seconds, "soil" is the probe's raw value (0-4095). */
class SensorReading extends Model
{
    public $timestamps = false;

    protected $fillable = ['device_id', 'boot', 'n', 'taken_at', 'soil', 'temperature', 'humidity'];
}
