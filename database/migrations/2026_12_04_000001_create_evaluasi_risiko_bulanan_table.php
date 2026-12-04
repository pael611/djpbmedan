<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('evaluasi_risiko_bulanan', function (Blueprint $table) {
            $table->id();
            $table->foreignId('risiko_id')->constrained('risiko')->cascadeOnDelete();
            $table->unsignedSmallInteger('tahun');
            $table->unsignedTinyInteger('bulan'); // 1..12
            $table->unsignedTinyInteger('level_kemungkinan'); // 1..5
            $table->unsignedTinyInteger('level_dampak'); // 1..5
            $table->unsignedTinyInteger('besaran_risiko'); // 1..25 (otomatis dari matriks)
            $table->string('warna_risiko', 20);
            $table->text('catatan')->nullable();
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->unique(['risiko_id', 'tahun', 'bulan'], 'eval_bulanan_risiko_tahun_bulan_unique');
            $table->index(['tahun', 'bulan'], 'eval_bulanan_tahun_bulan_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('evaluasi_risiko_bulanan');
    }
};
