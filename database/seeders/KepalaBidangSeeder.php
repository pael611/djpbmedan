<?php

namespace Database\Seeders;

use App\Models\Bidang;
use App\Models\User;
use Illuminate\Database\Seeder;

class KepalaBidangSeeder extends Seeder
{
    /**
     * Membuat atau memperbarui akun role KEPALA_BIDANG untuk seluruh bidang yang terdaftar
     * di tabel bidangs (mendukung 5, 6, atau lebih bidang secara dinamis).
     */
    public function run(): void
    {
        $bidangList = Bidang::query()->orderBy('id')->get();

        foreach ($bidangList as $bidang) {
            $slug = strtolower(preg_replace('/[^a-zA-Z0-9]+/', '_', (string) $bidang->kode) ?? (string) $bidang->id);
            $username = "kabid_{$slug}";

            User::query()->updateOrCreate(
                ['username' => $username],
                [
                    'name' => "Kepala Bidang {$bidang->nama}",
                    'email' => "{$username}@upr.test",
                    'password' => 'password',
                    'role' => 'KEPALA_BIDANG',
                    'bidang_id' => $bidang->id,
                ]
            );
        }
    }
}
