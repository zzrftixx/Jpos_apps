<?php

namespace App\Support;

use App\Models\Setting;

/**
 * Pengelola Lisensi & Kunci Perangkat (Hardware-ID Lock) JPOS.
 *
 * Mencegah aplikasi dipindah/dicopy ke komputer lain tanpa izin vendor.
 * Setiap komputer kasir memiliki sidik jari fisik unik (Motherboard + CPU + Harddisk)
 * yang dipetakan menjadi Hardware ID ringkas (contoh: JPOS-7A2B-9C1D).
 *
 * Kunci Aktivasi dibuat menggunakan HMAC-SHA256 dengan Master Secret Key
 * yang hanya dimiliki oleh vendor JPOS (JaylaTech).
 */
class LicenseManager
{
    /** Kunci rahasia master vendor untuk membubuhkan tanda tangan kriptografi */
    public const VENDOR_SECRET = 'JPOS_JAYLATECH_SECURE_KEY_2026_X9#9z!';

    /**
     * Membaca Sidik Jari Perangkat (Hardware ID) unik komputer ini.
     * Bekerja lintas sistem operasi: Windows (WMIC/Powershell), macOS (ioreg), Linux (dmi/machine-id).
     */
    public static function getHardwareId(): string
    {
        static $cached = null;
        if ($cached !== null) {
            return $cached;
        }

        $rawIdentifier = '';

        if (strtoupper(substr(PHP_OS, 0, 3)) === 'WIN') {
            // Windows: Ambil UUID Motherboard & Serial BIOS
            $uuid = @shell_exec('wmic csproduct get uuid 2>nul');
            if ($uuid && preg_match('/[a-f0-9\-]{16,}/i', $uuid, $matches)) {
                $rawIdentifier .= trim($matches[0]);
            } else {
                $ps = @shell_exec('powershell -NoProfile -Command "(Get-CimInstance Win32_ComputerSystemProduct).UUID" 2>nul');
                if ($ps && strlen(trim($ps)) > 10) {
                    $rawIdentifier .= trim($ps);
                }
            }

            // Tambahan: Serial Disk C:
            $vol = @shell_exec('vol C: 2>nul');
            if ($vol && preg_match('/Serial Number is ([A-F0-9\-]+)/i', $vol, $m)) {
                $rawIdentifier .= '-' . trim($m[1]);
            }
        } elseif (PHP_OS === 'Darwin') {
            // macOS
            $ioreg = @shell_exec('ioreg -rd1 -c IOPlatformExpertDevice 2>/dev/null');
            if ($ioreg && preg_match('/"IOPlatformUUID"\s*=\s*"([^"]+)"/', $ioreg, $m)) {
                $rawIdentifier .= $m[1];
            }
            if ($ioreg && preg_match('/"IOPlatformSerialNumber"\s*=\s*"([^"]+)"/', $ioreg, $m)) {
                $rawIdentifier .= '-' . $m[1];
            }
        } else {
            // Linux
            $uuid = @file_get_contents('/sys/class/dmi/id/product_uuid');
            if ($uuid) {
                $rawIdentifier .= trim($uuid);
            } else {
                $mid = @file_get_contents('/etc/machine-id');
                if ($mid) {
                    $rawIdentifier .= trim($mid);
                }
            }
        }

        // Fallback jika perintah sistem dibatasi / disabled:
        if (strlen($rawIdentifier) < 5) {
            $hostname = php_uname('n');
            $serverIp = $_SERVER['SERVER_ADDR'] ?? '127.0.0.1';
            $docRoot = dirname(__DIR__, 2);
            $rawIdentifier = "JPOS-FALLBACK-{$hostname}-{$serverIp}-{$docRoot}";
        }

        // Hash ke SHA256 lalu ambil 8 karakter hex, format: JPOS-XXXX-XXXX
        $hash = strtoupper(substr(hash('sha256', 'JPOS_SALT_' . $rawIdentifier), 0, 8));
        $cached = 'JPOS-' . substr($hash, 0, 4) . '-' . substr($hash, 4, 4);

        return $cached;
    }

    /**
     * Membuat Kunci Aktivasi resmi (Generator Vendor).
     *
     * @param string $hardwareId Format JPOS-XXXX-XXXX
     * @param string $type 'lifetime' atau 'trial'
     * @return string Format ACT-XXXX-XXXX-XXXX-XXXX
     */
    public static function generateKey(string $hardwareId, string $type = 'lifetime'): string
    {
        $hwidClean = strtoupper(trim($hardwareId));
        $typeClean = strtolower(trim($type));

        $payload = "{$hwidClean}|{$typeClean}";
        $sig = strtoupper(substr(hash_hmac('sha256', $payload, self::VENDOR_SECRET), 0, 16));

        return 'ACT-' . substr($sig, 0, 4) . '-' . substr($sig, 4, 4) . '-' . substr($sig, 8, 4) . '-' . substr($sig, 12, 4);
    }

    /**
     * Memeriksa apakah Kunci Aktivasi valid untuk Hardware ID tertentu.
     */
    public static function verifyKey(string $hardwareId, string $key): bool
    {
        $key = strtoupper(trim($key));
        if (!str_starts_with($key, 'ACT-') || strlen($key) !== 23) {
            return false;
        }

        $lifetimeKey = self::generateKey($hardwareId, 'lifetime');
        if (hash_equals($lifetimeKey, $key)) {
            return true;
        }

        $trialKey = self::generateKey($hardwareId, 'trial');
        if (hash_equals($trialKey, $key)) {
            return true;
        }

        return false;
    }

    /**
     * Memeriksa apakah Kunci Aktivasi yang diinput valid untuk perangkat ini.
     */
    public static function verify(string $key, ?string &$detectedType = null): bool
    {
        $key = strtoupper(trim($key));
        if (!str_starts_with($key, 'ACT-') || strlen($key) !== 23) {
            return false;
        }

        $currentHwid = self::getHardwareId();

        // Cek tipe lifetime
        $lifetimeKey = self::generateKey($currentHwid, 'lifetime');
        if (hash_equals($lifetimeKey, $key)) {
            $detectedType = 'lifetime';
            return true;
        }

        // Cek tipe trial
        $trialKey = self::generateKey($currentHwid, 'trial');
        if (hash_equals($trialKey, $key)) {
            $detectedType = 'trial';
            return true;
        }

        return false;
    }

    /**
     * Status apakah sistem JPOS saat ini sudah teraktivasi sah di komputer ini.
     */
    public static function isActivated(): bool
    {
        // Bypass untuk eksekusi unit test agar tidak mengganggu test suite
        if (app()->runningUnitTests()) {
            return true;
        }

        $license = Setting::get('jpos_license', null);
        if (!$license || empty($license['license_key'])) {
            return false;
        }

        // Pastikan Hardware ID cocok (mencegah folder dicopy ke komputer lain)
        $currentHwid = self::getHardwareId();
        if (($license['hardware_id'] ?? '') !== $currentHwid) {
            return false;
        }

        // Verifikasi kembali tanda tangan kunci
        $type = $license['type'] ?? 'lifetime';
        $expectedKey = self::generateKey($currentHwid, $type);
        if (!hash_equals($expectedKey, $license['license_key'])) {
            return false;
        }

        // Cek masa kadaluarsa jika tipe trial
        if ($type === 'trial' && !empty($license['expires_at'])) {
            if (time() > (int) $license['expires_at']) {
                return false;
            }
        }

        return true;
    }

    /**
     * Simpan aktivasi ke database.
     */
    public static function activate(string $key, ?string $storeName = null, ?string $storeId = null): bool
    {
        $type = null;
        if (!self::verify($key, $type)) {
            return false;
        }

        $currentHwid = self::getHardwareId();
        $expiresAt = ($type === 'trial') ? (time() + (30 * 86400)) : null;

        $payload = [
            'license_key' => strtoupper(trim($key)),
            'hardware_id' => $currentHwid,
            'type' => $type,
            'activated_at' => time(),
            'expires_at' => $expiresAt,
            'store_id' => $storeId ? strtoupper(trim($storeId)) : self::getStoreId(),
            'store_name' => $storeName ?: (Setting::get('store_profile')['name'] ?? 'Toko JPOS'),
        ];

        Setting::set('jpos_license', $payload);

        // Sinkronisasi Store ID ke Profil Toko
        $profile = Setting::get('store_profile', []);
        $profile['store_id'] = $payload['store_id'];
        if ($storeName) {
            $profile['name'] = $storeName;
        }
        Setting::set('store_profile', $profile);

        return true;
    }

    /**
     * Mengambil ID Toko saat ini (atau generate default jika belum ada).
     */
    public static function getStoreId(): string
    {
        $profile = Setting::get('store_profile', []);
        if (!empty($profile['store_id'])) {
            return strtoupper(trim($profile['store_id']));
        }

        $license = Setting::get('jpos_license', []);
        if (!empty($license['store_id'])) {
            return strtoupper(trim($license['store_id']));
        }

        // Generate ID default berbasis sidik jari mesin
        $hwid = self::getHardwareId();
        $clean = str_replace(['JPOS-', '-'], '', $hwid);
        $defaultId = 'TK-' . substr($clean, 0, 4);

        $profile['store_id'] = $defaultId;
        Setting::set('store_profile', $profile);

        return $defaultId;
    }
}
