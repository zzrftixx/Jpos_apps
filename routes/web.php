<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\BarcodePrintController;
use App\Http\Controllers\CashierShiftController;
use App\Http\Controllers\CashTransactionController;
use App\Http\Controllers\CategoryController;
use App\Http\Controllers\CustomerController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\KasirController;
use App\Http\Controllers\LaporanEksporController;
use App\Http\Controllers\MediaController;
use App\Http\Controllers\ProductController;
use App\Http\Controllers\PromoController;
use App\Http\Controllers\PurchaseController;
use App\Http\Controllers\RackController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\RestaurantTableController;
use App\Http\Controllers\ReturnController;
use App\Http\Controllers\RoleController;
use App\Http\Controllers\SesiAplikasiController;
use App\Http\Controllers\SettingController;
use App\Http\Controllers\SupplierController;
use App\Http\Controllers\UnitController;
use App\Http\Controllers\AktivasiController;
use App\Http\Controllers\UserController;
use Illuminate\Support\Facades\Route;

// Aktivasi Lisensi Perangkat (Hardware ID) JPOS
Route::get('/aktivasi', [AktivasiController::class, 'index'])->name('aktivasi.index');
Route::post('/aktivasi', [AktivasiController::class, 'submit'])->name('aktivasi.submit');

Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->name('login.attempt');
});

Route::post('/logout', [AuthController::class, 'logout'])->middleware('auth')->name('logout');

Route::redirect('/', '/dashboard');
Route::redirect('/transaksi', '/kasir');

// Penanda jendela aplikasi masih terbuka, dipakai JPOS.exe untuk tahu kapan server boleh
// dimatikan. Tanpa autentikasi supaya halaman login pun ikut menahan server tetap hidup.
Route::get('/jpos-detak', [SesiAplikasiController::class, 'detak'])
    ->name('jpos.detak')
    ->withoutMiddleware([
        \Illuminate\Cookie\Middleware\EncryptCookies::class,
        \Illuminate\Cookie\Middleware\AddQueuedCookiesToResponse::class,
        \Illuminate\Session\Middleware\StartSession::class,
        \Illuminate\View\Middleware\ShareErrorsFromSession::class,
        \Illuminate\Foundation\Http\Middleware\PreventRequestForgery::class,
    ]);
Route::get('/jpos-tutup', [SesiAplikasiController::class, 'tutup'])
    ->name('jpos.tutup')
    ->withoutMiddleware([
        \Illuminate\Cookie\Middleware\EncryptCookies::class,
        \Illuminate\Cookie\Middleware\AddQueuedCookiesToResponse::class,
        \Illuminate\Session\Middleware\StartSession::class,
        \Illuminate\View\Middleware\ShareErrorsFromSession::class,
        \Illuminate\Foundation\Http\Middleware\PreventRequestForgery::class,
    ]);

Route::middleware('auth')->group(function () {

    Route::get('/dashboard', [DashboardController::class, 'index'])
        ->middleware('menu:dashboard')->name('dashboard');

    // Master Data
    Route::middleware('menu:produk')->prefix('master/produk')->name('produk.')->group(function () {
        Route::get('/', [ProductController::class, 'index'])->name('index');
        Route::post('/', [ProductController::class, 'store'])->name('store');
        Route::put('/{product}', [ProductController::class, 'update'])->name('update');
        Route::delete('/{product}', [ProductController::class, 'destroy'])->name('destroy');
    });

    Route::middleware('menu:kategori')->prefix('master/kategori')->name('kategori.')->group(function () {
        Route::get('/', [CategoryController::class, 'index'])->name('index');
        Route::post('/', [CategoryController::class, 'store'])->name('store');
        Route::put('/{category}', [CategoryController::class, 'update'])->name('update');
        Route::delete('/{category}', [CategoryController::class, 'destroy'])->name('destroy');
    });

    Route::middleware('menu:satuan')->prefix('master/satuan')->name('satuan.')->group(function () {
        Route::get('/', [UnitController::class, 'index'])->name('index');
        Route::post('/', [UnitController::class, 'store'])->name('store');
        Route::put('/{unit}', [UnitController::class, 'update'])->name('update');
        Route::delete('/{unit}', [UnitController::class, 'destroy'])->name('destroy');
    });

    Route::middleware('menu:planogram')->prefix('master/planogram')->name('planogram.')->group(function () {
        Route::get('/', [RackController::class, 'index'])->name('index');
        Route::post('/', [RackController::class, 'store'])->name('store');
        Route::get('/{rack}', [RackController::class, 'edit'])->name('edit');
        Route::put('/{rack}', [RackController::class, 'update'])->name('update');
        Route::delete('/{rack}', [RackController::class, 'destroy'])->name('destroy');
        Route::post('/{rack}/slot', [RackController::class, 'simpanSlot'])->name('slot');
        Route::get('/{rack}/cetak', [RackController::class, 'cetak'])->name('cetak');
    });

    Route::middleware('menu:supplier')->prefix('master/supplier')->name('supplier.')->group(function () {
        Route::get('/', [SupplierController::class, 'index'])->name('index');
        Route::post('/', [SupplierController::class, 'store'])->name('store');
        Route::put('/{supplier}', [SupplierController::class, 'update'])->name('update');
        Route::delete('/{supplier}', [SupplierController::class, 'destroy'])->name('destroy');
    });

    Route::middleware('menu:pelanggan')->prefix('master/pelanggan')->name('pelanggan.')->group(function () {
        Route::get('/', [CustomerController::class, 'index'])->name('index');
        Route::post('/', [CustomerController::class, 'store'])->name('store');
        Route::put('/{customer}', [CustomerController::class, 'update'])->name('update');
        Route::delete('/{customer}', [CustomerController::class, 'destroy'])->name('destroy');
    });

    // Transaksi
    Route::middleware('menu:kasir')->prefix('kasir')->name('kasir.')->group(function () {
        Route::get('/', [KasirController::class, 'index'])->name('index');
        Route::get('/scan', [KasirController::class, 'findByBarcode'])->name('scan');
        Route::post('/', [KasirController::class, 'store'])->name('store');
        Route::get('/receipt/{sale}', [KasirController::class, 'receipt'])->name('receipt');
        Route::get('/receipt/{sale}/kitchen', [KasirController::class, 'kitchenReceipt'])->name('receipt.kitchen');
        // Jalur transaksi tertahan - terpisah dari pesanan DP, lihat migrasi 000340.
        Route::get('/tahan', [KasirController::class, 'tahanList'])->name('tahan');
        Route::post('/tahan/{sale}/ambil', [KasirController::class, 'ambilTahan'])->name('tahan.ambil');

        Route::get('/waiting-list', [KasirController::class, 'waitingList'])->name('waiting-list');
        Route::get('/waiting-list/{sale}/edit', [KasirController::class, 'editWaiting'])->name('waiting-list.edit');
        Route::put('/waiting-list/{sale}', [KasirController::class, 'updateWaiting'])->name('waiting-list.update');
        Route::post('/waiting-list/{sale}/pay', [KasirController::class, 'payWaiting'])->name('waiting-list.pay');
        Route::post('/waiting-list/{sale}/cancel', [KasirController::class, 'cancelWaiting'])->name('waiting-list.cancel');
        Route::delete('/waiting-list/{sale}', [KasirController::class, 'destroy'])->name('waiting-list.destroy');

        // Sinkronisasi database kasir ke Google Drive saat keluar / tutup
        Route::post('/sync-cloud', [KasirController::class, 'syncCloudBackup'])->name('sync-cloud');
    });

    Route::middleware('menu:kasir')->prefix('barcode')->name('barcode.')->group(function () {
        Route::get('/', [BarcodePrintController::class, 'index'])->name('index');
        Route::get('/print', [BarcodePrintController::class, 'print'])->name('print');
    });

    // Promo Produk & Cetak Barcode Promo
    Route::middleware('menu:promo,kasir')->prefix('promo')->name('promo.')->group(function () {
        Route::get('/', [PromoController::class, 'index'])->name('index');
        Route::get('/create', [PromoController::class, 'create'])->name('create');
        Route::post('/', [PromoController::class, 'store'])->name('store');
        Route::get('/{promotion}/edit', [PromoController::class, 'edit'])->name('edit');
        Route::put('/{promotion}', [PromoController::class, 'update'])->name('update');
        Route::delete('/{promotion}', [PromoController::class, 'destroy'])->name('destroy');
        Route::post('/{promotion}/toggle', [PromoController::class, 'toggleActive'])->name('toggle');
        Route::get('/{promotion}/cetak-barcode', [PromoController::class, 'cetakBarcode'])->name('cetak-barcode');
    });

    // Pengelolaan Meja & Barcode Meja (Kasir & Pengaturan)
    Route::middleware('menu:kasir,pengaturan')->prefix('kelola-meja')->name('meja.')->group(function () {
        Route::get('/', [RestaurantTableController::class, 'index'])->name('index');
        Route::post('/', [RestaurantTableController::class, 'store'])->name('store');
        Route::put('/{meja}', [RestaurantTableController::class, 'update'])->name('update');
        Route::delete('/{meja}', [RestaurantTableController::class, 'destroy'])->name('destroy');
        Route::post('/quick-generate', [RestaurantTableController::class, 'quickGenerate'])->name('quick-generate');
        Route::get('/cetak-barcode', [RestaurantTableController::class, 'printBarcodes'])->name('cetak-barcode');
        Route::get('/{meja}/buka-kasir', [RestaurantTableController::class, 'loadToCashier'])->name('buka-kasir');
        Route::get('/order/{sale}/buka-kasir', [RestaurantTableController::class, 'loadSaleToCashier'])->name('buka-order');
        Route::get('/api/active-orders', [RestaurantTableController::class, 'activeOrders'])->name('active-orders');
    });

    // Shift Kasir
    Route::middleware('menu:shift,kasir')->prefix('shift')->name('shift.')->group(function () {
        Route::get('/', [CashierShiftController::class, 'index'])->name('index');
        Route::get('/current', [CashierShiftController::class, 'current'])->name('current');
        Route::post('/', [CashierShiftController::class, 'store'])->name('store');
        Route::get('/{shift}/summary', [CashierShiftController::class, 'summary'])->name('summary');
        Route::post('/{shift}/close', [CashierShiftController::class, 'close'])->name('close');
        Route::get('/{shift}/print', [CashierShiftController::class, 'print'])->name('print');
    });

    Route::middleware('menu:retur')->prefix('retur')->name('retur.')->group(function () {
        Route::get('/', [ReturnController::class, 'index'])->name('index');
        Route::get('/find', [ReturnController::class, 'findSale'])->name('find');
        Route::post('/', [ReturnController::class, 'store'])->name('store');
        Route::post('/{sale}/cancel', [ReturnController::class, 'cancelSale'])->name('cancel-sale');
    });

    Route::middleware('menu:pembelian')->prefix('pembelian')->name('pembelian.')->group(function () {
        Route::get('/', [PurchaseController::class, 'index'])->name('index');
        Route::get('/rekap-produk', [PurchaseController::class, 'rekapProduk'])->name('rekap-produk');
        Route::post('/', [PurchaseController::class, 'store'])->name('store');
        Route::post('/{purchase}/bayar', [PurchaseController::class, 'bayar'])->name('bayar');
        Route::get('/{purchase}/cetak', [PurchaseController::class, 'cetak'])->name('cetak');
        Route::delete('/{purchase}', [PurchaseController::class, 'destroy'])->name('destroy');
    });

    Route::middleware('menu:kas')->prefix('kas')->name('kas.')->group(function () {
        Route::get('/', [CashTransactionController::class, 'index'])->name('index');
        Route::post('/', [CashTransactionController::class, 'store'])->name('store');
        Route::delete('/{cashTransaction}', [CashTransactionController::class, 'destroy'])->name('destroy');
    });

    // Laporan
    Route::middleware('menu:laporan')->prefix('laporan')->name('laporan.')->group(function () {
        Route::get('/penjualan', [ReportController::class, 'penjualan'])->name('penjualan');
        Route::get('/omset', [ReportController::class, 'omset'])->name('omset');
        Route::get('/laba', [ReportController::class, 'laba'])->name('laba');
        Route::get('/per-pelanggan', [ReportController::class, 'perPelanggan'])->name('per-pelanggan');
        Route::get('/stok', [ReportController::class, 'stok'])->name('stok');
        Route::get('/stok-opname', [ReportController::class, 'stokOpname'])->name('stok-opname');
        Route::get('/stok/{product}', [ReportController::class, 'stokMovements'])->name('stok.detail');
        Route::get('/mutasi-stok', [ReportController::class, 'mutasiStok'])->name('mutasi-stok');
        Route::get('/rekap-pembelian', [PurchaseController::class, 'rekapProduk'])->name('rekap-pembelian');
        Route::get('/terlaris', [ReportController::class, 'terlaris'])->name('terlaris');
        Route::get('/shift', [ReportController::class, 'shift'])->name('shift');

        Route::get('/neraca', [ReportController::class, 'neraca'])->name('neraca');
        Route::post('/neraca/pembukuan', [ReportController::class, 'simpanPembukuan'])->name('neraca.pembukuan');
        Route::post('/neraca/tutup-buku', [ReportController::class, 'tutupBuku'])->name('neraca.tutup-buku');

        // Satu pintu ekspor untuk sepuluh laporan. Jenis yang tidak dikenali menghasilkan 404
        // di controller, bukan rute terpisah per laporan.
        Route::get('/ekspor/{jenis}/{format}', LaporanEksporController::class)->name('ekspor');
    });

    // Manajemen
    Route::middleware('menu:user')->prefix('manajemen/user')->name('user.')->group(function () {
        Route::get('/', [UserController::class, 'index'])->name('index');
        Route::post('/', [UserController::class, 'store'])->name('store');
        Route::put('/{user}', [UserController::class, 'update'])->name('update');
        Route::delete('/{user}', [UserController::class, 'destroy'])->name('destroy');
    });

    Route::middleware('menu:role')->prefix('manajemen/role')->name('role.')->group(function () {
        Route::get('/', [RoleController::class, 'index'])->name('index');
        Route::post('/', [RoleController::class, 'store'])->name('store');
        Route::put('/{role}', [RoleController::class, 'update'])->name('update');
        Route::delete('/{role}', [RoleController::class, 'destroy'])->name('destroy');
    });

    // Pengaturan
    Route::middleware('menu:pengaturan')->prefix('pengaturan')->name('pengaturan.')->group(function () {
        Route::get('/profil-toko', [SettingController::class, 'profilToko'])->name('profil-toko');
        Route::post('/profil-toko', [SettingController::class, 'updateProfilToko'])->name('profil-toko.update');

        Route::get('/fitur', [SettingController::class, 'fitur'])->name('fitur');
        Route::post('/fitur', [SettingController::class, 'updateFitur'])->name('fitur.update');

        Route::get('/tampilan-kasir', [SettingController::class, 'tampilanKasir'])->name('tampilan-kasir');
        Route::post('/tampilan-kasir', [SettingController::class, 'updateTampilanKasir'])->name('tampilan-kasir.update');

        Route::get('/mode-produk', [SettingController::class, 'modeProduk'])->name('mode-produk');
        Route::post('/mode-produk', [SettingController::class, 'updateModeProduk'])->name('mode-produk.update');

        Route::get('/printer-struk', [SettingController::class, 'printerStruk'])->name('printer-struk');
        Route::post('/printer-struk', [SettingController::class, 'updatePrinterStruk'])->name('printer-struk.update');
        Route::get('/printer-struk/uji', [SettingController::class, 'ujiCetakStruk'])->name('printer-struk.uji');

        Route::get('/printer-barcode', [SettingController::class, 'printerBarcode'])->name('printer-barcode');
        Route::post('/printer-barcode', [SettingController::class, 'updatePrinterBarcode'])->name('printer-barcode.update');

        Route::get('/template-barcode', [SettingController::class, 'templateBarcode'])->name('template-barcode');
        Route::post('/template-barcode', [SettingController::class, 'updateTemplateBarcode'])->name('template-barcode.update');

        Route::get('/template-struk', [SettingController::class, 'templateStruk'])->name('template-struk');
        Route::post('/template-struk', [SettingController::class, 'updateTemplateStruk'])->name('template-struk.update');

        Route::get('/pajak', [SettingController::class, 'pajak'])->name('pajak');
        Route::post('/pajak', [SettingController::class, 'updatePajak'])->name('pajak.update');

        Route::get('/poin-loyalitas', [SettingController::class, 'poinLoyalitas'])->name('poin-loyalitas');
        Route::post('/poin-loyalitas', [SettingController::class, 'updatePoinLoyalitas'])->name('poin-loyalitas.update');

        Route::get('/backup-restore', [SettingController::class, 'backupRestore'])->name('backup-restore');
        Route::post('/backup-restore/backup', [SettingController::class, 'createBackup'])->name('backup-restore.backup');
        Route::get('/backup-restore/download/{filename}', [SettingController::class, 'downloadBackup'])->name('backup-restore.download');
        Route::post('/backup-restore/restore', [SettingController::class, 'restoreBackup'])->name('backup-restore.restore');
        Route::delete('/backup-restore/hapus', [SettingController::class, 'deleteBackup'])->name('backup-restore.hapus');
        Route::post('/backup-restore/upload-cloud', [SettingController::class, 'uploadCloudBackup'])->name('backup-restore.upload-cloud');
        Route::post('/backup-restore/simpan-jadwal', [SettingController::class, 'updateJadwalBackup'])->name('backup-restore.simpan-jadwal');
        Route::post('/backup-restore/simpan-credentials', [SettingController::class, 'simpanCredentialsGoogleDrive'])->name('backup-restore.simpan-credentials');

        Route::get('/database', [SettingController::class, 'database'])->name('database');
        Route::post('/database/migrate', [SettingController::class, 'runMigrate'])->name('database.migrate');
        Route::post('/database/wipe', [SettingController::class, 'wipeData'])->name('database.wipe');
        Route::post('/database/perbaiki-hpp', [SettingController::class, 'perbaikiHpp'])->name('database.perbaiki-hpp');
        Route::post('/database/optimize', [SettingController::class, 'optimizeDatabase'])->name('database.optimize');

        Route::get('/shift-kasir', [SettingController::class, 'shiftKasir'])->name('shift-kasir');
        Route::post('/shift-kasir', [SettingController::class, 'updateShiftKasir'])->name('shift-kasir.update');

        Route::get('/jaringan', [SettingController::class, 'jaringan'])->name('jaringan');
        Route::post('/jaringan', [SettingController::class, 'updateJaringan'])->name('jaringan.update');
        Route::post('/jaringan/regenerate-tablet-token', [SettingController::class, 'regenerateTabletToken'])->name('jaringan.regenerate-tablet-token');

        Route::get('/tentang', [SettingController::class, 'tentang'])->name('tentang');
    });

    // Peringatan pemulihan login dipasang di SETIAP halaman, jadi tombol penutupnya juga
    // harus terjangkau dari setiap halaman - bukan hanya dari dalam menu Pengaturan.
    Route::delete('/pemulihan-login/tutup', [SettingController::class, 'tutupCatatanPemulihan'])
        ->name('pemulihan-login.tutup');
});

// Gambar produk & logo toko. Dua prefix dipertahankan karena keduanya sudah dipakai di
// berbagai view (url('media/...') dan asset('storage/...')).
Route::get('/media/{path}', [MediaController::class, 'show'])
    ->where('path', '.*')
    ->name('media')
    ->withoutMiddleware([
        \Illuminate\Cookie\Middleware\EncryptCookies::class,
        \Illuminate\Cookie\Middleware\AddQueuedCookiesToResponse::class,
        \Illuminate\Session\Middleware\StartSession::class,
        \Illuminate\View\Middleware\ShareErrorsFromSession::class,
        \Illuminate\Foundation\Http\Middleware\PreventRequestForgery::class,
    ]);
Route::get('/storage/{path}', [MediaController::class, 'show'])
    ->where('path', '.*')
    ->withoutMiddleware([
        \Illuminate\Cookie\Middleware\EncryptCookies::class,
        \Illuminate\Cookie\Middleware\AddQueuedCookiesToResponse::class,
        \Illuminate\Session\Middleware\StartSession::class,
        \Illuminate\View\Middleware\ShareErrorsFromSession::class,
        \Illuminate\Foundation\Http\Middleware\PreventRequestForgery::class,
    ]);

// Rute Cepat untuk Aplikasi Kasir Tablet Android
Route::get('/tablet', fn() => redirect('/tablet/index.html'))->name('tablet.index');

// Pemesanan Mandiri Meja via Scan Barcode / QR Meja (Pelanggan)
Route::prefix('meja')->name('meja.')->group(function () {
    Route::get('/{code}', [RestaurantTableController::class, 'orderMenu'])->name('order');
    Route::post('/{code}/order', [RestaurantTableController::class, 'submitOrder'])->name('order.submit');
    Route::get('/{code}/pesanan/{sale}', [RestaurantTableController::class, 'orderStatus'])->name('order.status');
});

// Sinyal penutupan jendela kasir / browser untuk memicu sinkronisasi latar belakang
Route::post('/jpos-sync-on-exit', [KasirController::class, 'syncOnExit'])
    ->name('jpos.sync-on-exit');

// Pemicu pemeriksaan jadwal auto-backup SQLite otomatis (dipanggil berkala dari background)
Route::post('/jpos-auto-backup', [KasirController::class, 'autoBackupTick'])
    ->name('jpos.auto-backup')
    ->withoutMiddleware([
        \Illuminate\Cookie\Middleware\EncryptCookies::class,
        \Illuminate\Cookie\Middleware\AddQueuedCookiesToResponse::class,
        \Illuminate\Session\Middleware\StartSession::class,
        \Illuminate\View\Middleware\ShareErrorsFromSession::class,
        \Illuminate\Foundation\Http\Middleware\PreventRequestForgery::class,
    ]);



