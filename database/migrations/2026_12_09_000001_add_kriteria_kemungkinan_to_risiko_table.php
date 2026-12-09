<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('risiko', 'kriteria_kemungkinan')) {
            Schema::table('risiko', function (Blueprint $table) {
                $table->json('kriteria_kemungkinan')->nullable()->after('penjelasan_lk');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('risiko', 'kriteria_kemungkinan')) {
            Schema::table('risiko', function (Blueprint $table) {
                $table->dropColumn('kriteria_kemungkinan');
            });
        }
    }
};
