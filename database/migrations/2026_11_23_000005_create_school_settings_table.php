<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('school_settings', function (Blueprint $table): void {
            $table->id();
            $table->string('kop_surat_image')->nullable();
            $table->string('kop_surat_landscape_image')->nullable();
            $table->string('school_name')->default('SMK Negeri 1 Cibadak');
            $table->string('school_full_name')->default('Sekolah Menengah Kejuruan Negeri 1 Cibadak');
            $table->string('school_short_name')->default('SMKN 1 Cibadak');
            $table->string('school_code')->default('SMKN1CIBADAK');
            $table->string('district')->default('Cibadak');
            $table->string('regency')->default('Kabupaten Sukabumi');
            $table->string('city_label')->default('Sukabumi');
            $table->string('province')->default('Provinsi Jawa Barat');

            $table->foreignId('principal_employee_id')->nullable()->constrained('employees')->nullOnDelete();
            $table->string('principal_title')->default('Kepala Sekolah');
            $table->string('principal_full_title')->default('Kepala SMK Negeri 1 Cibadak');
            $table->string('pa_kpa_title')->default('Kepala SMK Negeri 1 Cibadak');
            $table->string('principal_name')->nullable();
            $table->string('principal_rank')->nullable();
            $table->string('principal_nip')->nullable();
            $table->string('principal_signature_image')->nullable();
            $table->string('school_stamp_image')->nullable();

            $table->foreignId('treasurer_employee_id')->nullable()->constrained('employees')->nullOnDelete();
            $table->string('treasurer_title')->default('Bendahara Pengeluaran Pembantu');
            $table->string('treasurer_name')->nullable();
            $table->string('treasurer_nip')->nullable();
            $table->string('treasurer_signature_image')->nullable();

            $table->string('default_academic_year')->nullable();
            $table->string('default_classification_code')->nullable();
            $table->string('default_transport_mode')->default('Kendaraan Umum/Pribadi');
            $table->string('default_budget_agency')->nullable();
            $table->string('default_budget_account')->nullable();
            $table->string('default_paper_size')->default('f4');
            $table->boolean('show_digital_signature')->default(false);
            $table->unsignedSmallInteger('payment_list_min_rows')->default(10);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('school_settings');
    }
};
