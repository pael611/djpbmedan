@php
    $listBulan = $daftarBulan ?? [
        1 => 'Januari', 2 => 'Februari', 3 => 'Maret', 4 => 'April',
        5 => 'Mei', 6 => 'Juni', 7 => 'Juli', 8 => 'Agustus',
        9 => 'September', 10 => 'Oktober', 11 => 'November', 12 => 'Desember',
    ];
@endphp
<form method="GET" class="flex flex-wrap items-end gap-3">
    @if (request()->filled('kejadian_risiko'))
        <input type="hidden" name="kejadian_risiko" value="{{ request('kejadian_risiko') }}">
    @endif
    <div>
        <label class="mb-1 block text-xs font-medium text-slate-600">Tahun</label>
        <input type="number" name="tahun" value="{{ $tahun ?? now()->year }}" onchange="this.form.requestSubmit()"
            class="h-9 w-24 rounded-lg border border-slate-300 bg-white px-2.5 text-sm text-slate-800 focus:border-[#005FAC] focus:outline-none focus:ring-2 focus:ring-[#005FAC]/15">
    </div>
    <div>
        <label class="mb-1 block text-xs font-medium text-slate-600">Bulan</label>
        <select name="bulan" onchange="this.form.requestSubmit()"
            class="h-9 rounded-lg border border-slate-300 bg-white px-2.5 text-sm text-slate-800 focus:border-[#005FAC] focus:outline-none focus:ring-2 focus:ring-[#005FAC]/15">
            <option value="">Semua Bulan</option>
            @foreach ($listBulan as $nomorBulan => $namaBulan)
                <option value="{{ $nomorBulan }}" @selected((int) request('bulan') === $nomorBulan)>{{ $namaBulan }}</option>
            @endforeach
        </select>
    </div>
    <div>
        <label class="mb-1 block text-xs font-medium text-slate-600">Triwulan</label>
        <select name="triwulan" onchange="this.form.requestSubmit()"
            class="h-9 rounded-lg border border-slate-300 bg-white px-2.5 text-sm text-slate-800 focus:border-[#005FAC] focus:outline-none focus:ring-2 focus:ring-[#005FAC]/15">
            <option value="">Semua</option>
            @for ($i = 1; $i <= 4; $i++)
                <option value="{{ $i }}" @selected(request('triwulan') == $i)>Triwulan {{ $i }}</option>
            @endfor
        </select>
    </div>
    @isset($bidangList)
        @if (auth()->user()->isPrivileged())
            <div>
                <label class="mb-1 block text-xs font-medium text-slate-600">Bidang</label>
                <select name="bidang_id" onchange="this.form.requestSubmit()"
                    class="h-9 rounded-lg border border-slate-300 bg-white px-2.5 text-sm text-slate-800 focus:border-[#005FAC] focus:outline-none focus:ring-2 focus:ring-[#005FAC]/15">
                    <option value="">Semua Bidang</option>
                    @foreach ($bidangList as $b)
                        <option value="{{ $b->id }}" @selected(request('bidang_id') == $b->id)>{{ $b->nama }}</option>
                    @endforeach
                </select>
            </div>
        @endif
    @endisset
    <button type="submit"
        class="h-9 rounded-lg bg-[#005FAC] px-4 text-sm font-semibold text-white transition hover:bg-[#004b8a] focus:outline-none focus:ring-2 focus:ring-[#005FAC]/30">
        Terapkan
    </button>
</form>
