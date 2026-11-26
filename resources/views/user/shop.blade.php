@extends('layouts.mobile', ['title' => 'Belanja - Laris Selalu Rejeki', 'pageBg' => '#F7F7F5'])

@section('content')
<div class="pb-2 space-y-4" x-data="{ buyNowModal: false, buyProduct: null, buyQty: 1 }">

    <!-- Search Bar -->
    <form action="{{ route('user.shop') }}" method="GET" class="flex items-center gap-2">
        <div class="relative flex-1 min-w-0">
            <svg class="w-5 h-5 text-neutral-400 absolute left-3.5 top-1/2 -translate-y-1/2 pointer-events-none" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="1.75" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/>
            </svg>
            <input
                type="text"
                name="search"
                value="{{ $search }}"
                placeholder="Cari barang kebutuhan..."
                class="w-full h-11 bg-white border border-neutral-300 pl-10 pr-3.5 rounded-lg text-[15px] font-medium text-[#171717] placeholder-neutral-400 focus:border-[#1a4734] focus:outline-none"
            >
        </div>
        <button type="submit" class="h-11 bg-[#1a4734] text-white px-4 rounded-lg font-semibold text-[15px] flex items-center justify-center hover:opacity-95 active:scale-[0.98] transition-all flex-shrink-0">
            Cari
        </button>
        @if($search)
            <a href="{{ route('user.shop') }}" class="h-11 w-11 bg-white border border-neutral-300 text-[#870903] rounded-lg flex items-center justify-center hover:bg-neutral-50 flex-shrink-0" title="Reset Pencarian" aria-label="Reset Pencarian">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/>
                </svg>
            </a>
        @endif
    </form>

    <!-- Category Filter Pills -->
    <div class="flex gap-2 overflow-x-auto pb-1 no-scrollbar">
        <a
            href="{{ route('user.shop', array_merge(request()->except('category'), ['category' => 'Semua'])) }}"
            class="px-3.5 py-2 rounded-full text-[14px] whitespace-nowrap border transition-colors {{ $selectedCategory === 'Semua' ? 'bg-[#1a4734] text-[#f9dd9c] border-[#1a4734] font-semibold' : 'bg-white text-[#171717] border-neutral-200 hover:border-[#1a4734]/40 font-medium' }}"
        >
            Semua
        </a>
        @foreach($categories as $cat)
            <a
                href="{{ route('user.shop', array_merge(request()->except('category'), ['category' => $cat])) }}"
                class="px-3.5 py-2 rounded-full text-[14px] whitespace-nowrap border transition-colors {{ $selectedCategory === $cat ? 'bg-[#1a4734] text-[#f9dd9c] border-[#1a4734] font-semibold' : 'bg-white text-[#171717] border-neutral-200 hover:border-[#1a4734]/40 font-medium' }}"
            >
                {{ $cat }}
            </a>
        @endforeach
    </div>

    <!-- Section Header -->
    <div class="flex items-center justify-between pt-1">
        <h2 class="text-[16px] font-bold text-[#1a4734] tracking-tight">Katalog Produk</h2>
        <span class="text-[13px] font-medium text-neutral-500 tabular-nums">{{ $products->count() }} barang tersedia</span>
    </div>

    <!-- Product Catalog List -->
    <div class="space-y-3">
        @forelse($products as $prod)
            <div class="bg-white rounded-xl border border-neutral-200 p-3.5 flex flex-col justify-between">
                <div class="flex gap-3.5">
                    <!-- Product Thumbnail -->
                    <x-product-thumb :src="$prod->image_url" :alt="$prod->name" size="w-24 h-24" :out-of-stock="$prod->stock <= 0" />

                    <!-- Product Details -->
                    <div class="flex-1 min-w-0 flex flex-col justify-between">
                        <div>
                            <div class="flex flex-wrap items-center justify-between gap-1.5 mb-1">
                                <span class="text-[11px] font-semibold px-2 py-0.5 rounded-md bg-[#f9dd9c]/60 text-[#1a4734]">
                                    {{ $prod->category }}
                                </span>

                                @if($prod->stock <= 0)
                                    <span class="text-[11px] font-bold px-2 py-0.5 rounded-md bg-[#870903] text-white uppercase">
                                        Stok Habis
                                    </span>
                                @elseif($prod->stock <= 5)
                                    <span class="text-[11px] font-bold px-2 py-0.5 rounded-md bg-[#e90c00]/10 text-[#e90c00] border border-[#e90c00]/25 tabular-nums">
                                        Sisa {{ $prod->stock }}
                                    </span>
                                @else
                                    <span class="text-[12px] font-medium text-neutral-500 tabular-nums">
                                        Stok {{ $prod->stock }}
                                    </span>
                                @endif
                            </div>

                            <h3 class="font-semibold text-[16px] text-[#171717] leading-snug line-clamp-2 break-words">
                                {{ $prod->name }}
                            </h3>

                            <p class="text-[13px] text-neutral-500 leading-relaxed mt-0.5 line-clamp-2">
                                {{ $prod->description ?? 'Barang kebutuhan harian pilihan Laris Selalu Rejeki' }}
                            </p>
                        </div>

                        <div class="mt-2 font-bold text-[19px] text-[#e90c00] tabular-nums tracking-tight">
                            Rp {{ number_format($prod->price, 0, ',', '.') }}
                        </div>
                    </div>
                </div>

                <!-- Action Buttons -->
                <div class="grid grid-cols-2 gap-2.5 mt-3.5 pt-3 border-t border-neutral-100">
                    <!-- Tambah ke Keranjang -->
                    <form action="{{ route('user.cart.add') }}" method="POST">
                        @csrf
                        <input type="hidden" name="product_id" value="{{ $prod->id }}">
                        <input type="hidden" name="quantity" value="1">
                        <button
                            type="submit"
                            {{ $prod->stock <= 0 ? 'disabled' : '' }}
                            class="w-full bg-[#f9dd9c]/45 hover:bg-[#f9dd9c]/75 text-[#1a4734] border border-[#1a4734]/20 min-h-[44px] px-3 rounded-lg font-semibold text-[14px] flex items-center justify-center gap-1.5 active:scale-[0.98] transition-all disabled:opacity-40 disabled:cursor-not-allowed"
                        >
                            <svg class="w-4 h-4 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M3 3h2l.4 2M7 13h10l4-8H5.4M7 13L5.4 5M7 13l-2.293 2.293c-.63.63-.184 1.707.707 1.707H17m0 0a2 2 0 100 4 2 2 0 000-4zm-8 2a2 2 0 11-4 0 2 2 0 014 0z"/>
                            </svg>
                            <span>+ Keranjang</span>
                        </button>
                    </form>

                    <!-- Beli Sekarang -->
                    <button
                        type="button"
                        {{ $prod->stock <= 0 ? 'disabled' : '' }}
                        @click="buyProduct = {{ json_encode($prod) }}; buyQty = 1; buyNowModal = true"
                        class="w-full bg-[#418b24] hover:opacity-95 text-white min-h-[44px] px-3 rounded-lg font-semibold text-[14px] flex items-center justify-center gap-1.5 active:scale-[0.98] transition-all disabled:opacity-40 disabled:cursor-not-allowed"
                    >
                        <span>Beli Sekarang</span>
                        <svg class="w-4 h-4 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M14 5l7 7m0 0l-7 7m7-7H3"/>
                        </svg>
                    </button>
                </div>
            </div>
        @empty
            <div class="bg-white p-8 rounded-xl border border-neutral-200 text-center space-y-2">
                <div class="w-12 h-12 rounded-full bg-[#f9dd9c]/50 text-[#1a4734] mx-auto flex items-center justify-center mb-2">
                    <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="1.75" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/>
                    </svg>
                </div>
                <p class="font-bold text-[17px] text-[#171717]">Barang Tidak Ditemukan</p>
                <p class="text-[14px] text-neutral-500 leading-relaxed">Coba gunakan kata kunci pencarian lain atau pilih kategori Semua.</p>
            </div>
        @endforelse
    </div>

    <!-- Buy Now Modal -->
    <div
        x-cloak
        x-show="buyNowModal"
        class="fixed inset-0 z-50 flex items-center justify-center bg-black/55 px-4 py-6"
        @click.self="buyNowModal = false"
    >
        <div class="bg-white border border-neutral-200 w-full max-w-[420px] rounded-xl overflow-hidden text-[#171717]">
            <div class="bg-[#1a4734] text-white px-5 py-4 flex items-center justify-between">
                <h3 class="font-bold text-[17px] tracking-tight">Beli Langsung</h3>
                <button type="button" @click="buyNowModal = false" class="w-9 h-9 rounded-lg text-white/80 hover:text-white hover:bg-white/10 flex items-center justify-center" aria-label="Tutup">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/>
                    </svg>
                </button>
            </div>

            <template x-if="buyProduct">
                <form action="{{ route('user.checkout') }}" method="POST" class="p-5 space-y-4">
                    @csrf
                    <input type="hidden" name="product_id" :value="buyProduct.id">

                    <div class="bg-[#F7F7F5] p-3.5 rounded-xl border border-neutral-200 flex items-center gap-3">
                        <div class="w-16 h-16 rounded-lg bg-white border border-neutral-200 overflow-hidden flex-shrink-0 flex items-center justify-center">
                            <template x-if="buyProduct.image_url">
                                <img :src="buyProduct.image_url" :alt="buyProduct.name" class="w-full h-full object-cover">
                            </template>
                            <template x-if="!buyProduct.image_url">
                                <svg class="w-7 h-7 text-[#1a4734]/40" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="1.75">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4"/>
                                </svg>
                            </template>
                        </div>
                        <div class="min-w-0 flex-1">
                            <p class="font-semibold text-[15px] text-[#171717] leading-snug" x-text="buyProduct.name"></p>
                            <p class="text-[18px] font-bold text-[#e90c00] tabular-nums mt-0.5">
                                Rp <span x-text="new Intl.NumberFormat('id-ID').format(buyProduct.price)"></span>
                            </p>
                            <p class="text-[12px] font-medium text-neutral-500 tabular-nums mt-0.5">
                                Stok tersedia: <span class="font-semibold text-[#171717]" x-text="buyProduct.stock"></span>
                            </p>
                        </div>
                    </div>

                    <div>
                        <label class="block text-[14px] font-semibold text-[#171717] mb-2">Jumlah Beli</label>
                        <div class="flex items-center gap-2.5">
                            <button
                                type="button"
                                @click="if(buyQty > 1) buyQty--"
                                class="w-11 h-11 bg-[#F7F7F5] border border-neutral-300 text-[#1a4734] hover:bg-[#1a4734] hover:text-white rounded-lg font-bold text-xl flex items-center justify-center active:scale-95 transition-colors"
                            >-</button>
                            <input
                                type="number"
                                name="quantity"
                                x-model="buyQty"
                                min="1"
                                :max="buyProduct.stock"
                                class="w-20 h-11 text-center bg-white border border-neutral-300 font-bold text-[18px] text-[#171717] tabular-nums rounded-lg focus:border-[#1a4734] focus:outline-none"
                            >
                            <button
                                type="button"
                                @click="if(buyQty < buyProduct.stock) buyQty++"
                                class="w-11 h-11 bg-[#F7F7F5] border border-neutral-300 text-[#1a4734] hover:bg-[#1a4734] hover:text-white rounded-lg font-bold text-xl flex items-center justify-center active:scale-95 transition-colors"
                            >+</button>
                        </div>
                    </div>

                    <div>
                        <label class="block text-[14px] font-semibold text-[#171717] mb-1.5">Metode Pembayaran</label>
                        <select name="payment_method" class="w-full h-11 bg-[#F7F7F5] border border-neutral-300 px-3.5 rounded-lg text-[15px] font-medium text-[#171717] focus:bg-white focus:border-[#1a4734] focus:outline-none">
                            <option value="qris">QRIS (Konfirmasi Seller)</option>
                            <option value="cash">Tunai (Bayar di Tempat / Kasir)</option>
                            <option value="transfer">Transfer Bank (Konfirmasi Seller)</option>
                        </select>
                    </div>

                    <div class="bg-[#f9dd9c]/40 border border-[#1a4734]/15 p-3.5 rounded-xl space-y-1.5">
                        <div class="flex flex-wrap justify-between items-center gap-2">
                            <span class="font-semibold text-[14px] text-[#1a4734]">Total Tagihan</span>
                            <span class="font-extrabold text-[22px] text-[#1a4734] tabular-nums">
                                Rp <span x-text="new Intl.NumberFormat('id-ID').format(buyProduct.price * buyQty)"></span>
                            </span>
                        </div>
                        <p class="text-[12px] font-medium text-[#870903] leading-snug">
                            Status pesanan awal tertulis Belum Lunas hingga dikonfirmasi lunas oleh Seller.
                        </p>
                    </div>

                    <div class="pt-1 flex gap-2.5">
                        <button type="submit" class="flex-1 bg-[#418b24] text-white min-h-[46px] py-2.5 px-4 rounded-lg font-semibold text-[15px] hover:opacity-95 active:scale-[0.99] transition-all">
                            Buat Pesanan
                        </button>
                        <button type="button" @click="buyNowModal = false" class="bg-neutral-100 border border-neutral-300 text-[#171717] px-4 min-h-[46px] py-2.5 rounded-lg font-semibold text-[14px] hover:bg-neutral-200">
                            Batal
                        </button>
                    </div>
                </form>
            </template>
        </div>
    </div>

</div>
@endsection
