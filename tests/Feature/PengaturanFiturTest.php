<?php

namespace Tests\Feature;

use App\Models\RestaurantTable;
use App\Models\Setting;
use Tests\JposTestCase;

class PengaturanFiturTest extends JposTestCase
{
    public function test_halaman_pengaturan_fitur_dapat_dibuka_oleh_admin(): void
    {
        $response = $this->actingAs($this->admin)->get(route('pengaturan.fitur'));

        $response->assertOk();
        $response->assertSee('Pengaturan Fitur Aplikasi');
        $response->assertSee('Sistem Meja & Barcode Meja');
        $response->assertSee('Shift Kasir & Kontrol Modal Laci');
        $response->assertSee('Buku Kas Masuk / Keluar');
    }

    public function test_admin_dapat_memperbarui_status_fitur(): void
    {
        $payload = [
            'fnb_meja' => '1',
            'shift_kasir' => '1',
            'waiting_list' => '1',
            'retur' => '1',
            // Matikan pembelian, planogram, dan cetak_barcode
            'promo' => '1',
            'poin_loyalitas' => '1',
            'kas' => '1',
            'pelanggan' => '1',
            'pajak' => '1',
        ];

        $response = $this->actingAs($this->admin)->post(route('pengaturan.fitur.update'), $payload);

        $response->assertRedirect();
        $response->assertSessionHas('success');

        $this->assertTrue(Setting::isFeatureEnabled('fnb_meja'));
        $this->assertFalse(Setting::isFeatureEnabled('pembelian'));
        $this->assertFalse(Setting::isFeatureEnabled('planogram'));
        $this->assertFalse(Setting::isFeatureEnabled('cetak_barcode'));
    }

    public function test_rute_fitur_yang_dinonaktifkan_dialihkan_ke_dashboard(): void
    {
        // Matikan fitur pembelian dan fnb_meja
        Setting::set('fitur_aktif', [
            'pembelian' => false,
            'fnb_meja' => false,
            'shift_kasir' => false,
        ]);

        // Coba akses pembelian index
        $resPembelian = $this->actingAs($this->admin)->get(route('pembelian.index'));
        $resPembelian->assertRedirect(route('dashboard'));
        $resPembelian->assertSessionHas('error');

        // Coba akses kelola meja
        $resMeja = $this->actingAs($this->admin)->get(route('meja.index'));
        $resMeja->assertRedirect(route('dashboard'));
        $resMeja->assertSessionHas('error');

        // Coba akses shift kasir
        $resShift = $this->actingAs($this->admin)->get(route('shift.index'));
        $resShift->assertRedirect(route('dashboard'));
        $resShift->assertSessionHas('error');
    }

    public function test_self_order_meja_mengembalikan_404_ketika_fnb_meja_nonaktif(): void
    {
        $table = RestaurantTable::create([
            'name' => 'Meja 01',
            'code' => 'MEJA-01',
            'status' => 'available',
            'is_active' => true,
        ]);

        // Saat aktif, halaman self-order bisa dibuka
        $resAktif = $this->get(route('meja.order', $table->code));
        $resAktif->assertOk();

        // Matikan fnb_meja
        Setting::set('fitur_aktif', ['fnb_meja' => false]);

        $resNonaktif = $this->get(route('meja.order', $table->code));
        $resNonaktif->assertNotFound();
    }

    public function test_pajak_dan_poin_loyalitas_otomatis_nonaktif_jika_fitur_dimatikan(): void
    {
        // Set setting pajak dan poin menyala terlebih dahulu
        Setting::set('tax', ['enabled' => true, 'rate' => 11]);
        Setting::set('poin_loyalitas', ['enabled' => true, 'belanja_per_poin' => 10000]);

        $this->assertTrue(Setting::get('tax')['enabled']);
        $this->assertTrue(Setting::poinLoyalitas()['enabled']);

        // Matikan fiturnya di fitur_aktif
        Setting::set('fitur_aktif', [
            'pajak' => false,
            'poin_loyalitas' => false,
        ]);

        $this->assertFalse(Setting::get('tax')['enabled']);
        $this->assertFalse(Setting::poinLoyalitas()['enabled']);
    }

    public function test_sidebar_menyembunyikan_menu_fitur_yang_dinonaktifkan(): void
    {
        // Kondisi 1: Semua aktif
        Setting::set('fitur_aktif', [
            'fnb_meja' => true,
            'pembelian' => true,
            'planogram' => true,
            'cetak_barcode' => true,
        ]);

        $res1 = $this->actingAs($this->admin)->get(route('dashboard'));
        $res1->assertSee(route('pembelian.index'));
        $res1->assertSee(route('meja.index'));

        // Kondisi 2: Matikan
        Setting::set('fitur_aktif', [
            'fnb_meja' => false,
            'pembelian' => false,
            'planogram' => false,
            'cetak_barcode' => false,
        ]);

        $res2 = $this->actingAs($this->admin)->get(route('dashboard'));
        $res2->assertDontSee(route('pembelian.index'));
        $res2->assertDontSee(route('meja.index'));
    }
}
