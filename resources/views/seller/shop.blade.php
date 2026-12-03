@extends('layouts.mobile', ['title' => 'Toko & Kasir POS - Laris Selalu Rejeki', 'pageBg' => '#F7F7F5'])

@section('content')
<div class="pb-2 space-y-4" x-data="{
    activeTab: 'pos',
    products: {{ json_encode($products) }},
    posItems: [],
    paymentMethod: 'cash',
    cashReceived: 0,
    customerName: 'Pelanggan Walk-In',
    notes: '',

    addToPos(product) {
        if (product.stock <= 0) {
            alert('Stok barang habis!');
            return;
        }
        let existing = this.posItems.find(i => i.product_id === product.id);
        if (existing) {
            if (existing.quantity < product.stock) {
                existing.quantity++;
            } else {
                alert('Maksimal stok tersedia adalah ' + product.stock);
            }
        } else {
            this.posItems.push({
                product_id: product.id,
                name: product.name,
                price: parseFloat(product.price),
                stock: parseInt(product.stock),
                quantity: 1
            });
        }
    },
    removeFromPos(index) {
        this.posItems.splice(index, 1);
    },
    get totalPos() {
        return this.posItems.reduce((sum, i) => sum + (i.price * i.quantity), 0);
    },
    get cashChange() {
        let diff = (parseFloat(this.cashReceived) || 0) - this.totalPos;
        return diff >= 0 ? diff : 0;
    },
    get isCashSufficient() {
        if (this.paymentMethod !== 'cash') return true;
        return (parseFloat(this.cashReceived) || 0) >= this.totalPos;
    }
}">

    <!-- Switcher Bar: Kasir POS vs Etalase Toko -->
    <div class="grid grid-cols-2 gap-1.5 bg-[#1a4734] p-1 rounded-xl">
        <button
            type="button"
            @click="activeTab = 'pos'"
            :class="activeTab === 'pos' ? 'bg-[#f9dd9c] text-[#1a4734] font-bold' : 'text-white/80 hover:text-white font-medium'"
            class="min-h-[44px] py-2 px-3 text-[15px] rounded-lg transition-colors flex items-center justify-center gap-2"
        >
            <svg class="w-5 h-5 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="1.75" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" d="M9 7h6m0 10v-3m-3 3h.01M9 17h.01M9 14h.01M12 14h.01M15 11h.01M12 11h.01M9 11h.01M7 21h10a2 2 0 002-2V5a2 2 0 00-2-2H7a2 2 0 00-2 2v14a2 2 0 002 2z"/>
            </svg>
            <span>Kasir POS</span>
        </button>
        <button
            type="button"
            @click="activeTab = 'catalog'"
            :class="activeTab === 'catalog' ? 'bg-[#f9dd9c] text-[#1a4734] font-bold' : 'text-white/80 hover:text-white font-medium'"
            class="min-h-[44px] py-2 px-3 text-[15px] rounded-lg transition-colors flex items-center justify-center gap-2"
        >
            <svg class="w-5 h-5 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="1.75" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" d="M19 11H5m14 0a2 2 0 012 2v6a2 2 0 01-2 2H5a2 2 0 01-2-2v-6a2 2 0 012-2m14 0V9a2 2 0 00-2-2M5 11V9a2 2 0 012-2m0 0V5a2 2 0 012-2h6a2 2 0 012 2v2M7 7h10"/>
            </svg>
            <span>Etalase Toko</span>
        </button>
    </div>

    <!-- Alert Pesanan Pelanggan Belum Lunas -->
    @if(($unpaidOrdersCount ?? 0) > 0)
        <div class="bg-[#870903] text-white rounded-xl p-3.5 flex items-center justify-between gap-3">
            <div class="flex items-center gap-2.5 min-w-0">
                <span class="w-9 h-9 rounded-lg bg-[#f9dd9c] text-[#870903] flex items-center justify-center flex-shrink-0">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/>
                    </svg>
                </span>
                <div class="min-w-0">
                    <p class="font-bold text-[14px] leading-snug tabular-nums">{{ $unpaidOrdersCount }} Pesanan Belum Lunas</p>
                    <p class="text-[12px] text-white/80 leading-snug">Konfirmasi pembayaran pelanggan di tab History.</p>
                </div>
            </div>
            <a href="{{ route('seller.history', ['status' => 'pending']) }}" class="bg-[#f9dd9c] text-[#1a4734] hover:opacity-95 px-3 min-h-[38px] rounded-lg font-bold text-[13px] inline-flex items-center flex-shrink-0">
                Lunaskan
            </a>
        </div>
    @endif

    <!-- Panel Stok Tertipis (Highlight Krem Hangat + Aksen Merah) -->
    <div class="bg-[#f9dd9c]/35 rounded-xl border border-[#870903]/25 p-3.5">
        <div class="flex items-center justify-between pb-2 mb-2 border-b border-[#870903]/15">
            <h3 class="font-bold text-[15px] text-[#870903] flex items-center gap-2">
                <svg class="w-5 h-5 text-[#870903] flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="1.75" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/>
                </svg>
                <span>Daftar Stok Tertipis</span>
            </h3>
            <span class="text-[12px] font-semibold text-[#870903] tabular-nums">{{ $thinnestProducts->count() }} item</span>
        </div>
        <div class="space-y-1.5">
            @foreach($thinnestProducts as $tp)
                <div class="bg-white/90 rounded-lg px-3 py-2 flex items-center justify-between gap-2 border border-[#1a4734]/10">
                    <span class="font-medium text-[14px] text-[#171717] break-words min-w-0">{{ $tp->name }}</span>
                    <span class="font-bold px-2.5 py-0.5 rounded-md text-[12px] tabular-nums flex-shrink-0 {{ $tp->stock <= 0 ? 'bg-[#870903] text-white' : ($tp->stock <= 5 ? 'bg-[#e90c00] text-white' : 'bg-[#f9dd9c] text-[#1a4734]') }}">
                        {{ $tp->stock <= 0 ? 'HABIS' : 'Sisa ' . $tp->stock }}
                    </span>
                </div>
            @endforeach
        </div>
    </div>

    <!-- TAB 1: KASIR / POS WORKSPACE -->
    <div x-show="activeTab === 'pos'" class="space-y-4">

        <!-- 1. Quick Add Product to POS -->
        <div class="bg-white rounded-xl border border-neutral-200 p-4">
            <h3 class="font-bold text-[16px] text-[#1a4734] mb-3 tracking-tight">
                1. Pilih Barang Kasir
            </h3>
            <div class="grid grid-cols-2 gap-2.5 max-h-60 overflow-y-auto pr-0.5 no-scrollbar">
                @foreach($products as $p)
                    <button
                        type="button"
                        @click="addToPos({{ json_encode($p) }})"
                        {{ $p->stock <= 0 ? 'disabled' : '' }}
                        class="text-left bg-[#F7F7F5] hover:bg-[#f9dd9c]/40 p-3 rounded-lg border border-neutral-200 hover:border-[#1a4734]/40 disabled:opacity-40 disabled:cursor-not-allowed flex flex-col justify-between active:scale-[0.98] transition-all"
                    >
                        <p class="font-semibold text-[14px] text-[#171717] line-clamp-2 leading-snug">{{ $p->name }}</p>
                        <div class="flex flex-wrap justify-between items-center gap-1 mt-2">
                            <span class="font-bold text-[15px] text-[#e90c00] tabular-nums">Rp {{ number_format($p->price, 0, ',', '.') }}</span>
                            <span class="text-[12px] font-semibold tabular-nums {{ $p->stock <= 0 ? 'text-[#870903]' : ($p->stock <= 5 ? 'text-[#e90c00]' : 'text-neutral-500') }}">
                                Stok {{ $p->stock }}
                            </span>
                        </div>
                    </button>
                @endforeach
            </div>
        </div>

        <!-- 2. POS Checkout Form -->
        <div class="bg-white rounded-xl border border-neutral-200 p-4 space-y-4">
            <div class="flex items-center justify-between pb-2.5 border-b border-neutral-100">
                <h3 class="font-bold text-[16px] text-[#1a4734] tracking-tight">2. Transaksi Kasir POS</h3>
                <span class="text-[12px] font-bold px-2.5 py-0.5 rounded-full bg-[#f9dd9c] text-[#1a4734] tabular-nums" x-text="posItems.length + ' item dipilih'"></span>
            </div>

            <!-- POS Items List -->
            <div class="space-y-2.5 max-h-52 overflow-y-auto pr-0.5">
                <template x-if="posItems.length === 0">
                    <p class="text-[14px] text-neutral-500 text-center py-6 bg-[#F7F7F5] rounded-lg border border-dashed border-neutral-300">
                        Belum ada barang dipilih. Sentuh barang di atas untuk menambahkan.
                    </p>
                </template>

                <template x-for="(item, index) in posItems" :key="index">
                    <div class="flex items-center justify-between bg-[#F7F7F5] p-3 rounded-lg border border-neutral-200 gap-2">
                        <div class="flex-1 min-w-0 pr-1">
                            <p class="font-semibold text-[14px] text-[#171717] truncate" x-text="item.name"></p>
                            <p class="text-[13px] text-[#e90c00] font-bold tabular-nums" x-text="'Rp ' + new Intl.NumberFormat('id-ID').format(item.price)"></p>
                        </div>

                        <!-- Quantity Control -->
                        <div class="flex items-center gap-1.5 flex-shrink-0">
                            <button
                                type="button"
                                @click="if(item.quantity > 1) { item.quantity--; } else { removeFromPos(index); }"
                                class="w-9 h-9 bg-white border border-neutral-300 text-[#1a4734] hover:bg-[#1a4734] hover:text-white rounded-lg font-bold text-lg flex items-center justify-center active:scale-95 transition-colors"
                            >-</button>
                            <span class="w-7 text-center font-bold text-[15px] text-[#171717] tabular-nums" x-text="item.quantity"></span>
                            <button
                                type="button"
                                @click="if(item.quantity < item.stock) { item.quantity++; } else { alert('Stok maksimal!'); }"
                                class="w-9 h-9 bg-white border border-neutral-300 text-[#1a4734] hover:bg-[#1a4734] hover:text-white rounded-lg font-bold text-lg flex items-center justify-center active:scale-95 transition-colors"
                            >+</button>
                            <button
                                type="button"
                                @click="removeFromPos(index)"
                                class="w-8 h-9 text-neutral-400 hover:text-[#870903] flex items-center justify-center"
                                aria-label="Hapus item"
                            >
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/>
                                </svg>
                            </button>
                        </div>
                    </div>
                </template>
            </div>

            <!-- Form submission to pos.checkout -->
            <form action="{{ route('seller.pos.checkout') }}" method="POST" class="space-y-4">
                @csrf

                <!-- Hidden inputs for items -->
                <template x-for="(item, idx) in posItems" :key="idx">
                    <div>
                        <input type="hidden" :name="'items[' + idx + '][product_id]'" :value="item.product_id">
                        <input type="hidden" :name="'items[' + idx + '][quantity]'" :value="item.quantity">
                    </div>
                </template>

                <div>
                    <label class="block text-[14px] font-semibold text-[#171717] mb-1.5">Nama Pembeli Walk-In</label>
                    <input
                        type="text"
                        name="customer_name"
                        x-model="customerName"
                        class="w-full h-11 bg-[#F7F7F5] border border-neutral-300 px-3.5 rounded-lg text-[15px] font-medium text-[#171717] focus:bg-white focus:border-[#1a4734] focus:outline-none"
                    >
                </div>

                <div>
                    <label class="block text-[14px] font-semibold text-[#171717] mb-1.5">Metode Pembayaran Kasir</label>
                    <div class="grid grid-cols-2 gap-2.5">
                        <label class="border rounded-lg min-h-[44px] px-3 py-2.5 flex items-center gap-2.5 cursor-pointer transition-colors" :class="paymentMethod === 'cash' ? 'border-[#418b24] bg-[#418b24]/[0.07] text-[#1a4734]' : 'border-neutral-300 bg-[#F7F7F5] text-[#171717]'">
                            <input type="radio" name="payment_method" value="cash" x-model="paymentMethod" class="w-4 h-4 accent-[#418b24]">
                            <span class="text-[14px] font-bold">CASH (Tunai)</span>
                        </label>
                        <label class="border rounded-lg min-h-[44px] px-3 py-2.5 flex items-center gap-2.5 cursor-pointer transition-colors" :class="paymentMethod === 'qris' ? 'border-[#418b24] bg-[#418b24]/[0.07] text-[#1a4734]' : 'border-neutral-300 bg-[#F7F7F5] text-[#171717]'">
                            <input type="radio" name="payment_method" value="qris" x-model="paymentMethod" class="w-4 h-4 accent-[#418b24]">
                            <span class="text-[14px] font-bold">QRIS</span>
                        </label>
                    </div>
                </div>

                <!-- Total Belanja & Hitung Kembalian Kasir -->
                <div class="bg-[#F7F7F5] p-3.5 rounded-xl border border-neutral-200 space-y-3">
                    <div class="flex flex-wrap justify-between items-center gap-2">
                        <span class="font-semibold text-[14px] text-neutral-600">Total Belanja</span>
                        <span class="font-extrabold text-[22px] text-[#e90c00] tabular-nums">
                            Rp <span x-text="new Intl.NumberFormat('id-ID').format(totalPos)"></span>
                        </span>
                    </div>

                    <!-- Cash Input & Instant Change Calculation -->
                    <template x-if="paymentMethod === 'cash'">
                        <div class="pt-3 border-t border-neutral-200 space-y-3">
                            <div>
                                <label class="block text-[14px] font-semibold text-[#171717] mb-1.5">
                                    Jumlah Uang Diterima (Rp)
                                </label>
                                <input
                                    type="number"
                                    name="cash_received"
                                    x-model="cashReceived"
                                    min="0"
                                    step="500"
                                    placeholder="Contoh: 50000"
                                    class="w-full h-11 bg-white border border-neutral-300 px-3.5 rounded-lg text-[18px] font-bold text-[#171717] tabular-nums focus:border-[#1a4734] focus:outline-none"
                                >
                            </div>

                            <div class="flex flex-wrap justify-between items-center pt-1 gap-2">
                                <span class="font-semibold text-[14px] text-[#171717]">Nominal Kembalian</span>
                                <span
                                    class="font-extrabold text-[20px] tabular-nums"
                                    :class="isCashSufficient ? 'text-[#418b24]' : 'text-[#870903]'"
                                >
                                    Rp <span x-text="new Intl.NumberFormat('id-ID').format(cashChange)"></span>
                                </span>
                            </div>

                            <template x-if="!isCashSufficient && totalPos > 0">
                                <div class="text-[13px] font-semibold text-[#870903] bg-[#870903]/10 px-3 py-2 rounded-lg border border-[#870903]/25 flex items-center gap-2">
                                    <svg class="w-4 h-4 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2" aria-hidden="true">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/>
                                    </svg>
                                    <span>Uang yang diterima kurang dari total belanja.</span>
                                </div>
                            </template>
                        </div>
                    </template>

                    <!-- QRIS Code Preview when Seller selects QRIS -->
                    <div x-show="paymentMethod === 'qris'" x-cloak class="pt-3 border-t border-neutral-200">
                        <x-qris-payment-panel role="seller" />
                    </div>
                </div>

                <button
                    type="submit"
                    :disabled="posItems.length === 0 || !isCashSufficient || totalPos <= 0"
                    class="w-full bg-[#418b24] text-white min-h-[48px] py-3 px-4 rounded-lg font-bold text-[15px] hover:opacity-95 active:scale-[0.99] transition-all flex items-center justify-center gap-2 disabled:opacity-40 disabled:cursor-not-allowed"
                >
                    <svg class="w-5 h-5 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="1.75" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/>
                    </svg>
                    <span>Proses Kasir &amp; Terbitkan Struk</span>
                </button>
            </form>
        </div>

    </div>

    <!-- TAB 2: ETALASE TOKO VIEW -->
    <div x-show="activeTab === 'catalog'" class="space-y-3">
        @foreach($products as $prod)
            <div class="bg-white p-3.5 rounded-xl border border-neutral-200 flex items-center gap-3">
                <x-product-thumb :src="$prod->image_url" :alt="$prod->name" size="w-16 h-16" :out-of-stock="$prod->stock <= 0" />

                <div class="min-w-0 flex-1">
                    <span class="text-[11px] font-semibold px-2 py-0.5 rounded-md bg-[#f9dd9c]/60 text-[#1a4734]">
                        {{ $prod->category }}
                    </span>
                    <h4 class="font-semibold text-[15px] text-[#171717] break-words mt-1 leading-snug">{{ $prod->name }}</h4>
                    <p class="font-bold text-[16px] text-[#e90c00] tabular-nums mt-0.5">Rp {{ number_format($prod->price, 0, ',', '.') }}</p>
                </div>

                <div class="text-right flex-shrink-0">
                    <span class="font-bold text-[12px] px-2.5 py-1 rounded-md tabular-nums {{ $prod->stock <= 0 ? 'bg-[#870903] text-white' : ($prod->stock <= 5 ? 'bg-[#e90c00] text-white' : 'bg-[#418b24]/15 text-[#418b24]') }}">
                        Stok {{ $prod->stock }}
                    </span>
                </div>
            </div>
        @endforeach
    </div>

</div>
@endsection
