<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('risiko', function (Blueprint $table): void {
            $table->boolean('is_aktif')->default(true)->after('tahun');
            $table->unsignedTinyInteger('nilai_tahun_sebelumnya')->nullable()->after('besaran_risiko');
        });

        Schema::table('rencana_mitigasi', function (Blueprint $table): void {
            $table->unsignedSmallInteger('nomor_rencana')->nullable()->after('risiko_id');
        });
    }

    public function down(): void
    {
        Schema::table('risiko', function (Blueprint $table): void {
            $table->dropColumn(['is_aktif', 'nilai_tahun_sebelumnya']);
        });

        Schema::table('rencana_mitigasi', function (Blueprint $table): void {
            $table->dropColumn('nomor_rencana');
        });
    }
};
