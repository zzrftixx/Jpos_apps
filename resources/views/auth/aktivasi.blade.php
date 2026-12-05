<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Aktivasi Lisensi - JPOS</title>
    <link rel="icon" type="image/png" href="{{ asset('images/favicon.png') }}">
    @include('partials.head-assets')
    <style>
        [x-cloak]{display:none!important}
    </style>
</head>
<body class="bg-slate-900 text-slate-800 antialiased min-h-screen flex items-center justify-center p-4">

<div class="w-full max-w-lg bg-white rounded-3xl shadow-2xl border border-slate-200 overflow-hidden">
    {{-- Header Visual --}}
    <div class="relative bg-gradient-to-br from-blue-600 via-indigo-700 to-slate-900 p-8 text-center text-white overflow-hidden">
        <div class="absolute -top-12 -left-12 w-44 h-44 bg-blue-400 rounded-full blur-3xl opacity-30"></div>
        <div class="absolute -bottom-12 -right-12 w-44 h-44 bg-cyan-400 rounded-full blur-3xl opacity-20"></div>

        <div class="relative">
            <div class="w-16 h-16 bg-white/10 backdrop-blur-md rounded-2xl flex items-center justify-center mx-auto mb-3 shadow-lg border border-white/20">
                <span class="text-3xl">🔒</span>
            </div>
            <h1 class="text-2xl font-black tracking-tight">Aktivasi Lisensi JPOS</h1>
            <p class="text-blue-100 text-xs mt-1 font-medium">Kunci Perangkat Resmi JaylaTech Point of Sale</p>
        </div>
    </div>

    {{-- Form Body --}}
    <div class="p-6 sm:p-8" x-data="{
        hwid: '{{ $hardwareId }}',
        copied: false,
        copyHwid() {
            navigator.clipboard.writeText(this.hwid);
            this.copied = true;
            setTimeout(() => this.copied = false, 2500);
        }
    }">
        @if(session('error'))
        <div class="mb-5 p-3.5 rounded-xl bg-red-50 border border-red-200 text-red-700 text-xs font-bold flex items-center gap-2">
            <svg class="w-5 h-5 shrink-0 text-red-500" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
            <span>{{ session('error') }}</span>
        </div>
        @endif

        @if(session('success'))
        <div class="mb-5 p-3.5 rounded-xl bg-emerald-50 border border-emerald-200 text-emerald-800 text-xs font-bold flex items-center gap-2">
            <svg class="w-5 h-5 shrink-0 text-emerald-500" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/></svg>
            <span>{{ session('success') }}</span>
        </div>
        @endif

        {{-- Box Hardware ID --}}
        <div class="mb-6 p-4 rounded-2xl bg-blue-50/70 border border-blue-200">
            <label class="block text-[11px] font-black uppercase text-blue-900 tracking-wider mb-1.5">
                Kode Perangkat Komputer Kasir (Hardware ID):
            </label>
            <div class="flex items-center gap-2">
                <div class="flex-1 font-mono font-black text-lg text-blue-700 bg-white px-3.5 py-2 rounded-xl border border-blue-300 tracking-wider select-all" x-text="hwid"></div>
                <button type="button" @click="copyHwid()"
                        class="h-11 px-3.5 rounded-xl font-bold text-xs flex items-center gap-1.5 shrink-0 transition"
                        :class="copied ? 'bg-emerald-600 text-white' : 'bg-blue-600 hover:bg-blue-700 text-white shadow-sm'">
                    <span x-text="copied ? '✅ Disalin' : '📋 Salin'"></span>
                </button>
            </div>
            <p class="text-[11px] text-blue-800 font-medium mt-2 leading-relaxed">
                Kirimkan kode perangkat di atas kepada vendor/penyedia JPOS untuk mendapatkan Kunci Aktivasi resmi perangkat ini.
            </p>
        </div>

        {{-- Form Aktivasi --}}
        <form method="POST" action="{{ route('aktivasi.submit') }}" class="space-y-4">
            @csrf

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1">ID Toko / Kode Toko</label>
                    <input type="text" name="store_id" value="{{ old('store_id', $storeId) }}"
                           placeholder="Contoh: TK-001"
                           class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 text-sm font-bold text-slate-800 uppercase focus:border-blue-600 focus:ring-2 focus:ring-blue-100 outline-none" required>
                </div>
                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1">Nama Toko</label>
                    <input type="text" name="store_name" value="{{ old('store_name', $storeName) }}"
                           placeholder="Contoh: Toko Berkah Jaya"
                           class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 text-sm font-bold text-slate-800 focus:border-blue-600 focus:ring-2 focus:ring-blue-100 outline-none" required>
                </div>
            </div>

            <div>
                <label class="block text-xs font-bold text-slate-700 mb-1">Kunci Aktivasi Resmi</label>
                <input type="text" name="license_key" value="{{ old('license_key') }}"
                       placeholder="ACT-XXXX-XXXX-XXXX-XXXX"
                       class="w-full px-4 py-3 rounded-xl border-2 border-slate-300 font-mono font-bold text-base text-slate-900 tracking-wider uppercase focus:border-blue-600 focus:ring-2 focus:ring-blue-100 outline-none placeholder:text-slate-400 placeholder:font-sans placeholder:text-sm" required autofocus>
                <p class="text-[11px] text-slate-400 mt-1">Format: ACT-XXXX-XXXX-XXXX-XXXX (23 karakter)</p>
            </div>

            <button type="submit" class="w-full py-3.5 px-4 rounded-xl bg-gradient-to-r from-blue-600 to-indigo-600 hover:from-blue-700 hover:to-indigo-700 text-white font-extrabold text-sm shadow-md transition transform active:scale-[0.99] flex items-center justify-center gap-2 cursor-pointer">
                <span>🔑 Aktifkan JPOS Sekarang</span>
            </button>
        </form>

        <div class="mt-6 pt-5 border-t border-slate-100 text-center">
            <p class="text-xs text-slate-500 font-medium">Butuh bantuan aktivasi atau ganti perangkat?</p>
            <p class="text-xs text-blue-600 font-bold mt-0.5">Hubungi Layanan Teknis Vendor JPOS</p>
        </div>
    </div>
</div>

</body>
</html>
