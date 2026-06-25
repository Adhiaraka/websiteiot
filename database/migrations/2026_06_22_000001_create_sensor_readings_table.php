<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('sensor_readings', function (Blueprint $table): void {
            $table->id();
            $table->timestamp('measured_at')->index();
            $table->decimal('time_seconds', 10, 6);
            $table->decimal('velocity_mps', 10, 4);
            $table->decimal('device_velocity_mps', 10, 4)->nullable();
            $table->decimal('distance_meters', 8, 3)->default(0.500);
            $table->decimal('gravity_mps2', 6, 3)->default(9.800);
            $table->string('source')->default('mqtt');
            $table->json('raw_payload')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('sensor_readings');
    }
};
