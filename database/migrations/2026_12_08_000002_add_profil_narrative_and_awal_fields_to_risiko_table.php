<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('risiko', function (Blueprint $table) {
            if (! Schema::hasColumn('risiko', 'penyebab')) {
                $table->text('penyebab')->nullable()->after('kejadian_risiko');
            }
            if (! Schema::hasColumn('risiko', 'sistem_pengendalian')) {
                $table->text('sistem_pengendalian')->nullable()->after('kategori_risiko');
            }
            if (! Schema::hasColumn('risiko', 'penjelasan_lk')) {
                $table->text('penjelasan_lk')->nullable()->after('level_kemungkinan');
            }
            if (! Schema::hasColumn('risiko', 'penjelasan_ld')) {
                $table->text('penjelasan_ld')->nullable()->after('level_dampak');
            }
            if (! Schema::hasColumn('risiko', 'lk_awal')) {
                $table->unsignedTinyInteger('lk_awal')->nullable()->after('nilai_tahun_sebelumnya');
            }
            if (! Schema::hasColumn('risiko', 'ld_awal')) {
                $table->unsignedTinyInteger('ld_awal')->nullable()->after('lk_awal');
            }
        });

        // Backfill lk_awal & ld_awal dari nilai saat ini bila belum terisi
        DB::table('risiko')
            ->whereNull('lk_awal')
            ->update([
                'lk_awal' => DB::raw('level_kemungkinan'),
                'ld_awal' => DB::raw('level_dampak'),
            ]);

        if (Schema::hasTable('nilai_awal_risiko') && ! Schema::hasColumn('nilai_awal_risiko', 'risiko_id')) {
            Schema::table('nilai_awal_risiko', function (Blueprint $table) {
                $table->foreignId('risiko_id')->nullable()->after('id')->constrained('risiko')->nullOnDelete();
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('nilai_awal_risiko') && Schema::hasColumn('nilai_awal_risiko', 'risiko_id')) {
            Schema::table('nilai_awal_risiko', function (Blueprint $table) {
                $table->dropConstrainedForeignId('risiko_id');
            });
        }

        Schema::table('risiko', function (Blueprint $table) {
            foreach (['penyebab', 'sistem_pengendalian', 'penjelasan_lk', 'penjelasan_ld', 'lk_awal', 'ld_awal'] as $col) {
                if (Schema::hasColumn('risiko', $col)) {
                    $table->dropColumn($col);
                }
            }
        });
    }
};
