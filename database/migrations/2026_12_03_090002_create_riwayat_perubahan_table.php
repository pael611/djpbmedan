<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('riwayat_perubahan', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('risiko_id')->nullable()->constrained('risiko')->nullOnDelete();
            $table->string('model_type', 60);
            $table->unsignedBigInteger('model_id');
            $table->string('aksi', 30); // rejected, edited, deleted, resubmitted, iru_updated
            $table->string('ringkasan')->nullable();
            $table->json('data_sebelum')->nullable();
            $table->json('data_sesudah')->nullable();
            $table->text('alasan')->nullable();
            $table->foreignId('dilakukan_oleh')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('terjadi_pada')->useCurrent();
            $table->timestamps();

            $table->index(['risiko_id', 'terjadi_pada']);
            $table->index(['model_type', 'model_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('riwayat_perubahan');
    }
};
