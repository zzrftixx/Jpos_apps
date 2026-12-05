@extends('layouts.app')
@section('title', 'Profil Toko')

@section('content')
<div class="card p-6 max-w-2xl">
    <form method="POST" action="{{ route('pengaturan.profil-toko.update') }}" enctype="multipart/form-data" class="space-y-4">
        @csrf
        <div x-data="{ logoPreview: null }" class="flex items-center gap-4">
            <img :src="logoPreview ? logoPreview : '{{ !empty($profile['logo']) ? url('media/'.$profile['logo']) : asset('images/no-image.svg') }}'" class="w-16 h-16 object-cover bg-slate-100 border rounded-lg">
            <div class="flex-1">
                <label class="form-label">Logo Toko</label>
                <input type="file" name="logo" accept="image/*" @change="logoPreview = URL.createObjectURL($event.target.files[0])" class="form-input">
                <p class="text-xs text-slate-400 mt-1">Format gambar (JPG/PNG/WEBP), dapat berupa foto berukuran berapa saja (otomatis di-scale & dioptimasi).</p>
            </div>
        </div>
        <div class="p-4 rounded-xl bg-blue-50/70 border border-blue-200" x-data="{ copied: false }">
            <div class="flex items-center justify-between mb-1.5">
                <label class="form-label mb-0 text-blue-900 font-black">ID Toko / Kode Lisensi</label>
                <div class="flex items-center gap-3">
                    <a href="{{ route('aktivasi.index') }}" class="text-xs font-bold text-indigo-600 hover:text-indigo-800 transition flex items-center gap-1">
                        <span>🔑</span>
                        <span>Input Kunci Aktivasi</span>
                    </a>
                    <button type="button" @click="navigator.clipboard.writeText('{{ $profile['store_id'] ?? 'TK-001' }}'); copied = true; setTimeout(() => copied = false, 2000)"
                            class="text-xs font-bold text-blue-600 hover:text-blue-800 transition flex items-center gap-1">
                        <span x-text="copied ? '✅ Tersalin' : '📋 Salin ID Toko'"></span>
                    </button>
                </div>
            </div>
            <input type="text" name="store_id" value="{{ $profile['store_id'] ?? 'TK-001' }}" class="form-input font-mono font-bold text-blue-700 uppercase" placeholder="Contoh: TK-001">
            <p class="text-[11px] text-blue-700/80 mt-1">ID unik toko untuk identifikasi cabang & penamaan subfolder di Google Drive Pusat JPOS (contoh: <code>[{{ $profile['store_id'] ?? 'TK-001' }}] - {{ $profile['name'] ?? 'Toko' }}</code>).</p>
        </div>

        <div>
            <label class="form-label">Nama Toko</label>
            <input type="text" name="name" value="{{ $profile['name'] ?? '' }}" required class="form-input">
        </div>
        <div>
            <label class="form-label">Alamat</label>
            <textarea name="address" class="form-textarea" rows="2">{{ $profile['address'] ?? '' }}</textarea>
        </div>
        <div class="grid grid-cols-2 gap-4">
            <div>
                <label class="form-label">Telepon</label>
                <input type="text" name="phone" value="{{ $profile['phone'] ?? '' }}" class="form-input">
            </div>
            <div>
                <label class="form-label">Email</label>
                <input type="email" name="email" value="{{ $profile['email'] ?? '' }}" class="form-input">
            </div>
        </div>
        <div>
            <label class="form-label">Catatan Kaki Struk</label>
            <input type="text" name="footer_note" value="{{ $profile['footer_note'] ?? '' }}" class="form-input">
        </div>
        <button class="btn btn-primary">Simpan Profil</button>
    </form>
</div>
@endsection
