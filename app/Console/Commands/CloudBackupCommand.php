<?php

namespace App\Console\Commands;

use App\Support\GoogleDriveService;
use Illuminate\Console\Command;

/**
 * Perintah otomatis untuk mengunggah snapshot database ke Google Drive Pusat JPOS.
 * Mendukung slot 'siang' (12:00), 'malam' (21:00), 'exit' (saat tutup aplikasi), atau 'auto'.
 */
class CloudBackupCommand extends Command
{
    protected $signature = 'jpos:backup-cloud 
                            {--slot=auto : Slot pencadangan (siang, malam, exit, manual, auto)}';

    protected $description = 'Membuat snapshot terkompresi dan mengunggahnya ke Google Drive Pusat JPOS';

    public function handle(): int
    {
        $slot = (string) $this->option('slot');
        $this->info("Menjalankan pencadangan database ke cloud JPOS (Slot: {$slot})...");

        $result = GoogleDriveService::uploadBackup($slot);

        if ($result['success']) {
            $this->info($result['message']);
            $this->line("Berkas : {$result['file_name']}");
            $this->line("Ukuran : {$result['size_kb']} KB");
            return self::SUCCESS;
        }

        $this->error($result['message']);
        return self::FAILURE;
    }
}
