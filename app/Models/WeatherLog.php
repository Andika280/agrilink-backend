<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class WeatherLog extends Model
{
    use HasFactory;

    protected $table = 'weather_logs';

    protected $fillable = [
        'city',
        'condition',
        'temperature',
        'humidity',
        'wind_speed',
        'farming_advice',
    ];
}