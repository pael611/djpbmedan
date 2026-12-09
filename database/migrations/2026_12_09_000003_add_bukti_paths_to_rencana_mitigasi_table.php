<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('rencana_mitigasi', function (Blueprint $table): void {
            if (! Schema::hasColumn('rencana_mitigasi', 'bukti_paths')) {
                $table->json('bukti_paths')->nullable()->after('bukti_path');
            }
        });
    }

    public function down(): void
    {
        Schema::table('rencana_mitigasi', function (Blueprint $table): void {
            if (Schema::hasColumn('rencana_mitigasi', 'bukti_paths')) {
                $table->dropColumn('bukti_paths');
            }
        });
    }
};
