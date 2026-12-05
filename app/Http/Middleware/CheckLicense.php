<?php

namespace App\Http\Middleware;

use App\Support\LicenseManager;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class CheckLicense
{
    public function handle(Request $request, Closure $next): Response
    {
        if (app()->runningUnitTests()) {
            return $next($request);
        }

        // Jalur aktivasi, detak sesi, dan aset statis tidak dicegat
        if ($request->routeIs('aktivasi*') || $request->is('aktivasi*') || $request->is('jpos-*') || $request->is('media/*') || $request->is('storage/*') || $request->is('vendor/*') || $request->is('images/*')) {
            return $next($request);
        }

        if (!LicenseManager::isActivated()) {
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
