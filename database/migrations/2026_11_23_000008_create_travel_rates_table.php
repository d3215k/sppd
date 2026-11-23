<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('travel_rates', function (Blueprint $table): void {
            $table->id();
            $table->string('origin_region')->default('Kabupaten Sukabumi');
            $table->string('destination_region')->unique();
            $table->unsignedSmallInteger('distance_km')->default(0);
            $table->unsignedBigInteger('daily_rate')->default(0);
            $table->unsignedSmallInteger('max_fuel_liters')->default(0);
            $table->string('notes')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('travel_rates');
    }
};
