<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('employees', function (Blueprint $table): void {
            $table->string('employment_status', 30)->nullable()->index()->after('nip');
        });

        Schema::table('destinations', function (Blueprint $table): void {
            $table->foreignId('travel_rate_id')
                ->nullable()
                ->after('regency')
                ->constrained('travel_rates')
                ->nullOnDelete();
        });

        Schema::table('sppds', function (Blueprint $table): void {
            $table->string('basis_sender')->nullable()->after('payment_date_label');
            $table->string('basis_number')->nullable()->after('basis_sender');
            $table->date('basis_date')->nullable()->after('basis_number');
            $table->string('basis_subject')->nullable()->after('basis_date');
            $table->string('event_time')->nullable()->after('duration_days');
            $table->boolean('show_arrival_box')->default(true)->after('event_time');
            $table->foreignId('travel_rate_id')
                ->nullable()
                ->after('destination_regency')
                ->constrained('travel_rates')
                ->nullOnDelete();
        });

        Schema::table('sppd_participants', function (Blueprint $table): void {
            $table->unsignedBigInteger('pocket_money_rate')->default(0)->after('daily_total');
            $table->unsignedSmallInteger('pocket_money_days')->default(0)->after('pocket_money_rate');
            $table->unsignedBigInteger('pocket_money_total')->default(0)->after('pocket_money_days');
            $table->string('hotel_name')->nullable()->after('accommodation_total');
            $table->unsignedBigInteger('bbm_cost')->default(0)->after('transport_cost');
            $table->unsignedBigInteger('toll_cost')->default(0)->after('bbm_cost');
            $table->unsignedBigInteger('ticket_cost')->default(0)->after('toll_cost');
            $table->string('airline_name')->nullable()->after('ticket_cost');
            $table->string('booking_code')->nullable()->after('airline_name');
            $table->string('ticket_number')->nullable()->after('booking_code');
            $table->unsignedBigInteger('representation_cost')->default(0)->after('ticket_number');
        });
    }

    public function down(): void
    {
        Schema::table('sppd_participants', function (Blueprint $table): void {
            $table->dropColumn([
                'pocket_money_rate',
                'pocket_money_days',
                'pocket_money_total',
                'hotel_name',
                'bbm_cost',
                'toll_cost',
                'ticket_cost',
                'airline_name',
                'booking_code',
                'ticket_number',
                'representation_cost',
            ]);
        });

        Schema::table('sppds', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('travel_rate_id');
            $table->dropColumn([
                'basis_sender',
                'basis_number',
                'basis_date',
                'basis_subject',
                'event_time',
                'show_arrival_box',
            ]);
        });

        Schema::table('destinations', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('travel_rate_id');
        });

        Schema::table('employees', function (Blueprint $table): void {
            $table->dropColumn('employment_status');
        });
    }
};
