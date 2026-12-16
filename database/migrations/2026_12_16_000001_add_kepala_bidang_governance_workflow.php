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

            Schema::table($tableName, function (Blueprint $table) use ($tableName): void {
                if (! Schema::hasColumn($tableName, 'disetujui_kabid_oleh')) {
                    $table->foreignId('disetujui_kabid_oleh')
                        ->nullable()
                        ->constrained('users')
                        ->nullOnDelete();
                }

                if (! Schema::hasColumn($tableName, 'disetujui_kabid_pada')) {
                    $table->timestamp('disetujui_kabid_pada')->nullable();
                }

                if (! Schema::hasColumn($tableName, 'catatan_kabid')) {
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

            Schema::table($tableName, function (Blueprint $table) use ($tableName): void {
                if (Schema::hasColumn($tableName, 'disetujui_kabid_oleh')) {
                    $table->dropConstrainedForeignId('disetujui_kabid_oleh');
                }
                if (Schema::hasColumn($tableName, 'disetujui_kabid_pada')) {
                    $table->dropColumn('disetujui_kabid_pada');
                }
                if (Schema::hasColumn($tableName, 'catatan_kabid')) {
                    $table->dropColumn('catatan_kabid');
                }
            });
        }
    }
};
