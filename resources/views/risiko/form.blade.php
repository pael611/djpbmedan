@extends('layouts.app')
@section('title', $risiko->exists ? 'Ubah Risiko' : 'Input Kejadian Risiko Baru')
@section('content')
    @php
        $selectedKejadian = old('kejadian_risiko', $risiko->kejadian_risiko);
        $daftarKejadian = \App\Models\Risiko::DAFTAR_KEJADIAN_RISIKO;
        $sasaranTerpilih = old('sasaran', $risiko->sasaran ?: \App\Models\Risiko::sasaranUntuk($selectedKejadian));
        $tahunForm = (int) old('tahun', $risiko->tahun ?? now()->year);
        $triwulanForm = (int) old('triwulan', $risiko->triwulan ?? now()->quarter);
        $labelTriwulan = [
            1 => 'Triwulan I (Jan–Mar)',
            2 => 'Triwulan II (Apr–Jun)',
            3 => 'Triwulan III (Jul–Sep)',
            4 => 'Triwulan IV (Okt–Des)',
        ];

        $labelKemungkinan = [
            1 => '1 | Sangat Jarang',
            2 => '2 | Jarang',
            3 => '3 | Kadang Terjadi',
            4 => '4 | Sering Terjadi',
            5 => '5 | Hampir Pasti',
        ];
        $labelDampak = [
            1 => '1 | Tidak Signifikan',
            2 => '2 | Minor',
            3 => '3 | Moderat',
            4 => '4 | Signifikan',
            5 => '5 | Sangat Signifikan',
        ];

        $inputClass =
            'w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900 focus:border-[#005FAC] focus:outline-none focus:ring-2 focus:ring-[#005FAC]/15';
    @endphp

    <div class="mx-auto max-w-3xl space-y-5">
        <div class="flex flex-wrap items-end justify-between gap-3">
            <div>
                <a href="{{ route('risiko.index') }}"
                    class="inline-flex items-center gap-1 text-xs font-medium text-slate-500 transition hover:text-[#005FAC]">
                    &larr; Kembali ke Daftar Kejadian Risiko
                </a>
                <h1 class="mt-1.5 text-2xl font-bold tracking-tight text-[#005FAC]">{{ $risiko->exists ? 'Ubah' : 'Input' }}
                    Kejadian Risiko</h1>
                <p class="mt-0.5 text-sm text-slate-500">Formulir rapat awal tahun untuk menambah kejadian risiko baru
                    beserta prioritas, nilai awal tahun, dan ketetapan IRU.</p>
            </div>
            <a href="{{ route('risiko.penetapan', ['tahun' => $tahunForm]) }}"
                class="inline-flex h-9 items-center rounded-lg border border-slate-300 bg-white px-3.5 text-xs font-semibold text-slate-700 transition hover:bg-slate-50">
                Penetapan &amp; Assign Tahunan
            </a>
        </div>

        <form method="POST" action="{{ $risiko->exists ? route('risiko.update', $risiko) : route('risiko.store') }}"
            class="space-y-6 rounded-xl border border-slate-200 bg-white p-5 sm:p-6">
            @csrf
            @if ($risiko->exists)
                @method('PUT')
            @endif

            {{-- Bagian 1: Identitas Kejadian Risiko (a, b, c, d) --}}
            <div class="space-y-4">
                <h2 class="text-sm font-bold text-[#005FAC]">1. Informasi Kejadian Risiko</h2>

                <div>
                    <label for="kejadian_risiko" class="mb-1 block text-sm font-medium text-slate-700">a. Nama Kejadian
                        Risiko</label>
                    <input id="kejadian_risiko" name="kejadian_risiko" type="text" list="preset-kejadian-risiko"
                        value="{{ $selectedKejadian }}" required maxlength="255"
                        placeholder="Ketik nama kejadian risiko baru atau pilih dari daftar preset…"
                        class="{{ $inputClass }}">
                    <datalist id="preset-kejadian-risiko">
                        @foreach ($daftarKejadian as $nomor => $namaKejadian)
                            @php $profil = \App\Models\Risiko::profilUntuk($namaKejadian); @endphp
                            <option value="{{ $namaKejadian }}"
                                data-bidang="{{ \App\Models\Risiko::bidangKodeUntuk($namaKejadian) }}"
                                data-sasaran="{{ \App\Models\Risiko::sasaranUntuk($namaKejadian) }}"
                                data-jenis="{{ $profil['jenis_risiko'] ?? 'downside' }}"
                                data-area-urutan="{{ $profil['bobot_area_dampak'] ?? '' }}"
                                data-kategori="{{ $profil['kategori_risiko'] ?? '' }}"
                                data-lk="{{ $profil['level_kemungkinan'] ?? '' }}"
                                data-ld="{{ $profil['level_dampak'] ?? '' }}"
                                data-besaran-awal="{{ $profil['besaran_awal_2026'] ?? '' }}">
                            </option>
                        @endforeach
                    </datalist>
                    <p class="mt-1 text-xs text-slate-500">Anda dapat mengetik nama kejadian risiko baru hasil rapat awal
                        tahun, atau memilih dari daftar saran agar kolom terkait terisi otomatis.</p>
                </div>

                <div>
                    <label for="bidang_id" class="mb-1 block text-sm font-medium text-slate-700">b. Bidang Penanggung
                        Jawab</label>
                    <select id="bidang_id" name="bidang_id" class="{{ $inputClass }}" required>
                        @foreach ($bidangList as $b)
                            <option value="{{ $b->id }}" data-kode="{{ $b->kode }}"
                                @selected(old('bidang_id', $risiko->bidang_id) == $b->id)>{{ $b->nama }}</option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label for="sasaran" class="mb-1 block text-sm font-medium text-slate-700">c. Sasaran
                        Organisasi</label>
                    <textarea id="sasaran" name="sasaran" rows="2" required
                        placeholder="Tuliskan sasaran organisasi yang terkait dengan kejadian risiko ini…" class="{{ $inputClass }}">{{ $sasaranTerpilih }}</textarea>
                </div>

                <div>
                    <label for="jenis_risiko" class="mb-1 block text-sm font-medium text-slate-700">d. Jenis Risiko</label>
                    <select id="jenis_risiko" name="jenis_risiko" class="{{ $inputClass }}" required>
                        @foreach (\App\Models\Risiko::JENIS_RISIKO as $jenis => $label)
                            <option value="{{ $jenis }}" @selected(old('jenis_risiko', $risiko->jenis_risiko) === $jenis)>{{ $label }}</option>
                        @endforeach
                    </select>
                    <p class="mt-1.5 text-xs leading-relaxed text-slate-500">
                        <strong>Downside Risk</strong> adalah risiko berdampak negatif yang menghambat pencapaian sasaran;
                        <strong>Upside Risk</strong> adalah peluang berdampak positif yang meningkatkan pencapaian sasaran.
                    </p>
                </div>
            </div>

            {{-- Bagian 2: Penilaian Level, Kriteria Low Frequency Event, LR & Residual Harapan --}}
            @php
                $kriteriaTerpilih = collect(old('kriteria_kemungkinan', $risiko->kriteria_kemungkinan ?? []))
                    ->map(fn($v) => (int) $v)
                    ->all();
            @endphp
            <div class="space-y-4 border-t border-slate-100 pt-5">
                <h2 class="text-sm font-bold text-[#005FAC]">2. Penilaian Level Risiko, Penentuan LR &amp; Risiko Residual
                    Harapan</h2>

                {{-- Panduan Sistematis Tabel 2.2 Kriteria Kemungkinan (Low Frequency Event) --}}
                <div class="rounded-xl border border-[#005FAC]/25 bg-[#F8FAFC] p-4" data-lfe-calculator>
                    <input type="hidden" name="kriteria_kemungkinan_submitted" value="1">
                    <div class="flex flex-wrap items-start justify-between gap-2">
                        <div>
                            <div class="flex items-center gap-2">
                                <span class="h-3.5 w-1 rounded-full bg-[#FAB715]"></span>
                                <h3 class="text-xs font-bold text-[#005FAC]">Penentuan Sistematis Level Kemungkinan
                                    (Kriteria Low Frequency Event)</h3>
                            </div>
                            <p class="mt-0.5 text-[11px] text-slate-600">
                                Centang kriteria historis yang <strong>Terpenuhi</strong>. Sistem otomatis menentukan level
                                kemungkinan tertinggi yang terpenuhi dan menghitung Level Risiko (LR).
                            </p>
                        </div>
                        <button type="button" id="btn-terapkan-lfe"
                            class="inline-flex h-8 items-center rounded-lg bg-[#005FAC] px-3 text-xs font-semibold text-white transition hover:bg-[#004b8a]">
                            Terapkan ke LK &amp; Penjelasan LK
                        </button>
                    </div>

                    <div class="mt-3 overflow-x-auto rounded-lg border border-slate-200 bg-white">
                        <table class="w-full border-collapse text-xs">
                            <thead>
                                <tr class="bg-[#005FAC] text-white">
                                    <th class="border-b border-r border-white/20 px-2.5 py-2 text-left font-semibold">Level
                                        Kemungkinan</th>
                                    <th class="border-b border-r border-white/20 px-2.5 py-2 text-left font-semibold">
                                        Kriteria Low Frequency Event</th>
                                    <th class="w-36 border-b border-white/20 px-2.5 py-2 text-center font-semibold">
                                        Pemenuhan Kriteria</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-200">
                                @foreach (\App\Models\Risiko::KRITERIA_LOW_FREQUENCY_EVENT as $lvl => $info)
                                    @php
                                        $checkedLfe = in_array($lvl, $kriteriaTerpilih, true);
                                    @endphp
                                    <tr data-lfe-row="{{ $lvl }}" class="transition-colors">
                                        <td class="border-r border-slate-200 px-2.5 py-2 font-semibold text-slate-800">
                                            {{ $info['label'] }} ({{ $lvl }})
                                        </td>
                                        <td class="border-r border-slate-200 px-2.5 py-2 text-slate-700">
                                            {{ $info['kriteria'] }}
                                        </td>
                                        <td class="px-2.5 py-2 text-center">
                                            <label class="inline-flex cursor-pointer items-center gap-1.5 font-semibold">
                                                <input type="checkbox" name="kriteria_kemungkinan[]"
                                                    value="{{ $lvl }}" data-lfe-check="{{ $lvl }}"
                                                    data-lfe-label="{{ $info['label'] }}"
                                                    data-lfe-kriteria="{{ $info['kriteria'] }}"
                                                    @checked($checkedLfe) class="h-4 w-4 accent-[#005FAC]">
                                                <span data-lfe-status="{{ $lvl }}"
                                                    class="{{ $checkedLfe ? 'text-[#005FAC]' : 'text-slate-400' }}">
                                                    {{ $checkedLfe ? 'Terpenuhi' : 'Tidak terpenuhi' }}
                                                </span>
                                            </label>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>

                    <div id="lfe-summary"
                        class="mt-2.5 rounded-lg border border-slate-200 bg-white px-3 py-2 text-xs text-slate-700">
                        Belum ada kriteria yang dicentang. Centang kriteria yang terpenuhi atau pilih LK dan LD secara
                        langsung di bawah.
                    </div>
                </div>

                <div class="grid gap-4 sm:grid-cols-2">
                    <div>
                        <label for="k" class="mb-1 block text-sm font-medium text-slate-700">e. Keputusan Level
                            Kemungkinan (LK)</label>
                        <select id="k" name="level_kemungkinan" class="{{ $inputClass }}" required>
                            @for ($i = 1; $i <= 5; $i++)
                                <option value="{{ $i }}" @selected(old('level_kemungkinan', $risiko->level_kemungkinan ?? 1) == $i)>
                                    {{ $labelKemungkinan[$i] }}</option>
                            @endfor
                        </select>
                    </div>
                    <div>
                        <label for="d" class="mb-1 block text-sm font-medium text-slate-700">e. Keputusan Level
                            Dampak (LD)</label>
                        <select id="d" name="level_dampak" class="{{ $inputClass }}" required>
                            @for ($i = 1; $i <= 5; $i++)
                                <option value="{{ $i }}" @selected(old('level_dampak', $risiko->level_dampak ?? 1) == $i)>{{ $labelDampak[$i] }}
                                </option>
                            @endfor
                        </select>
                    </div>
                </div>

                <div
                    class="flex flex-wrap items-center justify-between gap-2 rounded-lg border border-slate-200 bg-slate-50 px-4 py-2.5 text-sm">
                    <span class="text-slate-600">Hasil Besaran Risiko, Level Risiko (LR) &amp; Selera</span>
                    <span class="inline-flex items-center gap-2 font-bold text-slate-900">
                        <span id="preview-dot" class="h-3 w-3 rounded-full"></span>
                        <span id="preview"></span>
                    </span>
                </div>

                {{-- Risiko Residual Harapan (Target Pasca-Mitigasi) --}}
                <div class="rounded-xl border border-slate-200 bg-slate-50/70 p-4">
                    <div class="mb-2.5 flex flex-wrap items-center justify-between gap-2">
                        <div>
                            <h3 class="text-xs font-bold text-[#005FAC]">Risiko Residual Harapan (Target Pasca-Mitigasi)
                            </h3>
                            <p class="text-[11px] text-slate-500">Diisi Admin sebagai target penurunan risiko akhir tahun.
                                Otomatis tampil di kolom terakhir Dashboard Master &amp; PDF Profil.</p>
                        </div>
                        <span
                            class="inline-flex items-center gap-1.5 rounded-lg border border-slate-200 bg-white px-2.5 py-1 text-xs font-bold text-slate-800">
                            <span id="residual-preview-dot" class="h-2.5 w-2.5 rounded-full bg-slate-300"></span>
                            <span id="residual-preview">Belum diisi</span>
                        </span>
                    </div>
                    <div class="grid gap-3 sm:grid-cols-3">
                        <div>
                            <label for="residual_lk" class="mb-1 block text-xs font-medium text-slate-700">Residual LK
                                (Kemungkinan)</label>
                            <select id="residual_lk" name="residual_lk" class="{{ $inputClass }}">
                                <option value="">Tidak diisi</option>
                                @for ($i = 1; $i <= 5; $i++)
                                    <option value="{{ $i }}" @selected((int) old('residual_lk', $risiko->residual_lk) === $i)>
                                        {{ $labelKemungkinan[$i] }}</option>
                                @endfor
                            </select>
                        </div>
                        <div>
                            <label for="residual_ld" class="mb-1 block text-xs font-medium text-slate-700">Residual LD
                                (Dampak)</label>
                            <select id="residual_ld" name="residual_ld" class="{{ $inputClass }}">
                                <option value="">Tidak diisi</option>
                                @for ($i = 1; $i <= 5; $i++)
                                    <option value="{{ $i }}" @selected((int) old('residual_ld', $risiko->residual_ld) === $i)>
                                        {{ $labelDampak[$i] }}</option>
                                @endfor
                            </select>
                        </div>
                        <div>
                            <label for="residual_lr_display"
                                class="mb-1 block text-xs font-medium text-slate-700">Residual LR (Otomatis)</label>
                            <input id="residual_lr_display" type="text" readonly
                                value="{{ $risiko->residual_lr ? 'LR 0' . $risiko->residual_lr : '-' }}"
                                class="w-full rounded-lg border border-slate-200 bg-slate-100 px-3 py-2 text-sm font-semibold text-slate-700">
                        </div>
                    </div>
                </div>

                <div class="grid gap-4 sm:grid-cols-2">
                    <div>
                        <label for="tahun" class="mb-1 block text-sm font-medium text-slate-700">f. Tahun Berlaku (1
                            Tahun / 4 Triwulan)</label>
                        <input id="tahun" type="number" name="tahun" min="2020" max="2100"
                            value="{{ $tahunForm }}" class="{{ $inputClass }}" required>
                    </div>
                    <div>
                        <label for="triwulan" class="mb-1 block text-sm font-medium text-slate-700">Triwulan Input</label>
                        <select id="triwulan" name="triwulan" class="{{ $inputClass }}" required>
                            @foreach ($labelTriwulan as $tw => $namaTw)
                                <option value="{{ $tw }}" @selected($triwulanForm === $tw)>{{ $namaTw }}
                                </option>
                            @endforeach
                        </select>
                    </div>
                </div>

                <div>
                    <label class="inline-flex cursor-pointer items-center gap-2 text-sm text-slate-700">
                        <input type="hidden" name="is_aktif" value="0">
                        <input type="checkbox" name="is_aktif" value="1" @checked(old('is_aktif', $risiko->is_aktif ?? true))
                            class="h-4 w-4 accent-[#005FAC]">
                        <span>Aktif berlaku pada tahun terpilih</span>
                    </label>
                </div>
            </div>

            {{-- Bagian 3: Prioritas Mitigasi & Nilai Awal Tahun P(tahun) (g, h, i, j) --}}
            <div class="space-y-4 border-t border-slate-100 pt-5">
                <h2 class="text-sm font-bold text-[#005FAC]">3. Prioritas Mitigasi &amp; Nilai Awal Tahun</h2>

                <div class="grid gap-4 sm:grid-cols-2">
                    <div>
                        <label for="bobot_area_dampak" class="mb-1 block text-sm font-medium text-slate-700">g. Area
                            Dampak (7 Level Prioritas)</label>
                        <select id="bobot_area_dampak" name="bobot_area_dampak" class="{{ $inputClass }}">
                            <option value="">Tidak dipilih</option>
                            @foreach (\App\Models\Risiko::AREA_DAMPAK as $urutan => $namaArea)
                                <option value="{{ $urutan }}" @selected((int) old('bobot_area_dampak', $risiko->bobot_area_dampak) === $urutan)>
                                    {{ $urutan }}. {{ $namaArea }}
                                </option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label for="kategori_risiko" class="mb-1 block text-sm font-medium text-slate-700">h. Prioritas
                            Kategori Risiko (6 Level)</label>
                        <select id="kategori_risiko" name="kategori_risiko" class="{{ $inputClass }}">
                            <option value="">Tidak dipilih</option>
                            @foreach (\App\Models\Risiko::KATEGORI_RISIKO as $kategori => $urutan)
                                <option value="{{ $kategori }}" @selected(old('kategori_risiko', $risiko->kategori_risiko) === $kategori)>
                                    {{ $urutan }}. Risiko {{ $kategori }}
                                </option>
                            @endforeach
                        </select>
                    </div>
                </div>

                <div class="grid gap-4 sm:grid-cols-2">
                    <div>
                        <label for="urutan_judgement" class="mb-1 block text-sm font-medium text-slate-700">i. Urutan
                            Judgement Pimpinan UPR (Opsional)</label>
                        <input id="urutan_judgement" type="number" name="urutan_judgement" min="1"
                            max="100" placeholder="Diisi jika besaran, area, &amp; kategori sama"
                            value="{{ old('urutan_judgement', $risiko->urutan_judgement) }}"
                            class="{{ $inputClass }}">
                    </div>
                    <div>
                        <label for="nilai_tahun_sebelumnya" class="mb-1 block text-sm font-medium text-slate-700">
                            j. Nilai Besaran <span id="label-pxx">P{{ substr((string) $tahunForm, -2) }}</span> (Skala
                            1–25, Opsional)
                        </label>
                        <input id="nilai_tahun_sebelumnya" type="number" name="nilai_tahun_sebelumnya" min="1"
                            max="25" placeholder="Nilai besaran awal tahun (opsional)"
                            value="{{ old('nilai_tahun_sebelumnya', $nilaiAwalTahun ?? $risiko->nilai_tahun_sebelumnya) }}"
                            class="{{ $inputClass }}">
                    </div>
                </div>
            </div>

            {{-- Bagian 4: Penetapan Nilai IRU Langsung (saat tambah risiko baru) --}}
            @unless ($risiko->exists)
                <div class="space-y-4 border-t border-slate-100 pt-5" data-inline-iru>
                    <div>
                        <h2 class="text-sm font-bold text-[#005FAC]">4. Penetapan Nilai IRU Awal Tahun (Opsional di sini /
                            Wajib sebelum aktif)</h2>
                        <p class="mt-0.5 text-xs text-slate-500">Isi langsung indikator IRU agar kejadian risiko siap
                            ditugaskan ke bidang.</p>
                    </div>
                    <div class="grid gap-4 sm:grid-cols-3">
                        <div class="sm:col-span-2">
                            <label for="iru_nama_indikator" class="mb-1 block text-xs font-medium text-slate-700">Nama
                                Indikator IRU</label>
                            <input id="iru_nama_indikator" name="iru_nama_indikator" type="text" maxlength="150"
                                value="{{ old('iru_nama_indikator') }}"
                                placeholder="Contoh: Persentase ketepatan revisi DIPA" class="{{ $inputClass }}">
                        </div>
                        <div>
                            <label for="iru_satuan" class="mb-1 block text-xs font-medium text-slate-700">Satuan</label>
                            <input id="iru_satuan" name="iru_satuan" type="text" maxlength="50"
                                value="{{ old('iru_satuan') }}" placeholder="%, jumlah, hari" class="{{ $inputClass }}">
                        </div>
                        <div>
                            <label for="iru_polarisasi"
                                class="mb-1 block text-xs font-medium text-slate-700">Polarisasi</label>
                            <select id="iru_polarisasi" name="iru_polarisasi" class="{{ $inputClass }}">
                                <option value="minimize" @selected(old('iru_polarisasi', 'minimize') === 'minimize')>Minimize (BM &amp; BA)</option>
                                <option value="maximize" @selected(old('iru_polarisasi') === 'maximize')>Maximize (BM &amp; BB)</option>
                                <option value="stabilize" @selected(old('iru_polarisasi') === 'stabilize')>Stabilize (BM A/B, BA, BB)</option>
                            </select>
                        </div>
                        <div>
                            <label for="iru_batas_aman" class="mb-1 block text-xs font-medium text-slate-700">BM (Batas
                                Aman)</label>
                            <input id="iru_batas_aman" name="iru_batas_aman" type="number" step="any"
                                value="{{ old('iru_batas_aman') }}" class="{{ $inputClass }}">
                        </div>
                        <div>
                            <label for="iru_batas_atas" class="mb-1 block text-xs font-medium text-slate-700">BA (Batas
                                Atas)</label>
                            <input id="iru_batas_atas" name="iru_batas_atas" type="number" step="any"
                                value="{{ old('iru_batas_atas') }}" class="{{ $inputClass }}">
                        </div>
                        <div>
                            <label for="iru_batas_bawah" class="mb-1 block text-xs font-medium text-slate-700">BB (Batas
                                Bawah)</label>
                            <input id="iru_batas_bawah" name="iru_batas_bawah" type="number" step="any"
                                value="{{ old('iru_batas_bawah') }}" class="{{ $inputClass }}">
                        </div>
                    </div>
                </div>
            @endunless

            {{-- Tombol Aksi --}}
            <details class="rounded-xl border border-slate-200 bg-slate-50/70 p-4">
                <summary class="cursor-pointer text-sm font-semibold text-[#005FAC]">
                    Detail Naratif Profil Risiko (Opsional, untuk Export PDF Profil 18 Kolom)
                </summary>
                <div class="mt-3 grid gap-3 md:grid-cols-2">
                    <label class="block text-xs font-medium text-slate-600">Penyebab Risiko
                        <textarea name="penyebab" rows="3" placeholder="Uraikan faktor penyebab terjadinya risiko..."
                            class="mt-1 w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-800 focus:border-[#005FAC] focus:outline-none">{{ old('penyebab', $risiko->penyebab) }}</textarea>
                    </label>
                    <label class="block text-xs font-medium text-slate-600">Sistem Pengendalian yang Dilaksanakan
                        <textarea name="sistem_pengendalian" rows="3"
                            placeholder="Tuliskan peraturan / SOP / pengendalian yang sudah berjalan..."
                            class="mt-1 w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-800 focus:border-[#005FAC] focus:outline-none">{{ old('sistem_pengendalian', $risiko->sistem_pengendalian) }}</textarea>
                    </label>
                    <label class="block text-xs font-medium text-slate-600">Penjelasan Kemungkinan (LK)
                        <textarea name="penjelasan_lk" rows="3"
                            placeholder="Dasar penetapan level kemungkinan (probabilitas/frekuensi)..."
                            class="mt-1 w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-800 focus:border-[#005FAC] focus:outline-none">{{ old('penjelasan_lk', $risiko->penjelasan_lk) }}</textarea>
                    </label>
                    <label class="block text-xs font-medium text-slate-600">Penjelasan Dampak (LD)
                        <textarea name="penjelasan_ld" rows="3" placeholder="Dasar penetapan level dampak terhadap kinerja/reputasi..."
                            class="mt-1 w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-800 focus:border-[#005FAC] focus:outline-none">{{ old('penjelasan_ld', $risiko->penjelasan_ld) }}</textarea>
                    </label>
                </div>
            </details>

            <div class="flex items-center gap-3 border-t border-slate-100 pt-5">
                <button type="submit"
                    class="rounded-lg bg-[#005FAC] px-5 py-2 text-sm font-semibold text-white transition hover:bg-[#004b8a]">
                    Simpan Risiko
                </button>
                <a href="{{ url()->previous() }}"
                    class="rounded-lg border border-slate-300 bg-white px-5 py-2 text-sm font-medium text-slate-700 transition hover:bg-slate-50">
                    Batal
                </a>
            </div>
        </form>
    </div>

    <script>
        const matriksBesaranRisiko = [
            [1, 5, 10, 15, 20],
            [2, 6, 11, 16, 21],
            [3, 8, 13, 18, 23],
            [4, 9, 14, 19, 24],
            [7, 12, 17, 22, 25],
        ];

        function hitungBesaranRisiko(kemungkinan, dampak) {
            return matriksBesaranRisiko[kemungkinan - 1][dampak - 1];
        }

        const warna = b => b >= 20 ? ['#B71C1C', 'Sangat Tinggi · Risiko Utama'] :
            b >= 16 ? ['#E65100', 'Tinggi · Risiko Utama'] :
            b >= 12 ? ['#F9A825', 'Sedang · Risiko Utama'] :
            b >= 6 ? ['#1B5E20', 'Rendah · Area Penerimaan'] : ['#0D47A1', 'Sangat Rendah · Area Penerimaan'];

        function hitungLevelRisiko(besaran) {
            if (besaran >= 20) return 5;
            if (besaran >= 16) return 4;
            if (besaran >= 12) return 3;
            if (besaran >= 6) return 2;
            return 1;
        }

        function hitung() {
            const kemungkinan = Number(document.getElementById('k').value);
            const dampak = Number(document.getElementById('d').value);
            const b = hitungBesaranRisiko(kemungkinan, dampak);
            const lr = hitungLevelRisiko(b);
            const [bg, label] = warna(b);
            const el = document.getElementById('preview');
            const dot = document.getElementById('preview-dot');
            el.textContent = 'Besaran ' + b + ' · LR 0' + lr + ' | ' + label;
            if (dot) dot.style.backgroundColor = bg;
        }

        function hitungResidual() {
            const lkEl = document.getElementById('residual_lk');
            const ldEl = document.getElementById('residual_ld');
            const lrDisplay = document.getElementById('residual_lr_display');
            const prev = document.getElementById('residual-preview');
            const dot = document.getElementById('residual-preview-dot');
            if (!lkEl || !ldEl) return;
            const lk = Number(lkEl.value);
            const ld = Number(ldEl.value);
            if (lk >= 1 && lk <= 5 && ld >= 1 && ld <= 5) {
                const b = hitungBesaranRisiko(lk, ld);
                const lr = hitungLevelRisiko(b);
                const [bg, label] = warna(b);
                if (lrDisplay) lrDisplay.value = 'LR 0' + lr;
                if (prev) prev.textContent = 'Besaran ' + b + ' · LR 0' + lr + ' (' + label.split(' · ')[0] + ')';
                if (dot) dot.style.backgroundColor = bg;
            } else {
                if (lrDisplay) lrDisplay.value = '-';
                if (prev) prev.textContent = 'Belum diisi';
                if (dot) dot.style.backgroundColor = '#CBD5E1';
            }
        }

        function syncLfeCalculator() {
            const checks = Array.from(document.querySelectorAll('[data-lfe-check]'));
            if (!checks.length) return null;
            const terpenuhi = [];
            checks.forEach((cb) => {
                const lvl = Number(cb.getAttribute('data-lfe-check'));
                const statusEl = document.querySelector('[data-lfe-status="' + lvl + '"]');
                const rowEl = document.querySelector('[data-lfe-row="' + lvl + '"]');
                if (statusEl) {
                    statusEl.textContent = cb.checked ? 'Terpenuhi' : 'Tidak terpenuhi';
                    statusEl.className = cb.checked ? 'text-[#005FAC]' : 'text-slate-400';
                }
                if (rowEl) {
                    rowEl.classList.remove('bg-[#FAB715]/25', 'bg-slate-100');
                }
                if (cb.checked) {
                    terpenuhi.push({
                        level: lvl,
                        label: cb.getAttribute('data-lfe-label'),
                        kriteria: cb.getAttribute('data-lfe-kriteria'),
                    });
                }
            });

            const summaryEl = document.getElementById('lfe-summary');
            if (!terpenuhi.length) {
                if (summaryEl) {
                    summaryEl.innerHTML =
                        'Belum ada kriteria yang dicentang. Centang kriteria yang terpenuhi atau pilih LK dan LD secara langsung di bawah.';
                }
                return null;
            }

            const tertinggi = terpenuhi.reduce((max, item) => (item.level > max.level ? item : max), terpenuhi[0]);
            const topRow = document.querySelector('[data-lfe-row="' + tertinggi.level + '"]');
            if (topRow) {
                topRow.classList.add('bg-[#FAB715]/25');
            }

            const ldNow = Number(document.getElementById('d')?.value || 1);
            const besaranEst = hitungBesaranRisiko(tertinggi.level, ldNow);
            const lrEst = hitungLevelRisiko(besaranEst);
            const daftarLabel = terpenuhi.map((t) => t.label + ' (' + t.level + ')').join(', ');

            if (summaryEl) {
                summaryEl.innerHTML = 'Kondisi terpenuhi: <strong>' + daftarLabel + '</strong>. ' +
                    'Level Kemungkinan tertinggi yang terpenuhi: <strong class="text-[#005FAC]">Level ' + tertinggi.level +
                    ' (' + tertinggi.label + ')</strong> ' +
                    '| Estimasi bersama LD ' + ldNow + ': <strong>Besaran ' + besaranEst + ' (LR 0' + lrEst + ')</strong>.';
            }
            return tertinggi;
        }

        document.getElementById('k').addEventListener('change', hitung);
        document.getElementById('d').addEventListener('change', () => {
            hitung();
            syncLfeCalculator();
        });
        document.getElementById('residual_lk')?.addEventListener('change', hitungResidual);
        document.getElementById('residual_ld')?.addEventListener('change', hitungResidual);
        document.querySelectorAll('[data-lfe-check]').forEach((cb) => {
            cb.addEventListener('change', syncLfeCalculator);
        });
        document.getElementById('btn-terapkan-lfe')?.addEventListener('click', () => {
            const tertinggi = syncLfeCalculator();
            if (!tertinggi) return;
            const kEl = document.getElementById('k');
            if (kEl) {
                kEl.value = String(tertinggi.level);
                hitung();
            }
            const penjelasanLkEl = document.querySelector('textarea[name="penjelasan_lk"]');
            if (penjelasanLkEl) {
                penjelasanLkEl.value =
                    'Berdasarkan kriteria Low Frequency Event, level kemungkinan tertinggi yang terpenuhi adalah Level ' +
                    tertinggi.level + ' (' + tertinggi.label + ': ' + tertinggi.kriteria + '). ' +
                    'Mempertimbangkan data historis, status IRU, dan keputusan pimpinan UPR, ditetapkan LK pada level ' +
                    tertinggi.level + '.';
            }
        });

        hitung();
        hitungResidual();
        syncLfeCalculator();

        // Update dinamis label P($tahun)
        const tahunInput = document.getElementById('tahun');
        const labelPxx = document.getElementById('label-pxx');
        if (tahunInput && labelPxx) {
            tahunInput.addEventListener('input', () => {
                const yr = parseInt(tahunInput.value, 10);
                if (!Number.isNaN(yr) && yr >= 2000) {
                    labelPxx.textContent = 'P' + String(yr).slice(-2);
                }
            });
        }

        // Auto-fill opsional jika Admin memilih nama dari datalist preset
        const kejadianInput = document.getElementById('kejadian_risiko');
        const presetList = document.getElementById('preset-kejadian-risiko');
        const bidangEl = document.getElementById('bidang_id');
        const sasaranEl = document.getElementById('sasaran');
        const jenisEl = document.getElementById('jenis_risiko');
        const areaEl = document.getElementById('bobot_area_dampak');
        const kategoriEl = document.getElementById('kategori_risiko');
        const lkEl = document.getElementById('k');
        const ldEl = document.getElementById('d');
        const nilaiPrevEl = document.getElementById('nilai_tahun_sebelumnya');

        if (kejadianInput && presetList) {
            kejadianInput.addEventListener('change', () => {
                const val = kejadianInput.value.trim();
                const match = Array.from(presetList.options).find((o) => o.value === val);
                if (!match) return;

                if (sasaranEl && match.dataset.sasaran) sasaranEl.value = match.dataset.sasaran;
                if (jenisEl && match.dataset.jenis) jenisEl.value = match.dataset.jenis;
                if (areaEl && match.dataset.areaUrutan) areaEl.value = match.dataset.areaUrutan;
                if (kategoriEl && match.dataset.kategori) kategoriEl.value = match.dataset.kategori;
                if (lkEl && match.dataset.lk) lkEl.value = match.dataset.lk;
                if (ldEl && match.dataset.ld) ldEl.value = match.dataset.ld;
                if (nilaiPrevEl && !nilaiPrevEl.value && match.dataset.besaranAwal) {
                    nilaiPrevEl.value = match.dataset.besaranAwal;
                }
                if (bidangEl && match.dataset.bidang) {
                    const optBidang = Array.from(bidangEl.options).find((o) => o.dataset.kode === match.dataset
                        .bidang);
                    if (optBidang) bidangEl.value = optBidang.value;
                }
                hitung();
            });
        }
    </script>
@endsection
