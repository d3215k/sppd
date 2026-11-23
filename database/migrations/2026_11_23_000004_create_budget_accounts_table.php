<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('budget_accounts', function (Blueprint $table): void {
            $table->id();
            $table->string('agency');
            $table->string('account_code');
            $table->string('name');
            $table->timestamps();

            $table->index('account_code');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('budget_accounts');
    }
};
