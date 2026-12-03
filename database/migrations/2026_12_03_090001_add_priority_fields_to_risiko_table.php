<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('risiko', function (Blueprint $table): void {
            $table->string('area_dampak', 120)->nullable()->after('kategori_risiko');
            $table->unsignedSmallInteger('urutan_judgement')->nullable()->after('bobot_area_dampak');
        });
    }

    public function down(): void
    {
        Schema::table('risiko', function (Blueprint $table): void {
            $table->dropColumn(['area_dampak', 'urutan_judgement']);
        });
    }
};
