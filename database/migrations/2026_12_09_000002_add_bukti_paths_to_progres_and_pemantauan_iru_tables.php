<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('progres_mitigasi', 'bukti_paths')) {
            Schema::table('progres_mitigasi', function (Blueprint $table) {
                $table->json('bukti_paths')->nullable()->after('bukti_path');
            });
        }

        if (! Schema::hasColumn('pemantauan_iru', 'bukti_paths')) {
            Schema::table('pemantauan_iru', function (Blueprint $table) {
                $table->json('bukti_paths')->nullable()->after('bukti_path');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('progres_mitigasi', 'bukti_paths')) {
            Schema::table('progres_mitigasi', function (Blueprint $table) {
                $table->dropColumn('bukti_paths');
            });
        }

        if (Schema::hasColumn('pemantauan_iru', 'bukti_paths')) {
            Schema::table('pemantauan_iru', function (Blueprint $table) {
                $table->dropColumn('bukti_paths');
            });
        }
    }
};
