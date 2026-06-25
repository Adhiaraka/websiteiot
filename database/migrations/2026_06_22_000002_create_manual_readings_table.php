<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('manual_readings', function (Blueprint $table): void {
            $table->id();
            $table->timestamp('measured_at')->index();
            $table->decimal('time_seconds', 10, 6);
            $table->decimal('velocity_mps', 10, 4);
            $table->decimal('distance_meters', 8, 3)->default(0.500);
            $table->decimal('gravity_mps2', 6, 3)->default(9.800);
            $table->string('note')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('manual_readings');
    }
};
