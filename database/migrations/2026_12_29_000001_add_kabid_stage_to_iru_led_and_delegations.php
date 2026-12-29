<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        foreach (['pemantauan_iru', 'kejadian_led'] as $tableName) {
            if (! Schema::hasTable($tableName)) {
                continue;
            }

            $existing = array_map('strtolower', Schema::getColumnListing($tableName));
            $needOleh = ! in_array('disetujui_kabid_oleh', $existing, true);
            $needPada = ! in_array('disetujui_kabid_pada', $existing, true);
            $needCatatan = ! in_array('catatan_kabid', $existing, true);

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

        if (! Schema::hasTable('delegasi_kabid')) {
            Schema::create('delegasi_kabid', function (Blueprint $table): void {
                $table->id();
                $table->foreignId('bidang_id')->constrained('bidang')->cascadeOnDelete();
                $table->foreignId('kabid_id')->nullable()->constrained('users')->nullOnDelete();
                $table->foreignId('delegate_user_id')->constrained('users')->cascadeOnDelete();
                $table->date('berlaku_mulai');
                $table->date('berlaku_selesai');
                $table->string('nomor_sk', 150)->nullable();
                $table->text('catatan')->nullable();
                $table->boolean('is_aktif')->default(true);
                $table->foreignId('ditetapkan_oleh')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamps();

                $table->index(['bidang_id', 'is_aktif', 'berlaku_mulai', 'berlaku_selesai'], 'delegasi_kabid_active_lookup');
                $table->index(['delegate_user_id', 'is_aktif'], 'delegasi_kabid_delegate_lookup');
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('delegasi_kabid');

        foreach (['pemantauan_iru', 'kejadian_led'] as $tableName) {
            if (! Schema::hasTable($tableName)) {
                continue;
            }

            $existing = array_map('strtolower', Schema::getColumnListing($tableName));
            $hasOleh = in_array('disetujui_kabid_oleh', $existing, true);
            $hasPada = in_array('disetujui_kabid_pada', $existing, true);
            $hasCatatan = in_array('catatan_kabid', $existing, true);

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
