<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('pemantauan_iru', function (Blueprint $table): void {
            $table->string('status_verifikasi', 20)->default('approved')->after('bukti_path');
            $table->foreignId('diverifikasi_oleh')->nullable()->after('status_verifikasi')->constrained('users')->nullOnDelete();
            $table->timestamp('diverifikasi_pada')->nullable()->after('diverifikasi_oleh');
            $table->text('catatan_verifikasi')->nullable()->after('diverifikasi_pada');
        });
    }

    public function down(): void
    {
        Schema::table('pemantauan_iru', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('diverifikasi_oleh');
            $table->dropColumn(['status_verifikasi', 'diverifikasi_pada', 'catatan_verifikasi']);
        });
    }
};
