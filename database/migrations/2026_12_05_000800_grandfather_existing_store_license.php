<?php

use App\Support\LicenseManager;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Mengikat lisensi otomatis untuk toko yang SUDAH beroperasi sebelum rilis fitur aktivasi (v2.17.0).
 *
 * ASUMSI BISNIS & KESELAMATAN OPERASIONAL:
 * Toko yang sudah menjalankan UPDATE.bat di atas database berisi riwayat penjualan/pembelian/kas
 * nyata adalah client eksisting yang sedang berjualan. Memblokir mereka di layar aktivasi tepat
 * setelah pembaruan akan menghentikan transaksi kasir. Migrasi ini secara otomatis membubuhkan
 * lisensi `lifetime` yang TETAP TERKUNCI ke Hardware ID komputer toko tersebut (sehingga tetap
 * mencegah penyalinan ilegal ke komputer lain), sedangkan instalasi baru (tanpa riwayat transaksi)
 * tetap wajib melakukan aktivasi kunci vendor.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('settings')) {
            return;
        }

        if (DB::table('settings')->where('key', 'jpos_license')->exists()) {
            return;
        }

        $sudahBeroperasi =
            (Schema::hasTable('sales') && DB::table('sales')->exists())
            || (Schema::hasTable('purchases') && DB::table('purchases')->exists())
            || (Schema::hasTable('cash_transactions') && DB::table('cash_transactions')->exists());

        if (! $sudahBeroperasi) {
            return;
        }

        $hwid = LicenseManager::getHardwareId();
        $key = LicenseManager::generateKey($hwid, 'lifetime');
        $now = now();

        $profileRow = DB::table('settings')->where('key', 'store_profile')->first();
        $profile = $profileRow ? (json_decode((string) $profileRow->value, true) ?: []) : [];

        $storeId = ! empty($profile['store_id'])
            ? strtoupper(trim((string) $profile['store_id']))
            : 'TK-' . substr(str_replace(['JPOS-', '-'], '', $hwid), 0, 4);

        $storeName = ! empty($profile['name']) ? (string) $profile['name'] : 'Toko JPOS';

        $licensePayload = [
            'license_key' => $key,
            'hardware_id' => $hwid,
            'type' => 'lifetime',
            'activated_at' => $now->timestamp,
            'expires_at' => null,
            'store_id' => $storeId,
            'store_name' => $storeName,
            'grandfathered' => true,
        ];

        DB::table('settings')->insert([
            'key' => 'jpos_license',
            'value' => json_encode($licensePayload),
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        if (empty($profile['store_id']) && $profileRow) {
            $profile['store_id'] = $storeId;
            DB::table('settings')->where('key', 'store_profile')->update([
                'value' => json_encode($profile),
                'updated_at' => $now,
            ]);
        }
    }

    public function down(): void
    {
        if (! Schema::hasTable('settings')) {
            return;
        }

        $row = DB::table('settings')->where('key', 'jpos_license')->first();
        if (! $row) {
            return;
        }

        $payload = json_decode((string) $row->value, true);
        if (is_array($payload) && ! empty($payload['grandfathered'])) {
            DB::table('settings')->where('key', 'jpos_license')->delete();
        }
    }
};
