# PARIBAN — Pemantauan Risiko Berbasis Online

Aplikasi manajemen risiko Unit Pemilik Risiko (UPR) untuk **Kantor Wilayah Direktorat Jenderal Perbendaharaan (Kanwil DJPb) Provinsi Sumatera Utara**, Kementerian Keuangan Republik Indonesia.

PARIBAN mendukung digitalisasi siklus pemantauan risiko—mulai dari pemetaan matriks 5×5, pengelolaan daftar kejadian risiko baku, pemantauan Indikator Risiko Utama (IRU) dan *Loss Event Database* (LED), pencatatan rencana serta progres mitigasi, persetujuan perubahan berjenjang, hingga ekspor bahan rapat UPR dalam format PDF dan presentasi PowerPoint (`.pptx`).

## Fitur Utama

- **Dashboard Pemantauan & Matriks 5×5:** Visualisasi peta risiko interaktif (*Downside Risk* dan *Upside Risk*), daftar 10 kejadian risiko baku beserta nilai awal tahun dan nilai kuartal berjalan, serta riwayat IRU 3 tahun.
- **Pemantauan IRU & Kejadian LED/KLB:** Evaluasi status indikator secara otomatis (*Aman*, *Waspada*, *Awas*), saran tinjauan Level Kemungkinan, serta pencatatan kejadian kerugian dan Kejadian Luar Biasa (KLB).
- **Mitigasi & Alur Persetujuan:** Editor *rich-text* untuk rencana dan progres mitigasi, pengelolaan lampiran bukti pendukung terproteksi, serta mekanisme validasi dan persetujuan perubahan oleh pengelola berwenang.
- **Ekspor Dokumen Rapat UPR:** Generasi laporan PDF (Laporan Risiko, Dashboard Master, Manual IRU) serta slide presentasi PowerPoint (`.pptx`) secara otomatis.

## Peran Pengguna

Aplikasi menerapkan kontrol akses berbasis peran (*Role-Based Access Control*) yang memisahkan kewenangan **Administrator**, **Supervisor/Kepatuhan Internal**, dan **Pengguna Bidang** dengan isolasi data per unit kerja.

## Tech Stack

- **Backend:** PHP 8.3+, Laravel 13
- **Frontend:** Blade, Tailwind CSS 4, Vite, Quill Editor
- **Ekspor Dokumen:** DomPDF, PHPPresentation, PHP GD
- **Pengujian:** PHPUnit

## Instalasi Lokal (Pengembangan)

Pastikan PHP 8.3+ (beserta ekstensi standar Laravel, `gd`, dan `zip`), Composer, serta Node.js telah terpasang pada lingkungan lokal Anda.

```bash
git clone <url-repository>
cd <folder-project>
composer install
npm install
cp .env.example .env
php artisan key:generate
```

Sesuaikan konfigurasi basis data pada berkas `.env`, lalu jalankan migrasi dan kompilasi aset:

```bash
php artisan migrate --seed
npm run build
php artisan serve
```

## Pengujian

Untuk memverifikasi fungsionalitas dan keamanan aplikasi secara otomatis di lingkungan pengembangan:

```bash
php artisan test
```

## Keamanan

Aplikasi ini menerapkan perlindungan standar aplikasi web modern, meliputi isolasi akses berbasis peran, sanitasi masukan *rich-text*, penyimpanan bukti terproteksi, *HTTP security headers*, pembatasan percobaan autentikasi, serta dukungan enkripsi HTTPS pada lingkungan produksi.

> Panduan konfigurasi server, prosedur *deployment* produksi, serta pengelolaan kredensial disimpan pada dokumentasi operasional internal.

## Lisensi & Kepemilikan

Aplikasi internal untuk pengelolaan manajemen risiko pada **Kanwil DJPb Provinsi Sumatera Utara — Kementerian Keuangan Republik Indonesia**.
