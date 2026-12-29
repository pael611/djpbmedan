@extends('layouts.app')

@section('title', 'Delegasi Plt Kepala Bidang | PARIBAN')

@section('content')
    <div class="mx-auto max-w-7xl px-4 py-6 sm:px-6">
        <div class="mb-6 flex flex-col gap-3 sm:flex-row sm:items-end sm:justify-between">
            <div>
                <h1 class="text-xl font-bold tracking-tight text-slate-900">Delegasi Plt Kepala Bidang</h1>
                <p class="mt-1 text-sm text-slate-600">
                    Tetapkan Pelaksana Tugas (Plt) sementara agar antrean validasi bidang tetap berjalan saat Kepala Bidang berhalangan.
                </p>
            </div>
            <a href="{{ route('persetujuan.index') }}"
                class="inline-flex items-center justify-center rounded-lg border border-slate-300 bg-white px-3.5 py-2 text-sm font-medium text-slate-700 shadow-xs transition hover:bg-slate-50">
                Kembali ke Persetujuan
            </a>
        </div>

        <div class="grid gap-6 lg:grid-cols-12">
            {{-- Form Penetapan Delegasi --}}
            <section class="lg:col-span-4">
                <div class="rounded-xl border border-slate-200 bg-white p-5 shadow-xs">
                    <h2 class="text-sm font-semibold text-slate-900">Tetapkan Delegasi Baru</h2>
                    <p class="mt-1 text-xs text-slate-500">
                        Penerima delegasi otomatis memperoleh akses validasi tahap 1 untuk bidang terkait selama rentang tanggal aktif.
                    </p>

                    <form method="POST" action="{{ route('delegasi-kabid.store') }}" class="mt-4 flex flex-col gap-4">
                        @csrf

                        <div>
                            <label for="bidang_id" class="block text-xs font-medium text-slate-700">Bidang <span class="text-rose-600">*</span></label>
                            <select id="bidang_id" name="bidang_id" required
                                class="mt-1 block w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-800 focus:border-[#005FAC] focus:outline-none focus:ring-2 focus:ring-[#005FAC]/20">
                                <option value="">Pilih bidang...</option>
                                @foreach ($bidangList as $bidang)
                                    <option value="{{ $bidang->id }}" @selected(old('bidang_id') == $bidang->id)>
                                        {{ $bidang->nama }}
                                    </option>
                                @endforeach
                            </select>
                            @error('bidang_id')
                                <p class="mt-1 text-xs text-rose-600">{{ $message }}</p>
                            @enderror
                        </div>

                        <div>
                            <label for="kabid_id" class="block text-xs font-medium text-slate-700">Kepala Bidang Definitif (Opsional)</label>
                            <select id="kabid_id" name="kabid_id"
                                class="mt-1 block w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-800 focus:border-[#005FAC] focus:outline-none focus:ring-2 focus:ring-[#005FAC]/20">
                                <option value="">Tidak ditentukan</option>
                                @foreach ($userList as $u)
                                    <option value="{{ $u->id }}" @selected(old('kabid_id') == $u->id)>
                                        {{ $u->name }} ({{ $u->roleLabel() }})
                                    </option>
                                @endforeach
                            </select>
                            @error('kabid_id')
                                <p class="mt-1 text-xs text-rose-600">{{ $message }}</p>
                            @enderror
                        </div>

                        <div>
                            <label for="delegate_user_id" class="block text-xs font-medium text-slate-700">Penerima Delegasi (Plt) <span class="text-rose-600">*</span></label>
                            <select id="delegate_user_id" name="delegate_user_id" required
                                class="mt-1 block w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-800 focus:border-[#005FAC] focus:outline-none focus:ring-2 focus:ring-[#005FAC]/20">
                                <option value="">Pilih pegawai...</option>
                                @foreach ($userList as $u)
                                    <option value="{{ $u->id }}" @selected(old('delegate_user_id') == $u->id)>
                                        {{ $u->name }} ({{ $u->roleLabel() }})
                                    </option>
                                @endforeach
                            </select>
                            @error('delegate_user_id')
                                <p class="mt-1 text-xs text-rose-600">{{ $message }}</p>
                            @enderror
                        </div>

                        <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
                            <div>
                                <label for="berlaku_mulai" class="block text-xs font-medium text-slate-700">Mulai <span class="text-rose-600">*</span></label>
                                <input type="date" id="berlaku_mulai" name="berlaku_mulai" required
                                    value="{{ old('berlaku_mulai', now()->toDateString()) }}"
                                    class="mt-1 block w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-800 focus:border-[#005FAC] focus:outline-none focus:ring-2 focus:ring-[#005FAC]/20">
                                @error('berlaku_mulai')
                                    <p class="mt-1 text-xs text-rose-600">{{ $message }}</p>
                                @enderror
                            </div>
                            <div>
                                <label for="berlaku_selesai" class="block text-xs font-medium text-slate-700">Selesai <span class="text-rose-600">*</span></label>
                                <input type="date" id="berlaku_selesai" name="berlaku_selesai" required
                                    value="{{ old('berlaku_selesai', now()->addWeek()->toDateString()) }}"
                                    class="mt-1 block w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-800 focus:border-[#005FAC] focus:outline-none focus:ring-2 focus:ring-[#005FAC]/20">
                                @error('berlaku_selesai')
                                    <p class="mt-1 text-xs text-rose-600">{{ $message }}</p>
                                @enderror
                            </div>
                        </div>

                        <div>
                            <label for="nomor_sk" class="block text-xs font-medium text-slate-700">Nomor Nota Dinas / SK</label>
                            <input type="text" id="nomor_sk" name="nomor_sk" maxlength="150"
                                value="{{ old('nomor_sk') }}" placeholder="Contoh: ND-12/WPB.02/2026"
                                class="mt-1 block w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-800 focus:border-[#005FAC] focus:outline-none focus:ring-2 focus:ring-[#005FAC]/20">
                            @error('nomor_sk')
                                <p class="mt-1 text-xs text-rose-600">{{ $message }}</p>
                            @enderror
                        </div>

                        <div>
                            <label for="catatan" class="block text-xs font-medium text-slate-700">Catatan</label>
                            <textarea id="catatan" name="catatan" rows="2" maxlength="1000"
                                placeholder="Alasan pendelegasian (misal: cuti/dinas luar)..."
                                class="mt-1 block w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-800 focus:border-[#005FAC] focus:outline-none focus:ring-2 focus:ring-[#005FAC]/20">{{ old('catatan') }}</textarea>
                            @error('catatan')
                                <p class="mt-1 text-xs text-rose-600">{{ $message }}</p>
                            @enderror
                        </div>

                        <button type="submit"
                            class="inline-flex w-full items-center justify-center rounded-lg bg-[#005FAC] px-4 py-2 text-sm font-semibold text-white shadow-xs transition hover:bg-[#004c8a] focus:outline-none focus:ring-2 focus:ring-[#FAB715]">
                            Simpan Delegasi
                        </button>
                    </form>
                </div>
            </section>

            {{-- Tabel Riwayat Delegasi --}}
            <section class="lg:col-span-8">
                <div class="overflow-hidden rounded-xl border border-slate-200 bg-white shadow-xs">
                    <div class="flex items-center justify-between border-b border-slate-200 px-5 py-3.5">
                        <h2 class="text-sm font-semibold text-slate-900">Daftar Delegasi Aktif & Riwayat</h2>
                        <span class="rounded-full bg-slate-100 px-2.5 py-0.5 text-xs font-medium text-slate-600">
                            {{ $delegasi->total() }} data
                        </span>
                    </div>

                    <div class="overflow-x-auto">
                        <table class="min-w-full divide-y divide-slate-200 text-sm">
                            <thead class="bg-slate-50 text-left text-xs font-semibold uppercase tracking-wider text-slate-600">
                                <tr>
                                    <th class="px-4 py-3">Bidang</th>
                                    <th class="px-4 py-3">Plt / Penerima</th>
                                    <th class="px-4 py-3">Periode Berlaku</th>
                                    <th class="px-4 py-3">Status</th>
                                    <th class="px-4 py-3 text-right">Aksi</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-100 bg-white">
                                @forelse ($delegasi as $item)
                                    @php
                                        $hariIni = now()->startOfDay();
                                        $sedangBerjalan = $item->is_aktif
                                            && $item->berlaku_mulai?->lte($hariIni)
                                            && $item->berlaku_selesai?->gte($hariIni);
                                    @endphp
                                    <tr class="hover:bg-slate-50/70">
                                        <td class="px-4 py-3 align-top">
                                            <div class="font-medium text-slate-900">{{ $item->bidang?->nama ?? '-' }}</div>
                                            @if ($item->kabid)
                                                <div class="mt-0.5 text-xs text-slate-500">Definitif: {{ $item->kabid->name }}</div>
                                            @endif
                                        </td>
                                        <td class="px-4 py-3 align-top">
                                            <div class="font-medium text-slate-900">{{ $item->delegateUser?->name ?? '-' }}</div>
                                            @if ($item->nomor_sk)
                                                <div class="mt-0.5 text-xs text-slate-500">{{ $item->nomor_sk }}</div>
                                            @endif
                                            @if ($item->catatan)
                                                <div class="mt-0.5 text-xs text-slate-500">{{ $item->catatan }}</div>
                                            @endif
                                        </td>
                                        <td class="px-4 py-3 align-top text-xs text-slate-700">
                                            <div>{{ $item->berlaku_mulai?->format('d/m/Y') }} – {{ $item->berlaku_selesai?->format('d/m/Y') }}</div>
                                            @if ($item->ditetapkanOleh)
                                                <div class="mt-0.5 text-slate-500">Oleh: {{ $item->ditetapkanOleh->name }}</div>
                                            @endif
                                        </td>
                                        <td class="px-4 py-3 align-top">
                                            @if ($sedangBerjalan)
                                                <span class="inline-flex items-center rounded-full bg-emerald-50 px-2.5 py-0.5 text-xs font-medium text-emerald-700 ring-1 ring-inset ring-emerald-600/20">
                                                    Aktif
                                                </span>
                                            @elseif ($item->is_aktif)
                                                <span class="inline-flex items-center rounded-full bg-amber-50 px-2.5 py-0.5 text-xs font-medium text-amber-700 ring-1 ring-inset ring-amber-600/20">
                                                    Terjadwal / Lewat
                                                </span>
                                            @else
                                                <span class="inline-flex items-center rounded-full bg-slate-100 px-2.5 py-0.5 text-xs font-medium text-slate-600 ring-1 ring-inset ring-slate-500/20">
                                                    Nonaktif
                                                </span>
                                            @endif
                                        </td>
                                        <td class="px-4 py-3 align-top text-right">
                                            @if ($item->is_aktif)
                                                <form method="POST" action="{{ route('delegasi-kabid.deactivate', $item) }}"
                                                    onsubmit="return confirm('Nonaktifkan delegasi Plt ini?');">
                                                    @csrf
                                                    <button type="submit"
                                                        class="inline-flex items-center rounded-lg border border-rose-200 bg-rose-50 px-2.5 py-1 text-xs font-medium text-rose-700 transition hover:bg-rose-100">
                                                        Nonaktifkan
                                                    </button>
                                                </form>
                                            @else
                                                <span class="text-xs text-slate-400">—</span>
                                            @endif
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="5" class="px-4 py-8 text-center text-sm text-slate-500">
                                            Belum ada delegasi Plt Kepala Bidang yang tercatat.
                                        </td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>

                    @if ($delegasi->hasPages())
                        <div class="border-t border-slate-200 px-5 py-3">
                            {{ $delegasi->links() }}
                        </div>
                    @endif
                </div>
            </section>
        </div>
    </div>
@endsection
