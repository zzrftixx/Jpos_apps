<?php

namespace Tests\Feature;

use App\Models\User;
use App\Support\GoogleDriveService;
use App\Support\LicenseManager;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LicenseAndCloudBackupTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
        \App\Models\Setting::flushMemo();
        LicenseManager::$enforceInTests = false;
    }

    public function test_hardware_id_has_valid_format()
    {
        $hwid = LicenseManager::getHardwareId();
        $this->assertNotEmpty($hwid);
        $this->assertStringStartsWith('JPOS-', $hwid);
        $this->assertMatchesRegularExpression('/^JPOS-[A-F0-9]{4}-[A-F0-9]{4}$/', $hwid);
    }

    public function test_license_key_generation_and_verification()
    {
        $hwid = 'JPOS-1234-ABCD';
        $key = LicenseManager::generateKey($hwid);

        $this->assertNotEmpty($key);
        $this->assertStringStartsWith('ACT-', $key);
        $this->assertEquals(23, strlen($key));
        $this->assertTrue(LicenseManager::verifyKey($hwid, $key));

        // Key harus gagal jika HWID berbeda (terkunci ke 1 hardware)
        $this->assertFalse(LicenseManager::verifyKey('JPOS-9999-ZZZZ', $key));

        // Key acak harus gagal
        $this->assertFalse(LicenseManager::verifyKey($hwid, 'ACT-XXXX-YYYY-ZZZZ-1111'));
    }

    public function test_keygen_artisan_command_generates_valid_key()
    {
        $hwid = 'JPOS-5678-EF01';
        $this->artisan('jpos:keygen', ['hwid' => $hwid])
            ->assertExitCode(0)
            ->expectsOutputToContain($hwid)
            ->expectsOutputToContain('ACT-');
    }

    public function test_activation_page_is_accessible()
    {
        $response = $this->get(route('aktivasi.index'));
        $response->assertStatus(200);
        $response->assertSee('Aktivasi Lisensi JPOS');
        $response->assertSee(LicenseManager::getHardwareId());
    }

    public function test_activation_submission_with_invalid_key_fails()
    {
        $response = $this->post(route('aktivasi.submit'), [
            'store_id' => 'TK-999',
            'store_name' => 'Toko Uji',
            'license_key' => 'ACT-0000-0000-0000-0000',
        ]);

        $response->assertSessionHas('error');
    }

    public function test_activation_submission_with_valid_key_succeeds()
    {
        $hwid = LicenseManager::getHardwareId();
        $validKey = LicenseManager::generateKey($hwid);

        $response = $this->post(route('aktivasi.submit'), [
            'store_id' => 'TK-777',
            'store_name' => 'Toko Sukses',
            'license_key' => $validKey,
        ]);

        $response->assertRedirect(route('login'));
        $this->assertEquals('TK-777', LicenseManager::getStoreId());
    }

    public function test_google_drive_folder_naming_format()
    {
        $folderName = GoogleDriveService::formatStoreFolder('TK-001', 'Toko Berkah');
        $this->assertEquals('[TK-001] - Toko Berkah', $folderName);
    }

    public function test_cloud_backup_artisan_command_runs_successfully()
    {
        $this->artisan('jpos:backup-cloud', ['--slot' => 'siang'])
            ->assertExitCode(0);
    }

    public function test_kasir_sync_cloud_route_handles_request()
    {
        $user = User::first();
        $response = $this->actingAs($user)->postJson(route('kasir.sync-cloud'), [
            'slot' => 'exit',
        ]);

        $response->assertStatus(200);
        $response->assertJsonStructure([
            'success',
            'message',
            'file_name',
            'size_kb',
            'drive_uploaded',
        ]);
    }

    public function test_jpos_sync_on_exit_route_requires_auth_and_executes_when_authenticated()
    {
        // Tamu tanpa login tidak boleh memicu upload/backup
        $this->post(route('jpos.sync-on-exit'))->assertRedirect(route('login'));

        $user = User::first();
        $response = $this->actingAs($user)->post(route('jpos.sync-on-exit'));
        $response->assertStatus(200);
        $this->assertEquals('skipped', $response->getContent());
    }

    public function test_backup_restore_view_displays_cloud_backup_card()
    {
        $admin = User::first();
        $response = $this->actingAs($admin)->get(route('pengaturan.backup-restore'));

        $response->assertStatus(200);
        $response->assertSee('Auto Backup Google Drive (Pusat JPOS)');
        $response->assertSee(LicenseManager::getStoreId());
        $response->assertSee('Uji Upload ke Drive Sekarang');
        $response->assertSee(GoogleDriveService::DEFAULT_PARENT_FOLDER_ID);
        $response->assertSee('Simpan Jam Backup');
    }

    public function test_default_google_drive_folder_id_and_url_extraction()
    {
        $this->assertEquals('1--sToKVrKhsJ2IhBGEhIuRGbLYJPhmeO', GoogleDriveService::getParentFolderId());
        $this->assertEquals(
            'https://drive.google.com/drive/folders/1--sToKVrKhsJ2IhBGEhIuRGbLYJPhmeO',
            GoogleDriveService::getParentFolderUrl()
        );
        $this->assertEquals(
            '1--sToKVrKhsJ2IhBGEhIuRGbLYJPhmeO',
            GoogleDriveService::extractFolderId('https://drive.google.com/drive/folders/1--sToKVrKhsJ2IhBGEhIuRGbLYJPhmeO?usp=sharing')
        );
    }

    public function test_admin_can_update_backup_schedule_simply()
    {
        $admin = User::first();
        $response = $this->actingAs($admin)->post(route('pengaturan.backup-restore.simpan-jadwal'), [
            'auto_enabled' => '1',
            'schedule_time_1' => '10:30',
            'schedule_time_2' => '18:45',
        ]);

        $response->assertRedirect();
        $response->assertSessionHas('success');

        $schedule = GoogleDriveService::getScheduleSettings();
        $this->assertTrue($schedule['auto_enabled']);
        $this->assertEquals('10:30', $schedule['schedule_time_1']);
        $this->assertEquals('18:45', $schedule['schedule_time_2']);
    }

    public function test_scheduled_sqlite_backup_runs_when_time_arrives_and_uploads_to_configured_drive_folder()
    {
        // Buat keypair RSA sementara untuk mensimulasikan Service Account JSON valid
        $tmpCnf = tempnam(sys_get_temp_dir(), 'jpos_ossl_');
        file_put_contents($tmpCnf, "[req]\ndistinguished_name=req_distinguished_name\n[req_distinguished_name]\n");
        $res = openssl_pkey_new([
            'private_key_bits' => 2048,
            'private_key_type' => OPENSSL_KEYTYPE_RSA,
            'config' => $tmpCnf,
        ]);
        $this->assertNotFalse($res);
        openssl_pkey_export($res, $privKey, null, ['config' => $tmpCnf]);
        @unlink($tmpCnf);

        $tempCreds = storage_path('framework/testing/test-sa.json');
        @mkdir(dirname($tempCreds), 0755, true);
        file_put_contents($tempCreds, json_encode([
            'client_email' => 'jpos-test@example.iam.gserviceaccount.com',
            'private_key' => $privKey,
        ]));
        config(['services.google_drive.credentials_path' => $tempCreds]);

        \Illuminate\Support\Facades\Http::fake([
            'https://oauth2.googleapis.com/token' => \Illuminate\Support\Facades\Http::response([
                'access_token' => 'fake-drive-token',
            ], 200),
            'https://www.googleapis.com/drive/v3/files*' => \Illuminate\Support\Facades\Http::sequence()
                ->push(['files' => []], 200) // Search subfolder toko -> belum ada
                ->push(['id' => 'store-folder-123'], 200) // Create subfolder toko di dalam parent folder
                ->push(['files' => []], 200), // Search file backup_siang.sqlite -> belum ada
            'https://www.googleapis.com/upload/drive/v3/files*' => \Illuminate\Support\Facades\Http::response([
                'id' => 'uploaded-sqlite-file-1',
            ], 200),
        ]);

        \App\Models\Setting::set('google_drive_backup', [
            'auto_enabled' => true,
            'schedule_time_1' => '14:00',
            'schedule_time_2' => '21:00',
        ]);

        // Sebelum jam 14:00 -> tidak jalan
        \Carbon\Carbon::setTestNow(\Carbon\Carbon::create(2026, 12, 5, 13, 55, 0, 'Asia/Jakarta'));
        $this->assertNull(GoogleDriveService::runScheduledBackupIfDue());

        // Tepat jam 14:00 -> otomatis backup & upload .sqlite
        \Carbon\Carbon::setTestNow(\Carbon\Carbon::create(2026, 12, 5, 14, 0, 0, 'Asia/Jakarta'));
        $result = GoogleDriveService::runScheduledBackupIfDue();
        $this->assertNotNull($result);
        $this->assertTrue($result['success']);
        $this->assertTrue($result['drive_uploaded']);
        $this->assertEquals('backup_siang.sqlite', $result['file_name']);

        // Panggilan berikutnya di jam yang sama -> tidak dobel upload
        $this->assertNull(GoogleDriveService::runScheduledBackupIfDue());

        \Carbon\Carbon::setTestNow();
        @unlink($tempCreds);
    }

    public function test_jpos_auto_backup_tick_route_requires_auth_and_runs_when_authenticated()
    {
        $this->post(route('jpos.auto-backup'))->assertRedirect(route('login'));

        $marker = storage_path('framework/jpos-autobackup-check');
        if (is_file($marker)) {
            @unlink($marker);
        }

        $user = User::first();
        $response = $this->actingAs($user)->post(route('jpos.auto-backup'));
        $response->assertStatus(200);
        $response->assertJsonStructure(['checked', 'executed']);
    }

    public function test_admin_can_save_webhook_url_without_json()
    {
        $admin = User::first();
        $webhookUrl = 'https://script.google.com/macros/s/AKfycbTestWebhook123/exec';

        $response = $this->actingAs($admin)->post(route('pengaturan.backup-restore.simpan-jadwal'), [
            'auto_enabled' => '1',
            'schedule_time_1' => '12:00',
            'schedule_time_2' => '21:00',
            'webhook_url' => $webhookUrl,
            'parent_folder_id' => 'https://drive.google.com/drive/folders/1--sToKVrKhsJ2IhBGEhIuRGbLYJPhmeO?usp=sharing',
        ]);

        $response->assertRedirect();
        $response->assertSessionHas('success');
        $this->assertEquals($webhookUrl, GoogleDriveService::getWebhookUrl());
        $this->assertTrue(GoogleDriveService::isCloudConfigured());
        $this->assertEquals('1--sToKVrKhsJ2IhBGEhIuRGbLYJPhmeO', GoogleDriveService::getParentFolderId());
    }

    public function test_zero_json_webhook_upload_works_and_validates_response()
    {
        $webhookUrl = 'https://script.google.com/macros/s/AKfycbTestWebhook123/exec';

        \App\Models\Setting::set('google_drive_backup', [
            'auto_enabled' => true,
            'schedule_time_1' => '12:00',
            'schedule_time_2' => '21:00',
            'webhook_url' => $webhookUrl,
            'parent_folder_id' => '1--sToKVrKhsJ2IhBGEhIuRGbLYJPhmeO',
        ]);

        \Illuminate\Support\Facades\Http::fake([
            $webhookUrl => \Illuminate\Support\Facades\Http::sequence()
                ->push(['success' => true, 'file_id' => 'gas-file-99'], 200)
                ->push('<html><body>Sign in to Google</body></html>', 200),
        ]);

        // Kasus 1: Sukses upload via Apps Script tanpa file JSON
        $resSuccess = GoogleDriveService::uploadBackup('manual');
        $this->assertTrue($resSuccess['success']);
        $this->assertTrue($resSuccess['drive_uploaded']);
        $this->assertEquals('backup_manual.sqlite', $resSuccess['file_name']);

        // Kasus 2: Jika Apps Script salah izin akses (mengembalikan HTML login), tampilkan pesan error jelas
        $resHtml = GoogleDriveService::uploadBackup('manual');
        $this->assertFalse($resHtml['success']);
        $this->assertFalse($resHtml['drive_uploaded']);
        $this->assertStringContainsString('Anyone', $resHtml['message']);
    }

    public function test_tentang_view_displays_store_id_and_hardware_id()
    {
        $admin = User::first();
        $response = $this->actingAs($admin)->get(route('pengaturan.tentang'));

        $response->assertStatus(200);
        $response->assertSee('ID Toko');
        $response->assertSee(LicenseManager::getStoreId());
        $response->assertSee('Hardware ID:');
        $response->assertSee(LicenseManager::getHardwareId());
    }

    public function test_public_keygen_html_tidak_hadir_di_webroot()
    {
        $this->assertFileDoesNotExist(public_path('jpos-keygen.html'));
    }

    public function test_enforcement_lisensi_mengamankan_dashboard_meja_dan_api_tablet()
    {
        $table = \App\Models\RestaurantTable::create([
            'name' => 'Meja Lisensi',
            'code' => 'MEJA-LIS-01',
            'status' => 'available',
            'is_active' => true,
        ]);
        $tabletToken = \App\Http\Middleware\VerifyTabletSyncToken::getOrGenerateToken();
        $admin = User::first();

        LicenseManager::$enforceInTests = true;
        try {
            // 1. Instalasi baru tanpa lisensi: /login tetap terbuka (H13), /dashboard ke /aktivasi
            $this->get(route('login'))->assertOk();
            $this->actingAs($admin)->get(route('dashboard'))->assertRedirect(route('aktivasi.index'));

            // 2. Portal QR pelanggan /meja/* mengembalikan 503 (bukan redirect ke /aktivasi)
            $this->get(route('meja.order', $table->code))->assertStatus(503);

            // 3. API tablet ditolak 403 saat belum aktivasi
            $this->getJson('/api/tablet/status', [
                \App\Http\Middleware\VerifyTabletSyncToken::HEADER_NAME => $tabletToken,
            ])->assertStatus(403);

            // 4. Folder dicopy ke PC lain (hardware_id tidak cocok): /login ikut terkunci ke /aktivasi
            \App\Models\Setting::set('jpos_license', [
                'license_key' => LicenseManager::generateKey('JPOS-AAAA-BBBB', 'lifetime'),
                'hardware_id' => 'JPOS-AAAA-BBBB',
                'type' => 'lifetime',
            ]);
            $this->get(route('login'))->assertRedirect(route('aktivasi.index'));
        } finally {
            LicenseManager::$enforceInTests = false;
        }
    }

    public function test_migrasi_grandfather_mengikat_toko_eksisting_bukan_instalasi_baru()
    {
        $migration = require database_path('migrations/2026_12_05_000800_grandfather_existing_store_license.php');

        // Instalasi baru tanpa transaksi: tetap belum berlisensi
        \App\Models\Setting::where('key', 'jpos_license')->delete();
        \App\Models\Setting::flushMemo();
        $migration->up();
        $this->assertNull(\App\Models\Setting::get('jpos_license'));

        // Toko eksisting dengan riwayat transaksi: otomatis terikat lifetime ke HWID lokal
        $user = User::first();
        \App\Models\Sale::create([
            'invoice_no' => 'INV-GF-001',
            'user_id' => $user->id,
            'subtotal' => 10000,
            'discount' => 0,
            'tax_amount' => 0,
            'total' => 10000,
            'paid_amount' => 10000,
            'change_amount' => 0,
            'payment_method' => 'tunai',
            'order_status' => 'completed',
            'status' => 'completed',
        ]);

        $migration->up();
        \App\Models\Setting::flushMemo();
        $license = \App\Models\Setting::get('jpos_license');
        $this->assertIsArray($license);
        $this->assertEquals('lifetime', $license['type']);
        $this->assertTrue((bool) ($license['grandfathered'] ?? false));
        $this->assertEquals(LicenseManager::getHardwareId(), $license['hardware_id']);
        $this->assertTrue(LicenseManager::verifyKey(LicenseManager::getHardwareId(), $license['license_key']));
    }
}
