<?php

namespace Tests\Feature;

use App\Models\Customer;
use App\Models\Sale;
use App\Models\SaleItem;
use App\Models\SalePayment;
use Tests\JposTestCase;

class WaitingListSearchTest extends JposTestCase
{
    private function buatPesananWaiting(array $attr = []): Sale
    {
        static $counter = 0;
        $counter++;

        $sale = Sale::create(array_merge([
            'invoice_no' => 'INV-WAIT-' . str_pad((string) $counter, 4, '0', STR_PAD_LEFT),
            'customer_id' => null,
            'user_id' => $this->kasir->id,
            'subtotal' => 100000,
            'discount' => 0,
            'tax_amount' => 0,
            'total' => 100000,
            'paid_amount' => 30000,
            'change_amount' => 0,
            'payment_method' => 'cash',
            'order_status' => 'waiting',
            'status' => 'completed',
        ], $attr));

        SaleItem::create([
            'sale_id' => $sale->id,
            'product_name' => 'Produk Tes ' . $counter,
            'qty' => 1,
            'price' => 100000,
            'subtotal' => 100000,
        ]);

        SalePayment::create([
            'sale_id' => $sale->id,
            'type' => 'dp',
            'method' => 'cash',
            'amount' => 30000,
        ]);

        return $sale;
    }

    public function test_pencarian_waiting_list_berdasarkan_nama_pelanggan(): void
    {
        $pelanggan1 = Customer::create(['name' => 'Budi Santoso', 'phone' => '08123456789']);
        $pelanggan2 = Customer::create(['name' => 'Siti Aminah', 'phone' => '08987654321']);

        $pesananBudi = $this->buatPesananWaiting([
            'customer_id' => $pelanggan1->id,
            'invoice_no' => 'INV-BUDI-001',
        ]);

        $pesananSiti = $this->buatPesananWaiting([
            'customer_id' => $pelanggan2->id,
            'invoice_no' => 'INV-SITI-002',
        ]);

        // Cari dengan nama "Budi"
        $resBudi = $this->actingAs($this->kasir)
            ->get(route('kasir.waiting-list', ['q' => 'Budi']))
            ->assertOk();

        $resBudi->assertSee('INV-BUDI-001');
        $resBudi->assertSee('Budi Santoso');
        $resBudi->assertDontSee('INV-SITI-002');
        $resBudi->assertDontSee('Siti Aminah');

        // Cari dengan nama "Siti"
        $resSiti = $this->actingAs($this->kasir)
            ->get(route('kasir.waiting-list', ['q' => 'Siti']))
            ->assertOk();

        $resSiti->assertSee('INV-SITI-002');
        $resSiti->assertSee('Siti Aminah');
        $resSiti->assertDontSee('INV-BUDI-001');
        $resSiti->assertDontSee('Budi Santoso');
    }

    public function test_pencarian_waiting_list_berdasarkan_nomor_telepon_pelanggan(): void
    {
        $pelanggan = Customer::create(['name' => 'Rahmat Hidayat', 'phone' => '081299998888']);
        $pesanan = $this->buatPesananWaiting([
            'customer_id' => $pelanggan->id,
            'invoice_no' => 'INV-RAHMAT-001',
        ]);

        $this->buatPesananWaiting(['invoice_no' => 'INV-LAIN-002']);

        $res = $this->actingAs($this->kasir)
            ->get(route('kasir.waiting-list', ['q' => '99998888']))
            ->assertOk();

        $res->assertSee('INV-RAHMAT-001');
        $res->assertSee('Rahmat Hidayat');
        $res->assertDontSee('INV-LAIN-002');
    }

    public function test_pencarian_waiting_list_berdasarkan_nomor_meja_dan_catatan(): void
    {
        $pesananMeja = $this->buatPesananWaiting([
            'invoice_no' => 'INV-MEJA-12',
            'table_no' => 'Meja 12',
            'note' => 'Kue Tart Ulang Tahun',
        ]);

        $pesananLain = $this->buatPesananWaiting([
            'invoice_no' => 'INV-REGULER-99',
            'table_no' => null,
            'note' => null,
        ]);

        // Cari meja
        $resMeja = $this->actingAs($this->kasir)
            ->get(route('kasir.waiting-list', ['q' => 'Meja 12']))
            ->assertOk();

        $resMeja->assertSee('INV-MEJA-12');
        $resMeja->assertDontSee('INV-REGULER-99');

        // Cari catatan / note
        $resNote = $this->actingAs($this->kasir)
            ->get(route('kasir.waiting-list', ['q' => 'Tart Ulang Tahun']))
            ->assertOk();

        $resNote->assertSee('INV-MEJA-12');
        $resNote->assertSee('Kue Tart Ulang Tahun');
        $resNote->assertDontSee('INV-REGULER-99');
    }

    public function test_pencarian_pelanggan_pada_ekspor_laporan_piutang(): void
    {
        $pelanggan = Customer::create(['name' => 'Hendra Wijaya', 'phone' => '087711223344']);
        $this->buatPesananWaiting([
            'customer_id' => $pelanggan->id,
            'invoice_no' => 'INV-EXP-001',
        ]);
        $this->buatPesananWaiting([
            'invoice_no' => 'INV-EXP-002',
        ]);

        $res = $this->actingAs($this->admin)
            ->get(route('laporan.ekspor', ['jenis' => 'piutang', 'format' => 'xlsx', 'q' => 'Hendra']))
            ->assertOk();

        $tmp = tempnam(sys_get_temp_dir(), 'jpos_test') . '.xlsx';
        file_put_contents($tmp, $res->streamedContent());
        $book = \PhpOffice\PhpSpreadsheet\IOFactory::load($tmp);
        $allText = '';
        foreach ($book->getActiveSheet()->getRowIterator() as $row) {
            foreach ($row->getCellIterator() as $cell) {
                $allText .= ' ' . $cell->getValue();
            }
        }
        $book->disconnectWorksheets();
        @unlink($tmp);

        $this->assertStringContainsString('INV-EXP-001', $allText);
        $this->assertStringContainsString('Hendra Wijaya', $allText);
        $this->assertStringNotContainsString('INV-EXP-002', $allText);
    }
}
