<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Setting extends Model
{
    protected $fillable = ['key', 'value'];

    /** Cache in-memory per siklus permintaan (request) untuk mencegah N+1 pembacaan settings (B1). */
    protected static array $memo = [];
    protected static bool $allLoaded = false;
    private const MISSING = '__SETTING_MISSING__';

    /**
     * Memuat seluruh baris pengaturan sekali saja per request agar pemanggilan berulang
     * (profil toko, lisensi, fitur aktif, shift, pajak) tidak memicu N+1 query (B1).
     */
    public static function preloadAll(): void
    {
        if (self::$allLoaded) {
            return;
        }

        try {
            $rows = self::all();
        } catch (\Throwable) {
            // Tabel settings belum tersedia (mis. saat instalasi awal sebelum migrasi).
            return;
        }

        foreach ($rows as $row) {
            $decoded = json_decode($row->value, true);
            self::$memo[$row->key] = (json_last_error() === JSON_ERROR_NONE ? $decoded : $row->value);
        }

        self::$allLoaded = true;
    }

    public static function preload(array $keys): void
    {
        self::preloadAll();
    }

    public static function get(string $key, $default = null)
    {
        if ($key === 'tax' && !self::isFeatureEnabled('pajak')) {
            return ['enabled' => false, 'name' => 'PPN', 'percent' => 0, 'include_in_price' => false];
        }

        if (!self::$allLoaded) {
            self::preloadAll();
        }

        if (array_key_exists($key, self::$memo)) {
            return self::$memo[$key] === self::MISSING ? $default : self::$memo[$key];
        }

        if (self::$allLoaded) {
            self::$memo[$key] = self::MISSING;
            return $default;
        }

        $row = self::where('key', $key)->first();
        if (!$row) {
            self::$memo[$key] = self::MISSING;
            return $default;
        }

        $decoded = json_decode($row->value, true);
        return self::$memo[$key] = (json_last_error() === JSON_ERROR_NONE ? $decoded : $row->value);
    }

    public static function set(string $key, $value): void
    {
        $stored = is_array($value) ? json_encode($value) : $value;
        self::updateOrCreate(['key' => $key], ['value' => $stored]);
        self::$memo[$key] = is_array($value) ? $value : $stored;
    }

    public static function flushMemo(): void
    {
        self::$memo = [];
        self::$allLoaded = false;
    }

    public static function forget(string $key): void
    {
        unset(self::$memo[$key]);
        self::$allLoaded = false;
    }

    /**
     * Mode tampilan produk (gambar/list/both) yang diatur di Pengaturan > Tampilan Kasir.
     * Dipakai di semua tempat yang menampilkan daftar produk untuk dipilih (Kasir, Retur/Edit
     * Transaksi, Edit Waiting List) supaya perilakunya konsisten satu sama lain.
     */
    public static function kasirDisplayMode(): array
    {
        $setting = self::get('kasir_display', ['default_view' => 'gambar']);
        $raw = $setting['default_view'] ?? 'gambar';

        return [
            'view' => in_array($raw, ['gambar', 'list']) ? $raw : 'gambar',
            'toggle' => $raw === 'both',
        ];
    }

    /**
     * Tata letak Modul Kasir ('modern' / 'klasik' / 'fnb') yang diatur di Pengaturan > Tampilan Kasir.
     * 'modern' (default): Tampilan Kasir Modern 2 panel (katalog di kiri, keranjang di kanan).
     * 'klasik': Modul Kasir Klasik layar penuh dengan tabel transaksi dan tombol bantuan cepat.
     * 'fnb': Modul Kasir F&B (Resto/Cafe) dengan manajemen nomor meja, cetak struk dapur & pelanggan.
     */
    public static function kasirLayout(): string
    {
        $setting = self::get('kasir_display', ['layout' => 'modern', 'default_view' => 'gambar']);
        $layout = $setting['layout'] ?? 'modern';
        if ($layout === 'fnb' && !self::isFeatureEnabled('fnb_meja')) {
            return 'modern';
        }

        return in_array($layout, ['modern', 'klasik', 'fnb'], true) ? $layout : 'modern';
    }

    /**
     * Mode pengelolaan stok produk untuk Modul Kasir F&B.
     * 'per_product' (default): Fleksibel per produk (ada stok untuk minuman kemasan/barang fisik, tanpa stok untuk menu olahan dapur/racikan).
     * 'all_nostock': Semua menu di kasir F&B tanpa batasan stok (mode dapur siap saji).
     * 'all_stock': Semua menu di kasir F&B wajib ada stok fisik tercatat.
     */
    public static function fnbStockMode(): string
    {
        $produkMode = self::get('produk_mode', []);
        if (!empty($produkMode['fnb_stock_mode'])) {
            return in_array($produkMode['fnb_stock_mode'], ['per_product', 'all_nostock', 'all_stock'], true)
                ? $produkMode['fnb_stock_mode']
                : 'per_product';
        }

        $kasirDisplay = self::get('kasir_display', []);
        if (!empty($kasirDisplay['fnb_stock_mode'])) {
            return in_array($kasirDisplay['fnb_stock_mode'], ['per_product', 'all_nostock', 'all_stock'], true)
                ? $kasirDisplay['fnb_stock_mode']
                : 'per_product';
        }

        return 'per_product';
    }

    /**
     * Mode form Produk (sederhana/lengkap) yang diatur di Pengaturan > Mode Produk.
     * Harga Grosir & Min. Qty Grosir SELALU tampil di kedua mode (dianggap fitur dasar).
     * 'sederhana' (default) menyembunyikan section Satuan Tambahan (multi-satuan/konversi)
     * supaya form tambah produk tidak membingungkan untuk kebutuhan sehari-hari.
     * 'lengkap' menampilkan juga Satuan Tambahan untuk produk yang dijual per DUS/LUSIN/KG dll.
     */
    public static function produkMode(): string
    {
        $setting = self::get('produk_mode', ['mode' => 'sederhana']);
        $mode = $setting['mode'] ?? 'sederhana';

        return in_array($mode, ['sederhana', 'lengkap']) ? $mode : 'sederhana';
    }

    public const DAFTAR_FITUR = [
        'fnb_meja' => [
            'kategori' => 'F&B & Restoran',
            'label' => 'Sistem Meja & Barcode Meja (Resto/Cafe)',
            'deskripsi' => 'Nomor meja makan, scan QR pemesanan mandiri oleh pelanggan dari meja, dan open-bill kasir.',
            'icon' => '🍽️',
            'default' => true,
        ],
        'shift_kasir' => [
            'kategori' => 'Kasir & Transaksi',
            'label' => 'Shift Kasir & Kontrol Modal Laci',
            'deskripsi' => 'Pencatatan kas modal awal receh, serah terima shift, dan cetak Z-Report saat pergantian kasir.',
            'icon' => '⏱️',
            'default' => true,
        ],
        'waiting_list' => [
            'kategori' => 'Kasir & Transaksi',
            'label' => 'Pesanan / Waiting List & Uang Muka (DP)',
            'deskripsi' => 'Pencatatan pesanan inden, pre-order, titip DP, dan pelunasan saat barang diambil.',
            'icon' => '📋',
            'default' => true,
        ],
        'retur' => [
            'kategori' => 'Kasir & Transaksi',
            'label' => 'Retur Penjualan Produk',
            'deskripsi' => 'Form pengembalian barang cacat/tukar barang dan pengembalian uang (refund) ke pelanggan.',
            'icon' => '🔄',
            'default' => true,
        ],
        'promo' => [
            'kategori' => 'Promosi & Loyalitas',
            'label' => 'Promo Produk & Diskon Bertingkat',
            'deskripsi' => 'Diskon khusus periode tanggal, promo tebus murah, diskon grosir, dan cetak barcode promo.',
            'icon' => '🏷️',
            'default' => true,
        ],
        'poin_loyalitas' => [
            'kategori' => 'Promosi & Loyalitas',
            'label' => 'Poin & Loyalitas Pelanggan (Voucher)',
            'deskripsi' => 'Sistem perolehan poin setiap nominal belanja tertentu dan penukaran voucher potongan belanja.',
            'icon' => '⭐',
            'default' => true,
        ],
        'pembelian' => [
            'kategori' => 'Inventori & Pengadaan',
            'label' => 'Pembelian & Hutang Supplier (Restock)',
            'deskripsi' => 'Pencatatan faktur barang masuk dari supplier, kontrol jatuh tempo hutang, dan kartu stok masuk.',
            'icon' => '🚚',
            'default' => true,
        ],
        'cetak_barcode' => [
            'kategori' => 'Inventori & Pengadaan',
            'label' => 'Cetak Barcode & Label Rak',
            'deskripsi' => 'Generator cetak stiker barcode produk ke printer label thermal atau lembaran kertas stiker.',
            'icon' => '🏷️',
            'default' => true,
        ],
        'planogram' => [
            'kategori' => 'Inventori & Pengadaan',
            'label' => 'Planogram (Peta / Denah Rak Toko)',
            'deskripsi' => 'Pemetaan visual lorong dan posisi nomor rak barang di dalam toko.',
            'icon' => '📊',
            'default' => true,
        ],
        'kas' => [
            'kategori' => 'Keuangan & Master',
            'label' => 'Buku Kas Masuk / Keluar (Biaya Operasional)',
            'deskripsi' => 'Pencatatan kas kecil toko untuk operasional (listrik, air, gaji, kebersihan, konsumsi).',
            'icon' => '💵',
            'default' => true,
        ],
        'pelanggan' => [
            'kategori' => 'Keuangan & Master',
            'label' => 'Manajemen Data Pelanggan / Member',
            'deskripsi' => 'Database kontak pelanggan, nomor WhatsApp, alamat, dan riwayat belanja per pelanggan.',
            'icon' => '👥',
            'default' => true,
        ],
        'pajak' => [
            'kategori' => 'Keuangan & Master',
            'label' => 'Pajak (PPN Toko)',
            'deskripsi' => 'Penambahan persentase PPN otomatis pada total struk kasir.',
            'icon' => '🏛️',
            'default' => true,
        ],
    ];

    /**
     * Membaca status aktif seluruh fitur aplikasi.
     */
    public static function fiturAktif(): array
    {
        $saved = self::get('fitur_aktif', []);
        $result = [];
        foreach (self::DAFTAR_FITUR as $key => $info) {
            $result[$key] = (is_array($saved) && array_key_exists($key, $saved))
                ? (bool) $saved[$key]
                : (bool) $info['default'];
        }
        return $result;
    }

    /**
     * Memeriksa apakah suatu fitur tertentu aktif di toko ini.
     */
    public static function isFeatureEnabled(string $feature): bool
    {
        $fitur = self::fiturAktif();
        return (bool) ($fitur[$feature] ?? true);
    }

    /**
     * Pengaturan fitur Shift Kasir (aktif / nonaktif, kas laci, waktu shift, dan aturan operasional).
     */
    public static function shiftKasir(): array
    {
        $default = [
            'enabled' => true,
            'require_shift_for_sales' => false,
            'show_expected_cash_on_close' => true,
            // Kas Laci (Modal Awal / Cash Float)
            'default_starting_cash' => 0,
            'starting_cash_mode' => 'fixed', // 'fixed', 'last_closing', atau 'disabled'
            'require_positive_starting_cash' => false,
            // Sistem Waktu Shift (Otomatis vs Manual)
            'time_mode' => 'auto', // 'auto' atau 'manual'
        ];
        $setting = self::get('shift_kasir', $default);
        $merged = is_array($setting) ? array_merge($default, $setting) : $default;
        if (!self::isFeatureEnabled('shift_kasir')) {
            $merged['enabled'] = false;
            $merged['require_shift_for_sales'] = false;
        }
        return $merged;
    }

    public static function shiftKasirEnabled(): bool
    {
        if (!self::isFeatureEnabled('shift_kasir')) {
            return false;
        }
        return (bool) (self::shiftKasir()['enabled'] ?? true);
    }

    /**
     * Memeriksa apakah mode Kas Laci (modal awal & hitung fisik) aktif.
     */
    public static function cashDrawerEnabled(): bool
    {
        if (!self::isFeatureEnabled('shift_kasir')) {
            return false;
        }
        return (self::shiftKasir()['starting_cash_mode'] ?? 'fixed') !== 'disabled';
    }

    /**
     * Menghitung nilai default modal kas laci berdasarkan pengaturan yang aktif.
     */
    public static function defaultStartingCash(): float
    {
        $settings = self::shiftKasir();
        if (!self::cashDrawerEnabled()) {
            return 0.0;
        }
        if (($settings['starting_cash_mode'] ?? 'fixed') === 'last_closing') {
            $lastClosed = CashierShift::where('status', 'closed')->latest('closed_at')->first();
            if ($lastClosed && $lastClosed->actual_cash !== null) {
                return (float) $lastClosed->actual_cash;
            }
        }
        return (float) ($settings['default_starting_cash'] ?? 0);
    }

    /**
     * Konfigurasi poin loyalitas pelanggan dan voucher belanja.
     */
    public static function poinLoyalitas(): array
    {
        if (!self::isFeatureEnabled('poin_loyalitas')) {
            return [
                'enabled' => false,
                'belanja_per_poin' => 10000,
                'target_poin' => 50,
                'nilai_voucher' => 25000,
            ];
        }

        $setting = self::get('poin_loyalitas', []);

        return [
            'enabled' => (bool) ($setting['enabled'] ?? false),
            'belanja_per_poin' => max(1, (float) ($setting['belanja_per_poin'] ?? 10000)),
            'target_poin' => max(1, (int) ($setting['target_poin'] ?? 50)),
            'nilai_voucher' => max(1, (float) ($setting['nilai_voucher'] ?? 25000)),
        ];
    }

    /**
     * Profil toko / restoran (nama, alamat, telepon, logo, footer).
     */
    public static function getStoreProfile(): array
    {
        return (array) self::get('store_profile', ['name' => 'JPOS Store']);
    }
}
