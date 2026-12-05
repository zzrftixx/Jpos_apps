<?php

namespace App\Console\Commands;

use App\Support\LicenseManager;
use Illuminate\Console\Command;

/**
 * Pembuat Kunci Aktivasi Resmi JPOS (Khusus Vendor / JaylaTech).
 */
class KeygenCommand extends Command
{
    protected $signature = 'jpos:keygen 
                            {hwid? : Hardware ID klien, contoh: JPOS-7A2B-9C1D} 
                            {--type=lifetime : Tipe lisensi (lifetime atau trial)}
                            {--store= : Nama Toko Klien}
                            {--id= : ID Toko Klien (contoh: TK-001)}';

    protected $description = 'Membuat Kunci Aktivasi resmi JPOS berbasis Hardware ID';

    public function handle(): int
    {
        $hwid = $this->argument('hwid');

        if (!$hwid) {
            $currentHwid = LicenseManager::getHardwareId();
            $hwid = $this->ask('Masukkan Hardware ID klien (contoh: JPOS-7A2B-9C1D)', $currentHwid);
        }

        $hwid = strtoupper(trim($hwid));
        $type = strtolower((string) $this->option('type'));
        if (!in_array($type, ['lifetime', 'trial'], true)) {
            $type = 'lifetime';
        }

        $key = LicenseManager::generateKey($hwid, $type);
        $store = $this->option('store') ?: 'Toko Mitra JPOS';
        $storeId = $this->option('id') ?: 'TK-' . substr(str_replace(['JPOS-', '-'], '', $hwid), 0, 4);

        $this->newLine();
        $this->info('===========================================================');
        $this->info('           JPOS RESMI - KUNCI AKTIVASI VENDOR              ');
        $this->info('===========================================================');
        $this->line('Hardware ID : <fg=yellow;options=bold>' . $hwid . '</>');
        $this->line('Nama Toko   : <fg=white;options=bold>' . $store . '</>');
        $this->line('ID Toko     : <fg=cyan;options=bold>' . $storeId . '</>');
        $this->line('Tipe        : <fg=green;options=bold>' . strtoupper($type) . '</>');
        $this->newLine();
        $this->line('Kunci Aktivasi:');
        $this->line('<fg=black;bg=green;options=bold>  ' . $key . '  </>');
        $this->newLine();
        $this->info('Kirimkan kunci aktivasi di atas ke WhatsApp klien.');
        $this->info('===========================================================');
        $this->newLine();

        return self::SUCCESS;
    }
}
