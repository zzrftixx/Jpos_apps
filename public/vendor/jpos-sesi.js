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

    // Pemeriksaan jadwal Auto Backup SQLite ke Google Drive (hanya saat pengguna login)
    var urlAutoBackup = '/jpos-auto-backup';
    function isLoggedInSession() {
        return !!document.querySelector('meta[name="jpos-auth"]');
    }
    function cekAutoBackup() {
        try {
            if (!isLoggedInSession()) {
                return;
            }
            if (!isLocalClient && document.hidden) {
                return;
            }
            var csrf = metaContent('csrf-token');
            fetch(urlAutoBackup, {
                method: 'POST',
                cache: 'no-store',
                credentials: 'same-origin',
                headers: {
                    'X-CSRF-TOKEN': csrf,
                    'Accept': 'application/json',
                },
            }).catch(function () {});
        } catch (e) {}
    }
    setTimeout(cekAutoBackup, isLocalClient ? 3000 : 8000);
    setInterval(cekAutoBackup, 60000);

    var urlSyncExit = '/jpos-sync-on-exit';
    var syncExitSent = false;
    function syncOnExit() {
        if (syncExitSent || !isLoggedInSession()) {
            return;
        }
        var isKasir = (window.location && window.location.pathname && window.location.pathname.indexOf('/kasir') !== -1) ||
                      !!document.querySelector('meta[name="jpos-is-kasir"]');
        if (!isKasir || window.jposBypassBeforeUnload) {
            return;
        }
        syncExitSent = true;
        try {
            var csrf = metaContent('csrf-token');
            if (navigator.sendBeacon && typeof FormData !== 'undefined') {
                var fd = new FormData();
                fd.append('_token', csrf);
                navigator.sendBeacon(urlSyncExit, fd);
            } else {
                fetch(urlSyncExit, {
                    method: 'POST',
                    keepalive: true,
                    credentials: 'same-origin',
                    headers: { 'X-CSRF-TOKEN': csrf },
                }).catch(function () {});
            }
        } catch (e) {}
    }

    // Tandai navigasi internal (klik link/tombol/form) agar perpindahan halaman tidak dianggap menutup kasir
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
    window.addEventListener('pagehide', function (event) {
        pamit();
        syncOnExit();
        if (!event.persisted && pengatur) {
            clearInterval(pengatur);
        }
    });

    // Jaring pengaman untuk browser yang tidak memicu pagehide saat proses ditutup
    // (tanpa dialog blokir native agar kasir tetap bebas me-refresh halaman).
    window.addEventListener('beforeunload', function () {
        pamit();
    });

    // Halaman dipulihkan dari cache maju-mundur: sinyal tutup tadi harus dibatalkan.
    window.addEventListener('pageshow', function (event) {
        syncExitSent = false;
        if (event.persisted) {
            detak();
        }
    });
})();
