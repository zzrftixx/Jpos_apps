<?php

namespace App\Http\Controllers;

use App\Models\Setting;
use App\Support\LicenseManager;
use Illuminate\Http\Request;

class AktivasiController extends Controller
{
    public function index()
    {
        $hardwareId = LicenseManager::getHardwareId();
        $storeId = LicenseManager::getStoreId();
        $storeName = Setting::get('store_profile')['name'] ?? 'Toko Mitra JPOS';
        $isActivated = LicenseManager::isActivated();

        return view('auth.aktivasi', compact('hardwareId', 'storeId', 'storeName', 'isActivated'));
    }

    public function submit(Request $request)
    {
        $data = $request->validate([
            'license_key' => ['required', 'string', 'min:20', 'max:30'],
            'store_id' => ['required', 'string', 'max:50'],
            'store_name' => ['required', 'string', 'max:255'],
        ]);

        $key = strtoupper(trim($data['license_key']));
        $storeId = strtoupper(trim($data['store_id']));
        $storeName = trim($data['store_name']);

        if (!LicenseManager::activate($key, $storeName, $storeId)) {
            return back()->withInput()->with('error', 'Kunci Aktivasi tidak valid untuk perangkat ini! Pastikan kode yang dimasukkan persis sesuai dari vendor.');
        }

        return redirect()->route('login')->with('success', 'Aplikasi JPOS berhasil diaktivasi seumur hidup! Silakan login untuk mulai bertransaksi.');
    }
}
