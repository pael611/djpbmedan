@extends('layouts.app')
@section('title', 'Edit Adendum Piagam Manajemen Risiko')
@section('content')
    <div class="space-y-5">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div>
                <h1 class="text-2xl font-bold tracking-tight text-[#005FAC]">Edit Adendum Piagam | {{ $adendum->nomor_adendum }}</h1>
                <p class="mt-0.5 text-sm text-slate-500">Perbarui informasi dokumen serta redaksi butir Sebelum dan Setelah Adendum sebelum mengunduh PDF.</p>
            </div>
            <div class="flex items-center gap-2">
                <a href="{{ route('risiko.adendum.pdf', $adendum) }}"
                    class="inline-flex h-9 items-center rounded-lg bg-[#FAB715] px-3.5 text-sm font-bold text-slate-900 transition hover:bg-[#e6a300]">
                    Unduh PDF
                </a>
                <a href="{{ route('risiko.adendum.index', ['tahun' => $adendum->tahun]) }}"
                    class="inline-flex h-9 items-center rounded-lg border border-slate-300 bg-white px-3.5 text-sm font-semibold text-slate-700 transition hover:bg-slate-50">
                    Kembali ke Daftar Adendum
                </a>
            </div>
        </div>

        <section class="rounded-xl border border-slate-200 bg-white p-5">
            <form method="POST" action="{{ route('risiko.adendum.update', $adendum) }}" class="space-y-5">
                @csrf
                @method('PUT')

                <div class="grid grid-cols-1 gap-3 md:grid-cols-3">
                    <div>
                        <label for="nomor_adendum" class="mb-1 block text-xs font-semibold text-slate-700">Nomor Adendum</label>
                        <input id="nomor_adendum" type="text" name="nomor_adendum" required
                            value="{{ old('nomor_adendum', $adendum->nomor_adendum) }}"
                            class="h-9 w-full rounded-lg border border-slate-300 bg-white px-3 text-sm text-slate-800 focus:border-[#005FAC] focus:outline-none">
                    </div>
                    <div>
                        <label for="judul" class="mb-1 block text-xs font-semibold text-slate-700">Judul Dokumen</label>
                        <input id="judul" type="text" name="judul" required
                            value="{{ old('judul', $adendum->judul) }}"
                            class="h-9 w-full rounded-lg border border-slate-300 bg-white px-3 text-sm text-slate-800 focus:border-[#005FAC] focus:outline-none">
                    </div>
                    <div>
                        <label for="tanggal_terbit" class="mb-1 block text-xs font-semibold text-slate-700">Tanggal Terbit</label>
                        <input id="tanggal_terbit" type="date" name="tanggal_terbit" required
                            value="{{ old('tanggal_terbit', $adendum->tanggal_terbit?->toDateString()) }}"
                            class="h-9 w-full rounded-lg border border-slate-300 bg-white px-3 text-sm text-slate-800 focus:border-[#005FAC] focus:outline-none">
                    </div>
                </div>

                <div>
                    <label for="dasar_perubahan" class="mb-1 block text-xs font-semibold text-slate-700">Dasar / Alasan Penerbitan Adendum (Opsional)</label>
                    <textarea id="dasar_perubahan" name="dasar_perubahan" rows="2"
                        class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-800 focus:border-[#005FAC] focus:outline-none">{{ old('dasar_perubahan', $adendum->dasar_perubahan) }}</textarea>
                </div>

                <div class="space-y-3">
                    <div class="flex items-center justify-between border-b border-slate-100 pb-2">
                        <div>
                            <h2 class="text-sm font-bold text-[#005FAC]">Rincian Butir Perubahan (Sebelum &amp; Setelah Adendum)</h2>
                            <p class="text-xs text-slate-500">Isi ini ditampilkan langsung pada bagian a. Sebelum adendum dan b. Setelah adendum pada PDF.</p>
                        </div>
                        <button type="button" id="btn-tambah-butir"
                            class="inline-flex h-8 items-center rounded-lg border border-[#005FAC]/30 bg-[#005FAC]/5 px-3 text-xs font-semibold text-[#005FAC] transition hover:bg-[#005FAC]/10">
                            + Tambah Butir
                        </button>
                    </div>

                    <div id="daftar-butir" class="space-y-3">
                        @php($items = old('butir', $butirPerubahan))
                        @foreach ($items as $idx => $item)
                            <div class="butir-card rounded-lg border border-slate-200 bg-slate-50/60 p-4 space-y-3">
                                <input type="hidden" name="butir[{{ $idx }}][riwayat_id]" value="{{ $item['riwayat_id'] ?? '' }}">
                                <input type="hidden" name="butir[{{ $idx }}][risiko_id]" value="{{ $item['risiko_id'] ?? '' }}">
                                <input type="hidden" name="butir[{{ $idx }}][nomor_risiko]" value="{{ $item['nomor_risiko'] ?? '-' }}">
                                <input type="hidden" name="butir[{{ $idx }}][kejadian_risiko]" value="{{ $item['kejadian_risiko'] ?? '-' }}">
                                <input type="hidden" name="butir[{{ $idx }}][bidang]" value="{{ $item['bidang'] ?? '-' }}">
                                <input type="hidden" name="butir[{{ $idx }}][aksi]" value="{{ $item['aksi'] ?? 'Diubah' }}">
                                <input type="hidden" name="butir[{{ $idx }}][ringkasan]" value="{{ $item['ringkasan'] ?? '-' }}">
                                <input type="hidden" name="butir[{{ $idx }}][alasan]" value="{{ $item['alasan'] ?? '-' }}">
                                <input type="hidden" name="butir[{{ $idx }}][pelaku]" value="{{ $item['pelaku'] ?? '' }}">
                                <input type="hidden" name="butir[{{ $idx }}][terjadi_pada]" value="{{ $item['terjadi_pada'] ?? '' }}">

                                <div class="flex items-center justify-between gap-2">
                                    <div class="text-xs font-semibold text-slate-700">
                                        Butir #<span class="butir-nomor">{{ $loop->iteration }}</span>
                                        @if (! empty($item['kejadian_risiko']) && $item['kejadian_risiko'] !== '-')
                                            <span class="font-normal text-slate-500">— {{ $item['kejadian_risiko'] }}</span>
                                        @endif
                                    </div>
                                    <button type="button" onclick="hapusButir(this)"
                                        class="text-xs font-semibold text-rose-600 transition hover:text-rose-800">
                                        Hapus Butir
                                    </button>
                                </div>

                                <div class="grid grid-cols-1 gap-3 md:grid-cols-2">
                                    <div>
                                        <label class="mb-1 block text-xs font-semibold text-slate-600">Sebelum Adendum</label>
                                        <textarea name="butir[{{ $idx }}][sebelum]" rows="3" required
                                            class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-xs text-slate-800 focus:border-[#005FAC] focus:outline-none">{{ $item['sebelum'] ?? '' }}</textarea>
                                    </div>
                                    <div>
                                        <label class="mb-1 block text-xs font-semibold text-slate-600">Setelah Adendum</label>
                                        <textarea name="butir[{{ $idx }}][sesudah]" rows="3" required
                                            class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-xs text-slate-800 focus:border-[#005FAC] focus:outline-none">{{ $item['sesudah'] ?? '' }}</textarea>
                                    </div>
                                </div>
                            </div>
                        @endforeach
                    </div>
                </div>

                <div class="flex items-center justify-end gap-2 border-t border-slate-100 pt-4">
                    <a href="{{ route('risiko.adendum.index', ['tahun' => $adendum->tahun]) }}"
                        class="inline-flex h-9 items-center rounded-lg border border-slate-300 bg-white px-4 text-sm font-semibold text-slate-700 transition hover:bg-slate-50">
                        Batal
                    </a>
                    <button type="submit"
                        class="inline-flex h-9 items-center rounded-lg bg-[#005FAC] px-4 text-sm font-semibold text-white transition hover:bg-[#004b8a]">
                        Simpan Perubahan
                    </button>
                </div>
            </form>
        </section>
    </div>

    <script>
        let nextButirIndex = {{ count(old('butir', $butirPerubahan)) }};

        function perbaruiNomorButir() {
            document.querySelectorAll('#daftar-butir .butir-nomor').forEach((el, i) => {
                el.textContent = i + 1;
            });
        }

        function hapusButir(btn) {
            const container = document.getElementById('daftar-butir');
            if (container.querySelectorAll('.butir-card').length <= 1) {
                alert('Minimal harus terdapat 1 butir perubahan pada Adendum Piagam.');
                return;
            }
            btn.closest('.butir-card').remove();
            perbaruiNomorButir();
        }

        document.getElementById('btn-tambah-butir')?.addEventListener('click', function () {
            const container = document.getElementById('daftar-butir');
            const idx = nextButirIndex++;
            const card = document.createElement('div');
            card.className = 'butir-card rounded-lg border border-slate-200 bg-slate-50/60 p-4 space-y-3';
            card.innerHTML = `
                <div class="flex items-center justify-between gap-2">
                    <div class="text-xs font-semibold text-slate-700">Butir #<span class="butir-nomor"></span></div>
                    <button type="button" onclick="hapusButir(this)" class="text-xs font-semibold text-rose-600 transition hover:text-rose-800">Hapus Butir</button>
                </div>
                <div class="grid grid-cols-1 gap-3 md:grid-cols-2">
                    <div>
                        <label class="mb-1 block text-xs font-semibold text-slate-600">Sebelum Adendum</label>
                        <textarea name="butir[${idx}][sebelum]" rows="3" required class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-xs text-slate-800 focus:border-[#005FAC] focus:outline-none"></textarea>
                    </div>
                    <div>
                        <label class="mb-1 block text-xs font-semibold text-slate-600">Setelah Adendum</label>
                        <textarea name="butir[${idx}][sesudah]" rows="3" required class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-xs text-slate-800 focus:border-[#005FAC] focus:outline-none"></textarea>
                    </div>
                </div>
            `;
            container.appendChild(card);
            perbaruiNomorButir();
        });
    </script>
@endsection
