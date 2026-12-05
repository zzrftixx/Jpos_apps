@extends('layouts.app')
@section('title', 'Backup & Restore')

@section('content')
<div class="space-y-6">
    {{-- Card Google Drive Cloud Backup (Pusat JPOS) --}}
    <div class="card p-6 border-blue-200 bg-gradient-to-br from-white via-blue-50/20 to-slate-50 relative overflow-hidden shadow-sm">
        <div class="flex flex-col md:flex-row md:items-center justify-between gap-4 pb-4 border-b border-slate-200/80">
            <div class="flex items-center gap-3">
                <div class="w-12 h-12 rounded-2xl bg-blue-600 text-white flex items-center justify-center text-2xl shadow-sm shrink-0">
                    ☁️
                </div>
                <div>
                    <div class="flex items-center gap-2 flex-wrap">
                        <h3 class="font-bold text-base text-slate-800">Auto Backup Google Drive (Pusat JPOS)</h3>
                        @if($isCloudConfigured)
                            <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-xs font-semibold bg-emerald-100 text-emerald-800 border border-emerald-200">
                                <span class="w-2 h-2 rounded-full bg-emerald-500 animate-pulse"></span>
                                Siap Upload Otomatis
                            </span>
                        @else
                            <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-xs font-semibold bg-amber-100 text-amber-800 border border-amber-200">
                                ⚠ Link Upload Belum Diisi
                            </span>
                        @endif
                    </div>
                    <p class="text-xs text-slate-500 mt-0.5">
                        Database <code class="px-1 py-0.5 bg-slate-100 rounded text-slate-700">.sqlite</code> otomatis dicadangkan &amp; diunggah langsung ke Google Drive sesuai jam tanpa perlu file JSON.
                    </p>
                </div>
            </div>

            <div class="flex items-center gap-2 shrink-0">
                <a href="{{ $parentFolderUrl }}" target="_blank" rel="noopener"
                   class="btn btn-outline text-xs flex items-center gap-1.5">
                    <span>📂</span>
                    <span>Buka Folder Drive</span>
                </a>
                <form method="POST" action="{{ route('pengaturan.backup-restore.upload-cloud') }}">
                    @csrf
                    <input type="hidden" name="slot" value="manual">
                    <button type="submit" class="btn btn-primary flex items-center gap-2 text-xs shadow-sm">
                        <span>☁️</span>
                        <span>Uji Upload ke Drive Sekarang</span>
                    </button>
                </form>
            </div>
        </div>

        {{-- Pengaturan Simpel: Link Upload Google Drive + Jam Backup Otomatis (Tanpa JSON) --}}
        <form method="POST" action="{{ route('pengaturan.backup-restore.simpan-jadwal') }}"
              class="my-5 p-4 rounded-xl bg-white border border-blue-200/80 shadow-sm space-y-4">
            @csrf

            <div class="grid grid-cols-1 lg:grid-cols-2 gap-4">
                <div>
                    <label for="webhook_url" class="block text-xs font-bold text-slate-700 mb-1">
                        Link Upload Google Drive <span class="font-normal text-emerald-700">(Tanpa JSON, langsung jalan)</span>
                    </label>
                    <input id="webhook_url" type="url" name="webhook_url"
                           value="{{ $webhookUrl }}"
                           placeholder="https://script.google.com/macros/s/....../exec"
                           class="form-input text-xs font-mono py-2 px-3">
                    <p class="text-[11px] text-slate-400 mt-1">
                        Tempel 1 link Web App dari Google Apps Script Anda (panduan 1 menit ada di bawah).
                    </p>
                </div>

                <div>
                    <label for="parent_folder_id" class="block text-xs font-bold text-slate-700 mb-1">
                        Link / ID Folder Google Drive Tujuan
                    </label>
                    <input id="parent_folder_id" type="text" name="parent_folder_id"
                           value="{{ $parentFolderId }}"
                           placeholder="1--sToKVrKhsJ2IhBGEhIuRGbLYJPhmeO"
                           class="form-input text-xs font-mono py-2 px-3">
                    <p class="text-[11px] text-slate-400 mt-1">
                        Bawaan sudah terisi ke folder Drive Anda (<code>{{ \App\Support\GoogleDriveService::DEFAULT_PARENT_FOLDER_ID }}</code>).
                    </p>
                </div>
            </div>

            <div class="pt-3 border-t border-slate-100 flex flex-col lg:flex-row lg:items-end justify-between gap-4">
                <div class="flex flex-col sm:flex-row sm:items-center gap-4 flex-wrap">
                    <label class="inline-flex items-center gap-2.5 cursor-pointer select-none py-1.5">
                        <input type="checkbox" name="auto_enabled" value="1"
                               class="w-4 h-4 text-blue-600 rounded border-slate-300 focus:ring-blue-500"
                               {{ ($schedule['auto_enabled'] ?? true) ? 'checked' : '' }}>
                        <span>
                            <span class="block text-sm font-bold text-slate-800">Backup Otomatis Sesuai Jam</span>
                            <span class="block text-[11px] text-slate-500">Upload file <span class="font-mono">.sqlite</span> otomatis saat jam tercapai</span>
                        </span>
                    </label>

                    <div class="flex items-center gap-3 flex-wrap">
                        <div>
                            <label for="schedule_time_1" class="block text-[11px] font-bold text-slate-600 mb-1">Jam Backup 1</label>
                            <input id="schedule_time_1" type="time" name="schedule_time_1"
                                   value="{{ $schedule['schedule_time_1'] ?? '12:00' }}"
                                   required
                                   class="form-input text-sm font-mono py-1.5 px-3 w-32">
                        </div>

                        <div>
                            <label for="schedule_time_2" class="block text-[11px] font-bold text-slate-600 mb-1">Jam Backup 2 <span class="font-normal text-slate-400">(Opsional)</span></label>
                            <input id="schedule_time_2" type="time" name="schedule_time_2"
                                   value="{{ $schedule['schedule_time_2'] ?? '21:00' }}"
                                   class="form-input text-sm font-mono py-1.5 px-3 w-32">
                        </div>
                    </div>
                </div>

                <div class="flex items-center gap-2 shrink-0">
                    <button type="submit" class="btn btn-primary text-xs px-4 py-2">
                        💾 Simpan Jam Backup &amp; Link
                    </button>
                </div>
            </div>
        </form>

        {{-- Grid Info Status Cloud --}}
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4 mb-5">
            <div class="p-3.5 rounded-xl bg-white border border-slate-200 shadow-sm">
                <div class="text-[10px] font-bold text-slate-400 uppercase tracking-wider">ID Toko</div>
                <div class="font-mono font-bold text-base text-blue-700 mt-1">{{ $storeId }}</div>
                <div class="text-[11px] text-slate-400 truncate mt-0.5">{{ $storeName }}</div>
            </div>

            <div class="p-3.5 rounded-xl bg-white border border-slate-200 shadow-sm">
                <div class="text-[10px] font-bold text-slate-400 uppercase tracking-wider">Subfolder Tujuan Drive</div>
                <div class="font-semibold text-xs text-slate-800 truncate mt-1">[{{ $storeId }}] - {{ $storeName }}</div>
                <div class="text-[11px] text-slate-400 truncate mt-0.5 font-mono">Folder ID: {{ $parentFolderId }}</div>
            </div>

            <div class="p-3.5 rounded-xl bg-white border border-slate-200 shadow-sm">
                <div class="text-[10px] font-bold text-slate-400 uppercase tracking-wider">Jadwal Aktif</div>
                @if($schedule['auto_enabled'] ?? true)
                    <div class="text-xs font-semibold text-slate-700 mt-1 flex items-center gap-1.5">
                        <span>🕒 {{ $schedule['schedule_time_1'] ?: '12:00' }}</span>
                        @if(!empty($schedule['schedule_time_2']))
                            <span class="text-slate-300">&bull;</span>
                            <span>🌙 {{ $schedule['schedule_time_2'] }}</span>
                        @endif
                    </div>
                    <div class="text-[11px] text-emerald-600 mt-0.5">Otomatis setiap hari (.sqlite)</div>
                @else
                    <div class="text-xs font-semibold text-slate-400 mt-1">Nonaktif</div>
                    <div class="text-[11px] text-slate-400 mt-0.5">Hanya upload manual / tutup kasir</div>
                @endif
            </div>

            <div class="p-3.5 rounded-xl bg-white border border-slate-200 shadow-sm">
                <div class="text-[10px] font-bold text-slate-400 uppercase tracking-wider">Status Upload Terakhir</div>
                <div class="text-xs font-bold {{ ($cloudSettings['last_status'] ?? '') === 'sukses' ? 'text-emerald-600' : (($cloudSettings['last_status'] ?? '') === 'gagal' ? 'text-red-600' : 'text-slate-700') }} mt-1 truncate">
                    @if(!empty($cloudSettings['last_upload_at']))
                        {{ \Carbon\Carbon::parse($cloudSettings['last_upload_at'])->diffForHumans() }}
                        ({{ \Carbon\Carbon::parse($cloudSettings['last_upload_at'])->format('H:i') }})
                    @else
                        Belum ada riwayat
                    @endif
                </div>
                <div class="text-[10px] text-slate-400 truncate mt-0.5">
                    {{ $cloudSettings['last_file'] ?? ($cloudSettings['last_sync_file'] ?? 'backup_siang.sqlite') }}
                    @if(!empty($cloudSettings['last_sync_size_kb']))
                        &middot; {{ $cloudSettings['last_sync_size_kb'] }} KB
                    @endif
                </div>
            </div>
        </div>

        {{-- Panduan 1 Menit Tanpa JSON + Salin Kode Google Apps Script --}}
        <div x-data="{ openGuide: {{ $isCloudConfigured ? 'false' : 'true' }}, openJson: false, copied: false }" class="border-t border-slate-200/80 pt-3 space-y-2">
            <div class="flex flex-wrap items-center justify-between gap-2">
                <button type="button" @click="openGuide = !openGuide" class="text-xs font-semibold text-blue-600 hover:text-blue-800 flex items-center gap-1.5 cursor-pointer">
                    <span x-text="openGuide ? '▼' : '▶'"></span>
                    <span>📖 Cara Buat Link Upload Google Drive (1 Menit, Tanpa File JSON &amp; Gratis di Gmail Biasa)</span>
                </button>
                <button type="button" @click="openJson = !openJson" class="text-[11px] text-slate-400 hover:text-slate-600 cursor-pointer">
                    <span x-text="openJson ? 'Tutup Opsi JSON' : 'Opsi Lain: Pakai Service Account JSON'"></span>
                </button>
            </div>

            <div x-show="openGuide" x-cloak class="mt-2 p-4 rounded-xl bg-white border border-slate-200 shadow-sm space-y-3 text-xs text-slate-600">
                <ol class="list-decimal list-inside space-y-1.5 leading-relaxed">
                    <li>Klik tombol <strong>Salin Kode Script</strong> di bawah, lalu buka <a href="https://script.google.com/" target="_blank" rel="noopener" class="text-blue-600 font-semibold underline">script.google.com</a> (login pakai akun Google pemilik folder Drive Anda).</li>
                    <li>Klik <strong>New Project (Proyek Baru)</strong> ➔ hapus isi bawaan ➔ <strong>Tempel (Paste)</strong> kode di bawah ini.</li>
                    <li>Klik tombol biru <strong>Deploy ➔ New deployment</strong>:
                        <span class="inline-block ml-1 text-slate-700">Pilih tipe <strong>Web app</strong> &bull; <em>Execute as</em>: <strong>Me</strong> &bull; <em>Who has access</em>: <strong>Anyone (Siapa saja)</strong> ➔ klik <strong>Deploy</strong> &amp; izinkan akses Google Drive 1x.</span>
                    </li>
                    <li>Salin <strong>Web app URL</strong> yang muncul (berakhiran <code>/exec</code>), tempel ke kotak <strong>Link Upload Google Drive</strong> di atas, lalu klik <strong>Simpan</strong>!</li>
                </ol>

                <div class="relative rounded-lg overflow-hidden border border-slate-300">
                    <div class="flex items-center justify-between bg-slate-800 text-slate-200 px-3 py-1.5 text-[11px]">
                        <span class="font-mono">Code.gs (Google Apps Script)</span>
                        <button type="button"
                                @click="navigator.clipboard.writeText(document.getElementById('jpos-gas-code').value); copied = true; setTimeout(() => copied = false, 2000)"
                                class="px-2.5 py-0.5 rounded bg-blue-600 hover:bg-blue-500 text-white font-semibold cursor-pointer">
                            <span x-text="copied ? '✓ Tersalin!' : '📋 Salin Kode Script'"></span>
                        </button>
                    </div>
                    <textarea id="jpos-gas-code" readonly rows="10"
                              style="color: #6ee7b7; outline: none; resize: vertical;"
                              class="w-full font-mono text-[11px] leading-relaxed bg-slate-900 p-3 border-0 select-all">function doGet() {
  return ContentService
    .createTextOutput(JSON.stringify({ success: true, message: 'JPOS Google Drive Uploader Aktif!' }))
    .setMimeType(ContentService.MimeType.JSON);
}

function doPost(e) {
  try {
    var data = JSON.parse(e.postData.contents);
    if (!data || data.secret !== '{{ \App\Support\GoogleDriveService::WEBHOOK_SECRET }}') {
      return ContentService
        .createTextOutput(JSON.stringify({ success: false, error: 'Unauthorized' }))
        .setMimeType(ContentService.MimeType.JSON);
    }
    var parentId = data.folder_id || '{{ $parentFolderId }}';
    var storeFolderName = data.store_folder || 'Toko JPOS';
    var fileName = data.file_name || 'backup.sqlite';
    var bytes = Utilities.base64Decode(data.file_base64);
    var blob = Utilities.newBlob(bytes, 'application/x-sqlite3', fileName);

    var parentFolder = DriveApp.getFolderById(parentId);
    var folders = parentFolder.getFoldersByName(storeFolderName);
    var storeFolder = folders.hasNext() ? folders.next() : parentFolder.createFolder(storeFolderName);

    var existingFiles = storeFolder.getFilesByName(fileName);
    while (existingFiles.hasNext()) {
      existingFiles.next().setTrashed(true);
    }

    var uploaded = storeFolder.createFile(blob);

    return ContentService
      .createTextOutput(JSON.stringify({ success: true, file_id: uploaded.getId(), file_name: fileName }))
      .setMimeType(ContentService.MimeType.JSON);
  } catch (err) {
    return ContentService
      .createTextOutput(JSON.stringify({ success: false, error: err.toString() }))
      .setMimeType(ContentService.MimeType.JSON);
  }
}</textarea>
                </div>
            </div>

            {{-- Opsi Cadangan JSON Service Account (tersembunyi rapi) --}}
            <div x-show="openJson" x-cloak class="mt-2 p-4 rounded-xl bg-white border border-slate-200 shadow-sm space-y-3">
                <form method="POST" action="{{ route('pengaturan.backup-restore.simpan-credentials') }}" enctype="multipart/form-data" class="space-y-3">
                    @csrf
                    <input type="hidden" name="parent_folder_id" value="{{ $parentFolderId }}">
                    <div>
                        <label class="form-label text-xs font-semibold">Upload Berkas Service Account JSON (Opsional — hanya untuk Google Workspace)</label>
                        <input type="file" name="credentials_file" accept=".json" class="form-input text-xs">
                        <p class="text-[11px] text-slate-400 mt-1">
                            @if($hasCredentials)
                                <strong class="text-emerald-600">✓ Berkas jpos-service-account.json terpasang.</strong>
                                @if(!empty($serviceAccountEmail))
                                    Email bot: <code class="px-1 py-0.5 bg-slate-100 rounded text-slate-700 select-all">{{ $serviceAccountEmail }}</code>.
                                @endif
                            @else
                                Anda tidak perlu mengisi ini jika sudah menggunakan Link Upload Google Drive di atas.
                            @endif
                        </p>
                    </div>
                    <button type="submit" class="btn btn-sm btn-outline text-xs">Simpan File JSON</button>
                </form>
            </div>
        </div>
    </div>

    {{-- Grid Backup & Restore Lokal --}}
    <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
    <div class="card p-6">
        <h3 class="font-semibold mb-3">Buat Backup Database</h3>
        <p class="text-sm text-slate-500 mb-4">
            Salinan database disimpan di komputer ini dan bisa diunduh kapan saja.
            Aplikasi juga membuat salinan otomatis sekali sehari, dan setiap kali akan
            melakukan sesuatu yang berisiko terhadap data.
        </p>
        <form method="POST" action="{{ route('pengaturan.backup-restore.backup') }}">
            @csrf
            <button class="btn btn-primary">📦 Buat Backup Sekarang</button>
        </form>

        <div class="flex items-baseline justify-between mt-6 mb-2">
            <h4 class="font-medium text-sm">Riwayat Backup <span class="text-slate-400 font-normal">(terbaru di atas)</span></h4>
            @if(count($backups))
                <span class="text-xs text-slate-400">{{ count($backups) }} berkas &middot; {{ number_format($totalKb, 1, ',', '.') }} KB</span>
            @endif
        </div>

        <div class="space-y-2 max-h-96 overflow-y-auto">
            @forelse($backups as $b)
            <div class="flex items-center justify-between gap-3 text-sm border rounded-lg px-3 py-2 {{ $loop->first ? 'border-blue-200 bg-blue-50/50' : '' }}">
                <div class="min-w-0">
                    <div class="flex items-center gap-2 flex-wrap">
                        <span class="font-medium truncate">{{ $b['nama'] }}</span>
                        @if($loop->first)
                            <span class="text-[10px] uppercase tracking-wide bg-blue-100 text-blue-700 rounded px-1.5 py-0.5">Terbaru</span>
                        @endif
                        @if($b['pengaman'])
                            <span class="text-[10px] uppercase tracking-wide bg-amber-100 text-amber-700 rounded px-1.5 py-0.5">Pengaman</span>
                        @endif
                    </div>
                    <div class="text-xs text-slate-400">
                        {{ $b['jenis'] }} &middot; {{ number_format($b['ukuran_kb'], 1, ',', '.') }} KB
                        &middot; {{ date('d/m/Y H:i', $b['waktu']) }}
                    </div>
                </div>
                <div class="flex items-center gap-3 shrink-0">
                    <a href="{{ route('pengaturan.backup-restore.download', $b['nama']) }}" class="text-blue-600 hover:underline text-xs">Unduh</a>
                    @if(count($backups) > 1)
                    <form method="POST" action="{{ route('pengaturan.backup-restore.hapus') }}"
                          onsubmit="return confirm('Hapus backup {{ $b['nama'] }}?\n\nBerkas ini akan hilang permanen dari komputer. Kalau belum pernah diunduh, tidak ada salinan lain.')">
                        @csrf
                        @method('DELETE')
                        <input type="hidden" name="nama" value="{{ $b['nama'] }}">
                        <button class="text-red-600 hover:underline text-xs">Hapus</button>
                    </form>
                    @endif
                </div>
            </div>
            @empty
            <p class="text-sm text-slate-400">Belum ada backup.</p>
            @endforelse
        </div>

        @if(count($backups))
        <p class="text-xs text-slate-400 mt-3">
            Aplikasi menyimpan sampai {{ $batasSimpan }} backup terbaru; yang lebih lama dibuang sendiri.
            Salinan bertanda <span class="font-medium">Pengaman</span> disimpan lebih lama karena dibuat
            tepat sebelum tindakan berisiko. Unduh dan simpan di flashdisk untuk berjaga-jaga kalau
            komputer ini rusak.
        </p>
        @endif
    </div>

    <div class="card p-6">
        <h3 class="font-semibold mb-3">Restore Database</h3>
        <p class="text-sm text-red-500 mb-4">⚠ Restore akan mengganti seluruh data saat ini dengan isi file backup yang diunggah. Backup otomatis akan dibuat sebelum proses restore dijalankan.</p>
        <form method="POST" action="{{ route('pengaturan.backup-restore.restore') }}" enctype="multipart/form-data" class="space-y-3" onsubmit="return confirm('Yakin ingin restore database? Data saat ini akan diganti.')">
            @csrf
            <input type="file" name="backup_file" accept=".sqlite" required class="form-input">
            <button class="btn btn-danger">Restore Database</button>
        </form>

        <h4 class="font-medium mt-6 mb-2 text-sm">Kalau tidak bisa masuk aplikasi</h4>
        <p class="text-sm text-slate-500">
            Aplikasi ini sengaja tidak punya tombol "lupa password" di halaman login — tombol seperti itu
            bisa dipakai siapa saja yang membuka aplikasi. Sebagai gantinya, di folder aplikasi ada berkas
            <span class="font-mono text-xs bg-slate-100 rounded px-1">PULIHKAN-LOGIN.bat</span>.
            Menjalankannya mengembalikan password admin ke bawaan, dan hanya bisa dilakukan orang yang
            memegang komputer toko ini. Setiap pemulihan tercatat dan diberitahukan di Dashboard.
        </p>
    </div>
</div>
</div>
@endsection
