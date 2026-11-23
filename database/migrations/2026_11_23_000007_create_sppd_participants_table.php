<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('sppd_participants', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('sppd_id')->constrained('sppds')->cascadeOnDelete();
            $table->foreignId('employee_id')->nullable()->constrained('employees')->nullOnDelete();
            $table->unsignedSmallInteger('sort_order')->default(1);
            $table->boolean('is_coordinator')->default(false);

            $table->string('employee_name');
            $table->string('employee_nip')->nullable();
            $table->string('employee_rank_grade')->nullable();
            $table->string('employee_position')->nullable();
            $table->string('travel_cost_level')->nullable();

            $table->unsignedBigInteger('daily_rate')->default(0);
            $table->unsignedSmallInteger('daily_days')->default(1);
            $table->unsignedBigInteger('daily_total')->default(0);

            $table->unsignedBigInteger('accommodation_rate')->default(0);
            $table->unsignedSmallInteger('accommodation_days')->default(0);
            $table->unsignedBigInteger('accommodation_total')->default(0);

            $table->unsignedBigInteger('transport_cost')->default(0);
            $table->unsignedBigInteger('total_cost')->default(0);
            $table->timestamps();

            $table->index(['sppd_id', 'sort_order']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('sppd_participants');
    }
};
