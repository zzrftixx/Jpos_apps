{{-- Modal Konfirmasi Keluar & Sinkronisasi Cloud Google Drive --}}
<div x-data="jposExitSyncModalComponent()"
     x-cloak
     @jpos:buka-modal-sync-exit.window="buka()"
     x-show="showModal"
     class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-900/60 backdrop-blur-sm transition-opacity"
     @keydown.escape.window="if(!isSyncing) tutup()">

    <div x-show="showModal"
         x-transition:enter="transition ease-out duration-200"
         x-transition:enter-start="opacity-0 scale-95"
         x-transition:enter-end="opacity-100 scale-100"
         x-transition:leave="transition ease-in duration-150"
         x-transition:leave-start="opacity-100 scale-100"
         x-transition:leave-end="opacity-0 scale-95"
         @click.outside="if(!isSyncing) tutup()"
         class="bg-white rounded-2xl shadow-2xl border border-slate-200 max-w-md w-full overflow-hidden">

        {{-- Header Modal --}}
        <div class="p-5 bg-gradient-to-br from-blue-600 via-indigo-600 to-blue-700 text-white relative">
            <div class="flex items-start gap-3.5">
                <div class="w-12 h-12 rounded-2xl bg-white/15 backdrop-blur border border-white/20 flex items-center justify-center text-2xl shrink-0 shadow-sm">
                    <template x-if="!isSyncing && !syncSuccess">
                        <span>☁️</span>
                    </template>
                    <template x-if="isSyncing">
                        <svg class="w-6 h-6 text-white animate-spin" fill="none" viewBox="0 0 24 24">
                            <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                            <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v8H4z"></path>
                        </svg>
                    </template>
                    <template x-if="syncSuccess">
                        <span class="text-emerald-300">✓</span>
                    </template>
                </div>
                <div class="flex-1 min-w-0 pr-6">
                    <h3 class="font-bold text-base text-white leading-tight">Tutup Kasir &amp; Sinkronisasi Cloud</h3>
                    <p class="text-xs text-blue-100/90 mt-1 leading-relaxed">
                        Amankan database penjualan kasir ke Google Drive Vendor Pusat sebelum keluar.
                    </p>
                </div>
            </div>

            <button type="button"
                    x-show="!isSyncing"
                    @click="tutup()"
                    class="absolute top-4 right-4 text-white/70 hover:text-white p-1 rounded-lg transition"
                    title="Batal / Tutup">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/>
                </svg>
            </button>
        </div>

        {{-- Body Info --}}
        <div class="p-5 space-y-4 text-xs text-slate-600">
            {{-- Info Toko & Drive Target --}}
            <div class="p-3.5 rounded-xl bg-slate-50 border border-slate-200/80 space-y-1.5">
                <div class="flex items-center justify-between">
                    <span class="text-slate-400 font-medium">ID Toko:</span>
                    <span class="font-mono font-bold text-blue-700 bg-blue-50 px-2 py-0.5 rounded border border-blue-200">{{ \App\Support\LicenseManager::getStoreId() }}</span>
                </div>
                <div class="flex items-center justify-between">
                    <span class="text-slate-400 font-medium">Target Folder:</span>
                    <span class="font-semibold text-slate-700 truncate max-w-[200px]">[{{ \App\Support\LicenseManager::getStoreId() }}] - {{ \App\Models\Setting::get('store_profile')['name'] ?? 'Toko JPOS' }}</span>
                </div>
                <div class="flex items-center justify-between">
                    <span class="text-slate-400 font-medium">Berkas Target:</span>
                    <span class="font-mono text-slate-600">backup_terakhir.sqlite</span>
                </div>
            </div>

            {{-- Status State Feedback --}}
            <template x-if="isSyncing">
                <div class="p-3 rounded-xl bg-blue-50 border border-blue-200 text-blue-800 flex items-center gap-2.5">
                    <svg class="w-4 h-4 text-blue-600 animate-spin shrink-0" fill="none" viewBox="0 0 24 24">
                        <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                        <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v8H4z"></path>
                    </svg>
                    <span x-text="syncMessage">Sedang menyiapkan &amp; mengunggah database SQLite ke Google Drive...</span>
                </div>
            </template>

            <template x-if="syncSuccess">
                <div class="p-3 rounded-xl bg-emerald-50 border border-emerald-200 text-emerald-800 flex items-center gap-2.5">
                    <span class="text-emerald-600 text-base">✓</span>
                    <span x-text="syncMessage">Database berhasil disinkronkan! Menutup kasir...</span>
                </div>
            </template>

            <template x-if="syncError">
                <div class="p-3 rounded-xl bg-rose-50 border border-rose-200 text-rose-800 space-y-1">
                    <div class="flex items-center gap-2 font-semibold">
                        <span>⚠</span>
                        <span>Sinkronisasi Gagal</span>
                    </div>
                    <p class="text-[11px] text-rose-700" x-text="syncError"></p>
                </div>
            </template>

            <template x-if="!isSyncing && !syncSuccess && !syncError">
                <p class="text-slate-500 leading-relaxed">
                    Pilih <strong>Sinkronkan &amp; Keluar</strong> agar data transaksi kasir hari ini langsung ter-backup ke Google Drive Vendor Pusat JPOS sebelum Anda menutup kasir.
                </p>
            </template>
        </div>

        {{-- Footer Actions --}}
        <div class="p-4 bg-slate-50 border-t border-slate-200/80 flex items-center justify-between gap-2">
            <template x-if="!isSyncing && !syncSuccess">
                <div class="flex items-center justify-between w-full gap-2">
                    <button type="button"
                            @click="tutup()"
                            class="px-3 py-2 rounded-xl border border-slate-200 bg-white hover:bg-slate-100 text-slate-700 font-semibold text-xs transition">
                        Batal
                    </button>
                    <div class="flex items-center gap-2">
                        <button type="button"
                                @click="keluarLangsung()"
                                class="px-3 py-2 rounded-xl border border-slate-200 bg-white hover:bg-rose-50 hover:text-rose-700 hover:border-rose-200 text-slate-600 font-semibold text-xs transition">
                            Keluar Langsung
                        </button>
                        <button type="button"
                                @click="sinkronDanKeluar()"
                                class="px-4 py-2 rounded-xl bg-blue-600 hover:bg-blue-700 text-white font-bold text-xs shadow-sm transition flex items-center gap-1.5">
                            <span>☁️</span>
                            <span>Sinkronkan &amp; Keluar</span>
                        </button>
                    </div>
                </div>
            </template>

            <template x-if="isSyncing">
                <div class="w-full text-center py-1 text-slate-500 font-medium text-xs">
                    Mohon tunggu sebentar, jangan tutup browser...
                </div>
            </template>

            <template x-if="syncSuccess">
                <div class="w-full text-center py-1 text-emerald-600 font-bold text-xs flex items-center justify-center gap-2">
                    <span>Mengalihkan ke Dashboard...</span>
                </div>
            </template>
        </div>
    </div>
</div>

<script>
function jposExitSyncModalComponent() {
    return {
        showModal: false,
        isSyncing: false,
        syncSuccess: false,
        syncError: '',
        syncMessage: '',
        buka() {
            this.showModal = true;
            this.isSyncing = false;
            this.syncSuccess = false;
            this.syncError = '';
            this.syncMessage = '';
        },
        tutup() {
            if (!this.isSyncing) {
                this.showModal = false;
            }
        },
        keluarLangsung() {
            this.showModal = false;
            window.location.href = "{{ route('dashboard') }}";
        },
        async sinkronDanKeluar() {
            this.isSyncing = true;
            this.syncError = '';
            this.syncMessage = 'Sedang membuat backup & mengunggah ke Google Drive...';

            try {
                const csrfMeta = document.querySelector('meta[name="csrf-token"]');
                const token = csrfMeta ? csrfMeta.getAttribute('content') : '';

                const response = await fetch("{{ route('kasir.sync-cloud') }}", {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': token,
                        'Accept': 'application/json',
                    },
                    body: JSON.stringify({ slot: 'exit' })
                });

                const data = await response.json();

                if (response.ok && data.success) {
                    this.isSyncing = false;
                    this.syncSuccess = true;
                    this.syncMessage = '✓ ' + (data.message || 'Database berhasil disinkronkan ke Google Drive!');
                    setTimeout(() => {
                        window.location.href = "{{ route('dashboard') }}";
                    }, 1200);
                } else {
                    this.isSyncing = false;
                    this.syncError = data.message || 'Gagal menyinkronkan database ke Google Drive.';
                }
            } catch (err) {
                this.isSyncing = false;
                this.syncError = 'Gagal menghubungi server: ' + (err.message || 'Periksa koneksi internet');
            }
        }
    };
}

// Global helper agar tombol manapun bisa memanggil dengan mudah
window.bukaModalSyncExit = function() {
    window.dispatchEvent(new CustomEvent('jpos:buka-modal-sync-exit'));
};
</script>
