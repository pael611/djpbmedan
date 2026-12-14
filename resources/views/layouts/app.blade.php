<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', 'PARIBAN | Pemantauan Risiko Berbasis Online')</title>
    <link rel="icon" type="image/png" href="{{ asset('image/Logo.png') }}">
    <link rel="apple-touch-icon" href="{{ asset('image/Logo.png') }}">
    {{-- Tailwind via CDN untuk kemudahan. Ganti dengan @vite(...) bila memakai build Tailwind. --}}
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://cdn.jsdelivr.net/npm/quill@2.0.3/dist/quill.snow.css" rel="stylesheet">
    <script src="https://cdn.jsdelivr.net/npm/quill@2.0.3/dist/quill.js"></script>
    <style>
        /* Haluskan tampilan editor Quill & details agar menyatu dengan tema PARIBAN */
        .ql-toolbar.ql-snow {
            border-color: #cbd5e1;
            border-top-left-radius: 0.5rem;
            border-top-right-radius: 0.5rem;
            background-color: #f8fafc;
        }
        .ql-container.ql-snow {
            border-color: #cbd5e1;
            border-bottom-left-radius: 0.5rem;
            border-bottom-right-radius: 0.5rem;
            font-size: 0.875rem;
            color: #0f172a;
        }
        details > summary {
            list-style: none;
        }
        details > summary::-webkit-details-marker {
            display: none;
        }
    </style>
</head>

<body class="min-h-screen bg-[#F4F7FA] text-slate-800 antialiased">
    @auth
        {{-- Top Navbar --}}
        <nav class="sticky top-0 z-30 border-t-4 border-[#FAB715] bg-[#005FAC] text-white shadow-sm">
            <div class="mx-auto flex max-w-7xl items-center justify-between gap-4 px-4 py-2.5 sm:px-6">
                {{-- Brand & Tombol Burger (Mobile) --}}
                <div class="flex items-center gap-3">
                    <button type="button" id="mobile-menu-open" aria-label="Buka menu navigasi"
                        aria-controls="mobile-sidebar" aria-expanded="false"
                        class="inline-flex items-center justify-center rounded-lg p-2 text-white/90 transition hover:bg-white/10 hover:text-[#FAB715] focus:outline-none focus:ring-2 focus:ring-[#FAB715] lg:hidden">
                        <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor"
                            aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round"
                                d="M3.75 6.75h16.5M3.75 12h16.5m-16.5 5.25h16.5" />
                        </svg>
                    </button>

                    <a href="{{ route('home') }}" class="flex items-center gap-2.5">
                        <img src="{{ asset('image/Logo.png') }}" alt="Logo PARIBAN" class="h-9 w-9 shrink-0 object-contain">
                        <div class="leading-tight">
                            <span class="block text-base font-bold tracking-tight text-white">
                                PARIBAN
                                <span class="ml-1 hidden font-normal text-white/75 sm:inline">| Pemantauan Risiko</span>
                            </span>
                            <span class="block text-[11px] font-normal text-white/75">Kanwil DJPb Sumatera Utara</span>
                        </div>
                    </a>
                </div>

                {{-- Menu Navigasi Desktop (>= lg) --}}
                <div class="hidden lg:flex lg:items-center lg:gap-1">
                    @if (auth()->user()->isPrivileged())
                        <a href="{{ route('dashboard.index') }}"
                            class="rounded-lg px-3 py-1.5 text-sm transition {{ request()->routeIs('dashboard.index') ? 'bg-white/15 font-semibold text-[#FAB715]' : 'text-white/90 hover:bg-white/10 hover:text-white' }}">
                            Dashboard Master
                        </a>
                        <a href="{{ route('persetujuan.index') }}"
                            class="inline-flex items-center gap-1.5 rounded-lg px-3 py-1.5 text-sm transition {{ request()->routeIs('persetujuan.*') ? 'bg-white/15 font-semibold text-[#FAB715]' : 'text-white/90 hover:bg-white/10 hover:text-white' }}">
                            <span>Persetujuan</span>
                            @if (($jumlahAntreanPersetujuan ?? 0) > 0)
                                <span class="inline-flex min-w-[20px] items-center justify-center rounded-full bg-[#FAB715] px-1.5 py-0.5 text-[11px] font-bold leading-none text-slate-900">{{ $jumlahAntreanPersetujuan }}</span>
                            @endif
                        </a>
                    @endif
                    @if (auth()->user()->bidang_id)
                        <a href="{{ route('dashboard.bidang') }}"
                            class="rounded-lg px-3 py-1.5 text-sm transition {{ request()->routeIs('dashboard.bidang') ? 'bg-white/15 font-semibold text-[#FAB715]' : 'text-white/90 hover:bg-white/10 hover:text-white' }}">
                            Dashboard Bidang
                        </a>
                    @endif
                    @if (auth()->user()->isPrivileged())
                        <a href="{{ route('risiko.penetapan') }}"
                            class="rounded-lg px-3 py-1.5 text-sm transition {{ request()->routeIs('risiko.penetapan*') ? 'bg-white/15 font-semibold text-[#FAB715]' : 'text-white/90 hover:bg-white/10 hover:text-white' }}">
                            Penetapan
                        </a>
                        <a href="{{ route('risiko.evaluasi-bulanan') }}"
                            class="rounded-lg px-3 py-1.5 text-sm transition {{ request()->routeIs('risiko.evaluasi-bulanan*') ? 'bg-white/15 font-semibold text-[#FAB715]' : 'text-white/90 hover:bg-white/10 hover:text-white' }}">
                            Evaluasi Bulanan
                        </a>
                    @endif
                    <a href="{{ route('risiko.index') }}"
                        class="rounded-lg px-3 py-1.5 text-sm transition {{ request()->routeIs('risiko.index', 'risiko.show', 'risiko.create', 'risiko.edit') ? 'bg-white/15 font-semibold text-[#FAB715]' : 'text-white/90 hover:bg-white/10 hover:text-white' }}">
                        Kejadian Risiko
                    </a>
                    <a href="{{ route('formulir-mitigasi.index') }}"
                        class="inline-flex items-center gap-1.5 rounded-lg px-3 py-1.5 text-sm transition {{ request()->routeIs('formulir-mitigasi.*') ? 'bg-white/15 font-semibold text-[#FAB715]' : 'text-white/90 hover:bg-white/10 hover:text-white' }}">
                        <span>Formulir Mitigasi</span>
                        @if (auth()->user()->isPrivileged() && ($jumlahAntreanFormulirMitigasi ?? 0) > 0)
                            <span class="inline-flex min-w-[20px] items-center justify-center rounded-full bg-[#FAB715] px-1.5 py-0.5 text-[11px] font-bold leading-none text-slate-900">{{ $jumlahAntreanFormulirMitigasi }}</span>
                        @endif
                    </a>
                    <a href="{{ route('risiko.laporan') }}"
                        class="rounded-lg px-3 py-1.5 text-sm transition {{ request()->routeIs('risiko.laporan') ? 'bg-white/15 font-semibold text-[#FAB715]' : 'text-white/90 hover:bg-white/10 hover:text-white' }}">
                        Laporan
                    </a>
                    @if (auth()->user()->isPrivileged())
                        <a href="{{ route('tkpmr.index') }}"
                            class="rounded-lg px-3 py-1.5 text-sm transition {{ request()->routeIs('tkpmr.*') ? 'bg-white/15 font-semibold text-[#FAB715]' : 'text-white/90 hover:bg-white/10 hover:text-white' }}">
                            TKPMR
                        </a>
                    @endif
                </div>

                {{-- Info User & Logout Desktop (>= lg) --}}
                <div class="hidden lg:flex lg:items-center lg:gap-3 lg:text-sm">
                    <div class="border-r border-white/20 pr-3 text-right leading-tight">
                        <div class="font-medium text-white">{{ auth()->user()->name }}</div>
                        <div class="text-[11px] text-white/75">{{ auth()->user()->role }}</div>
                    </div>
                    <form method="POST" action="{{ route('logout') }}">
                        @csrf
                        <button type="submit"
                            class="rounded-lg bg-[#FAB715] px-3.5 py-1.5 text-sm font-semibold text-slate-900 transition hover:bg-[#e6a300] focus:outline-none focus:ring-2 focus:ring-white/40">
                            Keluar
                        </button>
                    </form>
                </div>
            </div>
        </nav>

        {{-- Backdrop Overlay Sidebar Mobile --}}
        <div id="mobile-sidebar-backdrop"
            class="pointer-events-none fixed inset-0 z-40 bg-slate-900/50 opacity-0 transition-opacity duration-300 lg:hidden"
            aria-hidden="true"></div>

        {{-- Off-Canvas Sidebar Menu Mobile (< lg) --}}
        <aside id="mobile-sidebar" aria-label="Menu Navigasi Mobile"
            class="fixed inset-y-0 left-0 z-50 flex w-72 max-w-[82vw] -translate-x-full flex-col bg-white shadow-xl transition-transform duration-300 ease-in-out lg:hidden">
            {{-- Header Sidebar --}}
            <div class="flex items-center justify-between border-t-4 border-[#FAB715] bg-[#005FAC] px-4 py-3 text-white">
                <a href="{{ route('home') }}" class="flex items-center gap-2.5 font-bold">
                    <img src="{{ asset('image/Logo.png') }}" alt="Logo PARIBAN" class="h-8 w-8 shrink-0 object-contain">
                    <div class="leading-tight">
                        <span class="block text-sm">PARIBAN</span>
                        <span class="block text-[11px] font-normal text-white/80">Pemantauan Risiko Online</span>
                    </div>
                </a>
                <button type="button" id="mobile-menu-close" aria-label="Tutup menu navigasi"
                    class="rounded-lg p-1.5 text-white/80 transition hover:bg-white/10 hover:text-[#FAB715]">
                    <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor"
                        aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M6 18 18 6M6 6l12 12" />
                    </svg>
                </button>
            </div>

            {{-- Info Pengguna di Sidebar --}}
            <div class="border-b border-slate-200 bg-slate-50 px-4 py-3">
                <p class="truncate text-sm font-semibold text-slate-900">{{ auth()->user()->name }}</p>
                <p class="mt-0.5 text-xs text-slate-500">Peran: {{ auth()->user()->role }}</p>
            </div>

            {{-- Daftar Menu Navigasi Vertikal --}}
            <div class="flex grow flex-col gap-1 overflow-y-auto p-3">
                @if (auth()->user()->isPrivileged())
                    <a href="{{ route('dashboard.index') }}"
                        class="flex items-center rounded-lg px-3 py-2.5 text-sm transition {{ request()->routeIs('dashboard.index') ? 'bg-[#005FAC] font-semibold text-white' : 'text-slate-700 hover:bg-slate-100 hover:text-[#005FAC]' }}">
                        Dashboard Master
                    </a>
                    <a href="{{ route('persetujuan.index') }}"
                        class="flex items-center justify-between rounded-lg px-3 py-2.5 text-sm transition {{ request()->routeIs('persetujuan.*') ? 'bg-[#005FAC] font-semibold text-white' : 'text-slate-700 hover:bg-slate-100 hover:text-[#005FAC]' }}">
                        <span>Persetujuan</span>
                        @if (($jumlahAntreanPersetujuan ?? 0) > 0)
                            <span class="inline-flex min-w-[20px] items-center justify-center rounded-full bg-[#FAB715] px-1.5 py-0.5 text-[11px] font-bold leading-none text-slate-900">{{ $jumlahAntreanPersetujuan }}</span>
                        @endif
                    </a>
                @endif
                @if (auth()->user()->bidang_id)
                    <a href="{{ route('dashboard.bidang') }}"
                        class="flex items-center rounded-lg px-3 py-2.5 text-sm transition {{ request()->routeIs('dashboard.bidang') ? 'bg-[#005FAC] font-semibold text-white' : 'text-slate-700 hover:bg-slate-100 hover:text-[#005FAC]' }}">
                        Dashboard Bidang
                    </a>
                @endif
                @if (auth()->user()->isPrivileged())
                    <a href="{{ route('risiko.penetapan') }}"
                        class="flex items-center rounded-lg px-3 py-2.5 text-sm transition {{ request()->routeIs('risiko.penetapan*') ? 'bg-[#005FAC] font-semibold text-white' : 'text-slate-700 hover:bg-slate-100 hover:text-[#005FAC]' }}">
                        Penetapan Tahunan
                    </a>
                    <a href="{{ route('risiko.evaluasi-bulanan') }}"
                        class="flex items-center rounded-lg px-3 py-2.5 text-sm transition {{ request()->routeIs('risiko.evaluasi-bulanan*') ? 'bg-[#005FAC] font-semibold text-white' : 'text-slate-700 hover:bg-slate-100 hover:text-[#005FAC]' }}">
                        Evaluasi Bulanan
                    </a>
                @endif
                <a href="{{ route('risiko.index') }}"
                    class="flex items-center rounded-lg px-3 py-2.5 text-sm transition {{ request()->routeIs('risiko.index', 'risiko.show', 'risiko.create', 'risiko.edit') ? 'bg-[#005FAC] font-semibold text-white' : 'text-slate-700 hover:bg-slate-100 hover:text-[#005FAC]' }}">
                    Kejadian Risiko
                </a>
                <a href="{{ route('formulir-mitigasi.index') }}"
                    class="flex items-center justify-between rounded-lg px-3 py-2.5 text-sm transition {{ request()->routeIs('formulir-mitigasi.*') ? 'bg-[#005FAC] font-semibold text-white' : 'text-slate-700 hover:bg-slate-100 hover:text-[#005FAC]' }}">
                    <span>Formulir Mitigasi</span>
                    @if (auth()->user()->isPrivileged() && ($jumlahAntreanFormulirMitigasi ?? 0) > 0)
                        <span class="inline-flex min-w-[20px] items-center justify-center rounded-full bg-[#FAB715] px-1.5 py-0.5 text-[11px] font-bold leading-none text-slate-900">{{ $jumlahAntreanFormulirMitigasi }}</span>
                    @endif
                </a>
                <a href="{{ route('risiko.laporan') }}"
                    class="flex items-center rounded-lg px-3 py-2.5 text-sm transition {{ request()->routeIs('risiko.laporan') ? 'bg-[#005FAC] font-semibold text-white' : 'text-slate-700 hover:bg-slate-100 hover:text-[#005FAC]' }}">
                    Laporan
                </a>
                @if (auth()->user()->isPrivileged())
                    <a href="{{ route('tkpmr.index') }}"
                        class="flex items-center rounded-lg px-3 py-2.5 text-sm transition {{ request()->routeIs('tkpmr.*') ? 'bg-[#005FAC] font-semibold text-white' : 'text-slate-700 hover:bg-slate-100 hover:text-[#005FAC]' }}">
                        TKPMR (UKMR)
                    </a>
                @endif
            </div>

            {{-- Footer Sidebar (Logout) --}}
            <div class="border-t border-slate-200 p-4">
                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button type="submit"
                        class="w-full rounded-lg bg-[#FAB715] px-4 py-2 text-center text-sm font-semibold text-slate-900 transition hover:bg-[#e6a300]">
                        Keluar
                    </button>
                </form>
            </div>
        </aside>
    @endauth

    <main class="mx-auto max-w-7xl px-4 py-6 sm:px-6">
        @if (session('success'))
            <div role="status"
                class="mb-5 flex items-start gap-2.5 rounded-lg border border-emerald-200 border-l-4 border-l-emerald-600 bg-emerald-50/80 px-4 py-3 text-sm text-emerald-900">
                <svg class="mt-0.5 h-4 w-4 shrink-0 text-emerald-600" fill="none" viewBox="0 0 24 24" stroke-width="2"
                    stroke="currentColor" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="m4.5 12.75 6 6 9-13.5" />
                </svg>
                <span>{{ session('success') }}</span>
            </div>
        @endif
        @if (session('error'))
            <div role="alert"
                class="mb-5 flex items-start gap-2.5 rounded-lg border border-red-200 border-l-4 border-l-red-600 bg-red-50/80 px-4 py-3 text-sm text-red-900">
                <svg class="mt-0.5 h-4 w-4 shrink-0 text-red-600" fill="none" viewBox="0 0 24 24" stroke-width="2"
                    stroke="currentColor" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round"
                        d="M12 9v3.75m9-.75a9 9 0 1 1-18 0 9 9 0 0 1 18 0Zm-9 3.75h.008v.008H12v-.008Z" />
                </svg>
                <span>{{ session('error') }}</span>
            </div>
        @endif
        @if ($errors->any() && auth()->check())
            <div role="alert"
                class="mb-5 rounded-lg border border-red-200 border-l-4 border-l-red-600 bg-red-50/80 px-4 py-3 text-sm text-red-900">
                <p class="font-semibold">Mohon periksa kembali isian berikut:</p>
                <ul class="mt-1 ml-5 list-disc space-y-0.5">
                    @foreach ($errors->all() as $e)
                        <li>{{ $e }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        @yield('content')
    </main>

    @auth
        <script>
            document.addEventListener('DOMContentLoaded', () => {
                const openBtn = document.getElementById('mobile-menu-open');
                const closeBtn = document.getElementById('mobile-menu-close');
                const sidebar = document.getElementById('mobile-sidebar');
                const backdrop = document.getElementById('mobile-sidebar-backdrop');

                if (!openBtn || !closeBtn || !sidebar || !backdrop) return;

                const openSidebar = () => {
                    sidebar.classList.remove('-translate-x-full');
                    backdrop.classList.remove('opacity-0', 'pointer-events-none');
                    openBtn.setAttribute('aria-expanded', 'true');
                    document.body.classList.add('overflow-hidden');
                };

                const closeSidebar = () => {
                    sidebar.classList.add('-translate-x-full');
                    backdrop.classList.add('opacity-0', 'pointer-events-none');
                    openBtn.setAttribute('aria-expanded', 'false');
                    document.body.classList.remove('overflow-hidden');
                };

                openBtn.addEventListener('click', openSidebar);
                closeBtn.addEventListener('click', closeSidebar);
                backdrop.addEventListener('click', closeSidebar);

                document.addEventListener('keydown', (e) => {
                    if (e.key === 'Escape' && !sidebar.classList.contains('-translate-x-full')) {
                        closeSidebar();
                    }
                });

                window.addEventListener('resize', () => {
                    if (window.innerWidth >= 1024 && !sidebar.classList.contains('-translate-x-full')) {
                        closeSidebar();
                    }
                });
            });
        </script>
    @endauth
</body>

</html>
