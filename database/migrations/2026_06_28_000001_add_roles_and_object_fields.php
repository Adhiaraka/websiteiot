<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table): void {
            $table->string('role')->default('siswa')->after('password');
            $table->string('class_name')->nullable()->after('role');
        });

        Schema::table('sensor_readings', function (Blueprint $table): void {
            $table->foreignId('user_id')->nullable()->after('id')->constrained()->nullOnDelete();
            $table->string('class_name')->nullable()->after('user_id');
            $table->string('object_name')->nullable()->after('measured_at');
            $table->decimal('object_weight_grams', 10, 2)->nullable()->after('object_name');
        });

        Schema::table('manual_readings', function (Blueprint $table): void {
            $table->foreignId('user_id')->nullable()->after('id')->constrained()->nullOnDelete();
            $table->string('class_name')->nullable()->after('user_id');
            $table->string('object_name')->nullable()->after('measured_at');
            $table->decimal('object_weight_grams', 10, 2)->nullable()->after('object_name');
        });
    }

    public function down(): void
    {
        Schema::table('manual_readings', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('user_id');
            $table->dropColumn(['class_name', 'object_name', 'object_weight_grams']);
        });

        Schema::table('sensor_readings', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('user_id');
            $table->dropColumn(['class_name', 'object_name', 'object_weight_grams']);
        });

        Schema::table('users', function (Blueprint $table): void {
            $table->dropColumn(['role', 'class_name']);
        });
    }
};
