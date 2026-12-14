@extends('layouts.app')
@section('title', 'Penetapan Risiko & IRU Tahunan')
@section('content')
    <div class="space-y-5">
        {{-- Header --}}
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div>
                <h1 class="text-2xl font-bold tracking-tight text-[#005FAC]">Penetapan Kejadian Risiko &amp; IRU | Tahun {{ $tahun }}</h1>
                <p class="mt-0.5 text-sm text-slate-500">Tetapkan kejadian risiko yang berlaku selama 1 tahun (4 triwulan), pastikan nilai IRU terisi, lalu assign ke bidang penanggung jawab.</p>
            </div>
            <div class="flex flex-wrap items-center gap-2">
                <form method="GET" action="{{ route('risiko.penetapan') }}" class="flex items-center gap-2">
                    <label for="tahun-penetapan" class="text-xs font-medium text-slate-600">Tahun</label>
                    <input id="tahun-penetapan" type="number" name="tahun" min="2020" max="2100" value="{{ $tahun }}"
                        onchange="this.form.requestSubmit()"
                        class="h-9 w-24 rounded-lg border border-slate-300 bg-white px-2.5 text-sm text-slate-800 focus:border-[#005FAC] focus:outline-none">
                </form>
                <a href="{{ route('risiko.adendum.index', ['tahun' => $tahun]) }}"
                    class="inline-flex h-9 items-center rounded-lg border border-[#005FAC]/30 bg-white px-3.5 text-sm font-semibold text-[#005FAC] transition hover:bg-[#005FAC]/5">
                    Adendum Piagam
                </a>
                @if (auth()->user()->isAdministrator())
                    <a href="{{ route('risiko.import-profil') }}"
                        class="inline-flex h-9 items-center rounded-lg border border-[#005FAC]/30 bg-[#005FAC]/5 px-3.5 text-sm font-semibold text-[#005FAC] transition hover:bg-[#005FAC]/10">
                        Impor PDF Profil
                    </a>
                @endif
                <a href="{{ route('risiko.create') }}"
                    class="inline-flex h-9 items-center rounded-lg bg-[#005FAC] px-4 text-sm font-semibold text-white transition hover:bg-[#004b8a]">
                    + Input Kejadian Risiko Baru
                </a>
            </div>
        </div>


        {{-- Indikator Kepatuhan Komposisi Kategori Risiko (KMK-105 UPR-Two) --}}
        <section aria-label="Indikator Kepatuhan Komposisi Kategori Risiko"
            class="rounded-xl border px-5 py-4 {{ $komposisiKategori['memenuhi'] ? 'border-emerald-200 bg-emerald-50/80 text-emerald-950' : 'border-amber-300 bg-amber-50 text-amber-950' }}">
            <div class="flex flex-wrap items-start justify-between gap-3">
                <div class="space-y-1">
                    <div class="flex flex-wrap items-center gap-2">
                        <span class="inline-flex items-center rounded-full px-2.5 py-0.5 text-xs font-bold {{ $komposisiKategori['memenuhi'] ? 'bg-emerald-600 text-white' : 'bg-amber-600 text-white' }}">
                            {{ $komposisiKategori['memenuhi'] ? 'Kepatuhan KMK-105 Terpenuhi' : 'Belum Memenuhi KMK-105' }}
                        </span>
                        <h2 class="text-sm font-bold">
                            Indikator Komposisi Kategori Risiko Berlaku Tahun {{ $tahun }} (UPR-Two)
                        </h2>
                    </div>
                    <p class="text-xs {{ $komposisiKategori['memenuhi'] ? 'text-emerald-800' : 'text-amber-900' }}">
                        Sesuai KMK-105/KMK.01/2022, kejadian risiko berstatus <strong>Berlaku</strong> pada tahun berjalan minimal harus mencakup <strong>3 kategori berbeda</strong>, termasuk <strong>Risiko Fraud</strong> dan <strong>Risiko Operasional</strong>.
                    </p>
                </div>

                <div class="flex flex-wrap items-center gap-2 text-xs font-semibold">
                    <span class="inline-flex items-center gap-1 rounded-lg border px-2.5 py-1 {{ $komposisiKategori['minimal_tiga_kategori'] ? 'border-emerald-300 bg-white text-emerald-800' : 'border-red-300 bg-white text-red-700' }}">
                        {{ $komposisiKategori['minimal_tiga_kategori'] ? '✓' : '✕' }} Min. 3 Kategori ({{ $komposisiKategori['jumlah_kategori'] }}/3)
                    </span>
                    <span class="inline-flex items-center gap-1 rounded-lg border px-2.5 py-1 {{ $komposisiKategori['punya_fraud'] ? 'border-emerald-300 bg-white text-emerald-800' : 'border-red-300 bg-white text-red-700' }}">
                        {{ $komposisiKategori['punya_fraud'] ? '✓' : '✕' }} Risiko Fraud
                    </span>
                    <span class="inline-flex items-center gap-1 rounded-lg border px-2.5 py-1 {{ $komposisiKategori['punya_operasional'] ? 'border-emerald-300 bg-white text-emerald-800' : 'border-red-300 bg-white text-red-700' }}">
                        {{ $komposisiKategori['punya_operasional'] ? '✓' : '✕' }} Risiko Operasional
                    </span>
                </div>
            </div>

            @if (! empty($komposisiKategori['distribusi']))
                <div class="mt-3 flex flex-wrap items-center gap-1.5 text-xs">
                    <span class="font-medium {{ $komposisiKategori['memenuhi'] ? 'text-emerald-800' : 'text-amber-900' }}">Sebaran aktif:</span>
                    @foreach ($komposisiKategori['distribusi'] as $kat => $jml)
                        <span class="rounded-md border border-slate-200 bg-white px-2 py-0.5 text-slate-700">
                            {{ $kat }}: <strong>{{ $jml }}</strong>
                        </span>
                    @endforeach
                </div>
            @endif

            @if (! $komposisiKategori['memenuhi'] && ! empty($komposisiKategori['kekurangan']))
                <ul class="mt-2.5 list-disc space-y-0.5 pl-5 text-xs text-red-800">
                    @foreach ($komposisiKategori['kekurangan'] as $kurang)
                        <li>{{ $kurang }}</li>
                    @endforeach
                </ul>
            @endif
        </section>

        {{-- 1. Daftar Risiko Tahun Berjalan (Urut Prioritas) + Assign Bidang + Status Berlaku --}}
        <section class="overflow-hidden rounded-xl border border-slate-200 bg-white">
            <div class="flex flex-wrap items-center justify-between gap-2 border-b border-slate-100 px-5 py-3.5">
                <div>
                    <h2 class="text-base font-bold text-[#005FAC]">Kejadian Risiko Tahun {{ $tahun }} (Urut Prioritas)</h2>
                    <p class="text-xs text-slate-500">Setiap kejadian risiko aktif wajib memiliki minimal 1 Ketetapan IRU. Kejadian berstatus <strong>Nonaktif</strong> disembunyikan dari Dashboard, portal Bidang, serta ekspor PDF/PPTX.</p>
                </div>
                <span class="text-xs text-slate-500">{{ $risikoTahunBerjalan->where('is_aktif', true)->count() }} aktif dari {{ $risikoTahunBerjalan->count() }} risiko</span>
            </div>

            <div class="overflow-x-auto">
                <table class="w-full text-left text-sm">
                    <thead class="border-b border-slate-200 bg-slate-50 text-xs font-semibold text-slate-600">
                        <tr>
                            <th class="w-16 px-4 py-3 text-center">Prioritas</th>
                            <th class="px-4 py-3">Kejadian Risiko &amp; Area Dampak</th>
                            <th class="whitespace-nowrap px-4 py-3">Besaran</th>
                            <th class="whitespace-nowrap px-4 py-3">Ketetapan IRU</th>
                            <th class="px-4 py-3">Assign Bidang &amp; Status Berlaku ({{ $tahun }})</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse ($risikoTahunBerjalan as $r)
                            @php
                                $klasifikasi = $r->klasifikasi;
                                $jumlahIru = $r->indikatorIru->count();
                            @endphp
                            <tr class="align-top transition {{ $r->is_aktif ? 'hover:bg-slate-50/70' : 'bg-slate-50/80 opacity-80' }}">
                                <td class="px-4 py-3 text-center">
                                    <div class="font-bold text-[#005FAC]">#{{ $loop->iteration }}</div>
                                    <div class="text-[11px] text-slate-400">ID {{ $r->id }}</div>
                                </td>
                                <td class="px-4 py-3">
                                    <div class="flex flex-wrap items-center gap-1.5">
                                        <a href="{{ route('risiko.show', $r) }}" class="font-medium text-slate-900 hover:text-[#005FAC] hover:underline">
                                            {{ $r->kejadian_risiko }}
                                        </a>
                                        @if (! $r->is_aktif)
                                            <span class="rounded bg-amber-100 px-1.5 py-0.5 text-[10px] font-semibold text-amber-800">Nonaktif</span>
                                        @endif
                                    </div>
                                    <p class="mt-0.5 text-xs text-slate-500">
                                        {{ $r->area_dampak ?? (\App\Models\Risiko::areaDampakUntuk($r->bobot_area_dampak) ?? '-') }}
                                        · {{ $r->kategori_risiko ?? '-' }}
                                    </p>
                                </td>
                                <td class="whitespace-nowrap px-4 py-3">
                                    <span class="inline-flex items-center gap-1.5 font-semibold text-slate-900">
                                        <span class="h-2.5 w-2.5 shrink-0 rounded-full" style="background-color: {{ $klasifikasi['hex'] }}"></span>
                                        {{ $r->besaran_risiko }}
                                        <span class="text-xs font-normal text-slate-500">({{ $klasifikasi['label'] }})</span>
                                    </span>
                                </td>
                                <td class="whitespace-nowrap px-4 py-3 text-xs">
                                    @if ($jumlahIru > 0)
                                        <span class="font-semibold text-emerald-700">{{ $jumlahIru }} IRU ditetapkan</span>
                                    @else
                                        <span class="font-semibold text-red-700">Belum ada IRU</span>
                                    @endif
                                    <div class="mt-1">
                                        <a href="{{ route('risiko.show', $r) }}" class="font-medium text-[#005FAC] hover:underline">
                                            {{ $jumlahIru > 0 ? 'Kelola IRU' : '+ Tetapkan IRU' }}
                                        </a>
                                    </div>
                                </td>
                                <td class="px-4 py-3">
                                    <form method="POST" action="{{ route('risiko.penetapan.assign', $r) }}" class="flex flex-wrap items-center gap-2">
                                        @csrf
                                        @method('PUT')
                                        <select name="bidang_id" aria-label="Bidang untuk Risiko #{{ $r->id }}"
                                            class="h-8 rounded-lg border border-slate-300 bg-white px-2 text-xs text-slate-800 focus:border-[#005FAC] focus:outline-none">
                                            @foreach ($bidangList as $b)
                                                <option value="{{ $b->id }}" @selected((int) $r->bidang_id === (int) $b->id)>{{ $b->nama }}</option>
                                            @endforeach
                                        </select>
                                        <select name="is_aktif" aria-label="Status berlaku Risiko #{{ $r->id }}"
                                            class="h-8 rounded-lg border border-slate-300 bg-white px-2 text-xs text-slate-800 focus:border-[#005FAC] focus:outline-none">
                                            <option value="1" @selected($r->is_aktif)>Berlaku ({{ $tahun }})</option>
                                            <option value="0" @selected(! $r->is_aktif)>Nonaktif</option>
                                        </select>
                                        <button type="submit"
                                            class="h-8 rounded-lg bg-[#005FAC] px-3 text-xs font-semibold text-white transition hover:bg-[#004b8a]">
                                            Simpan
                                        </button>
                                    </form>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="px-4 py-8 text-center text-slate-500">
                                    Belum ada kejadian risiko untuk tahun {{ $tahun }}. Tambahkan kejadian risiko baru atau terapkan dari tahun sebelumnya di bawah.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </section>

        {{-- 2. Terapkan Kejadian Risiko dari Tahun Sebelumnya --}}
        <section class="rounded-xl border border-slate-200 bg-white p-5">
            <div class="border-b border-slate-100 pb-3">
                <h2 class="text-base font-bold text-[#005FAC]">Terapkan Kejadian Risiko dari Tahun Sebelumnya ke Tahun {{ $tahun }}</h2>
                <p class="mt-0.5 text-xs text-slate-500">Pilih kejadian risiko tahun lalu yang masih relevan; ketetapan IRU dan profil prioritasnya akan ikut disalin ke tahun {{ $tahun }}.</p>
            </div>

            @if ($kandidatTahunLalu->isNotEmpty())
                <form method="POST" action="{{ route('risiko.penetapan.apply') }}" class="mt-4 space-y-3">
                    @csrf
                    <input type="hidden" name="tahun_target" value="{{ $tahun }}">
                    <div class="divide-y divide-slate-100 rounded-lg border border-slate-200">
                        @foreach ($kandidatTahunLalu as $sumber)
                            <div class="flex flex-wrap items-center justify-between gap-3 px-4 py-3 text-sm">
                                <label class="flex min-w-0 flex-1 cursor-pointer items-start gap-2.5">
                                    <input type="checkbox" name="sumber_ids[]" value="{{ $sumber->id }}" class="mt-1 accent-[#005FAC]">
                                    <div class="min-w-0">
                                        <div class="font-medium text-slate-900">{{ $sumber->kejadian_risiko }}</div>
                                        <div class="text-xs text-slate-500">
                                            Sumber: Tahun {{ $sumber->tahun }} · Besaran {{ $sumber->besaran_risiko }} · {{ $sumber->indikatorIru->count() }} IRU
                                        </div>
                                    </div>
                                </label>
                                <div class="flex items-center gap-2 text-xs">
                                    <span class="text-slate-500">Assign Bidang:</span>
                                    <select name="bidang_override[{{ $sumber->id }}]"
                                        class="h-8 rounded-lg border border-slate-300 bg-white px-2 text-xs text-slate-800">
                                        @foreach ($bidangList as $b)
                                            <option value="{{ $b->id }}" @selected((int) $sumber->bidang_id === (int) $b->id)>{{ $b->nama }}</option>
                                        @endforeach
                                    </select>
                                </div>
                            </div>
                        @endforeach
                    </div>
                    <div>
                        <button type="submit"
                            class="h-9 rounded-lg bg-[#005FAC] px-4 text-sm font-semibold text-white transition hover:bg-[#004b8a]">
                            Terapkan ke Tahun {{ $tahun }}
                        </button>
                    </div>
                </form>
            @else
                <p class="mt-4 text-sm text-slate-500">Tidak ada kandidat kejadian risiko dari tahun sebelumnya yang belum diterapkan ke tahun {{ $tahun }}.</p>
            @endif
        </section>
    </div>
@endsection
