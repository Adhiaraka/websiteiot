<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ManualReading extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'class_name',
        'measured_at',
        'object_name',
        'object_weight_grams',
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
            'object_weight_grams' => 'decimal:2',
            'time_seconds' => 'decimal:6',
            'velocity_mps' => 'decimal:4',
            'distance_meters' => 'decimal:3',
            'gravity_mps2' => 'decimal:3',
        ];
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }
}
