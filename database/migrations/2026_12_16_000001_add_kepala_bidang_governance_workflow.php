<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Perluas kolom users.role agar mendukung role KEPALA_BIDANG di MySQL/MariaDB maupun SQLite
        if (Schema::hasColumn('users', 'role')) {
            $driver = DB::getDriverName();
            if (in_array($driver, ['mysql', 'mariadb'], true)) {
                DB::statement("ALTER TABLE users MODIFY COLUMN role VARCHAR(30) NOT NULL DEFAULT 'UMUM'");
            } else {
                Schema::table('users', function (Blueprint $table): void {
                    $table->string('role', 30)->default('UMUM')->change();
                });
            }
        }

        $tables = [
            'formulir_mitigasi',
            'rencana_mitigasi',
            'progres_mitigasi',
            'permintaan_persetujuans',
        ];

        foreach ($tables as $tableName) {
            if (! Schema::hasTable($tableName)) {
                continue;
            }

            $existingColumns = array_map('strtolower', Schema::getColumnListing($tableName));
            $needOleh = ! in_array('disetujui_kabid_oleh', $existingColumns, true);
            $needPada = ! in_array('disetujui_kabid_pada', $existingColumns, true);
            $needCatatan = ! in_array('catatan_kabid', $existingColumns, true);

            if (! $needOleh && ! $needPada && ! $needCatatan) {
                continue;
            }

            Schema::table($tableName, function (Blueprint $table) use ($needOleh, $needPada, $needCatatan): void {
                if ($needOleh) {
                    $table->foreignId('disetujui_kabid_oleh')
                        ->nullable()
                        ->constrained('users')
                        ->nullOnDelete();
                }

                if ($needPada) {
                    $table->timestamp('disetujui_kabid_pada')->nullable();
                }

                if ($needCatatan) {
                    $table->text('catatan_kabid')->nullable();
                }
            });
        }
    }

    public function down(): void
    {
        $tables = [
            'formulir_mitigasi',
            'rencana_mitigasi',
            'progres_mitigasi',
            'permintaan_persetujuans',
        ];

        foreach ($tables as $tableName) {
            if (! Schema::hasTable($tableName)) {
                continue;
            }

            $existingColumns = array_map('strtolower', Schema::getColumnListing($tableName));
            $hasOleh = in_array('disetujui_kabid_oleh', $existingColumns, true);
            $hasPada = in_array('disetujui_kabid_pada', $existingColumns, true);
            $hasCatatan = in_array('catatan_kabid', $existingColumns, true);

            if (! $hasOleh && ! $hasPada && ! $hasCatatan) {
                continue;
            }

            Schema::table($tableName, function (Blueprint $table) use ($hasOleh, $hasPada, $hasCatatan): void {
                if ($hasOleh) {
                    $table->dropConstrainedForeignId('disetujui_kabid_oleh');
                }
                if ($hasPada) {
                    $table->dropColumn('disetujui_kabid_pada');
                }
                if ($hasCatatan) {
                    $table->dropColumn('catatan_kabid');
                }
            });
        }
    }
};
