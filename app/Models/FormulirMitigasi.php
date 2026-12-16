<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class FormulirMitigasi extends Model
{
    protected $table = 'formulir_mitigasi';

    public const OPSI_MITIGASI = [
        'Mengurangi KEMUNGKINAN Terjadinya Risiko',
        'Menurunkan DAMPAK Risiko',
        'Mengurangi KEMUNGKINAN & Menurunkan DAMPAK',
        'Eksploitasi Risiko',
        'Berbagi Risiko',
        'Menghindari Risiko',
        'Menerima Risiko',
    ];

    protected $fillable = [
        'risiko_id',
        'opsi_mitigasi',
        'rencana_aksi',
        'output',
        'target',
        'kendala',
        'sumber_daya',
        'jadwal_implementasi',
        'penanggung_jawab',
        'status_verifikasi',
        'catatan_verifikasi',
        'diisi_oleh',
        'diverifikasi_oleh',
        'diverifikasi_pada',
        'disetujui_kabid_oleh',
        'disetujui_kabid_pada',
        'catatan_kabid',
    ];

    protected function casts(): array
    {
        return [
            'diverifikasi_pada' => 'datetime',
            'disetujui_kabid_pada' => 'datetime',
        ];
    }

    public function risiko(): BelongsTo
    {
        return $this->belongsTo(Risiko::class);
    }

    public function pengisi(): BelongsTo
    {
        return $this->belongsTo(User::class, 'diisi_oleh');
    }

    public function verifikator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'diverifikasi_oleh');
    }

    public function disetujuiKabidOleh(): BelongsTo
    {
        return $this->belongsTo(User::class, 'disetujui_kabid_oleh');
    }
}
