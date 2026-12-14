<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('adendum_piagam', function (Blueprint $table) {
            $table->id();
            $table->unsignedSmallInteger('tahun')->index();
            $table->string('nomor_adendum', 80);
            $table->string('judul', 255);
            $table->date('tanggal_terbit');
            $table->text('dasar_perubahan')->nullable();
            $table->json('ringkasan_perubahan');
            $table->unsignedInteger('jumlah_perubahan')->default(0);
            $table->json('riwayat_ids')->nullable();
            $table->foreignId('diterbitkan_oleh')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('adendum_piagam');
    }
};
