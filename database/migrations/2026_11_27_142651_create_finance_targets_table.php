<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Target per lisensi, per bulan, per jenis (omset / profit / cost)
        Schema::create('finance_targets', function (Blueprint $table) {
            $table->id();
            $table->uuid('license_id');
            $table->unsignedSmallInteger('year');
            $table->unsignedTinyInteger('month');            // 1..12
            $table->string('type', 10);                       // omset | profit | cost
            $table->decimal('amount', 18, 2)->default(0);     // selalu nominal
            $table->timestamps();

            $table->unique(['license_id', 'year', 'month', 'type']);
            $table->index(['license_id', 'year']);
        });

        // Supaya filter lisensi + tahun cepat di tabel jurnal
        Schema::table('accounting_journals', function (Blueprint $table) {
            $table->index(['license_id', 'transaction_date'], 'acc_journals_license_date_idx');
        });
    }

    public function down(): void
    {
        Schema::table('accounting_journals', function (Blueprint $table) {
            $table->dropIndex('acc_journals_license_date_idx');
        });
        Schema::dropIfExists('finance_targets');
    }
};