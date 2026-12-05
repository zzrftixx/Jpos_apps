@extends('layouts.app')
@section('title', 'Fitur Aplikasi')

@push('styles')
<style>
    .preset-card {
        position: relative;
        transition: all .18s ease;
    }
    .preset-card:active {
        transform: scale(0.98);
    }
    .preset-card-retail-active {
        border: 2px solid #2563eb !important;
        background: linear-gradient(135deg, #eff6ff 0%, #dbeafe 100%) !important;
        box-shadow: 0 0 0 3px rgba(37, 99, 235, 0.18), 0 6px 14px -3px rgba(37, 99, 235, 0.22);
    }
    .preset-card-resto-active {
        border: 2px solid #d97706 !important;
        background: linear-gradient(135deg, #fffbeb 0%, #fef3c7 100%) !important;
        box-shadow: 0 0 0 3px rgba(217, 119, 6, 0.18), 0 6px 14px -3px rgba(217, 119, 6, 0.22);
    }
    .preset-card-simple-active {
        border: 2px solid #475569 !important;
        background: linear-gradient(135deg, #f8fafc 0%, #e2e8f0 100%) !important;
        box-shadow: 0 0 0 3px rgba(71, 85, 105, 0.18), 0 6px 14px -3px rgba(71, 85, 105, 0.20);
    }
    .preset-card-all-active {
        border: 2px solid #059669 !important;
        background: linear-gradient(135deg, #ecfdf5 0%, #d1fae5 100%) !important;
        box-shadow: 0 0 0 3px rgba(5, 150, 105, 0.18), 0 6px 14px -3px rgba(5, 150, 105, 0.22);
    }
</style>
@endpush

@section('content')
@php
    $fiturAwal = [];
    foreach ($daftarFitur as $key => $info) {
        $fiturAwal[$key] = (bool) ($fitur[$key] ?? false);
    }
@endphp
<script type="application/json" id="jpos-fitur-awal">@json(['fitur' => $fiturAwal, 'total' => count($daftarFitur)])</script>
<div x-data="pengaturanFiturApp()" class="max-w-5xl mx-auto space-y-6 pb-12">

    {{-- Header Banner --}}
    <div class="bg-gradient-to-r from-blue-700 via-sky-700 to-indigo-800 rounded-2xl p-6 sm:p-8 text-white shadow-lg relative overflow-hidden">
        <div class="relative z-10">
            <div class="inline-flex items-center gap-2 px-3 py-1 rounded-full bg-white/15 backdrop-blur-sm text-xs font-semibold tracking-wide uppercase mb-3">
                <svg class="w-4 h-4 text-blue-200" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6V4m0 2a2 2 0 100 4m0-4a2 2 0 110 4m-6 8a2 2 0 100-4m0 4a2 2 0 110-4m0 4v2m0-6V4m6 6v10m6-2a2 2 0 100-4m0 4a2 2 0 110-4m0 4v2m0-6V4"/>
                </svg>
                <span>Kustomisasi Modular</span>
            </div>
            <h1 class="text-2xl sm:text-3xl font-extrabold tracking-tight">Pengaturan Fitur Aplikasi</h1>
            <p class="text-blue-100 text-sm sm:text-base mt-2 max-w-2xl leading-relaxed">
                Sesuaikan fitur aktif dengan model bisnis toko Anda. Fitur yang dimatikan akan disembunyikan otomatis dari menu sidebar dan layar kasir agar antarmuka tetap simpel, cepat, dan fokus.
            </p>

            <div class="mt-4 flex flex-wrap items-center gap-4 text-xs font-medium text-blue-100">
                <div class="flex items-center gap-1.5 bg-black/20 px-3 py-1.5 rounded-lg backdrop-blur-sm">
                    <span class="w-2.5 h-2.5 rounded-full bg-emerald-400 animate-pulse"></span>
                    <span>Status: <strong class="text-white" x-text="hitungAktif() + ' dari ' + totalFitur + ' Fitur Aktif'"></strong></span>
                </div>
                <div class="text-blue-200 text-xs">
                    💡 Toko kelontong, retail, cafe, dan resto memiliki kebutuhan operasional berbeda.
                </div>
            </div>
        </div>

        {{-- Background Accent Pattern --}}
        <div class="absolute -right-8 -bottom-8 w-64 h-64 bg-white/10 rounded-full blur-2xl pointer-events-none"></div>
    </div>

    {{-- Preset Cepat 1-Klik --}}
    <div class="bg-white rounded-2xl border border-slate-200 p-5 shadow-sm space-y-3">
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2">
            <div>
                <h3 class="text-sm font-bold text-slate-800 flex items-center gap-1.5">
                    <span>⚡ Preset Cepat Jenis Usaha</span>
                </h3>
                <p class="text-xs text-slate-500">Klik satu tombol untuk otomatis mengaktifkan kombinasi fitur terbaik sesuai jenis toko Anda:</p>
            </div>
            <div class="text-[11px] font-semibold text-slate-500" x-show="presetAktif() === null" x-cloak>
                Mode saat ini: <span class="px-2 py-0.5 rounded-full bg-slate-100 text-slate-700 border border-slate-200">⚙️ Kustom</span>
            </div>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3 pt-1">
            {{-- Preset Retail --}}
            <button type="button" @click="terapkanPreset('retail')"
                    class="preset-card text-left p-3.5 rounded-xl border transition group cursor-pointer"
                    :class="presetAktif() === 'retail' ? 'preset-card-retail-active' : 'border-blue-200 bg-blue-50/50 hover:bg-blue-100/60 hover:border-blue-400'">
                <span x-show="presetAktif() === 'retail'" x-cloak
                      class="absolute top-2 right-2 inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-[10px] font-bold bg-blue-600 text-white shadow-sm">
                    ✓ Dipilih
                </span>
                <div class="flex items-center gap-2 pr-12">
                    <span class="text-2xl">🏪</span>
                    <div>
                        <div class="font-bold text-xs text-blue-900 group-hover:text-blue-700">Minimarket / Retail</div>
                        <div class="text-[11px] text-blue-700/80 mt-0.5">Barcode, Rak, Promo, Diskon, Pembelian</div>
                    </div>
                </div>
                <div class="text-[10px] text-slate-500 mt-2 border-t border-blue-200/60 pt-1.5">
                    Mematikan: Meja F&amp;B &amp; Waiting List
                </div>
            </button>

            {{-- Preset Resto / Cafe --}}
            <button type="button" @click="terapkanPreset('resto')"
                    class="preset-card text-left p-3.5 rounded-xl border transition group cursor-pointer"
                    :class="presetAktif() === 'resto' ? 'preset-card-resto-active' : 'border-amber-200 bg-amber-50/50 hover:bg-amber-100/60 hover:border-amber-400'">
                <span x-show="presetAktif() === 'resto'" x-cloak
                      class="absolute top-2 right-2 inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-[10px] font-bold bg-amber-600 text-white shadow-sm">
                    ✓ Dipilih
                </span>
                <div class="flex items-center gap-2 pr-12">
                    <span class="text-2xl">🍽️</span>
                    <div>
                        <div class="font-bold text-xs text-amber-900 group-hover:text-amber-700">Resto &amp; Cafe (F&amp;B)</div>
                        <div class="text-[11px] text-amber-700/80 mt-0.5">Sistem Meja, QR Self-Order, Open-Bill</div>
                    </div>
                </div>
                <div class="text-[10px] text-slate-500 mt-2 border-t border-amber-200/60 pt-1.5">
                    Mematikan: Planogram Rak &amp; Cetak Label
                </div>
            </button>

            {{-- Preset Simple POS --}}
            <button type="button" @click="terapkanPreset('simple')"
                    class="preset-card text-left p-3.5 rounded-xl border transition group cursor-pointer"
                    :class="presetAktif() === 'simple' ? 'preset-card-simple-active' : 'border-slate-200 bg-slate-50 hover:bg-slate-100 hover:border-slate-400'">
                <span x-show="presetAktif() === 'simple'" x-cloak
                      class="absolute top-2 right-2 inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-[10px] font-bold bg-slate-700 text-white shadow-sm">
                    ✓ Dipilih
                </span>
                <div class="flex items-center gap-2 pr-12">
                    <span class="text-2xl">⚡</span>
                    <div>
                        <div class="font-bold text-xs text-slate-800 group-hover:text-slate-900">Kasir Sederhana</div>
                        <div class="text-[11px] text-slate-500 mt-0.5">Hanya Penjualan Kasir Cepat &amp; Katalog</div>
                    </div>
                </div>
                <div class="text-[10px] text-slate-500 mt-2 border-t border-slate-200 pt-1.5">
                    Mematikan: Semua Modul Tambahan
                </div>
            </button>

            {{-- Preset Aktifkan Semua --}}
            <button type="button" @click="terapkanPreset('all')"
                    class="preset-card text-left p-3.5 rounded-xl border transition group cursor-pointer"
                    :class="presetAktif() === 'all' ? 'preset-card-all-active' : 'border-emerald-200 bg-emerald-50/50 hover:bg-emerald-100/60 hover:border-emerald-400'">
                <span x-show="presetAktif() === 'all'" x-cloak
                      class="absolute top-2 right-2 inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-[10px] font-bold bg-emerald-600 text-white shadow-sm">
                    ✓ Dipilih
                </span>
                <div class="flex items-center gap-2 pr-12">
                    <span class="text-2xl">🌟</span>
                    <div>
                        <div class="font-bold text-xs text-emerald-900 group-hover:text-emerald-700">Aktifkan Semua</div>
                        <div class="text-[11px] text-emerald-700/80 mt-0.5">Paket Komplit Seluruh Fitur JPOS</div>
                    </div>
                </div>
                <div class="text-[10px] text-slate-500 mt-2 border-t border-emerald-200/60 pt-1.5">
                    Menyalakan: Semua 12 Fitur
                </div>
            </button>
        </div>
    </div>

    {{-- Form Pengaturan Fitur --}}
    <form method="POST" action="{{ route('pengaturan.fitur.update') }}" class="space-y-6">
        @csrf

        @php
            $kategoriList = [
                'F&B & Restoran' => [
                    'icon' => '🍽️',
                    'sub' => 'Fitur khusus bisnis kuliner, cafe, resto, dan rumah makan',
                    'keys' => ['fnb_meja']
                ],
                'Kasir & Transaksi' => [
                    'icon' => '⏱️',
                    'sub' => 'Alur transaksi harian kasir, kontrol pergantian kasir, dan penanganan retur',
                    'keys' => ['shift_kasir', 'waiting_list', 'retur']
                ],
                'Promosi & Loyalitas' => [
                    'icon' => '🏷️',
                    'sub' => 'Penawaran diskon, strategi promosi berkala, dan apresiasi pelanggan setia',
                    'keys' => ['promo', 'poin_loyalitas']
                ],
                'Inventori & Pengadaan' => [
                    'icon' => '🚚',
                    'sub' => 'Pencatatan faktur barang masuk supplier, cetak barcode label, dan denah rak toko',
                    'keys' => ['pembelian', 'cetak_barcode', 'planogram']
                ],
                'Keuangan & Master Data' => [
                    'icon' => '💼',
                    'sub' => 'Pencatatan kas operasional toko, data kontak pelanggan, dan pengaturan PPN',
                    'keys' => ['kas', 'pelanggan', 'pajak']
                ],
            ];
        @endphp

        @foreach($kategoriList as $namaKategori => $kat)
            <div class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden">
                {{-- Category Header --}}
                <div class="bg-slate-50/80 px-6 py-4 border-b border-slate-200 flex items-center justify-between">
                    <div class="flex items-center gap-2.5">
                        <span class="text-xl">{{ $kat['icon'] }}</span>
                        <div>
                            <h2 class="text-sm font-bold text-slate-800">{{ $namaKategori }}</h2>
                            <p class="text-xs text-slate-500">{{ $kat['sub'] }}</p>
                        </div>
                    </div>
                </div>

                {{-- Feature Cards Grid --}}
                <div class="p-6 grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4">
                    @foreach($kat['keys'] as $key)
                        @php
                            $item = $daftarFitur[$key] ?? null;
                            if (!$item) continue;
                        @endphp

                        <div @click="fitur['{{ $key }}'] = !fitur['{{ $key }}']"
                             class="relative flex flex-col justify-between p-4 rounded-xl border-2 transition-all cursor-pointer select-none"
                             :class="fitur['{{ $key }}'] ? 'border-blue-500 bg-blue-50/30 shadow-sm ring-2 ring-blue-500/10' : 'border-slate-200 bg-slate-50/40 hover:border-slate-300 opacity-80'">

                            <div>
                                <div class="flex items-start justify-between gap-3 mb-2">
                                    <div class="flex items-center gap-2">
                                        <span class="text-2xl">{{ $item['icon'] }}</span>
                                        <div>
                                            <h4 class="font-bold text-sm text-slate-800 leading-tight">{{ $item['label'] }}</h4>
                                        </div>
                                    </div>

                                    {{-- Custom Toggle Switch --}}
                                    <div class="relative inline-flex items-center shrink-0">
                                        <input type="checkbox"
                                               name="{{ $key }}"
                                               value="1"
                                               x-model="fitur['{{ $key }}']"
                                               class="sr-only"
                                               @click.stop>
                                        <div class="w-11 h-6 rounded-full transition-colors duration-200 ease-in-out cursor-pointer"
                                             :class="fitur['{{ $key }}'] ? 'bg-blue-600' : 'bg-slate-300'">
                                            <div class="w-5 h-5 bg-white rounded-full shadow-md transform transition-transform duration-200 ease-in-out mt-0.5 ml-0.5"
                                                 :class="fitur['{{ $key }}'] ? 'translate-x-5' : 'translate-x-0'"></div>
                                        </div>
                                    </div>
                                </div>

                                <p class="text-xs text-slate-500 leading-relaxed mt-1">
                                    {{ $item['deskripsi'] }}
                                </p>
                            </div>

                            <div class="mt-4 pt-3 border-t border-slate-200/60 flex items-center justify-between text-[11px]">
                                <span class="text-slate-400 font-mono text-[10px]">#{{ $key }}</span>
                                <span class="font-bold px-2 py-0.5 rounded-full"
                                      :class="fitur['{{ $key }}'] ? 'bg-blue-100 text-blue-700' : 'bg-slate-200 text-slate-600'"
                                      x-text="fitur['{{ $key }}'] ? '✓ Aktif' : '✕ Nonaktif'">
                                </span>
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>
        @endforeach

        {{-- Floating / Fixed Footer Actions --}}
        <div class="sticky bottom-4 z-20 bg-white/95 backdrop-blur-md rounded-2xl border border-slate-300 p-4 shadow-xl flex flex-col sm:flex-row items-center justify-between gap-4">
            <div class="flex items-center gap-3">
                <div class="w-10 h-10 rounded-xl bg-blue-100 text-blue-700 flex items-center justify-center font-bold text-lg shrink-0">
                    ⚙️
                </div>
                <div>
                    <div class="text-xs font-semibold text-slate-500 uppercase tracking-wide">Ringkasan Konfigurasi</div>
                    <div class="text-sm font-bold text-slate-800">
                        <span x-text="hitungAktif()"></span> dari <span x-text="totalFitur"></span> fitur akan diaktifkan
                    </div>
                </div>
            </div>

            <div class="flex items-center gap-3 w-full sm:w-auto">
                <a href="{{ route('dashboard') }}" class="btn btn-outline w-1/2 sm:w-auto justify-center text-center">
                    Batal
                </a>
                <button type="submit" class="btn btn-primary w-1/2 sm:w-auto flex items-center justify-center gap-2 shadow-md hover:shadow-lg">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/>
                    </svg>
                    <span>Simpan Pengaturan</span>
                </button>
            </div>
        </div>
    </form>
</div>
@endsection

@push('scripts')
<script>
function pengaturanFiturApp() {
    const raw = document.getElementById('jpos-fitur-awal')?.textContent || '{}';
    const data = JSON.parse(raw);
    return {
        fitur: data.fitur || {},
        totalFitur: data.total || 0,
        hitungAktif() {
            return Object.values(this.fitur).filter(Boolean).length;
        },
        terapkanPreset(jenis) {
            if (jenis === 'all') {
                for (let k in this.fitur) this.fitur[k] = true;
            } else if (jenis === 'simple') {
                for (let k in this.fitur) this.fitur[k] = false;
            } else if (jenis === 'retail') {
                for (let k in this.fitur) this.fitur[k] = true;
                this.fitur['fnb_meja'] = false;
                this.fitur['waiting_list'] = false;
            } else if (jenis === 'resto') {
                for (let k in this.fitur) this.fitur[k] = true;
                this.fitur['planogram'] = false;
                this.fitur['cetak_barcode'] = false;
                this.fitur['retur'] = false;
            }
        },
        presetAktif() {
            const keys = Object.keys(this.fitur);
            if (keys.every(k => this.fitur[k] === true)) return 'all';
            if (keys.every(k => this.fitur[k] === false)) return 'simple';
            if (keys.every(k => (k === 'fnb_meja' || k === 'waiting_list') ? this.fitur[k] === false : this.fitur[k] === true)) return 'retail';
            if (keys.every(k => (k === 'planogram' || k === 'cetak_barcode' || k === 'retur') ? this.fitur[k] === false : this.fitur[k] === true)) return 'resto';
            return null;
        }
    };
}
</script>
@endpush
