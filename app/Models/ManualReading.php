<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ManualReading extends Model
{
    use HasFactory;

    protected $fillable = [
        'measured_at',
        'time_seconds',
        'velocity_mps',
        'distance_meters',
        'gravity_mps2',
        'note',
    ];

    protected function casts(): array
    {
        return [
            'measured_at' => 'datetime',
            'time_seconds' => 'decimal:6',
            'velocity_mps' => 'decimal:4',
            'distance_meters' => 'decimal:3',
            'gravity_mps2' => 'decimal:3',
        ];
    }
}
