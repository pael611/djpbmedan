<?php

return [
    /*
    |--------------------------------------------------------------------------
    | Pemisahan Wewenang Teknis (ADMIN) vs Substantif (SKKI)
    |--------------------------------------------------------------------------
    |
    | Jika false (default), ADMIN dan SKKI memiliki hak persetujuan akhir yang
    | sama agar kompatibel dengan instalasi satu pengelola. Aktifkan via
    | GOVERNANCE_STRICT_ADMIN_SKKI=true untuk memisahkan tugas secara ketat:
    | ADMIN hanya mengelola sistem/delegasi/periode, sedangkan SKKI menyetujui
    | substansi manajemen risiko.
    |
    */
    'strict_admin_skki_separation' => (bool) env('GOVERNANCE_STRICT_ADMIN_SKKI', false),
];
