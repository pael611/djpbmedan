<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('formulir_mitigasi', function (Blueprint $table) {
            $table->id();
            $table->foreignId('risiko_id')->unique()->constrained('risiko')->cascadeOnDelete();
            $table->string('opsi_mitigasi', 150);
            $table->text('rencana_aksi');
            $table->string('output', 255);
            $table->string('target', 100);
            $table->text('kendala')->nullable();
            $table->string('sumber_daya', 255)->nullable();
            $table->string('jadwal_implementasi', 150)->nullable();
            $table->string('penanggung_jawab', 150)->nullable();
            $table->string('status_verifikasi', 20)->default('pending');
            $table->text('catatan_verifikasi')->nullable();
            $table->foreignId('diisi_oleh')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('diverifikasi_oleh')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('diverifikasi_pada')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('formulir_mitigasi');
    }
};
