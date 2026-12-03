@extends('layouts.app')
@section('title', $risiko->exists ? 'Ubah Risiko' : 'Tambah Risiko')
@section('content')
    @php
        $selectedKejadian = old('kejadian_risiko', $risiko->kejadian_risiko);
        $daftarKejadian = \App\Models\Risiko::DAFTAR_KEJADIAN_RISIKO;
        $sasaranTerpilih = \App\Models\Risiko::sasaranUntuk($selectedKejadian) ?? old('sasaran', $risiko->sasaran);
        $kodeBidangPengguna = auth()->user()->bidang?->kode ?? '';
        $tahunForm = old('tahun', $risiko->tahun ?? now()->year);

        $labelKemungkinan = [
            1 => '1 — Sangat Jarang',
            2 => '2 — Jarang',
            3 => '3 — Kadang Terjadi',
            4 => '4 — Sering Terjadi',
            5 => '5 — Hampir Pasti',
        ];
        $labelDampak = [
            1 => '1 — Tidak Signifikan',
            2 => '2 — Minor',
            3 => '3 — Moderat',
            4 => '4 — Signifikan',
            5 => '5 — Sangat Signifikan',
        ];

        $inputClass =
            'w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900 focus:border-[#005FAC] focus:outline-none focus:ring-2 focus:ring-[#005FAC]/15';
    @endphp

    <div class="mx-auto max-w-3xl space-y-5">
        <div>
            <a href="{{ route('risiko.index') }}" class="inline-flex items-center gap-1 text-xs font-medium text-slate-500 transition hover:text-[#005FAC]">
                &larr; Kembali ke Daftar Kejadian Risiko
            </a>
            <h1 class="mt-1.5 text-2xl font-bold tracking-tight text-[#005FAC]">{{ $risiko->exists ? 'Ubah' : 'Tambah' }} Kejadian Risiko</h1>
            <p class="mt-0.5 text-sm text-slate-500">Pilih kejadian risiko baku agar Bidang, Sasaran, Area Dampak, Kategori, dan Prioritas terisi otomatis.</p>
        </div>

        <form method="POST" action="{{ $risiko->exists ? route('risiko.update', $risiko) : route('risiko.store') }}"
            class="space-y-6 rounded-xl border border-slate-200 bg-white p-5 sm:p-6">
            @csrf
            @if ($risiko->exists)
                @method('PUT')
            @endif

            {{-- Bagian 1: Informasi Dasar Risiko (saling terhubung otomatis) --}}
            <div class="space-y-4">
                <h2 class="text-sm font-bold text-[#005FAC]">1. Informasi Risiko (Terhubung Otomatis)</h2>

                @if (auth()->user()->isPrivileged())
                    <div>
                        <label for="bidang_id" class="mb-1 block text-sm font-medium text-slate-700">Bidang</label>
                        <select id="bidang_id" name="bidang_id" class="{{ $inputClass }}" required>
                            @foreach ($bidangList as $b)
                                <option value="{{ $b->id }}" data-kode="{{ $b->kode }}" @selected(old('bidang_id', $risiko->bidang_id) == $b->id)>{{ $b->nama }}</option>
                            @endforeach
                        </select>
                    </div>
                @endif

                <div>
                    <label for="kejadian_risiko" class="mb-1 block text-sm font-medium text-slate-700">Kejadian Risiko</label>
                    <select id="kejadian_risiko" name="kejadian_risiko" required
                        data-user-bidang="{{ $kodeBidangPengguna }}" data-is-edit="{{ $risiko->exists ? '1' : '0' }}" class="{{ $inputClass }}">
                        <option value="">-- Pilih Kejadian Risiko --</option>
                        @foreach ($daftarKejadian as $nomor => $namaKejadian)
                            @php($profil = \App\Models\Risiko::profilUntuk($namaKejadian))
                            <option value="{{ $namaKejadian }}"
                                data-bidang="{{ \App\Models\Risiko::bidangKodeUntuk($namaKejadian) }}"
                                data-sasaran="{{ \App\Models\Risiko::sasaranUntuk($namaKejadian) }}"
                                data-jenis="{{ $profil['jenis_risiko'] ?? 'downside' }}"
                                data-area-urutan="{{ $profil['bobot_area_dampak'] ?? '' }}"
                                data-kategori="{{ $profil['kategori_risiko'] ?? '' }}"
                                data-lk="{{ $profil['level_kemungkinan'] ?? '' }}"
                                data-ld="{{ $profil['level_dampak'] ?? '' }}"
                                data-besaran-awal="{{ $profil['besaran_awal_2026'] ?? '' }}"
                                @selected($selectedKejadian === $namaKejadian)>
                                {{ $nomor }}. {{ $namaKejadian }}
                            </option>
                        @endforeach
                        @if ($selectedKejadian && !in_array($selectedKejadian, $daftarKejadian, true))
                            <option value="{{ $selectedKejadian }}" selected disabled>{{ $selectedKejadian }} (data lama — silakan pilih dari 10 opsi baku)</option>
                        @endif
                    </select>
                </div>

                <div>
                    <label for="sasaran" class="mb-1 block text-sm font-medium text-slate-700">Sasaran Organisasi</label>
                    <textarea id="sasaran" name="sasaran" rows="2" required readonly
                        placeholder="Otomatis terisi sesuai Kejadian Risiko yang dipilih…"
                        class="w-full rounded-lg border border-slate-200 bg-slate-50 px-3 py-2 text-sm text-slate-700 focus:border-[#005FAC] focus:outline-none">{{ $sasaranTerpilih }}</textarea>
                    <p class="mt-1 text-xs text-slate-500">Hanya menampilkan kejadian risiko milik bidang terpilih; sasaran, area dampak, kategori, dan besaran awal terisi otomatis.</p>
                </div>

                <div>
                    <label for="jenis_risiko" class="mb-1 block text-sm font-medium text-slate-700">Jenis Risiko</label>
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

            {{-- Bagian 2: Penilaian Level & Periode --}}
            <div class="space-y-4 border-t border-slate-100 pt-5">
                <h2 class="text-sm font-bold text-[#005FAC]">2. Penilaian Level &amp; Periode</h2>

                <div class="grid gap-4 sm:grid-cols-2">
                    <div>
                        <label for="k" class="mb-1 block text-sm font-medium text-slate-700">Level Kemungkinan</label>
                        <select id="k" name="level_kemungkinan" class="{{ $inputClass }}" required>
                            @for ($i = 1; $i <= 5; $i++)
                                <option value="{{ $i }}" @selected(old('level_kemungkinan', $risiko->level_kemungkinan ?? 1) == $i)>
                                    {{ $labelKemungkinan[$i] }}</option>
                            @endfor
                        </select>
                    </div>
                    <div>
                        <label for="d" class="mb-1 block text-sm font-medium text-slate-700">Level Dampak</label>
                        <select id="d" name="level_dampak" class="{{ $inputClass }}" required>
                            @for ($i = 1; $i <= 5; $i++)
                                <option value="{{ $i }}" @selected(old('level_dampak', $risiko->level_dampak ?? 1) == $i)>{{ $labelDampak[$i] }}</option>
                            @endfor
                        </select>
                    </div>
                </div>

                <div class="flex flex-wrap items-center justify-between gap-2 rounded-lg border border-slate-200 bg-slate-50 px-4 py-2.5 text-sm">
                    <span class="text-slate-600">Hasil Besaran &amp; Selera Risiko</span>
                    <span class="inline-flex items-center gap-2 font-bold text-slate-900">
                        <span id="preview-dot" class="h-3 w-3 rounded-full"></span>
                        <span id="preview"></span>
                    </span>
                </div>

                <div class="grid gap-4 sm:grid-cols-2">
                    <div>
                        <label for="triwulan" class="mb-1 block text-sm font-medium text-slate-700">Triwulan</label>
                        <select id="triwulan" name="triwulan" class="{{ $inputClass }}" required>
                            @for ($i = 1; $i <= 4; $i++)
                                <option value="{{ $i }}" @selected(old('triwulan', $risiko->triwulan) == $i)>Triwulan {{ $i }}</option>
                            @endfor
                        </select>
                    </div>
                    <div>
                        <label for="tahun" class="mb-1 block text-sm font-medium text-slate-700">Tahun</label>
                        <input id="tahun" type="number" name="tahun" min="2020" max="2100"
                            value="{{ $tahunForm }}" class="{{ $inputClass }}" required>
                    </div>
                </div>
            </div>

            {{-- Bagian 3: Prioritas Mitigasi (Area Dampak & Kategori Risiko) --}}
            <div class="space-y-4 border-t border-slate-100 pt-5">
                <h2 class="text-sm font-bold text-[#005FAC]">3. Penentuan Prioritas Mitigasi (Panduan Kemenkeu)</h2>

                <div class="grid gap-4 sm:grid-cols-2">
                    <div>
                        <label for="bobot_area_dampak" class="mb-1 block text-sm font-medium text-slate-700">Prioritas Area Dampak (1 Tertinggi – 7 Terendah)</label>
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
                        <label for="kategori_risiko" class="mb-1 block text-sm font-medium text-slate-700">Prioritas Kategori Risiko (1–6)</label>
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
                        <label for="urutan_judgement" class="mb-1 block text-sm font-medium text-slate-700">Urutan Judgement Pimpinan UPR (Opsional)</label>
                        <input id="urutan_judgement" type="number" name="urutan_judgement" min="1" max="100"
                            placeholder="Diisi jika besaran, area, &amp; kategori sama"
                            value="{{ old('urutan_judgement', $risiko->urutan_judgement) }}"
                            class="{{ $inputClass }}">
                    </div>
                    @if (auth()->user()->isAdministrator())
                        <div>
                            <label for="nilai_awal_tahun" class="mb-1 block text-sm font-medium text-slate-700">
                                Nilai Risiko Awal Tahun (<span id="label-pxx">P{{ substr((string) $tahunForm, -2) }}</span>, skala 1–25)
                            </label>
                            <input id="nilai_awal_tahun" type="number" name="nilai_awal_tahun" min="1" max="25"
                                placeholder="Khusus Admin" value="{{ old('nilai_awal_tahun', $nilaiAwalTahun ?? null) }}"
                                class="{{ $inputClass }}">
                        </div>
                    @endif
                </div>
            </div>

            {{-- Tombol Aksi --}}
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
            b >= 6 ? ['#1B5E20', 'Rendah · Area Penerimaan'] :
            ['#0D47A1', 'Sangat Rendah · Area Penerimaan'];

        function hitung() {
            const kemungkinan = Number(document.getElementById('k').value);
            const dampak = Number(document.getElementById('d').value);
            const b = hitungBesaranRisiko(kemungkinan, dampak);
            const [bg, label] = warna(b);
            const el = document.getElementById('preview');
            const dot = document.getElementById('preview-dot');
            el.textContent = b + ' — ' + label;
            if (dot) dot.style.backgroundColor = bg;
        }

        document.getElementById('k').addEventListener('change', hitung);
        document.getElementById('d').addEventListener('change', hitung);
        hitung();

        const tahunInput = document.getElementById('tahun');
        const labelPxx = document.getElementById('label-pxx');
        if (tahunInput && labelPxx) {
            tahunInput.addEventListener('input', () => {
                const val = tahunInput.value.trim();
                if (val.length >= 2) {
                    labelPxx.textContent = 'P' + val.slice(-2);
                }
            });
        }

        const bidangEl = document.getElementById('bidang_id');
        const kejadianEl = document.getElementById('kejadian_risiko');
        const sasaranEl = document.getElementById('sasaran');
        const jenisEl = document.getElementById('jenis_risiko');
        const areaEl = document.getElementById('bobot_area_dampak');
        const kategoriEl = document.getElementById('kategori_risiko');
        const lkEl = document.getElementById('k');
        const ldEl = document.getElementById('d');
        const nilaiAwalEl = document.getElementById('nilai_awal_tahun');

        function syncProfil(applyDefaults = false) {
            if (!kejadianEl || !sasaranEl) return;
            const opt = kejadianEl.options[kejadianEl.selectedIndex];
            sasaranEl.value = opt ? (opt.dataset.sasaran || '') : '';

            if (!opt || !opt.value || !applyDefaults) return;

            if (jenisEl && opt.dataset.jenis) jenisEl.value = opt.dataset.jenis;
            if (areaEl && opt.dataset.areaUrutan) areaEl.value = opt.dataset.areaUrutan;
            if (kategoriEl && opt.dataset.kategori) kategoriEl.value = opt.dataset.kategori;
            if (lkEl && opt.dataset.lk) lkEl.value = opt.dataset.lk;
            if (ldEl && opt.dataset.ld) ldEl.value = opt.dataset.ld;
            if (nilaiAwalEl && !nilaiAwalEl.value && opt.dataset.besaranAwal) {
                nilaiAwalEl.value = opt.dataset.besaranAwal;
            }
            hitung();
        }

        function filterKejadianByBidang(applyDefaults = false) {
            if (!kejadianEl) return;

            const activeBidangKode = bidangEl
                ? (bidangEl.options[bidangEl.selectedIndex]?.dataset.kode || '')
                : (kejadianEl.dataset.userBidang || '');

            const itemOptions = Array.from(kejadianEl.options).filter(opt => opt.dataset.bidang);
            const hasMatchingBidang = activeBidangKode !== '' && itemOptions.some(opt => opt.dataset.bidang === activeBidangKode);

            let visibleOptions = [];
            itemOptions.forEach(opt => {
                const visible = !hasMatchingBidang || opt.dataset.bidang === activeBidangKode;
                opt.hidden = !visible;
                opt.disabled = !visible;
                if (visible) {
                    visibleOptions.push(opt);
                }
            });

            const currentOption = kejadianEl.options[kejadianEl.selectedIndex];
            if (currentOption && currentOption.dataset.bidang && currentOption.disabled) {
                kejadianEl.value = '';
            }

            if (kejadianEl.value === '' && visibleOptions.length === 1) {
                kejadianEl.value = visibleOptions[0].value;
            }

            syncProfil(applyDefaults);
        }

        if (bidangEl) {
            bidangEl.addEventListener('change', () => filterKejadianByBidang(true));
        }
        if (kejadianEl) {
            const isEdit = kejadianEl.dataset.isEdit === '1';
            kejadianEl.addEventListener('change', () => syncProfil(true));
            filterKejadianByBidang(!isEdit);
        }
    </script>
@endsection
