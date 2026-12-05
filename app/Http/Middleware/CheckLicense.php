<?php

namespace App\Http\Middleware;

use App\Models\Setting;
use App\Support\LicenseManager;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class CheckLicense
{
    public function handle(Request $request, Closure $next): Response
    {
        if (app()->runningUnitTests() && !LicenseManager::$enforceInTests) {
            return $next($request);
        }

        // Jalur aktivasi, detak sesi launcher, dan aset statis tidak dicegat
        if (
            $request->routeIs('aktivasi*')
            || $request->is('aktivasi*')
            || $request->routeIs('jpos.detak', 'jpos.tutup')
            || $request->is('jpos-detak', 'jpos-tutup')
            || $request->is('media/*', 'storage/*', 'vendor/*', 'images/*')
        ) {
            return $next($request);
        }

        // Portal QR Self-Order pelanggan tidak pernah diarahkan ke halaman aktivasi agar tidak
        // membocorkan Hardware ID mesin kasir kepada pelanggan di meja.
        if ($request->is('meja/*')) {
            if (!LicenseManager::isActivated()) {
                abort(503, 'Sistem kasir toko belum diaktivasi.');
            }

            return $next($request);
        }

        if (!LicenseManager::isActivated()) {
            // Pada instalasi baru yang belum pernah memiliki lisensi sama sekali, biarkan halaman
            // /login dan /logout terbuka agar user tetap dapat masuk atau memulihkan login (H13),
            // serta menjaga verifikasi startup paket (build-exe.ps1). Setelah masuk, seluruh menu
            // utama diarahkan ke /aktivasi. Bila lisensi sudah pernah ada tapi tidak cocok (folder
            // disalin ke PC lain) atau trial kadaluarsa, bahkan /login ikut dikunci.
            $existingLicense = Setting::get('jpos_license', null);
            $isFreshUnlicensed = empty($existingLicense['license_key']);

            if ($isFreshUnlicensed && ($request->routeIs('login', 'login.attempt', 'logout') || $request->is('login', 'logout'))) {
                return $next($request);
            }

            if ($request->wantsJson() || $request->is('api/*')) {
                return response()->json([
                    'success' => false,
                    'message' => 'Aplikasi JPOS belum diaktivasi untuk perangkat ini.',
                    'hardware_id' => LicenseManager::getHardwareId(),
                ], 403);
            }

            return redirect()->route('aktivasi.index');
        }

        return $next($request);
    }
}
