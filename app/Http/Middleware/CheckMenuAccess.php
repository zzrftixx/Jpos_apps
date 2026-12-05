<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class CheckMenuAccess
{
    private const FEATURE_MAP = [
        'meja' => 'fnb_meja',
        'shift' => 'shift_kasir',
        'promo' => 'promo',
        'pembelian' => 'pembelian',
        'kas' => 'kas',
        'retur' => 'retur',
        'barcode' => 'cetak_barcode',
        'planogram' => 'planogram',
        'pelanggan' => 'pelanggan',
    ];

    public function handle(Request $request, Closure $next, string ...$menuKeys): Response
    {
        $user = $request->user();

        if (!$user) {
            abort(403, 'Anda tidak memiliki akses ke menu ini.');
        }

        $allKeys = [];
        foreach ($menuKeys as $mk) {
            foreach (explode(',', $mk) as $k) {
                $trimmed = trim($k);
                if ($trimmed !== '') {
                    $allKeys[] = $trimmed;
                }
            }
        }

        $hasAccess = empty($allKeys);
        foreach ($allKeys as $key) {
            if ($user->can_access($key)) {
                $hasAccess = true;
                break;
            }
        }

        if (!$hasAccess) {
            abort(403, 'Anda tidak memiliki akses ke menu ini.');
        }

        // Cek apakah rute saat ini termasuk dalam fitur aplikasi yang dinonaktifkan
        $routeFeatureMap = [
            'kelola-meja*' => 'fnb_meja',
            'kasir/waiting-list*' => 'waiting_list',
            'barcode*' => 'cetak_barcode',
            'pengaturan/printer-barcode*' => 'cetak_barcode',
            'pengaturan/template-barcode*' => 'cetak_barcode',
            'promo*' => 'promo',
            'retur*' => 'retur',
            'pembelian*' => 'pembelian',
            'laporan/rekap-pembelian*' => 'pembelian',
            'kas*' => 'kas',
            'master/planogram*' => 'planogram',
            'master/pelanggan*' => 'pelanggan',
            'laporan/per-pelanggan*' => 'pelanggan',
            'pengaturan/pajak*' => 'pajak',
            'pengaturan/poin-loyalitas*' => 'poin_loyalitas',
            'shift*' => 'shift_kasir',
            'pengaturan/shift-kasir*' => 'shift_kasir',
            'laporan/shift*' => 'shift_kasir',
        ];

        $fallbackRedirect = function () use ($request, $user): Response {
            $pesan = 'Fitur ini dinonaktifkan di Pengaturan Fitur Aplikasi.';
            if ($request->expectsJson() || $request->ajax()) {
                return response()->json(['message' => $pesan], 403);
            }
            if ($user->can_access('dashboard')) {
                return redirect()->route('dashboard')->with('error', $pesan);
            }
            if ($user->can_access('kasir')) {
                return redirect()->route('kasir.index')->with('error', $pesan);
            }
            abort(403, $pesan);
        };

        foreach ($routeFeatureMap as $pattern => $feat) {
            if ($request->is($pattern) && !\App\Models\Setting::isFeatureEnabled($feat)) {
                return $fallbackRedirect();
            }
        }

        // Cek apakah menuKey ini dipetakan ke fitur yang dinonaktifkan
        foreach ($allKeys as $key) {
            $feature = self::FEATURE_MAP[$key] ?? null;
            if ($feature && !\App\Models\Setting::isFeatureEnabled($feature)) {
                if ($request->is($key . '*') || $request->is('kelola-meja*') || $request->is('*/' . $key . '*')) {
                    return $fallbackRedirect();
                }
            }
        }

        return $next($request);
    }
}
