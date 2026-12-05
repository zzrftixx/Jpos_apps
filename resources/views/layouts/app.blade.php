<!DOCTYPE html>
<html lang="id" x-data="{ sidebarOpen: false, showPromoShiftModal: false }">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="jpos-detak-url" content="{{ route('jpos.detak', [], false) }}">
    <meta name="jpos-tutup-url" content="{{ route('jpos.tutup', [], false) }}">
    @auth
    <meta name="jpos-auth" content="1">
    @endauth
    <title>@yield('title', 'Dashboard') - {{ $storeProfile['name'] ?? 'JPOS by JaylaTech' }}</title>
    <link rel="icon" type="image/png" href="{{ !empty($storeProfile['logo']) ? route('media', ['path' => $storeProfile['logo']], false) : '' }}@if(empty($storeProfile['logo']))@aset('images/favicon.png')@endif">

    @include('partials.head-assets')
    <style>
        [x-cloak]{display:none!important}
        @view-transition { navigation: auto; }
        ::view-transition-old(root),
        ::view-transition-new(root) {
            animation-duration: 90ms;
        }
    </style>
    @stack('styles')
</head>
<body class="bg-slate-100 text-slate-800 antialiased" style="font-family: -apple-system,BlinkMacSystemFont,'Segoe UI',Roboto,Helvetica,Arial,sans-serif;">

<div class="flex h-screen overflow-hidden">
    {{-- Sidebar --}}
    <aside :class="sidebarOpen ? 'translate-x-0' : '-translate-x-full'"
           class="fixed z-40 inset-y-0 left-0 w-64 bg-white border-r border-slate-200 text-slate-700 shadow-xl lg:shadow-none transform transition-transform flex flex-col {{ request()->routeIs('kasir.index') ? '' : 'lg:translate-x-0 lg:static' }}">
        {{-- Header Toko & Brand --}}
        <div class="flex items-center justify-between px-4 h-16 border-b border-slate-200/80 bg-slate-50/50 shrink-0">
            <div class="flex items-center gap-2.5 min-w-0">
                @if(!empty($storeProfile['logo']))
                    <img src="{{ url('media/'.$storeProfile['logo']) }}" alt="{{ $storeProfile['name'] ?? 'Logo' }}" class="w-10 h-10 rounded-xl object-cover border border-slate-200/80 shadow-sm shrink-0">
                @else
                    <div class="w-10 h-10 rounded-xl bg-brand-600 text-white flex items-center justify-center font-bold text-base shadow-sm shrink-0">
                        {{ strtoupper(substr($storeProfile['name'] ?? 'J', 0, 1)) }}
                    </div>
                @endif
                <div class="min-w-0">
                    <div class="font-bold text-slate-900 text-sm leading-tight truncate">{{ $storeProfile['name'] ?? 'JPOS' }}</div>
                    <div class="flex items-center gap-1.5 mt-0.5">
                        <span class="w-1.5 h-1.5 rounded-full bg-emerald-500 animate-pulse"></span>
                        <span class="text-[11px] text-slate-500 font-medium leading-none">Point of Sale</span>
                    </div>
                </div>
            </div>
            <button type="button" @click="sidebarOpen = false" class="lg:hidden p-1.5 rounded-lg text-slate-400 hover:text-slate-700 hover:bg-slate-200/60 transition" title="Tutup Menu">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
            </button>
        </div>

        {{-- Navigasi Menu Samping --}}
        <nav data-sidebar-nav class="flex-1 overflow-y-auto py-3 px-3 space-y-1 text-sm">

            @php $u = auth()->user(); @endphp

            {{-- 1. UTAMA (Dashboard & Hero Buka Kasir) --}}
            @if($u && $u->can_access('dashboard'))
            <a href="{{ route('dashboard') }}" class="nav-link {{ request()->routeIs('dashboard') ? 'nav-active' : '' }}">
                <x-icon.grid />
                <span>Dashboard</span>
            </a>
            @endif

            @if($u && $u->can_access('kasir'))
            <a href="{{ route('kasir.index') }}"
               class="hero-kasir-btn group {{ request()->routeIs('kasir.index') ? 'hero-kasir-active' : '' }}"
               title="Buka Modul Kasir Penjualan (Shortcut: F2)">
                <div class="flex items-center gap-2.5 min-w-0">
                    <div class="w-8 h-8 rounded-lg bg-white/20 backdrop-blur-sm flex items-center justify-center shrink-0 shadow-sm group-hover:bg-white/30 transition">
                        <svg class="w-4 h-4 text-white shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <rect x="3" y="3" width="18" height="11" rx="2" />
                            <path d="M7 7h10M7 10h5" />
                            <path d="M12 14v3" />
                            <path d="M4 17h16v3a1 1 0 01-1 1H5a1 1 0 01-1-1v-3z" />
                            <circle cx="12" cy="19" r="0.75" fill="currentColor" />
                        </svg>
                    </div>
                    <div class="min-w-0">
                        <div class="font-bold text-[13px] text-white leading-tight">Buka Kasir</div>
                        <div class="text-[10px] text-blue-100 font-medium leading-tight">Transaksi Baru</div>
                    </div>
                </div>
                <span class="text-[10px] font-extrabold uppercase px-1.5 py-0.5 rounded bg-white/20 text-white tracking-wider shrink-0 ml-1">F2</span>
            </a>
            @endif

            {{-- 2. TRANSAKSI (Aktivitas Penjualan Harian) --}}
            @php
                $adaMenuTransaksi = $u && (
                    (\App\Models\Setting::isFeatureEnabled('shift_kasir') && ($u->can_access('kasir') || $u->can_access('shift'))) ||
                    (\App\Models\Setting::isFeatureEnabled('waiting_list') && $u->can_access('kasir')) ||
                    (\App\Models\Setting::isFeatureEnabled('retur') && $u->can_access('retur')) ||
                    (\App\Models\Setting::isFeatureEnabled('pembelian') && $u->can_access('pembelian')) ||
                    (\App\Models\Setting::isFeatureEnabled('kas') && $u->can_access('kas'))
                );
            @endphp
            @if($adaMenuTransaksi)
            <div class="nav-group-title flex items-center justify-between">
                <span class="flex items-center gap-1.5"><span class="w-1.5 h-1.5 rounded-full bg-emerald-500"></span> Transaksi</span>
            </div>

            @if(\App\Models\Setting::isFeatureEnabled('shift_kasir'))
                @if(\App\Models\Setting::shiftKasirEnabled())
                <a href="{{ route('shift.index') }}" class="nav-link {{ request()->routeIs('shift.*') ? 'nav-active' : '' }}">
                    <svg width="18" height="18" class="w-4 h-4 shrink-0 text-slate-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z" />
                    </svg>
                    <span>Shift Kasir</span>
                    @php $hasOpenShift = isset($activeShift) ? ($activeShift !== null) : \App\Models\CashierShift::where('status', 'open')->where('user_id', $u->id)->exists(); @endphp
                    @if($hasOpenShift)
                        <span class="ml-auto flex items-center gap-1 text-[10px] font-bold text-emerald-600 bg-emerald-50 border border-emerald-200 px-1.5 py-0.5 rounded-full">
                            <span class="w-1.5 h-1.5 rounded-full bg-emerald-500 animate-pulse"></span>
                            <span>Aktif</span>
                        </span>
                    @endif
                </a>
                @else
                <button type="button" @click="showPromoShiftModal = true" class="nav-link w-full text-left flex items-center justify-between group cursor-pointer">
                    <span class="flex items-center gap-2">
                        <svg width="18" height="18" class="w-4 h-4 shrink-0 text-slate-400 group-hover:text-amber-500 transition" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z" />
                        </svg>
                        <span>Shift Kasir</span>
                    </span>
                    <span class="inline-flex items-center gap-1 px-1.5 py-0.5 rounded text-[10px] font-bold bg-amber-100 text-amber-800 border border-amber-200">
                        <svg class="w-2.5 h-2.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z"/></svg>
                        PRO
                    </span>
                </button>
                @endif
            @endif

            @if(\App\Models\Setting::isFeatureEnabled('waiting_list'))
            <a href="{{ route('kasir.waiting-list') }}" class="nav-link {{ request()->routeIs('kasir.waiting-list*') ? 'nav-active' : '' }}">
                <x-icon.receipt />
                <span>Waiting List &amp; DP</span>
                @php $waitingCount = isset($waitingCount) ? $waitingCount : (isset($jumlahPesanan) ? $jumlahPesanan : \App\Models\Sale::pesanan()->count()); @endphp
                @if($waitingCount > 0)
                    <span class="ml-auto bg-amber-500 text-white text-[10px] font-bold rounded-full px-2 py-0.5 leading-none shadow-sm">{{ $waitingCount }}</span>
                @endif
            </a>
            @endif

            @if($u->can_access('retur') && \App\Models\Setting::isFeatureEnabled('retur'))
            <a href="{{ route('retur.index') }}" class="nav-link {{ request()->routeIs('retur.*') ? 'nav-active' : '' }}">
                <x-icon.return />
                <span>Retur Penjualan</span>
            </a>
            @endif

            @if($u->can_access('pembelian') && \App\Models\Setting::isFeatureEnabled('pembelian'))
            <a href="{{ route('pembelian.index') }}" class="nav-link {{ request()->routeIs('pembelian.*') ? 'nav-active' : '' }}">
                <x-icon.truck />
                <span>Pembelian &amp; Restock</span>
                @php $hutangCount = \App\Models\Purchase::where('sisa_hutang', '>', 0)->count(); @endphp
                @if($hutangCount > 0)
                    <span class="ml-auto bg-orange-500 text-white text-[10px] font-bold rounded-full px-2 py-0.5 leading-none shadow-sm">{{ $hutangCount }}</span>
                @endif
            </a>
            @endif

            @if($u->can_access('kas') && \App\Models\Setting::isFeatureEnabled('kas'))
            <a href="{{ route('kas.index') }}" class="nav-link {{ request()->routeIs('kas.*') ? 'nav-active' : '' }}">
                <x-icon.cash />
                <span>Kas Masuk / Keluar</span>
            </a>
            @endif
            @endif

            {{-- 3. KATALOG & MASTER DATA --}}
            @php
                $hasMasterAccess = $u && ($u->can_access('produk') || $u->can_access('kategori') || $u->can_access('satuan') || $u->can_access('supplier') || ($u->can_access('pelanggan') && \App\Models\Setting::isFeatureEnabled('pelanggan')) || ($u->can_access('planogram') && \App\Models\Setting::isFeatureEnabled('planogram')) || ($u->can_access('kasir') && (\App\Models\Setting::isFeatureEnabled('cetak_barcode') || \App\Models\Setting::isFeatureEnabled('promo') || \App\Models\Setting::isFeatureEnabled('fnb_meja'))));
            @endphp

            @if($hasMasterAccess)
            <div class="nav-group-title flex items-center justify-between">
                <span class="flex items-center gap-1.5"><span class="w-1.5 h-1.5 rounded-full bg-blue-500"></span> Katalog &amp; Master</span>
            </div>

            @if($u->can_access('produk'))
            <a href="{{ route('produk.index') }}" class="nav-link {{ request()->routeIs('produk.*') ? 'nav-active' : '' }}">
                <x-icon.box />
                <span>Produk</span>
            </a>
            @endif

            @if($u->can_access('kategori'))
            <a href="{{ route('kategori.index') }}" class="nav-link {{ request()->routeIs('kategori.*') ? 'nav-active' : '' }}">
                <x-icon.tag />
                <span>Kategori</span>
            </a>
            @endif

            @if($u->can_access('satuan'))
            <a href="{{ route('satuan.index') }}" class="nav-link {{ request()->routeIs('satuan.*') ? 'nav-active' : '' }}">
                <x-icon.tag />
                <span>Satuan</span>
            </a>
            @endif

            @if($u->can_access('kasir') && \App\Models\Setting::isFeatureEnabled('promo'))
            <a href="{{ route('promo.index') }}" class="nav-link {{ request()->routeIs('promo.*') ? 'nav-active' : '' }}">
                <x-icon.percent />
                <span>Promo &amp; Diskon</span>
            </a>
            @endif

            @if($u->can_access('kasir') && \App\Models\Setting::isFeatureEnabled('cetak_barcode'))
            <a href="{{ route('barcode.index') }}" class="nav-link {{ request()->routeIs('barcode.*') ? 'nav-active' : '' }}">
                <x-icon.barcode />
                <span>Cetak Barcode Label</span>
            </a>
            @endif

            @if($u->can_access('planogram') && \App\Models\Setting::isFeatureEnabled('planogram'))
            <a href="{{ route('planogram.index') }}" class="nav-link {{ request()->routeIs('planogram.*') ? 'nav-active' : '' }}">
                <x-icon.grid />
                <span>Planogram (Rak Toko)</span>
            </a>
            @endif

            @if($u->can_access('pelanggan') && \App\Models\Setting::isFeatureEnabled('pelanggan'))
            <a href="{{ route('pelanggan.index') }}" class="nav-link {{ request()->routeIs('pelanggan.*') ? 'nav-active' : '' }}">
                <x-icon.users />
                <span>Pelanggan</span>
            </a>
            @endif

            @if($u->can_access('supplier'))
            <a href="{{ route('supplier.index') }}" class="nav-link {{ request()->routeIs('supplier.*') ? 'nav-active' : '' }}">
                <x-icon.truck />
                <span>Supplier</span>
            </a>
            @endif

            @if($u->can_access('kasir') && \App\Models\Setting::isFeatureEnabled('fnb_meja'))
            <a href="{{ route('meja.index') }}" class="nav-link {{ request()->routeIs('meja.*') ? 'nav-active' : '' }}">
                <x-icon.store />
                <span>Barcode Meja (F&amp;B)</span>
            </a>
            @endif
            @endif

            {{-- 4. LAPORAN & ANALISIS --}}
            @if($u && $u->can_access('laporan'))
            <div class="nav-group-title flex items-center gap-1.5"><span class="w-1.5 h-1.5 rounded-full bg-sky-500"></span> Analisis</div>
            <a href="{{ route('laporan.penjualan') }}" class="nav-link {{ request()->routeIs('laporan.*') ? 'nav-active' : '' }}">
                <x-icon.chart />
                <span>Laporan</span>
            </a>
            @endif

            {{-- 5. MANAJEMEN --}}
            @if($u && ($u->can_access('user') || $u->can_access('role')))
            <div class="nav-group-title flex items-center gap-1.5"><span class="w-1.5 h-1.5 rounded-full bg-purple-500"></span> Manajemen</div>
            @if($u->can_access('user'))
            <a href="{{ route('user.index') }}" class="nav-link {{ request()->routeIs('user.*') ? 'nav-active' : '' }}">
                <x-icon.user />
                <span>User Kasir</span>
            </a>
            @endif
            @if($u->can_access('role'))
            <a href="{{ route('role.index') }}" class="nav-link {{ request()->routeIs('role.*') ? 'nav-active' : '' }}">
                <x-icon.shield />
                <span>Hak Akses Role</span>
            </a>
            @endif
            @endif

            {{-- 6. PENGATURAN (ACCORDION COLLAPSIBLE & SUPER RINGKAS) --}}
            @if($u && $u->can_access('pengaturan'))
            @php
                $isPengaturanActive = request()->routeIs('pengaturan.*');
            @endphp
            <div x-data="{
                open: {{ $isPengaturanActive ? 'true' : '(sessionStorage.getItem(\'jpos_nav_pengaturan\') === \'true\')' }},
                toggle() {
                    this.open = !this.open;
                    sessionStorage.setItem('jpos_nav_pengaturan', this.open ? 'true' : 'false');
                }
            }" class="pt-1.5">
                {{-- Accordion Header Button --}}
                <button type="button"
                        @click="toggle()"
                        class="w-full flex items-center justify-between px-3 py-2 rounded-xl text-xs font-bold transition select-none cursor-pointer group"
                        :class="open || {{ $isPengaturanActive ? 'true' : 'false' }} ? 'bg-amber-50/80 text-amber-900 border border-amber-200/80' : 'text-slate-500 hover:bg-slate-100 hover:text-slate-800'">
                    <span class="flex items-center gap-2">
                        <span class="w-2 h-2 rounded-full bg-amber-500"></span>
                        <span class="uppercase tracking-wider">Pengaturan</span>
                    </span>
                    <div class="flex items-center gap-1">
                        <span class="text-[10px] font-semibold text-slate-400 group-hover:text-slate-600" x-text="open ? 'Tutup' : 'Lihat'"></span>
                        <svg class="w-3.5 h-3.5 text-slate-400 transition-transform duration-200"
                             :class="{ 'rotate-180 text-amber-600': open }"
                             fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M19 9l-7 7-7-7" />
                        </svg>
                    </div>
                </button>

                {{-- Collapsible Sub-menu Container --}}
                <div x-show="open"
                     x-cloak
                     x-transition:enter="transition ease-out duration-150"
                     x-transition:enter-start="opacity-0 -translate-y-1"
                     x-transition:enter-end="opacity-100 translate-y-0"
                     class="mt-1.5 ml-2.5 pl-2.5 border-l-2 border-amber-200/60 space-y-0.5">

                    {{-- Kelompok 1: Toko & Fitur --}}
                    <div class="text-[10px] font-bold text-slate-400 uppercase tracking-wider px-2 pt-1.5 pb-0.5">Toko &amp; Fitur</div>
                    <a href="{{ route('pengaturan.profil-toko') }}" class="nav-sublink {{ request()->routeIs('pengaturan.profil-toko') ? 'nav-sublink-active' : '' }}">
                        <x-icon.store /> <span>Profil Toko</span>
                    </a>
                    <a href="{{ route('pengaturan.fitur') }}" class="nav-sublink {{ request()->routeIs('pengaturan.fitur*') ? 'nav-sublink-active' : '' }}">
                        <svg class="w-4 h-4 shrink-0 text-blue-600" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6V4m0 2a2 2 0 100 4m0-4a2 2 0 110 4m-6 8a2 2 0 100-4m0 4a2 2 0 110-4m0 4v2m0-6V4m6 6v10m6-2a2 2 0 100-4m0 4a2 2 0 110-4m0 4v2m0-6V4"/></svg>
                        <span class="font-bold text-blue-700">Fitur Aplikasi</span>
                    </a>
                    <a href="{{ route('pengaturan.tampilan-kasir') }}" class="nav-sublink {{ request()->routeIs('pengaturan.tampilan-kasir') ? 'nav-sublink-active' : '' }}">
                        <x-icon.cart /> <span>Tampilan Kasir</span>
                    </a>
                    <a href="{{ route('pengaturan.mode-produk') }}" class="nav-sublink {{ request()->routeIs('pengaturan.mode-produk') ? 'nav-sublink-active' : '' }}">
                        <x-icon.box /> <span>Mode Produk</span>
                    </a>
                    <a href="{{ route('pengaturan.jaringan') }}" class="nav-sublink {{ request()->routeIs('pengaturan.jaringan') ? 'nav-sublink-active' : '' }}">
                        <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8.111 16.404a5.5 5.5 0 017.778 0M12 20h.01m-7.08-7.071c3.904-3.905 10.236-3.905 14.141 0M1.394 9.393c5.857-5.857 15.355-5.857 21.213 0" /></svg>
                        <span>Akses Jaringan (LAN)</span>
                    </a>
                    @if(\App\Models\Setting::isFeatureEnabled('shift_kasir'))
                        @if(\App\Models\Setting::shiftKasirEnabled())
                        <a href="{{ route('pengaturan.shift-kasir') }}" class="nav-sublink {{ request()->routeIs('pengaturan.shift-kasir') ? 'nav-sublink-active' : '' }}">
                            <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z" /></svg>
                            <span>Aturan Shift Kasir</span>
                        </a>
                        @endif
                    @endif

                    {{-- Kelompok 2: Printer & Struk --}}
                    <div class="text-[10px] font-bold text-slate-400 uppercase tracking-wider px-2 pt-2 pb-0.5">Printer &amp; Struk</div>
                    <a href="{{ route('pengaturan.printer-struk') }}" class="nav-sublink {{ request()->routeIs('pengaturan.printer-struk') ? 'nav-sublink-active' : '' }}">
                        <x-icon.printer /> <span>Printer Struk</span>
                    </a>
                    <a href="{{ route('pengaturan.template-struk') }}" class="nav-sublink {{ request()->routeIs('pengaturan.template-struk') ? 'nav-sublink-active' : '' }}">
                        <x-icon.receipt /> <span>Template Struk</span>
                    </a>
                    @if(\App\Models\Setting::isFeatureEnabled('cetak_barcode'))
                    <a href="{{ route('pengaturan.printer-barcode') }}" class="nav-sublink {{ request()->routeIs('pengaturan.printer-barcode') ? 'nav-sublink-active' : '' }}">
                        <x-icon.printer /> <span>Printer Barcode</span>
                    </a>
                    <a href="{{ route('pengaturan.template-barcode') }}" class="nav-sublink {{ request()->routeIs('pengaturan.template-barcode') ? 'nav-sublink-active' : '' }}">
                        <x-icon.barcode /> <span>Template Barcode</span>
                    </a>
                    @endif

                    {{-- Kelompok 3: Sistem & Keuangan --}}
                    <div class="text-[10px] font-bold text-slate-400 uppercase tracking-wider px-2 pt-2 pb-0.5">Sistem &amp; Keuangan</div>
                    @if(\App\Models\Setting::isFeatureEnabled('pajak'))
                    <a href="{{ route('pengaturan.pajak') }}" class="nav-sublink {{ request()->routeIs('pengaturan.pajak') ? 'nav-sublink-active' : '' }}">
                        <x-icon.percent /> <span>Pajak (PPN)</span>
                    </a>
                    @endif
                    @if(\App\Models\Setting::isFeatureEnabled('poin_loyalitas'))
                    <a href="{{ route('pengaturan.poin-loyalitas') }}" class="nav-sublink {{ request()->routeIs('pengaturan.poin-loyalitas') ? 'nav-sublink-active' : '' }}">
                        <x-icon.star /> <span>Poin &amp; Loyalitas</span>
                    </a>
                    @endif
                    <a href="{{ route('pengaturan.backup-restore') }}" class="nav-sublink {{ request()->routeIs('pengaturan.backup-restore') ? 'nav-sublink-active' : '' }}">
                        <x-icon.database /> <span>Backup &amp; Cloud</span>
                    </a>
                    <a href="{{ route('pengaturan.database') }}" class="nav-sublink {{ request()->routeIs('pengaturan.database') ? 'nav-sublink-active' : '' }}">
                        <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 7v10c0 2.21 3.582 4 8 4s8-1.79 8-4V7M4 7c0 2.21 3.582 4 8 4s8-1.79 8-4M4 7c0-2.21 3.582-4 8-4s8 1.79 8 4m0 5c0 2.21-3.582 4-8 4s-8-1.79-8-4"/></svg>
                        <span>Database</span>
                    </a>
                    <a href="{{ route('pengaturan.tentang') }}" class="nav-sublink {{ request()->routeIs('pengaturan.tentang') ? 'nav-sublink-active' : '' }}">
                        <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                        <span>Tentang Aplikasi</span>
                    </a>
                </div>
            </div>
            @endif
        </nav>

        {{-- Footer Sidebar --}}
        <div class="p-3 border-t border-slate-200/80 bg-slate-50/70 text-xs text-slate-500 shrink-0">
            <div class="flex items-center justify-between mb-1 pb-1 border-b border-slate-200/60">
                <span class="text-[10px] font-bold text-slate-400 uppercase tracking-wider">ID Toko</span>
                <span class="font-mono text-xs font-bold px-1.5 py-0.5 rounded bg-blue-50 text-blue-700 border border-blue-200">
                    {{ \App\Support\LicenseManager::getStoreId() }}
                </span>
            </div>
            <div class="flex items-center justify-between text-[11px] text-slate-600">
                <span class="font-semibold truncate max-w-[140px]">{{ $storeProfile['name'] ?? 'JPOS by JaylaTech' }}</span>
                <span class="text-[10px] font-mono text-slate-400">v{{ config('jpos.version') }}</span>
            </div>
        </div>
    </aside>
    {{-- Dimuat DI SINI dan TANPA defer, tepat setelah menunya ada di DOM: skrip ini
         mengembalikan posisi gulir, dan itu harus terjadi sebelum peramban menggambar.
         Kalau ditaruh di <head> dengan defer, menu sempat tergambar di posisi atas dulu
         lalu melompat - terlihat sebagai kedipan di setiap perpindahan halaman. --}}
    <script src="@aset('vendor/jpos-sidebar.js')"></script>

    <div class="fixed inset-0 bg-black/40 z-30 {{ request()->routeIs('kasir.index') ? '' : 'lg:hidden' }}" x-show="sidebarOpen" x-cloak @click="sidebarOpen = false"></div>

    {{-- Main --}}
    <div class="flex-1 flex flex-col min-w-0">
        @if(!request()->routeIs('kasir.index'))
        <header class="h-16 bg-white border-b flex items-center justify-between px-4 lg:px-6 shrink-0">
            <div class="flex items-center gap-3">
                <button @click="sidebarOpen = !sidebarOpen" class="lg:hidden p-2 rounded hover:bg-slate-100">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16"/></svg>
                </button>
                <h1 class="font-semibold text-lg text-slate-800">@yield('title', 'Dashboard')</h1>
            </div>
            <div class="flex items-center gap-3" x-data="{ open: false }">
                <div class="text-right hidden sm:block">
                    <div class="text-sm font-medium">{{ auth()->user()->name ?? '' }}</div>
                    <div class="text-xs text-slate-400">{{ auth()->user()->role->name ?? '-' }}</div>
                </div>
                <div class="relative">
                    <button @click="open = !open" class="w-9 h-9 rounded-full bg-brand-500 text-white flex items-center justify-center font-semibold">
                        {{ strtoupper(substr(auth()->user()->name ?? 'U', 0, 1)) }}
                    </button>
                    <div x-show="open" @click.outside="open=false" x-cloak class="absolute right-0 mt-2 w-40 bg-white rounded-lg shadow-lg border py-1 text-sm z-50">
                        <form method="POST" action="{{ route('logout') }}">
                            @csrf
                            <button class="w-full text-left px-4 py-2 hover:bg-slate-50 text-red-600">Logout</button>
                        </form>
                    </div>
                </div>
            </div>
        </header>
        @endif

        {{-- Kelas tambahan per halaman. Kosong untuk hampir semua halaman - hanya Modul
             Kasir yang mengisinya, supaya isinya bisa memakai TINGGI SISA alih-alih tinggi
             penuh. Tanpa ini, satu spanduk peringatan di atas mendorong panel keranjang ke
             bawah lipatan layar, dan tombol Bayar ikut terdorong bersamanya. --}}
        {{-- pb-24 di layar sempit: bilah navigasi bawah menutupi ~64px, dan tanpa
             ruang ini tombol terakhir tiap halaman berada persis di belakangnya. --}}
        <main class="flex-1 overflow-y-auto {{ request()->routeIs('kasir.index') ? 'p-2 sm:p-3 lg:p-4 pb-20 lg:pb-4' : 'p-4 lg:p-6 pb-24 lg:pb-6' }} @yield('kelas-main')">
            @if(session('pemulihan_login'))
                <div class="mb-4 bg-red-50 border border-red-200 text-red-800 text-sm px-4 py-3 rounded-lg flex items-start justify-between gap-4">
                    <div>
                        <span class="font-medium">Password akun "{{ session('pemulihan_login')['username'] }}" pernah dikembalikan ke bawaan lewat alat pemulihan di komputer ini</span>
                        pada {{ \Carbon\Carbon::parse(session('pemulihan_login')['waktu'])->format('d/m/Y H:i') }}.
                        Kalau bukan Anda yang melakukannya, ada orang lain yang sempat memegang komputer toko ini &mdash;
                        segera ganti password semua akun.
                    </div>
                    @if(auth()->user()?->can_access('user'))
                    <form method="POST" action="{{ route('pemulihan-login.tutup') }}" class="shrink-0">
                        @csrf
                        @method('DELETE')
                        <button class="text-xs underline font-medium whitespace-nowrap">Saya sudah tahu</button>
                    </form>
                    @endif
                </div>
            @endif
            @if(session('memakai_password_bawaan'))
                <div class="mb-4 bg-amber-50 border border-amber-200 text-amber-800 text-sm px-4 py-3 rounded-lg">
                    <span class="font-medium">Akun Anda masih memakai password bawaan.</span>
                    Siapa pun yang tahu password bawaan bisa membuka data penjualan toko Anda.
                    @if(auth()->user()?->can_access('user'))
                        Ganti sekarang di <a href="{{ route('user.index') }}" class="underline font-medium">Manajemen &rsaquo; User</a>.
                    @else
                        Minta admin menggantikannya.
                    @endif
                </div>
            @endif
            @if(session('success'))
                <div class="mb-4 bg-green-50 border border-green-200 text-green-700 text-sm px-4 py-3 rounded-lg">{{ session('success') }}</div>
            @endif
            @if(session('error'))
                <div class="mb-4 bg-red-50 border border-red-200 text-red-700 text-sm px-4 py-3 rounded-lg">{{ session('error') }}</div>
            @endif
            @if($errors->any())
                <div class="mb-4 bg-red-50 border border-red-200 text-red-700 text-sm px-4 py-3 rounded-lg">
                    <div class="font-medium mb-1">Data tidak bisa disimpan:</div>
                    <ul class="list-disc list-inside space-y-0.5">
                        @foreach($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif
            @yield('content')
        </main>
    </div>
</div>

{{-- ============================================================================
     NAVIGASI BAWAH - hanya layar sempit.

     Sidebar 27 menu itu benar untuk komputer kasir, dan salah untuk telepon: menu
     yang paling sering dipakai terkubur di balik tombol hamburger, dan tiap
     perpindahan halaman butuh dua ketukan plus satu gulungan.

     Empat tujuan yang paling sering dituju ditarik keluar ke bawah - tempat yang
     paling mudah dijangkau ibu jari - dan sisanya tetap lewat "Menu". Yang dipilih
     bukan tebakan: Kasir dan Pesanan adalah dua halaman tempat uang berpindah,
     Produk tempat barang dimasukkan, Laporan tempat hasilnya dilihat.

     Ikut aturan hak akses yang sama dengan sidebar - peran yang tidak boleh membuka
     Laporan tidak melihat tombolnya di sini juga. Tombolnya menyusut mengikuti
     jumlah yang tersisa.
     ============================================================================ --}}
@php
    $bawah = [];

    if ($u && $u->can_access('kasir')) {
        $bawah[] = ['rute' => 'kasir.index', 'aktif' => 'kasir.index', 'ikon' => 'cart', 'label' => 'Kasir'];
        if (\App\Models\Setting::isFeatureEnabled('waiting_list')) {
            $bawah[] = ['rute' => 'kasir.waiting-list', 'aktif' => 'kasir.waiting-list*', 'ikon' => 'receipt', 'label' => 'Pesanan', 'lencana' => $waitingCount ?? 0];
        }
    }
    if ($u && $u->can_access('produk')) {
        $bawah[] = ['rute' => 'produk.index', 'aktif' => 'produk.*', 'ikon' => 'box', 'label' => 'Produk'];
    }
    if ($u && $u->can_access('laporan')) {
        $bawah[] = ['rute' => 'laporan.penjualan', 'aktif' => 'laporan.*', 'ikon' => 'chart', 'label' => 'Laporan'];
    }
@endphp

<nav class="lg:hidden fixed bottom-0 inset-x-0 z-30 flex bg-white border-t border-slate-200 pb-safe">
    @foreach($bawah as $b)
        @php $ini = request()->routeIs($b['aktif']); @endphp
        <a href="{{ route($b['rute']) }}"
           class="relative flex-1 flex flex-col items-center justify-center gap-0.5 py-2 text-[11px] font-medium {{ $ini ? 'text-brand-600' : 'text-slate-500' }}">
            {{-- Garis di ATAS tombol yang sedang aktif, bukan warna latar: latar yang
                 berubah membuat bilah ini terlihat seperti empat kotak terpisah. --}}
            <span class="absolute top-0 inset-x-3 h-0.5 rounded-b {{ $ini ? 'bg-brand-500' : '' }}"></span>
            <span class="relative">
                <x-dynamic-component :component="'icon.' . $b['ikon']" />
                @if(($b['lencana'] ?? 0) > 0)
                    <span class="absolute -top-1.5 -right-2 bg-amber-500 text-white text-[9px] font-bold rounded-full px-1 leading-4 min-w-[16px] text-center">{{ $b['lencana'] }}</span>
                @endif
            </span>
            <span>{{ $b['label'] }}</span>
        </a>
    @endforeach

    {{-- Pintu ke sisa menu. Sidebar tetap ada seutuhnya - yang berubah cuma bahwa ia
         tidak lagi jadi satu-satunya jalan. --}}
    <button type="button" @click="sidebarOpen = true"
            class="flex-1 flex flex-col items-center justify-center gap-0.5 py-2 text-[11px] font-medium text-slate-500">
        <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round">
            <path d="M4 7h16M4 12h16M4 17h16" />
        </svg>
        <span>Menu</span>
    </button>
</nav>


<style>
    /* Telepon dengan bilah geser di bawah layar menutupi ~34px terakhir. Tanpa ini,
       label navigasi bawah berada persis di balik bilah itu dan tidak bisa disentuh. */
     .pb-safe { padding-bottom: env(safe-area-inset-bottom, 0px); }
     /* SVG size helper to guarantee icons never expand uncontrollably */
     svg { flex-shrink: 0; }
     .w-3\.5 { width: 14px !important; }
     .h-3\.5 { height: 14px !important; }
     .w-4 { width: 16px !important; }
     .h-4 { height: 16px !important; }
     .w-5 { width: 20px !important; }
     .h-5 { height: 20px !important; }
     .w-6 { width: 24px !important; }
     .h-6 { height: 24px !important; }
    /* Hero Kasir Button */
    .hero-kasir-btn {
        display: flex;
        align-items: center;
        justify-content: space-between;
        padding: 8px 10px;
        border-radius: 12px;
        background: linear-gradient(135deg, #1c6ff0 0%, #2563eb 100%);
        color: #ffffff !important;
        box-shadow: 0 2px 6px rgba(28, 111, 240, 0.25);
        transition: all .15s ease;
        margin: 3px 0 6px;
    }
    .hero-kasir-btn:hover {
        background: linear-gradient(135deg, #1857c4 0%, #1d4ed8 100%);
        box-shadow: 0 4px 10px rgba(28, 111, 240, 0.35);
        transform: translateY(-1px);
        color: #ffffff !important;
    }
    .hero-kasir-btn svg {
        width: 18px !important;
        height: 18px !important;
        flex-shrink: 0;
        transition: transform .15s ease;
    }
    .hero-kasir-btn:hover svg {
        transform: scale(1.08);
    }
    .hero-kasir-active {
        box-shadow: 0 0 0 2px #93c5fd, 0 4px 12px rgba(28, 111, 240, 0.35);
    }

    /* Modern Nav Link */
    .nav-link { display:flex; align-items:center; gap:9px; padding:7px 11px; border-radius:10px; color:#475569; font-weight:600; font-size:13px; transition:all .15s ease; }
    .nav-link:hover {
        background: #f1f5f9;
        color: #1e293b;
    }
    .nav-link svg {
        width: 17px;
        height: 17px;
        flex-shrink: 0;
        color: #64748b;
        transition: transform .15s ease, color .15s ease;
    }
    .nav-link:hover svg {
        color: #1c6ff0;
        transform: scale(1.08);
    }
    .nav-active { background:#eef7ff !important; color:#1c6ff0 !important; font-weight:700; border:1px solid #bfdbfe; box-shadow:0 1px 3px rgba(28,111,240,0.08); }
    .nav-active svg {
        color: #1c6ff0 !important;
        transform: scale(1.08);
    }

    /* Sublink inside Pengaturan Accordion */
    .nav-sublink {
        display: flex;
        align-items: center;
        gap: 8px;
        padding: 5px 9px;
        border-radius: 8px;
        color: #64748b;
        font-size: 12px;
        font-weight: 500;
        transition: all .12s ease;
    }
    .nav-sublink:hover {
        background: #f8fafc;
        color: #0f172a;
    }
    .nav-sublink svg {
        width: 15px;
        height: 15px;
        color: #94a3b8;
        flex-shrink: 0;
        transition: color .12s ease;
    }
    .nav-sublink:hover svg {
        color: #1c6ff0;
    }
    .nav-sublink-active {
        background: #eff6ff !important;
        color: #1d4ed8 !important;
        font-weight: 700;
    }
    .nav-sublink-active svg {
        color: #1d4ed8 !important;
    }

    /* Group Title */
    .nav-group-title {
        font-size: 10.5px;
        font-weight: 700;
        text-transform: uppercase;
        letter-spacing: .06em;
        color: #64748b;
        padding: 10px 10px 3px;
    }

    /* Custom Slim Scrollbar for Sidebar */
    [data-sidebar-nav]::-webkit-scrollbar {
        width: 5px;
    }
    [data-sidebar-nav]::-webkit-scrollbar-track {
        background: transparent;
    }
    [data-sidebar-nav]::-webkit-scrollbar-thumb {
        background: #cbd5e1;
        border-radius: 999px;
    }
    [data-sidebar-nav]::-webkit-scrollbar-thumb:hover {
        background: #94a3b8;
    }
    .btn { display:inline-flex; align-items:center; gap:6px; padding:8px 14px; border-radius:8px; font-size:14px; font-weight:500; }
    .btn-sm { padding:5px 10px; font-size:12px; border-radius:6px; gap:4px; }
    .btn-primary { background:#1c6ff0; color:#fff; }
    .btn-primary:hover { background:#1857c4; }
    .btn-outline { background:#fff; border:1px solid #e2e8f0; color:#334155; }
    .btn-outline:hover { background:#f8fafc; }
    .btn-danger { background:#fee2e2; color:#b91c1c; }
    .btn-danger:hover { background:#fecaca; }
    .badge { display:inline-flex; align-items:center; gap:4px; padding:2px 8px; border-radius:9999px; font-size:11px; font-weight:600; line-height:1.4; }
    .form-input, .form-select, .form-textarea { width:100%; border:1px solid #e2e8f0; border-radius:8px; padding:8px 12px; font-size:14px; }
    .form-input:focus, .form-select:focus, .form-textarea:focus { outline:none; border-color:#1c6ff0; box-shadow:0 0 0 2px rgba(28,111,240,.15); }
    .form-label { font-size:13px; font-weight:500; color:#475569; margin-bottom:4px; display:block; }
    .card { background:#fff; border-radius:12px; box-shadow:0 1px 3px rgba(0,0,0,.06); }
    .card-gerigi {
        background: #fff;
        border-radius: 12px 12px 0 0;
        filter: drop-shadow(0 2px 4px rgba(0,0,0,.06));
        position: relative;
        margin-bottom: 12px;
    }
    .card-gerigi::after {
        content: '';
        position: absolute;
        bottom: -10px;
        left: 0;
        right: 0;
        height: 10px;
        background-size: 16px 10px;
        background-repeat: repeat-x;
        background-image: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 16 10' preserveAspectRatio='none'%3E%3Cpolygon points='0,0 8,10 16,0' fill='%23ffffff'/%3E%3C/svg%3E");
        pointer-events: none;
    }
    table.data-table th { text-align:left; font-size:12px; text-transform:uppercase; letter-spacing:.03em; color:#64748b; padding:10px 14px; border-bottom:1px solid #e2e8f0; }
    table.data-table td { padding:10px 14px; border-bottom:1px solid #f1f5f9; font-size:14px; }
</style>

{{-- MODAL PROMOSI FITUR SHIFT KASIR (MARKETING HOOK) --}}
<div x-show="showPromoShiftModal"
     x-cloak
     class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-black/50"
     @keydown.escape.window="showPromoShiftModal = false">
    <div class="relative w-full max-w-md bg-white rounded-2xl shadow-2xl border border-slate-200 overflow-hidden transform transition-all"
         @click.away="showPromoShiftModal = false">
        {{-- Header Nuansa Emas / Amber Pro --}}
        <div class="bg-gradient-to-br from-amber-500 to-amber-600 px-6 py-5 text-white relative">
            <button type="button"
                    @click="showPromoShiftModal = false"
                    class="absolute top-4 right-4 text-white/80 hover:text-white p-1 rounded-lg hover:bg-white/10 transition cursor-pointer"
                    title="Tutup">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
            </button>
            <div class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full bg-black/20 text-amber-100 text-xs font-bold uppercase tracking-wider mb-2">
                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z"/></svg>
                Fitur Tambahan Pro
            </div>
            <h3 class="text-lg font-bold text-white leading-snug">Modul Shift Kasir &amp; Rekonsiliasi Laci</h3>
            <p class="text-xs text-amber-100 mt-1">Solusi kontrol ketat modal awal kasir dan serah terima uang fisik laci toko Anda.</p>
        </div>

        {{-- Manfaat Fitur --}}
        <div class="p-6 space-y-4 text-slate-700 text-sm">
            <div class="space-y-2.5">
                <div class="flex items-start gap-3">
                    <div class="w-6 h-6 rounded-full bg-emerald-100 text-emerald-700 flex items-center justify-center shrink-0 mt-0.5">
                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7"/></svg>
                    </div>
                    <div>
                        <div class="font-bold text-xs text-slate-800">Kontrol Modal Awal Laci</div>
                        <div class="text-xs text-slate-500">Kasir wajib input modal receh saat buka shift sebelum mulai bertransaksi.</div>
                    </div>
                </div>

                <div class="flex items-start gap-3">
                    <div class="w-6 h-6 rounded-full bg-emerald-100 text-emerald-700 flex items-center justify-center shrink-0 mt-0.5">
                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7"/></svg>
                    </div>
                    <div>
                        <div class="font-bold text-xs text-slate-800">Deteksi Selisih Kas Otomatis</div>
                        <div class="text-xs text-slate-500">Aplikasi otomatis membandingkan uang fisik vs data sistem saat pergantian shift.</div>
                    </div>
                </div>

                <div class="flex items-start gap-3">
                    <div class="w-6 h-6 rounded-full bg-emerald-100 text-emerald-700 flex items-center justify-center shrink-0 mt-0.5">
                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7"/></svg>
                    </div>
                    <div>
                        <div class="font-bold text-xs text-slate-800">Cetak Laporan Z-Report Kasir</div>
                        <div class="text-xs text-slate-500">Cetak bukti serah terima kas langsung dari printer thermal struk.</div>
                    </div>
                </div>
            </div>

            <div class="bg-amber-50 border border-amber-200 rounded-xl p-3 text-xs text-amber-900 flex items-center gap-2">
                <span class="text-base shrink-0">💡</span>
                <span>Fitur ini saat ini dinonaktifkan untuk toko Anda. Ingin mengaktifkannya? Hubungi developer kami.</span>
            </div>

            {{-- Actions --}}
            <div class="pt-2 flex items-center justify-end gap-2.5">
                <button type="button"
                        @click="showPromoShiftModal = false"
                        class="px-4 py-2 rounded-xl text-xs font-semibold text-slate-600 hover:bg-slate-100 transition cursor-pointer">
                    Nanti Saja
                </button>
                <a href="https://wa.me/6281234567890?text=Halo%20Developer%20JPOS,%20saya%20tertarik%20mengaktifkan%20Fitur%20Shift%20Kasir%20di%20aplikasi%20toko%20saya"
                   target="_blank"
                   class="inline-flex items-center gap-2 px-4 py-2 rounded-xl text-xs font-bold text-white bg-emerald-600 hover:bg-emerald-700 shadow-sm transition">
                    <svg class="w-4 h-4 fill-current" viewBox="0 0 24 24">
                        <path d="M12.031 6.172c-3.181 0-5.767 2.586-5.768 5.766-.001 1.298.38 2.27 1.019 3.287l-.582 2.128 2.182-.573c.978.58 1.911.928 3.145.929 3.178 0 5.767-2.587 5.768-5.766.001-3.187-2.575-5.77-5.764-5.771zm3.392 8.244c-.144.405-.837.774-1.17.824-.299.045-.677.063-1.092-.069-.252-.08-.575-.187-.988-.365-1.739-.751-2.874-2.502-2.961-2.617-.087-.116-.708-.94-.708-1.793s.448-1.273.607-1.446c.159-.173.346-.217.462-.217l.332.007c.106.005.249-.04.39.298.144.347.491 1.2.534 1.287.043.087.072.188.014.304-.058.116-.087.188-.173.289l-.26.304c-.087.086-.177.18-.076.354.101.174.449.741.964 1.201.662.591 1.221.774 1.394.86.173.086.275.072.376-.044.101-.116.433-.506.549-.68.116-.173.231-.145.39-.087s1.011.477 1.184.564.289.13.332.202c.043.072.043.419-.101.824z"/>
                    </svg>
                    <span>Hubungi Developer</span>
                </a>
            </div>
        </div>
    </div>
@auth
    @if(\App\Models\Setting::isFeatureEnabled('fnb_meja'))
    {{-- Notifikasi Real-time Pesanan Masuk via Barcode Meja --}}
    @include('transaksi.kasir.partials.notifikasi-pesanan-meja')
    @endif

    {{-- Modal Konfirmasi Keluar & Sinkronisasi Cloud Google Drive --}}
    @include('transaksi.kasir.partials.modal-keluar-sync')
@endauth

@stack('scripts')
</body>
</html>
