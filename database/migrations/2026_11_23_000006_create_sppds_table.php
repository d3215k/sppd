<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('sppds', function (Blueprint $table): void {
            $table->id();
            $table->string('sequence_number');
            $table->foreignId('classification_code_id')->nullable()->constrained('classification_codes')->nullOnDelete();
            $table->string('classification_code');
            $table->string('letter_number')->unique();
            $table->string('sheet_number')->nullable();
            $table->date('issued_date');
            $table->string('bku_date_label')->nullable();
            $table->string('payment_date_label')->nullable();

            $table->string('activity_name');
            $table->string('academic_year')->nullable();
            $table->text('purpose_override')->nullable();
            $table->string('departure_place');
            $table->foreignId('destination_id')->nullable()->constrained('destinations')->nullOnDelete();
            $table->string('destination_name');
            $table->text('destination_address')->nullable();
            $table->string('destination_city');
            $table->string('destination_regency')->nullable();
            $table->string('transport_mode')->default('Kendaraan Umum/Pribadi');

            $table->date('departure_date');
            $table->date('return_date');
            $table->unsignedSmallInteger('duration_days')->default(1);

            $table->foreignId('budget_account_id')->nullable()->constrained('budget_accounts')->nullOnDelete();
            $table->string('budget_agency')->nullable();
            $table->string('budget_account')->nullable();
            $table->text('other_notes')->nullable();
            $table->text('result_notes')->nullable();
            $table->json('transit_stops')->nullable();

            $table->unsignedBigInteger('initial_paid_amount')->nullable();
            $table->string('daily_allowance_note')->nullable()->default('Terlampir');
            $table->string('accommodation_note')->nullable();
            $table->string('transport_note')->nullable();

            $table->json('signer_snapshot')->nullable();
            $table->string('status')->default('draft');
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['issued_date', 'status']);
            $table->index('departure_date');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('sppds');
    }
};
