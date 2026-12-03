@php $c = \App\Models\Risiko::klasifikasi((int) $besaran); @endphp
<span class="inline-flex items-center gap-1.5 text-sm font-semibold text-slate-900">
    <span class="h-2.5 w-2.5 shrink-0 rounded-full" style="background-color: {{ $c['hex'] }}"></span>
    <span>{{ $besaran }}</span>
    <span class="text-xs font-normal text-slate-500">({{ $c['label'] }})</span>
</span>
