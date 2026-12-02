<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('pemantauan_iru', function (Blueprint $table) {
            $table->string('bukti_path')->nullable()->after('catatan_evaluasi');
        });
    }

    public function down(): void
    {
        Schema::table('pemantauan_iru', function (Blueprint $table) {
            $table->dropColumn('bukti_path');
        });
    }
};
