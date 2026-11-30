# PARIBAN — Pemantauan Risiko Berbasis Online

Sistem informasi manajemen risiko Unit Pemilik Risiko (UPR) untuk **Kantor Wilayah Direktorat Jenderal Perbendaharaan (Kanwil DJPb) Provinsi Sumatera Utara**, Kementerian Keuangan Republik Indonesia.

Aplikasi ini mendigitalisasi seluruh siklus pemantauan risiko—mulai dari pemetaan matriks 5×5, pengelolaan 10 kejadian risiko baku, pemantauan Indikator Risiko Utama (IRU) dan *Loss Event Database* (LED), pencatatan rencana & progres mitigasi, mekanisme persetujuan perubahan berjenjang, hingga ekspor otomatis dokumen rapat UPR dalam format PDF dan presentasi PowerPoint (`.pptx`).

## Fitur Utama

- **Dashboard Master & Bidang:**
  - Matriks Analisis Risiko 5×5 interaktif dengan pembeda visual **Downside Risk** (ikon bintang) dan **Upside Risk** (ikon oval).
  - Tabel **10 Daftar Kejadian Risiko** baku dengan perbandingan Nilai Awal Tahun (`Pxx`, dapat diperbarui *batch* khusus `ADMIN`) dan nilai kuartal aktif (`Qx`).
  - Tabel **Riwayat IRU 3 Tahun** (`Y-2`, `Y-1`, `Y`) lengkap dengan filter otomatis dan cetak Manual IRU PDF.
- **Pemantauan IRU & Kejadian LED/KLB:**
  - Evaluasi otomatis status IRU (*Aman*, *Waspada*, *Awas*) untuk polarisasi `minimize`, `maximize`, dan `stabilize`.
  - Saran tinjauan Level Kemungkinan (`LK + 1`) otomatis saat terdapat IRU Waspada/Awas atau kejadian LED terverifikasi tanpa mengubah LK aktif secara sepihak.
  - Pelacakan Kejadian Luar Biasa (KLB) dengan penanda keterlambatan pelaporan (> 1 hari).
- **Rencana & Progres Mitigasi + Validasi Bukti:**
  - Editor *rich-text* **Quill** yang disaring di sisi server menggunakan `App\Support\RichTextSanitizer` (`DOMDocument` + `LIBXML_NONET`) untuk mencegah XSS dan XXE.
  - Penyimpanan lampiran bukti pendukung di disk `local` (privat, di luar `public/`, validasi MIME & batas 10 MB) dengan otorisasi unduhan per bidang.
  - Antrean validasi bukti dan permintaan perubahan (`PermintaanPersetujuan`) oleh `ADMIN` atau `SKKI`.
- **Ekspor Dokumen Rapat UPR:**
  - **PDF:** Laporan Risiko (A4 landscape per bidang), Dashboard Master, dan Manual IRU (per indikator atau per kejadian risiko).
  - **PowerPoint (`.pptx`):** Slide presentasi gabungan Rapat UPR bertema Kemenkeu/DJPb, dilengkapi ikon Bintang/Oval berbasis PHP `GD` pada matriks 5×5, paginasi otomatis anti-terpotong, latar resmi `public/image/image.png`, dan slide penutup *Terima Kasih*.

## Hak Akses Pengguna (RBAC)

| Peran                                     | Cakupan Akses Utama                                                                                                                                                                       |
| ----------------------------------------- | ----------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------- |
| `ADMIN`                                 | Kendali penuh seluruh bidang, ubah Nilai Awal (`Pxx`), persetujuan perubahan & validasi bukti, serta ekspor seluruh PDF dan Slide PPTX Rapat UPR.                                       |
| `SKKI`                                  | Akses Dashboard Master lintas bidang, pengelolaan risiko/rekomendasi/IRU/LED langsung, persetujuan perubahan & validasi bukti, serta ekspor PDF Dashboard & Manual IRU.                   |
| `UMUM`, `PPA_I`, `PPA_II`, `PAPK` | Akses terisolasi pada bidang masing-masing (`Dashboard Bidang`), tambah risiko/IRU/LED/mitigasi (wajib lampiran bukti privat), dan pengajuan ubah/hapus melalui persetujuan ADMIN/SKKI. |

## Tech Stack

- **Backend:** PHP `^8.3`, Laravel `^13.17`
- **Frontend:** Blade, Tailwind CSS `^4.0`, Vite `^8.0`, Quill Editor
- **Ekspor Dokumen:** `barryvdh/laravel-dompdf`, `phpoffice/phppresentation` `^1.2`, `phpoffice/phpspreadsheet` `^3.10.8`, ekstensi PHP `gd`
- **Pengujian & Kualitas Kode:** PHPUnit `^12.5`, Laravel Pint `^1.27`

## Instalasi Lokal (Pengembangan)

Pastikan PHP 8.3+ (ekstensi `gd`, `zip`, `xml`, `dom`, `mbstring`, `pdo`), Composer, dan Node.js sudah terpasang.

```bash
git clone <url-repository>
cd djpbmedan
composer install
npm install
cp .env.example .env
php artisan key:generate
```

Atur koneksi basis data pada `.env`, lalu jalankan migrasi dan *build* aset:

```bash
php artisan migrate --seed
npm run build
php artisan serve
```

## Pengujian Otomatis

Seluruh fitur inti, otorisasi peran, ekspor PDF/PPTX, dan penguatan keamanan diverifikasi melalui PHPUnit (**85 test lulus / 428 assertions**):

```bash
php artisan test
```

## Keamanan Aplikasi

- Middleware global `SecurityHeaders` (`X-Frame-Options: SAMEORIGIN`, `X-Content-Type-Options: nosniff`, `Referrer-Policy`, `Permissions-Policy`, serta `Strict-Transport-Security` pada HTTPS produksi).
- Pemaksaan skema HTTPS pada lingkungan produksi (`URL::forceScheme('https')`).
- Pembatasan percobaan login (`throttle:login`, maksimal 5 percobaan gagal per menit per kombinasi `username` + IP).
- Sanitasi HTML *rich-text* (`RichTextSanitizer`) dan isolasi berkas bukti pada disk privat (`local`).

## Deployment Produksi (VPS Ubuntu)

Pastikan berkas aset `public/image/Logo.png` dan `public/image/image.png` tersedia, paket `unzip` terpasang, serta `.env` produksi menggunakan `APP_ENV=production`, `APP_DEBUG=false`, `APP_URL=https://...`, `SESSION_SECURE_COOKIE=true`, `SESSION_ENCRYPT=true`, dan `LOG_CHANNEL=daily`.

```bash
cd /var/www/djpbmedan
git pull origin main
composer install --no-dev --optimize-autoloader --prefer-dist --no-interaction --no-scripts
npm ci && npm run build
php artisan migrate --force

sudo chown -R ubuntu:www-data /var/www/djpbmedan
sudo chown -R www-data:www-data /var/www/djpbmedan/storage /var/www/djpbmedan/bootstrap/cache
sudo chmod -R 775 /var/www/djpbmedan/storage /var/www/djpbmedan/bootstrap/cache
chmod 600 /var/www/djpbmedan/.env

sudo rm -f /var/www/djpbmedan/bootstrap/cache/*.php
sudo -u www-data php artisan package:discover --ansi
sudo -u www-data php artisan optimize
```

## Lisensi & Kepemilikan

Aplikasi internal untuk pengelolaan manajemen risiko pada **Kanwil DJPb Provinsi Sumatera Utara — Kementerian Keuangan Republik Indonesia**.
