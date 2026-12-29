<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Support\Facades\Schema;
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

    /** Hak teknis pengelolaan sistem (delegasi Plt, impor profil, kunci periode). */
    public function canManageSystem(): bool
    {
        if (config('governance.strict_admin_skki_separation', false)) {
            return $this->isAdministrator();
        }

        return $this->isPrivileged();
    }

    /** Hak pengesahan substansi manajemen risiko (final approval). */
    public function canApproveRiskSubstantive(): bool
    {
        if (config('governance.strict_admin_skki_separation', false)) {
            return $this->isSupervisor();
        }

        return $this->isPrivileged();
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

    /**
     * Daftar bidang_id yang boleh divalidasi oleh user ini sebagai Kabid definitif maupun Plt aktif.
     *
     * @return array<int, int>
     */
    public function validatableBidangIds(): array
    {
        $ids = [];

        if ($this->isKepalaBidang() && $this->bidang_id !== null) {
            $ids[] = (int) $this->bidang_id;
        }

        if (Schema::hasTable('delegasi_kabid')) {
            $delegatedIds = DelegasiKabid::query()
                ->activeOn()
                ->where('delegate_user_id', $this->id)
                ->pluck('bidang_id')
                ->map(fn ($id) => (int) $id)
                ->all();

            $ids = array_values(array_unique(array_merge($ids, $delegatedIds)));
        }

        return $ids;
    }

    /** Bernilai true jika user adalah Kepala Bidang definitif atau Plt aktif di minimal satu bidang. */
    public function isValidatorForAnyBidang(): bool
    {
        return $this->validatableBidangIds() !== [];
    }

    /** Memastikan Kepala Bidang / Plt aktif hanya dapat memvalidasi pengajuan dari bidang wewenangnya. */
    public function canValidateBidang(?int $bidangId): bool
    {
        if ($bidangId === null) {
            return false;
        }

        return in_array((int) $bidangId, $this->validatableBidangIds(), true);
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
