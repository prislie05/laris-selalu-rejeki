@extends('layouts.mobile', ['title' => 'Keranjang Belanja - Laris Selalu Rejeki', 'pageBg' => '#F7F7F5'])

@section('content')
<div class="pb-2 space-y-4" x-data="{
    paymentMethod: 'qris',
    notes: '',
    items: {{ json_encode($carts->map(function($c) {
        return [
            'id' => $c->id,
            'product_id' => $c->product_id,
            'name' => $c->product->name,
            'price' => (float) $c->product->price,
            'stock' => (int) $c->product->stock,
            'quantity' => (int) $c->quantity,
            'is_selected' => (bool) $c->is_selected && $c->product->stock > 0,
            'is_out_of_stock' => $c->product->stock <= 0
        ];
    })) }},
    get totalSelected() {
        return this.items
            .filter(item => item.is_selected && !item.is_out_of_stock)
            .reduce((sum, item) => sum + (item.price * item.quantity), 0);
    },
    get selectedCount() {
        return this.items.filter(item => item.is_selected && !item.is_out_of_stock).length;
    }
}">

    <!-- Header -->
    <div class="flex items-center justify-between pb-2.5 border-b border-neutral-200">
        <h2 class="font-bold text-[17px] text-[#1a4734] tracking-tight flex items-center gap-2">
            <svg class="w-5 h-5 text-[#1a4734]" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="1.75" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" d="M3 3h2l.4 2M7 13h10l4-8H5.4M7 13L5.4 5M7 13l-2.293 2.293c-.63.63-.184 1.707.707 1.707H17m0 0a2 2 0 100 4 2 2 0 000-4zm-8 2a2 2 0 11-4 0 2 2 0 014 0z"/>
            </svg>
            <span>Keranjang Belanja</span>
        </h2>
        <span class="text-[12px] font-bold px-2.5 py-1 rounded-full bg-[#f9dd9c] text-[#1a4734] tabular-nums">
            {{ $carts->count() }} Macam
        </span>
    </div>

    @if($carts->isEmpty())
        <div class="bg-white p-8 rounded-xl border border-neutral-200 text-center my-4">
            <div class="w-14 h-14 bg-[#f9dd9c]/60 rounded-full mx-auto flex items-center justify-center mb-3 text-[#1a4734]">
                <svg class="w-7 h-7" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="1.75" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M16 11V7a4 4 0 00-8 0v4M5 9h14l1 12H4L5 9z"/>
                </svg>
            </div>
            <h3 class="font-bold text-[18px] text-[#171717]">Keranjang Masih Kosong</h3>
            <p class="text-[14px] text-neutral-500 leading-relaxed mt-1.5 mb-5">Pilih barang kebutuhan harian Anda di etalase Laris Selalu Rejeki.</p>
            <a href="{{ route('user.shop') }}" class="inline-flex items-center justify-center bg-[#418b24] text-white px-5 min-h-[44px] py-2.5 rounded-lg font-semibold text-[15px] hover:opacity-95 active:scale-[0.99] transition-all">
                Mulai Belanja Sekarang
            </a>
        </div>
    @else
        <!-- Cart Items List -->
        <div class="space-y-3">
            @foreach($carts as $cart)
                @php
                    $isOutOfStock = $cart->product->stock <= 0;
                @endphp
                <div class="bg-white rounded-xl border p-3.5 {{ $isOutOfStock ? 'border-[#870903]/40 bg-[#870903]/[0.03]' : 'border-neutral-200' }}">
                    <div class="flex items-start gap-3">

                        <!-- Checkbox -->
                        <div class="pt-1 flex-shrink-0">
                            @if($isOutOfStock)
                                <input
                                    type="checkbox"
                                    disabled
                                    class="w-5 h-5 rounded border-neutral-300 text-neutral-300 cursor-not-allowed"
                                >
                            @else
                                <form action="{{ route('user.cart.update', $cart->id) }}" method="POST" id="form-toggle-{{ $cart->id }}">
                                    @csrf
                                    <input type="hidden" name="action" value="toggle_select">
                                    <input
                                        type="checkbox"
                                        {{ $cart->is_selected ? 'checked' : '' }}
                                        onchange="document.getElementById('form-toggle-{{ $cart->id }}').submit();"
                                        class="w-5 h-5 rounded border-neutral-400 accent-[#418b24] cursor-pointer"
                                    >
                                </form>
                            @endif
                        </div>

                        <!-- Product Thumbnail -->
                        <x-product-thumb :src="$cart->product->image_url" :alt="$cart->product->name" size="w-16 h-16" :out-of-stock="$isOutOfStock" />

                        <!-- Product Details -->
                        <div class="flex-1 min-w-0">
                            <div class="flex items-start justify-between gap-2">
                                <h4 class="font-semibold text-[15px] leading-snug break-words {{ $isOutOfStock ? 'line-through text-neutral-400' : 'text-[#171717]' }}">
                                    {{ $cart->product->name }}
                                </h4>
                                <form action="{{ route('user.cart.delete', $cart->id) }}" method="POST" class="flex-shrink-0">
                                    @csrf
                                    <button type="submit" class="text-neutral-400 hover:text-[#870903] p-1 rounded-md active:scale-95 transition-colors" title="Hapus dari keranjang" aria-label="Hapus barang">
                                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="1.75">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/>
                                        </svg>
                                    </button>
                                </form>
                            </div>

                            <p class="text-[15px] font-bold text-[#e90c00] tabular-nums mt-0.5">
                                Rp {{ number_format($cart->product->price, 0, ',', '.') }}
                            </p>

                            @if($isOutOfStock)
                                <div class="mt-2 inline-flex items-center gap-1 bg-[#870903] text-white text-[12px] font-bold px-2.5 py-1 rounded-md">
                                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2" aria-hidden="true">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/>
                                    </svg>
                                    <span>Stok Habis</span>
                                </div>
                            @else
                                <div class="flex flex-wrap items-center justify-between gap-2 mt-3 pt-2.5 border-t border-neutral-100">
                                    <!-- Stepper Kuantitas -->
                                    <div class="flex items-center gap-1.5">
                                        <form action="{{ route('user.cart.update', $cart->id) }}" method="POST">
                                            @csrf
                                            <input type="hidden" name="action" value="decrement">
                                            <button type="submit" class="w-9 h-9 bg-[#F7F7F5] border border-neutral-300 text-[#1a4734] hover:bg-[#1a4734] hover:text-white rounded-lg font-bold text-lg flex items-center justify-center active:scale-95 transition-colors">
                                                -
                                            </button>
                                        </form>

                                        <span class="w-8 text-center font-bold text-[15px] text-[#171717] tabular-nums">
                                            {{ $cart->quantity }}
                                        </span>

                                        <form action="{{ route('user.cart.update', $cart->id) }}" method="POST">
                                            @csrf
                                            <input type="hidden" name="action" value="increment">
                                            <button
                                                type="submit"
                                                {{ $cart->quantity >= $cart->product->stock ? 'disabled' : '' }}
                                                class="w-9 h-9 bg-[#F7F7F5] border border-neutral-300 text-[#1a4734] hover:bg-[#1a4734] hover:text-white rounded-lg font-bold text-lg flex items-center justify-center active:scale-95 transition-colors disabled:opacity-40 disabled:cursor-not-allowed"
                                            >
                                                +
                                            </button>
                                        </form>
                                    </div>

                                    <div class="text-right">
                                        <span class="text-[11px] text-neutral-500 block font-medium">Subtotal</span>
                                        <span class="text-[15px] font-bold text-[#171717] tabular-nums">
                                            Rp {{ number_format($cart->product->price * $cart->quantity, 0, ',', '.') }}
                                        </span>
                                    </div>
                                </div>
                            @endif
                        </div>

                    </div>
                </div>
            @endforeach
        </div>

        <!-- Checkout & Payment Panel -->
        <div class="bg-white p-4 rounded-xl border border-[#1a4734]/20 space-y-4">
            <form action="{{ route('user.checkout') }}" method="POST" class="space-y-3.5">
                @csrf

                <div class="bg-[#f9dd9c]/35 border border-[#1a4734]/15 rounded-xl p-3.5 space-y-2">
                    <div class="flex items-center justify-between text-[14px]">
                        <span class="font-medium text-neutral-700">Barang Dipilih</span>
                        <span class="font-bold text-[#418b24] tabular-nums" x-text="selectedCount + ' Item'">
                            {{ $carts->where('is_selected', true)->filter(fn($c) => $c->product->stock > 0)->count() }} Item
                        </span>
                    </div>
                    <div class="flex flex-wrap items-center justify-between pt-2 border-t border-[#1a4734]/10 gap-1">
                        <span class="text-[15px] font-bold text-[#1a4734]">Total Tagihan</span>
                        <span class="text-[22px] font-extrabold text-[#e90c00] tabular-nums">
                            Rp {{ number_format($selectedTotal, 0, ',', '.') }}
                        </span>
                    </div>
                </div>

                <div>
                    <label class="block text-[14px] font-semibold text-[#171717] mb-1.5">Metode Pembayaran</label>
                    <select name="payment_method" class="w-full h-11 bg-[#F7F7F5] border border-neutral-300 px-3.5 rounded-lg text-[15px] font-medium text-[#171717] focus:bg-white focus:border-[#1a4734] focus:outline-none">
                        <option value="qris">QRIS (Konfirmasi Seller)</option>
                        <option value="cash">Tunai (Bayar Saat Ambil di Toko)</option>
                        <option value="transfer">Transfer Bank (Konfirmasi Seller)</option>
                    </select>
                </div>

                <div>
                    <label class="block text-[14px] font-semibold text-[#171717] mb-1.5">Catatan Pesanan (Opsional)</label>
                    <input
                        type="text"
                        name="notes"
                        placeholder="Contoh: Titip di teras atau bungkus ganda"
                        class="w-full h-11 bg-[#F7F7F5] border border-neutral-300 px-3.5 rounded-lg text-[15px] text-[#171717] placeholder-neutral-400 focus:bg-white focus:border-[#1a4734] focus:outline-none"
                    >
                </div>

                <p class="text-[12px] font-medium text-[#870903] bg-[#870903]/[0.05] border border-[#870903]/20 rounded-lg px-3 py-2 leading-snug">
                    Pesanan akan tercatat dengan status Belum Lunas dan akan dilunaskan oleh Seller setelah pembayaran diterima.
                </p>

                <button
                    type="submit"
                    {{ $selectedTotal <= 0 ? 'disabled' : '' }}
                    class="w-full bg-[#418b24] text-white min-h-[48px] py-3 px-4 rounded-lg font-bold text-[15px] hover:opacity-95 active:scale-[0.99] transition-all flex items-center justify-center gap-2 disabled:opacity-40 disabled:cursor-not-allowed"
                >
                    <svg class="w-5 h-5 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="1.75" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M17 9V7a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2m2 4h10a2 2 0 002-2v-6a2 2 0 00-2-2H9a2 2 0 00-2 2v6a2 2 0 002 2zm7-5a2 2 0 11-4 0 2 2 0 014 0z"/>
                    </svg>
                    <span>Checkout Pesanan</span>
                </button>
            </form>
        </div>
    @endif

</div>
@endsection
