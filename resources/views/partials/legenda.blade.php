<div class="flex flex-wrap items-center gap-x-4 gap-y-1.5 text-xs text-slate-600">
    @foreach ([[1, '1–5 Sangat Rendah'], [6, '6–11 Rendah'], [12, '12–15 Sedang'], [16, '16–19 Tinggi'], [20, '20–25 Sangat Tinggi']] as [$n, $t])
        @php $c = \App\Models\Risiko::klasifikasi($n); @endphp
        <span class="inline-flex items-center gap-1.5">
            <span class="h-2.5 w-2.5 shrink-0 rounded-sm" style="background: {{ $c['hex'] }}"></span>
            {{ $t }}
        </span>
    @endforeach
</div>
