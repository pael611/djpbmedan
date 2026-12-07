<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('risiko', function (Blueprint $table) {
            $table->foreignId('bidang_id')->nullable()->change();
            $table->string('kode_risiko', 20)->nullable()->after('id');
            $table->unsignedTinyInteger('level_risiko')->nullable()->after('besaran_risiko');
            $table->unsignedSmallInteger('prioritas_risiko')->nullable()->after('level_risiko');
            $table->boolean('keputusan_mitigasi')->default(true)->after('prioritas_risiko');
            $table->unsignedTinyInteger('residual_lk')->nullable()->after('keputusan_mitigasi');
            $table->unsignedTinyInteger('residual_ld')->nullable()->after('residual_lk');
            $table->unsignedTinyInteger('residual_lr')->nullable()->after('residual_ld');
        });
    }

    public function down(): void
    {
        Schema::table('risiko', function (Blueprint $table) {
            $table->dropColumn([
                'kode_risiko',
                'level_risiko',
                'prioritas_risiko',
                'keputusan_mitigasi',
                'residual_lk',
                'residual_ld',
                'residual_lr',
            ]);
        });
    }
};
