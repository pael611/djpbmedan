<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    use Notifiable;

    public const ROLES = ['ADMIN', 'SKKI', 'KEPALA_BIDANG', 'UMUM', 'PPA_I', 'PPA_II', 'PAPK'];

    protected $fillable = ['name', 'username', 'email', 'password', 'role', 'bidang_id'];

    protected $hidden = ['password', 'remember_token'];

    protected function casts(): array
    {
        return [
            'password' => 'hashed',
        ];
    }

    public function bidang(): BelongsTo
    {
        return $this->belongsTo(Bidang::class);
    }

    public function isAdministrator(): bool
    {
        return $this->role === 'ADMIN';
    }

    public function isSupervisor(): bool
    {
        return $this->role === 'SKKI';
    }

    /** Admin and SKKI supervisors can manage and perform final approval on all risk data. */
    public function isPrivileged(): bool
    {
        return $this->isAdministrator() || $this->isSupervisor();
    }

    /** Kepala Bidang bertindak sebagai validator tahap 1 (middleman) pada bidang masing-masing. */
    public function isKepalaBidang(): bool
    {
        return $this->role === 'KEPALA_BIDANG';
    }

    /** PIC Bidang adalah pengguna operasional pada tiap bidang selain Admin/SKKI/Kepala Bidang. */
    public function isPicBidang(): bool
    {
        return ! $this->isPrivileged() && ! $this->isKepalaBidang() && $this->bidang_id !== null;
    }

    /** Memastikan Kepala Bidang hanya dapat memvalidasi pengajuan dari bidangnya sendiri. */
    public function canValidateBidang(?int $bidangId): bool
    {
        return $this->isKepalaBidang()
            && $this->bidang_id !== null
            && $bidangId !== null
            && (int) $this->bidang_id === (int) $bidangId;
    }

    public function roleLabel(): string
    {
        if ($this->isAdministrator()) {
            return 'Admin';
        }

        if ($this->isSupervisor()) {
            return 'SKKI';
        }

        if ($this->isKepalaBidang()) {
            return 'Kepala Bidang' . ($this->bidang ? ' ' . $this->bidang->nama : '');
        }

        return $this->bidang ? 'PIC ' . $this->bidang->nama : (string) $this->role;
    }
}
