@php
    $laporanTabs = [
        'laporan.penjualan' => 'Penjualan',
    ];
    if (\App\Models\Setting::isFeatureEnabled('shift_kasir')) {
        $laporanTabs['laporan.shift'] = 'Transaksi per Shift';
    }
    $laporanTabs += [
        'laporan.omset' => 'Omset',
        'laporan.laba' => 'Keuangan Laba',
        'laporan.neraca' => 'Neraca',
    ];
    if (\App\Models\Setting::isFeatureEnabled('pelanggan')) {
        $laporanTabs['laporan.per-pelanggan'] = 'Penjualan per Pelanggan';
    }
    $laporanTabs += [
        'laporan.stok' => 'Stok Barang',
        'laporan.stok-opname' => 'Cek Stok Opname',
        'laporan.mutasi-stok' => 'Rekap Mutasi Stok',
    ];
    if (\App\Models\Setting::isFeatureEnabled('pembelian')) {
        $laporanTabs['laporan.rekap-pembelian'] = 'Rekap Pembelian Barang';
    }
    $laporanTabs['laporan.terlaris'] = 'Produk Terlaris';
@endphp
<div class="flex flex-wrap gap-1 mb-4 border-b border-slate-200">
    @foreach($laporanTabs as $tabRoute => $label)
        @php
            $isActive = request()->routeIs($tabRoute) || ($tabRoute === 'laporan.stok' && request()->routeIs('laporan.stok.detail'));
        @endphp
        <a href="{{ route($tabRoute) }}"
           class="px-4 py-2 text-sm font-medium border-b-2 -mb-px {{ $isActive ? 'border-brand-500 text-brand-600' : 'border-transparent text-slate-500 hover:text-slate-700' }}">
            {{ $label }}
        </a>
    @endforeach
</div>
