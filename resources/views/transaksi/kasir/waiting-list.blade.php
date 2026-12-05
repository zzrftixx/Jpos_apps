@extends('layouts.app')
@section('title', 'Pesanan / Waiting List')

@section('content')
<div x-data="{ showPayModal: false, payOrder: null, openPay(o){ this.payOrder = o; this.showPayModal = true } }">

    <a href="{{ route('kasir.index') }}" class="text-sm text-blue-600 hover:underline">&larr; Kembali ke Kasir</a>

    <div class="flex flex-wrap items-center justify-between gap-3 my-4">
        <div class="flex gap-2">
            <a href="{{ route('kasir.waiting-list', ['status' => 'waiting']) }}"
               class="btn {{ $status === 'waiting' ? 'btn-primary' : 'btn-outline' }}">Menunggu DP</a>
            <a href="{{ route('kasir.waiting-list', ['status' => 'completed']) }}"
               class="btn {{ $status === 'completed' ? 'btn-primary' : 'btn-outline' }}">Sudah Lunas</a>
            <a href="{{ route('kasir.waiting-list', ['status' => 'cancelled']) }}"
               class="btn {{ $status === 'cancelled' ? 'btn-primary' : 'btn-outline' }}">Dibatalkan</a>
        </div>
        <form method="GET" class="flex items-center gap-2" data-live-search>
            <input type="hidden" name="status" value="{{ $status }}">
            @if(request('metode'))
                <input type="hidden" name="metode" value="{{ request('metode') }}">
            @endif
            <div class="relative flex items-center">
                <span class="absolute left-3 text-slate-400 pointer-events-none">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/></svg>
                </span>
                <input type="text" name="q" value="{{ request('q') }}"
                       placeholder="Cari nama pelanggan / invoice..."
                       class="form-input pl-9 pr-8 w-72 sm:w-80 shadow-2xs border-slate-300 focus:border-brand-500 focus:ring-brand-500"
                       title="Ketik nama pelanggan, nomor telepon, atau nomor invoice">
                @if(request('q'))
                    <a href="{{ route('kasir.waiting-list', array_filter(['status' => $status, 'metode' => request('metode')])) }}"
                       class="absolute right-2.5 text-slate-400 hover:text-slate-600 text-sm font-bold p-1"
                       title="Hapus pencarian">&times;</a>
                @endif
            </div>
            <button class="btn btn-outline flex items-center gap-1.5 shadow-2xs">
                <span>Cari</span>
            </button>
        </form>
    @if(auth()->user()->can_access('laporan'))
        @include('laporan._ekspor', ['jenis' => 'piutang', 'filter' => array_filter(['q' => request('q'), 'metode' => request('metode')])])
    @endif

    </div>

    {{-- PENYARING METODE PEMBAYARAN.

         Ditaruh di baris SENDIRI, di bawah tombol status, bukan disambung ke deretan yang
         sama: keduanya menjawab pertanyaan berbeda ("sudah lunas belum?" vs "uangnya masuk
         lewat apa?"), dan digabung dalam satu baris keduanya jadi sulit dibaca - apalagi di
         telepon, tempat satu baris berisi delapan tombol akan membungkus jadi tiga baris
         tanpa batas yang jelas.

         Angka di tiap tombol sengaja ada: tanpa itu kasir harus menekan satu per satu untuk
         tahu mana yang berisi. Seluruh angka datang dari SATU query di controller (B1).

         "Lainnya" hanya muncul kalau memang ada isinya - ia menampung ejaan lama yang tidak
         dikenali, dan menampilkannya selalu hanya akan membingungkan toko yang datanya bersih. --}}
    @php
        $metodePilihan = \App\Support\MetodeBayar::pilihan();
        $dasarFilter = ['status' => $status] + (request('q') ? ['q' => request('q')] : []);
    @endphp
    <div class="flex flex-wrap items-center gap-2 mb-4">
        <span class="text-sm text-slate-500">Metode bayar:</span>

        <a href="{{ route('kasir.waiting-list', $dasarFilter) }}"
           class="btn {{ $metode ? 'btn-outline' : 'btn-primary' }} text-sm">Semua</a>

        @foreach($metodePilihan as $kunci => $labelMetode)
            @continue($kunci === 'lainnya' && empty($jumlahMetode['lainnya']))
            <a href="{{ route('kasir.waiting-list', $dasarFilter + ['metode' => $kunci]) }}"
               class="btn {{ $metode === $kunci ? 'btn-primary' : 'btn-outline' }} text-sm">
                {{ $labelMetode }}
                <span class="text-xs {{ $metode === $kunci ? '' : 'text-slate-400' }}">{{ $jumlahMetode[$kunci] ?? 0 }}</span>
            </a>
        @endforeach
    </div>

    @if($metode)
        <p class="text-xs text-slate-500 mb-4">
            Menampilkan pesanan yang <strong>sebagian atau seluruh</strong> uangnya masuk lewat
            {{ $metodePilihan[$metode] ?? 'metode ini' }}. Pesanan yang DP-nya lewat cara lain
            lalu dilunasi dengan {{ $metodePilihan[$metode] ?? 'ini' }} tetap ikut tampil.
        </p>
    @endif

    {{-- Blok ini yang ditukar saat pencarian langsung; lihat
         public/vendor/jpos-live-search.js --}}
    <div data-live-results>
    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4">
        @forelse($orders as $o)
        <div class="card p-4 flex flex-col justify-between overflow-hidden">
            <div>
                <div class="flex items-center justify-between mb-2">
                    <div class="flex items-center gap-1.5 flex-wrap">
                        <span class="font-semibold">{{ $o->invoice_no }}</span>
                        @if(!empty($o->table_no))
                            <span class="px-2 py-0.5 rounded text-xs font-bold bg-amber-100 text-amber-800 border border-amber-200">
                                🪑 {{ $o->table_no }}
                            </span>
                        @endif
                    </div>
                    <span class="px-2 py-0.5 rounded-full text-xs
                        {{ $o->order_status === 'waiting' ? 'bg-amber-100 text-amber-700' : ($o->order_status === 'completed' ? 'bg-green-100 text-green-700' : 'bg-red-100 text-red-700') }}">
                        {{ $o->order_status === 'waiting' ? 'Menunggu DP' : ($o->order_status === 'completed' ? 'Lunas' : 'Dibatalkan') }}
                    </span>
                </div>
                <div class="text-xs text-slate-500 mb-2 flex items-center gap-1.5 flex-wrap">
                    <span class="text-slate-400">{{ $o->created_at->format('d/m/Y H:i') }}</span>
                    <span>&middot;</span>
                    <span class="font-semibold {{ $o->customer ? 'text-blue-700 bg-blue-50 border border-blue-200/60' : 'text-slate-600 bg-slate-100' }} px-1.5 py-0.5 rounded text-[11px] inline-flex items-center gap-1">
                        <svg class="w-3 h-3 text-slate-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"/></svg>
                        {{ $o->customer->name ?? 'Pelanggan Umum' }}
                    </span>
                    <span>&middot;</span>
                    <span class="text-slate-400">Kasir: {{ $o->cashier->name ?? '-' }}</span>
                </div>

                {{-- Setiap kali uang diterima, satu lencana. Pesanan yang DP-nya tunai lalu
                     dilunasi lewat QRIS menampilkan DUA lencana - dan itu memang keadaan
                     sebenarnya, yang selama ini tidak pernah bisa terlihat di mana pun. --}}
                <div class="flex flex-wrap gap-2 mb-2">
                    @forelse($o->payments as $bayar)
                        <span class="px-2 py-0.5 rounded-full text-xs border {{ \App\Support\MetodeBayar::kelas($bayar->method) }}">
                            {{ $bayar->label_jenis }} &middot; {{ $bayar->label_metode }} &middot; Rp {{ number_format($bayar->amount, 0, ',', '.') }}
                        </span>
                    @empty
                        <span class="px-2 py-0.5 rounded-full text-xs border bg-slate-100 text-slate-700 border-slate-200">
                            Belum ada pembayaran
                        </span>
                    @endforelse
                </div>

                <div class="text-sm space-y-1 border-t pt-2">
                    @foreach($o->items as $item)
                    <div class="flex justify-between text-slate-600">
                        <span class="truncate">@qty($item->qty){{ $item->unit_label ? ' '.$item->unit_label : '' }}x {{ $item->product_name }}</span>
                        <span>{{ number_format($item->subtotal, 0, ',', '.') }}</span>
                    </div>
                    @endforeach
                </div>

                <div class="border-t mt-2 pt-2 text-sm space-y-1">
                    <div class="flex justify-between"><span>Total</span><span class="font-medium">Rp {{ number_format($o->total, 0, ',', '.') }}</span></div>
                    <div class="flex justify-between"><span>Dibayar (DP)</span><span>Rp {{ number_format($o->paid_amount, 0, ',', '.') }}</span></div>
                    @if($o->order_status === 'waiting')
                    <div class="flex justify-between text-amber-700 font-medium"><span>Sisa</span><span>Rp {{ number_format($o->remaining, 0, ',', '.') }}</span></div>
                    @endif
                    @if($o->due_date)
                    <div class="flex justify-between text-slate-400"><span>Jatuh Tempo</span><span>{{ $o->due_date->format('d/m/Y') }}</span></div>
                    @endif
                    @if($o->note)
                    <div class="text-xs text-amber-800 bg-amber-50/80 rounded-lg p-2 mt-2 border border-amber-200/60 flex items-start gap-1.5">
                        <span class="shrink-0 text-amber-500">📝</span>
                        <span class="break-words leading-relaxed">{{ $o->note }}</span>
                    </div>
                    @endif
                </div>
            </div>

            @php
                /* Peringatannya sengaja berbeda per status, karena akibatnya juga berbeda:
                   pesanan yang belum lunas mengembalikan stok, transaksi lunas ikut
                   menghilang dari Laporan Penjualan, dan yang sudah dibatalkan stoknya
                   memang sudah kembali sejak tadi. */
                $konfirmasiHapus = match ($o->order_status) {
                    'waiting' => "Hapus PERMANEN pesanan {$o->invoice_no}?\\n\\nStok yang belum diambil akan dikembalikan, dan pesanan ini hilang dari daftar untuk selamanya.",
                    'completed' => "Hapus PERMANEN transaksi {$o->invoice_no}?\\n\\nTransaksi ini akan HILANG DARI LAPORAN PENJUALAN, stok yang belum diretur dikembalikan, dan retur yang menempel padanya ikut terhapus. Kalau barangnya dikembalikan pelanggan, gunakan Retur - bukan Hapus.",
                    default => "Hapus PERMANEN catatan {$o->invoice_no}?\\n\\nStoknya sudah dikembalikan saat dibatalkan, jadi tidak ada stok yang berubah. Catatan ini hilang untuk selamanya.",
                };
                $bisaHapus = ($o->order_status !== 'completed' || auth()->user()->can_access('laporan'));
            @endphp

            <div class="border-t border-slate-100 mt-3 pt-3 space-y-2">
                {{-- Baris 1: Aksi Utama Pesanan Menunggu (Lunasi / Edit / Batal / Hapus) --}}
                @if($o->order_status === 'waiting')
                    <div class="flex items-center gap-1.5 flex-wrap">
                        <button @click='openPay(@json(["id" => $o->id, "invoice_no" => $o->invoice_no, "remaining" => $o->remaining]))'
                                class="btn btn-sm btn-primary flex-1 min-w-[70px] justify-center text-xs py-1.5 font-bold shadow-2xs">
                            Lunasi
                        </button>
                        <a href="{{ route('kasir.waiting-list.edit', $o) }}"
                           class="btn btn-sm btn-outline text-slate-700 justify-center text-xs py-1.5 px-2.5 flex items-center gap-1 shrink-0">
                            <svg class="w-3.5 h-3.5 text-slate-500" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15.232 5.232l3.536 3.536m-2.036-5.036a2.5 2.5 0 113.536 3.536L6.5 21.036H3v-3.572L16.732 3.732z"/></svg>
                            <span>Edit</span>
                        </a>
                        <form method="POST" action="{{ route('kasir.waiting-list.cancel', $o) }}" onsubmit="return confirm('Batalkan pesanan ini? Stok akan dikembalikan.')">
                            @csrf
                            <button class="btn btn-sm btn-outline text-rose-600 border-rose-200 hover:bg-rose-50 justify-center text-xs py-1.5 px-2.5 shrink-0">
                                Batal
                            </button>
                        </form>
                        @if($bisaHapus)
                            <form method="POST" action="{{ route('kasir.waiting-list.destroy', $o) }}" onsubmit="return confirm('{{ $konfirmasiHapus }}')">
                                @csrf @method('DELETE')
                                <button class="btn btn-sm btn-outline text-slate-400 hover:text-red-600 border-slate-200 hover:border-red-200 hover:bg-red-50 p-1.5 shrink-0" title="Hapus permanen">
                                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/></svg>
                                </button>
                            </form>
                        @endif
                    </div>
                @endif

                {{-- Baris Dokumen Cetak (Struk & Invoice) + Hapus jika bukan status waiting --}}
                <div class="flex items-center gap-1.5">
                    @if($pilihDokumen)
                        <a href="{{ route('kasir.receipt', $o) }}?dokumen=struk" target="_blank"
                           class="btn btn-sm btn-outline flex-1 justify-center text-xs py-1.5 flex items-center gap-1 text-slate-600 hover:bg-slate-50">
                            <svg class="w-3.5 h-3.5 text-slate-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4H7v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z"/></svg>
                            <span>Struk</span>
                        </a>
                        <a href="{{ route('kasir.receipt', $o) }}?dokumen=invoice" target="_blank"
                           class="btn btn-sm btn-outline flex-1 justify-center text-xs py-1.5 flex items-center gap-1 text-slate-600 hover:bg-slate-50">
                            <svg class="w-3.5 h-3.5 text-slate-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
                            <span>Invoice</span>
                        </a>
                    @else
                        <a href="{{ route('kasir.receipt', $o) }}" target="_blank"
                           class="btn btn-sm btn-outline flex-1 justify-center text-xs py-1.5 flex items-center gap-1 text-slate-600 hover:bg-slate-50">
                            <svg class="w-3.5 h-3.5 text-slate-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4H7v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z"/></svg>
                            <span>Cetak Struk</span>
                        </a>
                    @endif

                    @if($o->order_status !== 'waiting' && $bisaHapus)
                        <form method="POST" action="{{ route('kasir.waiting-list.destroy', $o) }}" onsubmit="return confirm('{{ $konfirmasiHapus }}')">
                            @csrf @method('DELETE')
                            <button class="btn btn-sm btn-outline text-slate-400 hover:text-red-600 border-slate-200 hover:border-red-200 hover:bg-red-50 p-1.5 shrink-0" title="Hapus permanen">
                                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/></svg>
                            </button>
                        </form>
                    @endif
                </div>
            </div>
        </div>
        @empty
        <div class="col-span-full text-center text-slate-400 py-16">
            @if(request('q'))
                <div>Tidak ada pesanan yang cocok dengan pencarian "<strong>{{ request('q') }}</strong>".</div>
                <div class="mt-2">
                    <a href="{{ route('kasir.waiting-list', array_filter(['status' => $status, 'metode' => request('metode')])) }}"
                       class="text-xs text-blue-600 hover:underline">Hapus filter pencarian</a>
                </div>
            @else
                Tidak ada pesanan pada status ini.
            @endif
        </div>
        @endforelse
    </div>

    <div class="mt-4">{{ $orders->links() }}</div>
    </div>

    {{-- Pay Modal --}}
    <div x-show="showPayModal" x-cloak class="fixed inset-0 bg-black/40 z-50 flex items-center justify-center p-4">
        <div class="bg-white rounded-xl shadow-xl w-full max-w-sm p-6">
            <h3 class="font-semibold text-lg mb-1">Pelunasan Pesanan</h3>
            <p class="text-sm text-slate-500 mb-4" x-text="payOrder ? payOrder.invoice_no : ''"></p>
            <template x-if="payOrder">
                <form :action="'{{ url('kasir/waiting-list') }}/' + payOrder.id + '/pay'" method="POST" class="space-y-3">
                    @csrf
                    <div class="text-sm bg-amber-50 border border-amber-200 rounded-lg px-3 py-2">
                        Sisa tagihan: <strong x-text="'Rp ' + Math.round(payOrder.remaining).toLocaleString('id-ID')"></strong>
                    </div>
                    <div>
                        <label class="form-label">Jumlah Bayar</label>
                        <input type="text" data-jpos-number data-number-decimals="2" name="amount" x-number.oneway="payOrder.remaining" required class="form-input">
                    </div>
                    {{-- INI YANG SELAMA INI HILANG. Sebelum ini pelunasan hanya menambah
                         nominal tanpa mencatat caranya sama sekali, sehingga pesanan yang
                         DP-nya tunai lalu dilunasi lewat QRIS tercatat seluruhnya tunai -
                         dan laci kasir malam itu kurang sebesar pelunasannya tanpa jejak. --}}
                    <div>
                        <label class="form-label">Dibayar Dengan</label>
                        <select name="method" class="form-select">
                            @foreach(\App\Support\MetodeBayar::DAFTAR as $kunci => $labelMetode)
                                <option value="{{ $kunci }}">{{ $labelMetode }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="flex justify-end gap-2 pt-2">
                        <button type="button" @click="showPayModal=false" class="btn btn-outline">Batal</button>
                        <button type="submit" class="btn btn-primary">Simpan Pembayaran</button>
                    </div>
                </form>
            </template>
        </div>
    </div>
</div>
@endsection
