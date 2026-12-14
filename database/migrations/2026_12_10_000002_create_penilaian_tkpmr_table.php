<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('penilaian_tkpmr', function (Blueprint $table) {
            $table->id();
            $table->unsignedSmallInteger('tahun')->unique();
            $table->decimal('skor_perencanaan', 5, 2)->default(0);
            $table->decimal('skor_kapabilitas', 5, 2)->default(0);
            $table->decimal('skor_hasil', 5, 2)->default(0);
            $table->decimal('skor_total', 5, 2)->default(0);
            $table->string('level_maturitas', 40);
            $table->json('detail_indikator');
            $table->text('catatan_ukmr')->nullable();
            $table->string('status', 20)->default('draft');
            $table->foreignId('dinilai_oleh')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('difinalisasi_pada')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('penilaian_tkpmr');
    }
};
