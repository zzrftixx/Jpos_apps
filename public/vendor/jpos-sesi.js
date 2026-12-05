/*!
 * jpos-sesi.js - memberi tahu JPOS.exe bahwa jendela aplikasi masih terbuka.
 *
 * Jendela kasir dibuka sebagai proses browser TERPISAH dari JPOS.exe, jadi launcher tidak
 * punya cara langsung untuk tahu jendelanya sudah ditutup. Dulu akibatnya server PHP terus
 * hidup di system tray, dan membuka pintasan lagi cuma memunculkan peringatan
 * "JPOS sudah berjalan".
 *
 * Dua sinyal dikirim dari sini:
 *
 *   1. DETAK berkala selama halaman hidup. Ini bukti "masih ada yang membuka aplikasi".
 *   2. SINYAL TUTUP saat halaman ditinggalkan.
 *
 * Sinyal tutup sengaja tidak langsung mematikan server, karena berpindah halaman
 * (mis. Dashboard -> Kasir) memicu peristiwa yang sama persis dengan menutup jendela dan
 * browser tidak menyediakan cara untuk membedakannya. Launcher menunggu sebentar setelah
 * sinyal tutup; kalau detak dari halaman berikutnya keburu datang, berarti tadi cuma
 * pindah halaman.
 *
 * Skrip ini murni penanda waktu - tidak menyentuh transaksi, keranjang, atau database.
 * Kalau permintaannya gagal sekalipun, aplikasi tetap berjalan normal.
 */
(function () {
    'use strict';

    // Cukup rapat untuk mendeteksi tutup dengan cepat, cukup jarang untuk tidak
    // membebani server PHP yang cuma melayani satu permintaan pada satu waktu.
    var host = (window.location && window.location.hostname) ? window.location.hostname.toLowerCase() : '';
    var isLocalClient = host === 'localhost' || host === '127.0.0.1' || host === '[::1]' || host === '::1';
    var JEDA_DETAK = 10000;
    var jedaAktif = isLocalClient ? JEDA_DETAK : 30000;

    function metaContent(name) {
        var el = document.querySelector('meta[name="' + name + '"]');
        return el ? el.getAttribute('content') : '';
    }

    var urlDetak = metaContent('jpos-detak-url') || '/jpos-detak';
    var urlTutup = metaContent('jpos-tutup-url') || '/jpos-tutup';

    var pengatur = null;
    var sudahPamit = false;

    function kirim(url) {
        try {
            fetch(url, {
                method: 'GET',
                cache: 'no-store',
                credentials: 'same-origin',
                // Supaya permintaan tetap diselesaikan browser meski halaman sedang ditutup.
                keepalive: true,
            }).catch(function () {
                // Server sudah mati atau sedang sibuk; tidak ada yang perlu dilakukan.
            });
        } catch (e) {
            // Browser lama tanpa fetch: launcher masih punya ambang batas cadangan.
        }
    }

    function detak() {
        sudahPamit = false;
        if (!isLocalClient && document.hidden) {
            return;
        }
        kirim(urlDetak);
    }

    function pamit() {
        if (sudahPamit) {
            return;
        }
        sudahPamit = true;
        kirim(urlTutup);
    }

    // Tunda detak pertama agar tidak bersaing dengan aset awal halaman di jaringan LAN.
    setTimeout(detak, isLocalClient ? 400 : 2500);
    pengatur = setInterval(detak, jedaAktif);

    // Browser memperlambat timer di tab yang tidak terlihat sampai sekitar satu kali per
    // menit. Detak tambahan saat jendela kembali aktif membuat jeda panjang itu langsung
    // terputus, bukan menunggu giliran timer berikutnya.
    document.addEventListener('visibilitychange', function () {
        if (document.visibilityState === 'visible') {
            detak();
        }
    });

    // Pemeriksaan jadwal Auto Backup SQLite ke Google Drive (berjalan di background tiap 1 menit)
    var urlAutoBackup = '/jpos-auto-backup';
    function cekAutoBackup() {
        try {
            if (!isLocalClient && document.hidden) {
                return;
            }
            fetch(urlAutoBackup, {
                method: 'POST',
                cache: 'no-store',
                credentials: 'same-origin',
            }).catch(function () {});
        } catch (e) {}
    }
    setTimeout(cekAutoBackup, isLocalClient ? 3000 : 8000);
    setInterval(cekAutoBackup, 60000);

    var urlSyncExit = '/jpos-sync-on-exit';
    function syncOnExit() {
        var isKasir = (window.location && window.location.pathname && window.location.pathname.indexOf('/kasir') !== -1) ||
                      !!document.querySelector('meta[name="jpos-is-kasir"]');
        if (!isKasir) {
            return;
        }
        try {
            if (navigator.sendBeacon) {
                navigator.sendBeacon(urlSyncExit);
            } else {
                fetch(urlSyncExit, { method: 'POST', keepalive: true }).catch(function () {});
            }
        } catch (e) {}
    }

    // Hindari dialog konfirmasi keluar saat klik tautan internal dalam aplikasi
    window.jposBypassBeforeUnload = false;
    document.addEventListener('click', function (e) {
        var link = e.target && e.target.closest ? e.target.closest('a, button, form') : null;
        if (link) {
            window.jposBypassBeforeUnload = true;
            setTimeout(function () {
                window.jposBypassBeforeUnload = false;
            }, 3000);
        }
    }, true);

    // pagehide menangani menutup jendela, refresh, dan berpindah halaman sekaligus, dan
    // tetap terpicu di halaman yang masuk cache maju-mundur - tidak seperti unload.
    window.addEventListener('pagehide', function () {
        pamit();
        syncOnExit();
    });

    // Jaring pengaman untuk browser yang tidak memicu pagehide saat proses ditutup.
    window.addEventListener('beforeunload', function (e) {
        pamit();
        var isKasir = (window.location && window.location.pathname && window.location.pathname.indexOf('/kasir') !== -1);
        if (isKasir && !window.jposBypassBeforeUnload) {
            syncOnExit();
            e.preventDefault();
            e.returnValue = 'Sinkronisasi database kasir ke Google Drive sebelum keluar?';
            return e.returnValue;
        }
    });

    // Halaman dipulihkan dari cache maju-mundur: sinyal tutup tadi harus dibatalkan.
    window.addEventListener('pageshow', function (event) {
        if (event.persisted) {
            detak();
        }
    });

    window.addEventListener('unload', function () {
        if (pengatur) {
            clearInterval(pengatur);
        }
    });
})();
