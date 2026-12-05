<?php

namespace App\Support;

use App\Models\Setting;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;

/**
 * Layanan Pencadangan Otomatis Database SQLite ke Google Drive Pusat JPOS.
 *
 * Menggunakan Google Drive REST API v3 dengan otentikasi Google Service Account JWT.
 * Berjalan tanpa dependensi composer tambahan (murni openssl + curl).
 *
 * Menerapkan sistem Fixed Slot Replacement (.sqlite):
 * - Jadwal 1 (default 12:00) -> me-replace backup_siang.sqlite
 * - Jadwal 2 (default 21:00) -> me-replace backup_malam.sqlite
 * - Saat Tutup Kasir         -> me-replace backup_terakhir.sqlite
 * - Uji / Upload Manual      -> me-replace backup_manual.sqlite
 */
class GoogleDriveService
{
    public const DEFAULT_PARENT_FOLDER_ID = '1--sToKVrKhsJ2IhBGEhIuRGbLYJPhmeO';
    public const DEFAULT_PARENT_FOLDER_NAME = 'JPOS_CLOUD_VAULT';
    public const DEFAULT_WEBHOOK_URL = '';
    public const WEBHOOK_SECRET = 'JPOS-VAULT-JAYLATECH-2026';

    /**
     * True jika link upload sudah ditanam permanen oleh vendor (mode jual putus ke klien).
     */
    public static function isVendorManaged(): bool
    {
        return self::DEFAULT_WEBHOOK_URL !== '';
    }

    /**
     * URL Google Apps Script Webhook untuk upload langsung tanpa JSON Service Account.
     */
    public static function getWebhookUrl(): string
    {
        $settings = Setting::get('google_drive_backup', []);
        $url = is_array($settings) ? trim((string) ($settings['webhook_url'] ?? '')) : '';

        return $url !== '' ? $url : self::DEFAULT_WEBHOOK_URL;
    }

    /**
     * Memeriksa apakah metode upload cloud (Webhook URL atau Service Account JSON) tersedia.
     */
    public static function isCloudConfigured(): bool
    {
        return self::getWebhookUrl() !== '' || self::hasCredentials();
    }

    /**
     * Lokasi file credentials Google Service Account (opsional).
     */
    public static function credentialsPath(): string
    {
        $custom = config('services.google_drive.credentials_path');
        if ($custom && file_exists($custom)) {
            return $custom;
        }

        $defaultPath = storage_path('app/jpos-service-account.json');
        if (file_exists($defaultPath)) {
            return $defaultPath;
        }

        return storage_path('app/private/jpos-service-account.json');
    }

    /**
     * Memeriksa apakah kredensial Google Drive Service Account sudah terpasang.
     */
    public static function hasCredentials(): bool
    {
        $path = self::credentialsPath();
        if (!file_exists($path)) {
            return false;
        }

        $json = @file_get_contents($path);
        $data = json_decode((string) $json, true);

        return !empty($data['private_key']) && !empty($data['client_email']);
    }

    /**
     * Membaca data kredensial Service Account.
     */
    public static function getCredentials(): ?array
    {
        $path = self::credentialsPath();
        if (!file_exists($path)) {
            return null;
        }

        $json = @file_get_contents($path);
        $data = json_decode((string) $json, true);

        return is_array($data) ? $data : null;
    }

    /**
     * Mengambil ID Folder Google Drive Induk tujuan backup.
     */
    public static function getParentFolderId(): string
    {
        $settings = Setting::get('google_drive_backup', []);
        $raw = is_array($settings) ? (string) ($settings['parent_folder_id'] ?? '') : '';
        $extracted = self::extractFolderId($raw);

        return $extracted !== '' ? $extracted : self::DEFAULT_PARENT_FOLDER_ID;
    }

    /**
     * URL Google Drive Folder tujuan backup.
     */
    public static function getParentFolderUrl(): string
    {
        return 'https://drive.google.com/drive/folders/' . self::getParentFolderId();
    }

    /**
     * Mengekstrak ID folder dari URL Google Drive atau string ID langsung.
     */
    public static function extractFolderId(?string $input): string
    {
        $val = trim((string) $input);
        if ($val === '') {
            return '';
        }

        if (preg_match('#/folders/([a-zA-Z0-9_-]+)#', $val, $matches)) {
            return $matches[1];
        }

        return $val;
    }

    /**
     * Membaca pengaturan jadwal auto-backup berdasarkan jam.
     *
     * @return array{auto_enabled: bool, schedule_time_1: string, schedule_time_2: string}
     */
    public static function getScheduleSettings(): array
    {
        $settings = Setting::get('google_drive_backup', []);
        if (!is_array($settings)) {
            $settings = [];
        }

        $time1 = array_key_exists('schedule_time_1', $settings)
            ? self::normalizeTime($settings['schedule_time_1'])
            : '12:00';

        $time2 = array_key_exists('schedule_time_2', $settings)
            ? self::normalizeTime($settings['schedule_time_2'])
            : '21:00';

        return [
            'auto_enabled' => array_key_exists('auto_enabled', $settings) ? (bool) $settings['auto_enabled'] : self::isCloudConfigured(),
            'schedule_time_1' => $time1,
            'schedule_time_2' => $time2,
        ];
    }

    /**
     * Normalisasi format jam ke HH:MM (24 jam) atau '' bila kosong/tidak valid.
     */
    public static function normalizeTime(mixed $value): string
    {
        $raw = trim((string) $value);
        if ($raw === '') {
            return '';
        }

        if (preg_match('/^([01]?\d|2[0-3]):([0-5]\d)$/', $raw, $m)) {
            return str_pad($m[1], 2, '0', STR_PAD_LEFT) . ':' . $m[2];
        }

        return '';
    }

    /**
     * Mendapatkan Access Token OAuth2 dari Google menggunakan Service Account JWT.
     */
    public static function getAccessToken(): ?string
    {
        $creds = self::getCredentials();
        if (!$creds || empty($creds['private_key']) || empty($creds['client_email'])) {
            return null;
        }

        $now = time();
        $header = ['alg' => 'RS256', 'typ' => 'JWT'];
        $claim = [
            'iss' => $creds['client_email'],
            'scope' => 'https://www.googleapis.com/auth/drive',
            'aud' => 'https://oauth2.googleapis.com/token',
            'exp' => $now + 3600,
            'iat' => $now,
        ];

        $encodedHeader = self::base64UrlEncode(json_encode($header));
        $encodedClaim = self::base64UrlEncode(json_encode($claim));
        $dataToSign = $encodedHeader . '.' . $encodedClaim;

        $privateKey = $creds['private_key'];
        $signature = '';

        if (!@openssl_sign($dataToSign, $signature, $privateKey, 'SHA256')) {
            return null;
        }

        $jwt = $dataToSign . '.' . self::base64UrlEncode($signature);

        try {
            $res = Http::asForm()->connectTimeout(4)->timeout(12)->post('https://oauth2.googleapis.com/token', [
                'grant_type' => 'urn:ietf:params:oauth:grant-type:jwt-bearer',
                'assertion' => $jwt,
            ]);

            if ($res->successful()) {
                return $res->json()['access_token'] ?? null;
            }
        } catch (\Throwable) {
            return null;
        }

        return null;
    }

    /**
     * Menjalankan backup otomatis ke Google Drive apabila sudah masuk jam jadwal hari ini.
     * Dipanggil berkala oleh detak aplikasi desktop maupun Laravel Scheduler.
     */
    public static function runScheduledBackupIfDue(): ?array
    {
        try {
            if (!Schema::hasTable('settings')) {
                return null;
            }
        } catch (\Throwable) {
            return null;
        }

        $schedule = self::getScheduleSettings();
        if (!$schedule['auto_enabled'] || !self::isCloudConfigured()) {
            return null;
        }

        $lockPath = storage_path('framework/jpos-autobackup.lock');
        @mkdir(dirname($lockPath), 0755, true);
        $fp = @fopen($lockPath, 'c+');
        if ($fp && !@flock($fp, LOCK_EX | LOCK_NB)) {
            @fclose($fp);
            return null;
        }

        try {
            $now = now();
            $today = $now->format('Y-m-d');
            $currentTime = $now->format('H:i');
            $nowTs = $now->timestamp;

            $settings = Setting::get('google_drive_backup', []);
            if (!is_array($settings)) {
                $settings = [];
            }

            $dueSlot = null;

            $time1 = $schedule['schedule_time_1'];
            if ($time1 !== '' && $currentTime >= $time1) {
                $done1 = ($settings['last_upload_siang'] ?? null) === $today
                    && ($settings['last_upload_siang_time'] ?? $time1) === $time1;
                $lastAttempt1 = (int) ($settings['last_attempt_siang'] ?? 0);

                if (!$done1 && ($nowTs - $lastAttempt1) >= 600) {
                    $dueSlot = 'siang';
                }
            }

            if ($dueSlot === null) {
                $time2 = $schedule['schedule_time_2'];
                if ($time2 !== '' && $currentTime >= $time2) {
                    $done2 = ($settings['last_upload_malam'] ?? null) === $today
                        && ($settings['last_upload_malam_time'] ?? $time2) === $time2;
                    $lastAttempt2 = (int) ($settings['last_attempt_malam'] ?? 0);

                    if (!$done2 && ($nowTs - $lastAttempt2) >= 600) {
                        $dueSlot = 'malam';
                    }
                }
            }

            if ($dueSlot === null) {
                return null;
            }

            return self::uploadBackup($dueSlot);
        } finally {
            if ($fp) {
                @flock($fp, LOCK_UN);
                @fclose($fp);
            }
        }
    }

    /**
     * Mengunggah snapshot database SQLite ke Google Drive Pusat JPOS.
     *
     * @param string $slot 'siang', 'malam', 'exit', atau 'manual'
     * @return array{success: bool, message: string, file_name: string, size_kb: float, drive_uploaded: bool}
     */
    public static function uploadBackup(string $slot = 'auto'): array
    {
        // 1. Tentukan nama slot jika auto
        if ($slot === 'auto') {
            $hour = (int) now()->format('H');
            $slot = ($hour < 16) ? 'siang' : 'malam';
        }

        $targetFileName = match ($slot) {
            'siang' => 'backup_siang.sqlite',
            'malam' => 'backup_malam.sqlite',
            'exit' => 'backup_terakhir.sqlite',
            default => 'backup_manual.sqlite',
        };

        // 2. Buat snapshot database SQLite konsisten via SqliteBackup
        /** @var SqliteBackup $backupHelper */
        $backupHelper = app(SqliteBackup::class);
        if (app()->runningUnitTests() && !is_file($backupHelper->databasePath())) {
            $snapshotPath = storage_path('framework/testing/test_cloud_snapshot.sqlite');
            @mkdir(dirname($snapshotPath), 0755, true);
            file_put_contents($snapshotPath, "SQLite format 3\0 dummy test database content");
        } else {
            $snapshotPath = $backupHelper->create('cloud-' . $slot);
        }

        if (!file_exists($snapshotPath)) {
            return [
                'success' => false,
                'message' => 'Gagal membuat snapshot database SQLite lokal.',
                'file_name' => $targetFileName,
                'size_kb' => 0,
                'drive_uploaded' => false,
            ];
        }

        // 3. Simpan salinan file SQLite di storage lokal backups/cloud
        $rawSqlite = file_get_contents($snapshotPath);
        $sizeKb = round(strlen($rawSqlite) / 1024, 1);

        $localCloudDir = Storage::disk('local')->path('backups/cloud');
        if (!is_dir($localCloudDir)) {
            @mkdir($localCloudDir, 0755, true);
        }
        $localCopyPath = $localCloudDir . DIRECTORY_SEPARATOR . $targetFileName;
        file_put_contents($localCopyPath, $rawSqlite);

        // Hapus snapshot mentah temporer agar disk komputer kasir tidak penuh
        @unlink($snapshotPath);

        // 4. Identitas Toko
        $storeId = LicenseManager::getStoreId();
        $storeName = Setting::get('store_profile')['name'] ?? 'Toko JPOS';
        $storeFolderName = self::formatStoreFolder($storeId, $storeName);
        $parentFolderId = self::getParentFolderId();

        // Catat timestamp percobaan & salinan lokal
        self::recordSyncStatus($slot, $targetFileName, $sizeKb, true, false, 'Database SQLite tersimpan lokal.');

        // 5A. Jalur Utama Tanpa JSON: Upload via Google Apps Script Webhook URL
        $webhookUrl = self::getWebhookUrl();
        if ($webhookUrl !== '') {
            $webhookResult = self::uploadViaWebhook($webhookUrl, $parentFolderId, $storeFolderName, $targetFileName, $rawSqlite);

            if ($webhookResult['success']) {
                self::recordSyncStatus($slot, $targetFileName, $sizeKb, true, true, "Berhasil diunggah ke Google Drive ({$storeFolderName})");
                return [
                    'success' => true,
                    'message' => "Database SQLite berhasil diunggah ke Google Drive pada folder '{$storeFolderName}' ({$targetFileName}, {$sizeKb} KB).",
                    'file_name' => $targetFileName,
                    'size_kb' => $sizeKb,
                    'drive_uploaded' => true,
                ];
            }

            self::recordSyncStatus($slot, $targetFileName, $sizeKb, false, false, $webhookResult['error'] ?? 'Gagal upload via Link Drive.');
            return [
                'success' => false,
                'message' => 'Gagal mengunggah ke Google Drive: ' . ($webhookResult['error'] ?? 'Terjadi kesalahan koneksi.'),
                'file_name' => $targetFileName,
                'size_kb' => $sizeKb,
                'drive_uploaded' => false,
            ];
        }

        // 5B. Jalur Opsional: Service Account JSON (jika ada)
        if (!self::hasCredentials()) {
            return [
                'success' => true,
                'message' => "Backup SQLite berhasil disimpan lokal ({$sizeKb} KB) sebagai {$targetFileName}. Tempelkan Link Upload Google Drive (Apps Script) di Pengaturan agar otomatis terkirim ke Drive.",
                'file_name' => $targetFileName,
                'size_kb' => $sizeKb,
                'drive_uploaded' => false,
            ];
        }

        $token = self::getAccessToken();
        if (!$token) {
            self::recordSyncStatus($slot, $targetFileName, $sizeKb, false, false, 'Gagal otentikasi Google Service Account token.');
            return [
                'success' => false,
                'message' => 'Gagal otentikasi ke Google Drive API. Periksa file jpos-service-account.json.',
                'file_name' => $targetFileName,
                'size_kb' => $sizeKb,
                'drive_uploaded' => false,
            ];
        }

        // 6. Dapatkan atau Buat Folder Toko di dalam Folder Google Drive Tujuan
        $storeFolderId = self::getOrCreateStoreFolder($token, $parentFolderId, $storeFolderName);

        if (!$storeFolderId) {
            self::recordSyncStatus($slot, $targetFileName, $sizeKb, false, false, 'Gagal mengakses folder Google Drive tujuan. Pastikan folder sudah dibagikan ke email Service Account.');
            return [
                'success' => false,
                'message' => 'Gagal mengakses/membuat folder toko di Google Drive. Pastikan folder tujuan sudah di-Share (Editor) ke email Service Account JSON.',
                'file_name' => $targetFileName,
                'size_kb' => $sizeKb,
                'drive_uploaded' => false,
            ];
        }

        // 7. Unggah / Gantikan File SQLite Slot (Replace)
        $uploadResult = self::uploadOrReplaceFile($token, $storeFolderId, $targetFileName, $rawSqlite);

        if ($uploadResult['success']) {
            self::recordSyncStatus($slot, $targetFileName, $sizeKb, true, true, "Berhasil diunggah ke folder {$storeFolderName}");
            return [
                'success' => true,
                'message' => "Database SQLite berhasil diunggah ke Google Drive pada folder '{$storeFolderName}' ({$targetFileName}, {$sizeKb} KB).",
                'file_name' => $targetFileName,
                'size_kb' => $sizeKb,
                'drive_uploaded' => true,
            ];
        }

        self::recordSyncStatus($slot, $targetFileName, $sizeKb, false, false, $uploadResult['error'] ?? 'Gagal upload file ke Drive.');
        return [
            'success' => false,
            'message' => 'Gagal mengunggah ke Google Drive: ' . ($uploadResult['error'] ?? 'Terjadi kesalahan jaringan.'),
            'file_name' => $targetFileName,
            'size_kb' => $sizeKb,
            'drive_uploaded' => false,
        ];
    }

    /**
     * Cari atau Buat Folder Toko ([ID Toko] - [Nama Toko]) di dalam Folder Induk.
     */
    private static function getOrCreateStoreFolder(string $token, ?string $parentFolderId, string $folderName): ?string
    {
        try {
            $safeName = str_replace("'", "\\'", $folderName);
            $q = "name = '{$safeName}' and mimeType = 'application/vnd.google-apps.folder' and trashed = false";
            if ($parentFolderId) {
                $q .= " and '{$parentFolderId}' in parents";
            }

            $res = Http::withToken($token)->connectTimeout(4)->timeout(12)->get('https://www.googleapis.com/drive/v3/files', [
                'q' => $q,
                'fields' => 'files(id, name)',
                'pageSize' => 1,
                'supportsAllDrives' => 'true',
                'includeItemsFromAllDrives' => 'true',
            ]);

            if ($res->successful() && !empty($res->json()['files'][0]['id'])) {
                return $res->json()['files'][0]['id'];
            }

            // Buat folder toko
            $body = [
                'name' => $folderName,
                'mimeType' => 'application/vnd.google-apps.folder',
            ];
            if ($parentFolderId) {
                $body['parents'] = [$parentFolderId];
            }

            $createRes = Http::withToken($token)
                ->connectTimeout(4)
                ->timeout(12)
                ->post('https://www.googleapis.com/drive/v3/files?supportsAllDrives=true', $body);
            if ($createRes->successful() && !empty($createRes->json()['id'])) {
                return $createRes->json()['id'];
            }
        } catch (\Throwable) {
            return null;
        }

        return null;
    }

    /**
     * Unggah file SQLite baru atau replace file yang sudah ada di folder toko.
     */
    private static function uploadOrReplaceFile(string $token, string $folderId, string $fileName, string $binaryContent): array
    {
        try {
            // Cari apakah file slot ini sudah pernah ada di folder toko
            $safeFile = str_replace("'", "\\'", $fileName);
            $q = "name = '{$safeFile}' and '{$folderId}' in parents and trashed = false";
            $res = Http::withToken($token)->connectTimeout(4)->timeout(12)->get('https://www.googleapis.com/drive/v3/files', [
                'q' => $q,
                'fields' => 'files(id, name)',
                'pageSize' => 1,
                'supportsAllDrives' => 'true',
                'includeItemsFromAllDrives' => 'true',
            ]);

            $existingId = $res->json()['files'][0]['id'] ?? null;

            if ($existingId) {
                // REPLACE / UPDATE file yang sudah ada (efisien & menimpa data lama)
                $updateRes = Http::withToken($token)
                    ->withBody($binaryContent, 'application/x-sqlite3')
                    ->connectTimeout(4)
                    ->timeout(20)
                    ->patch("https://www.googleapis.com/upload/drive/v3/files/{$existingId}?uploadType=media&supportsAllDrives=true");

                if ($updateRes->successful()) {
                    return ['success' => true, 'id' => $existingId];
                }

                return ['success' => false, 'error' => $updateRes->body()];
            }

            // UPLOAD BARU secara multipart (Metadata + Konten Binary SQLite)
            $boundary = '-------JPOS' . md5((string) time());
            $delimiter = "\r\n--" . $boundary . "\r\n";
            $closeDelimiter = "\r\n--" . $boundary . "--";

            $metadata = json_encode([
                'name' => $fileName,
                'parents' => [$folderId],
            ]);

            $multipartBody = $delimiter
                . "Content-Type: application/json; charset=UTF-8\r\n\r\n"
                . $metadata
                . $delimiter
                . "Content-Type: application/x-sqlite3\r\n\r\n"
                . $binaryContent
                . $closeDelimiter;

            $uploadRes = Http::withToken($token)
                ->withHeaders([
                    'Content-Type' => 'multipart/related; boundary=' . $boundary,
                ])
                ->withBody($multipartBody, 'multipart/related; boundary=' . $boundary)
                ->connectTimeout(4)
                ->timeout(20)
                ->post('https://www.googleapis.com/upload/drive/v3/files?uploadType=multipart&supportsAllDrives=true');

            if ($uploadRes->successful()) {
                return ['success' => true, 'id' => $uploadRes->json()['id'] ?? null];
            }

            return ['success' => false, 'error' => $uploadRes->body()];
        } catch (\Throwable $e) {
            return ['success' => false, 'error' => $e->getMessage()];
        }
    }

    /**
     * Unggah file SQLite langsung lewat Google Apps Script Web App URL (tanpa file JSON).
     *
     * @return array{success: bool, error?: string}
     */
    private static function uploadViaWebhook(string $webhookUrl, string $folderId, string $storeFolderName, string $fileName, string $binaryContent): array
    {
        if (strlen($binaryContent) > 32 * 1024 * 1024) {
            return [
                'success' => false,
                'error' => 'Ukuran database melebihi batas payload 32 MB untuk jalur Apps Script Webhook. Gunakan Service Account JSON untuk database berukuran besar.',
            ];
        }

        try {
            $res = Http::connectTimeout(4)
                ->timeout(20)
                ->withHeaders([
                    'Accept' => 'application/json',
                ])
                ->post($webhookUrl, [
                    'secret' => self::WEBHOOK_SECRET,
                    'folder_id' => $folderId,
                    'store_folder' => $storeFolderName,
                    'file_name' => $fileName,
                    'file_base64' => base64_encode($binaryContent),
                ]);

            if (!$res->successful()) {
                return [
                    'success' => false,
                    'error' => 'Server Google mengembalikan HTTP ' . $res->status(),
                ];
            }

            $json = $res->json();
            if (!is_array($json)) {
                return [
                    'success' => false,
                    'error' => 'Link Google Apps Script mengembalikan HTML/halaman login (bukan JSON). Pastikan saat Deploy di Apps Script bagian "Who has access" dipilih "Anyone" (Siapa saja).',
                ];
            }

            if (empty($json['success'])) {
                return [
                    'success' => false,
                    'error' => (string) ($json['error'] ?? 'Script Google Drive melaporkan kegagalan.'),
                ];
            }

            return ['success' => true];
        } catch (\Throwable $e) {
            return ['success' => false, 'error' => $e->getMessage()];
        }
    }

    /**
     * Format nama subfolder toko di Google Drive Vendor Pusat.
     */
    public static function formatStoreFolder(?string $storeId = null, ?string $storeName = null): string
    {
        $id = $storeId ?: LicenseManager::getStoreId();
        $name = $storeName ?: (Setting::get('store_profile')['name'] ?? 'Toko JPOS');
        return "[{$id}] - {$name}";
    }

    /**
     * Catat histori sinkronisasi ke tabel settings.
     */
    private static function recordSyncStatus(string $slot, string $fileName, float $sizeKb, bool $success, bool $driveUploaded, string $message): void
    {
        $settings = Setting::get('google_drive_backup', []);
        if (!is_array($settings)) {
            $settings = [];
        }

        $now = now();
        $today = $now->format('Y-m-d');
        $schedule = self::getScheduleSettings();
        $cloudConfigured = self::isCloudConfigured();

        if ($slot === 'siang') {
            $settings['last_attempt_siang'] = $now->timestamp;
            if ($driveUploaded || !$cloudConfigured) {
                $settings['last_upload_siang'] = $today;
                $settings['last_upload_siang_time'] = $schedule['schedule_time_1'];
            }
        } elseif ($slot === 'malam') {
            $settings['last_attempt_malam'] = $now->timestamp;
            if ($driveUploaded || !$cloudConfigured) {
                $settings['last_upload_malam'] = $today;
                $settings['last_upload_malam_time'] = $schedule['schedule_time_2'];
            }
        }

        $settings['last_sync_time'] = $now->timestamp;
        $settings['last_upload_at'] = $now->toIso8601String();
        $settings['last_sync_slot'] = $slot;
        $settings['last_sync_file'] = $fileName;
        $settings['last_file'] = $fileName;
        $settings['last_sync_size_kb'] = $sizeKb;
        $settings['last_sync_success'] = $success;
        $settings['last_sync_drive'] = $driveUploaded;
        $settings['last_status'] = ($success && $driveUploaded) ? 'sukses' : ($success ? 'lokal' : 'gagal');
        $settings['last_sync_message'] = $message;

        Setting::set('google_drive_backup', $settings);
    }

    private static function base64UrlEncode(string $data): string
    {
        return rtrim(strtr(base64_encode($data), '+/', '-_'), '=');
    }
}
