@extends('layouts.mobile', ['title' => 'Manajemen Barang - Laris Selalu Rejeki', 'pageBg' => '#F7F7F5'])

@section('content')
<div class="pb-2 space-y-4" x-data="{
    showCreateModal: false,
    showEditModal: false,
    editProduct: { id: null, name: '', category: 'Sembako', price: 0, stock: 0, description: '', image_url: '' },

    openEdit(prod) {
        this.editProduct = {
            id: prod.id,
            name: prod.name,
            category: prod.category,
            price: prod.price,
            stock: prod.stock,
            description: prod.description || '',
            image_url: prod.image_url || ''
        };
        this.showEditModal = true;
    }
}">

    <!-- Top Action: Add Product Button -->
    <div class="flex flex-wrap items-center justify-between gap-2 pb-2.5 border-b border-neutral-200">
        <div>
            <h2 class="font-bold text-[17px] text-[#1a4734] tracking-tight flex items-center gap-2">
                <svg class="w-5 h-5 text-[#1a4734]" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="1.75" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/>
                </svg>
                <span>Edit Barang</span>
            </h2>
            <span class="text-[13px] text-neutral-500 font-medium tabular-nums">Total: {{ $products->count() }} barang etalase</span>
        </div>
        <button
            type="button"
            @click="showCreateModal = true"
            class="bg-[#418b24] text-white px-4 min-h-[44px] py-2 rounded-lg font-semibold text-[14px] flex items-center gap-1.5 hover:opacity-95 active:scale-[0.98] transition-all"
        >
            <svg class="w-4 h-4 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2.2" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4"/>
            </svg>
            <span>Tambah Barang</span>
        </button>
    </div>

    <!-- Products Management List -->
    <div class="space-y-3">
        @foreach($products as $prod)
            <div class="bg-white p-3.5 rounded-xl border border-neutral-200">
                <div class="flex items-start gap-3">
                    <x-product-thumb :src="$prod->image_url" :alt="$prod->name" size="w-16 h-16" :out-of-stock="$prod->stock <= 0" />

                    <div class="min-w-0 flex-1">
                        <div class="flex flex-wrap items-center justify-between gap-1.5 mb-1">
                            <span class="text-[11px] font-semibold px-2 py-0.5 rounded-md bg-[#f9dd9c]/60 text-[#1a4734]">
                                {{ $prod->category }}
                            </span>
                            <span class="font-bold text-[12px] px-2.5 py-0.5 rounded-md tabular-nums {{ $prod->stock <= 0 ? 'bg-[#870903] text-white' : ($prod->stock <= 5 ? 'bg-[#e90c00] text-white' : 'bg-[#418b24]/15 text-[#418b24]') }}">
                                Stok {{ $prod->stock }}
                            </span>
                        </div>
                        <h4 class="font-semibold text-[15px] text-[#171717] break-words leading-snug">{{ $prod->name }}</h4>
                        <p class="font-bold text-[17px] text-[#e90c00] tabular-nums mt-0.5">
                            Rp {{ number_format($prod->price, 0, ',', '.') }}
                        </p>
                    </div>
                </div>

                <!-- Update & Delete Buttons -->
                <div class="mt-3 pt-3 border-t border-neutral-100 flex justify-end gap-2">
                    <button
                        type="button"
                        @click="openEdit({{ json_encode($prod) }})"
                        class="bg-[#1a4734] text-white px-4 min-h-[40px] py-2 rounded-lg font-semibold text-[14px] inline-flex items-center gap-1.5 hover:opacity-95 active:scale-[0.98] transition-all"
                    >
                        <svg class="w-4 h-4 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="1.75" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M15.232 5.232l3.536 3.536m-2.036-5.036a2.5 2.5 0 113.536 3.536L6.5 21.036H3v-3.572L16.732 3.732z"/>
                        </svg>
                        <span>Ubah</span>
                    </button>

                    <form action="{{ route('seller.products.delete', $prod->id) }}" method="POST" onsubmit="return confirm('Apakah Anda yakin ingin menghapus barang ini dari etalase?');">
                        @csrf
                        <button
                            type="submit"
                            class="bg-[#870903] text-white px-4 min-h-[40px] py-2 rounded-lg font-semibold text-[14px] inline-flex items-center gap-1.5 hover:opacity-95 active:scale-[0.98] transition-all"
                        >
                            <svg class="w-4 h-4 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="1.75" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/>
                            </svg>
                            <span>Hapus</span>
                        </button>
                    </form>
                </div>
            </div>
        @endforeach
    </div>

    <!-- CREATE PRODUCT MODAL -->
    <div
        x-cloak
        x-show="showCreateModal"
        class="fixed inset-0 z-50 flex items-center justify-center bg-black/55 px-4 py-6"
        @click.self="showCreateModal = false"
    >
        <div class="bg-white border border-neutral-200 w-full max-w-[440px] rounded-xl overflow-hidden text-[#171717] max-h-[90dvh] flex flex-col">
            <div class="bg-[#1a4734] text-white px-5 py-4 flex items-center justify-between flex-shrink-0">
                <h3 class="font-bold text-[17px] tracking-tight">Tambah Barang Baru</h3>
                <button type="button" @click="showCreateModal = false" class="w-9 h-9 rounded-lg text-white/80 hover:text-white hover:bg-white/10 flex items-center justify-center" aria-label="Tutup">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/>
                    </svg>
                </button>
            </div>

            <form action="{{ route('seller.products.store') }}" method="POST" class="p-5 overflow-y-auto space-y-3.5">
                @csrf
                <div>
                    <label class="block font-semibold text-[14px] text-[#171717] mb-1.5">Nama Barang</label>
                    <input type="text" name="name" required placeholder="Contoh: Beras Ramos 5kg" class="w-full h-11 bg-[#F7F7F5] border border-neutral-300 px-3.5 rounded-lg font-medium text-[15px] text-[#171717] focus:bg-white focus:border-[#1a4734] focus:outline-none">
                </div>
                <div>
                    <label class="block font-semibold text-[14px] text-[#171717] mb-1.5">Kategori</label>
                    <select name="category" required class="w-full h-11 bg-[#F7F7F5] border border-neutral-300 px-3.5 rounded-lg font-medium text-[15px] text-[#171717] focus:bg-white focus:border-[#1a4734] focus:outline-none">
                        @foreach($categories as $cat)
                            <option value="{{ $cat }}">{{ $cat }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label class="block font-semibold text-[14px] text-[#171717] mb-1.5">Harga (Rp)</label>
                        <input type="number" name="price" required min="100" step="100" placeholder="75000" class="w-full h-11 bg-[#F7F7F5] border border-neutral-300 px-3.5 rounded-lg font-bold text-[16px] text-[#e90c00] tabular-nums focus:bg-white focus:border-[#1a4734] focus:outline-none">
                    </div>
                    <div>
                        <label class="block font-semibold text-[14px] text-[#171717] mb-1.5">Jumlah Stok</label>
                        <input type="number" name="stock" required min="0" placeholder="10" class="w-full h-11 bg-[#F7F7F5] border border-neutral-300 px-3.5 rounded-lg font-bold text-[16px] text-[#171717] tabular-nums focus:bg-white focus:border-[#1a4734] focus:outline-none">
                    </div>
                </div>
                <div>
                    <label class="block font-semibold text-[14px] text-[#171717] mb-1.5">URL Foto Produk</label>
                    <input type="url" name="image_url" placeholder="https://..." class="w-full h-11 bg-[#F7F7F5] border border-neutral-300 px-3.5 rounded-lg text-[14px] text-[#171717] focus:bg-white focus:border-[#1a4734] focus:outline-none">
                </div>
                <div>
                    <label class="block font-semibold text-[14px] text-[#171717] mb-1.5">Deskripsi Singkat</label>
                    <textarea name="description" rows="2" placeholder="Keterangan isi barang..." class="w-full bg-[#F7F7F5] border border-neutral-300 p-3 rounded-lg text-[14px] text-[#171717] focus:bg-white focus:border-[#1a4734] focus:outline-none"></textarea>
                </div>

                <div class="pt-2 flex gap-2.5">
                    <button type="submit" class="flex-1 bg-[#418b24] text-white min-h-[46px] py-2.5 px-4 rounded-lg font-semibold text-[15px] hover:opacity-95 active:scale-[0.99] transition-all">
                        Simpan Barang
                    </button>
                    <button type="button" @click="showCreateModal = false" class="bg-neutral-100 border border-neutral-300 text-[#171717] px-4 min-h-[46px] py-2.5 rounded-lg font-semibold text-[14px] hover:bg-neutral-200">
                        Batal
                    </button>
                </div>
            </form>
        </div>
    </div>

    <!-- EDIT PRODUCT MODAL -->
    <div
        x-cloak
        x-show="showEditModal"
        class="fixed inset-0 z-50 flex items-center justify-center bg-black/55 px-4 py-6"
        @click.self="showEditModal = false"
    >
        <div class="bg-white border border-neutral-200 w-full max-w-[440px] rounded-xl overflow-hidden text-[#171717] max-h-[90dvh] flex flex-col">
            <div class="bg-[#1a4734] text-white px-5 py-4 flex items-center justify-between flex-shrink-0">
                <h3 class="font-bold text-[17px] tracking-tight">Perbarui Data Barang</h3>
                <button type="button" @click="showEditModal = false" class="w-9 h-9 rounded-lg text-white/80 hover:text-white hover:bg-white/10 flex items-center justify-center" aria-label="Tutup">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/>
                    </svg>
                </button>
            </div>

            <form :action="'{{ url('seller/products') }}/' + editProduct.id + '/update'" method="POST" class="p-5 overflow-y-auto space-y-3.5">
                @csrf
                <div>
                    <label class="block font-semibold text-[14px] text-[#171717] mb-1.5">Nama Barang</label>
                    <input type="text" name="name" x-model="editProduct.name" required class="w-full h-11 bg-[#F7F7F5] border border-neutral-300 px-3.5 rounded-lg font-medium text-[15px] text-[#171717] focus:bg-white focus:border-[#1a4734] focus:outline-none">
                </div>
                <div>
                    <label class="block font-semibold text-[14px] text-[#171717] mb-1.5">Kategori</label>
                    <select name="category" x-model="editProduct.category" required class="w-full h-11 bg-[#F7F7F5] border border-neutral-300 px-3.5 rounded-lg font-medium text-[15px] text-[#171717] focus:bg-white focus:border-[#1a4734] focus:outline-none">
                        @foreach($categories as $cat)
                            <option value="{{ $cat }}">{{ $cat }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label class="block font-semibold text-[14px] text-[#171717] mb-1.5">Harga (Rp)</label>
                        <input type="number" name="price" x-model="editProduct.price" required min="100" class="w-full h-11 bg-[#F7F7F5] border border-neutral-300 px-3.5 rounded-lg font-bold text-[16px] text-[#e90c00] tabular-nums focus:bg-white focus:border-[#1a4734] focus:outline-none">
                    </div>
                    <div>
                        <label class="block font-semibold text-[14px] text-[#171717] mb-1.5">Jumlah Stok</label>
                        <input type="number" name="stock" x-model="editProduct.stock" required min="0" class="w-full h-11 bg-[#F7F7F5] border border-neutral-300 px-3.5 rounded-lg font-bold text-[16px] text-[#171717] tabular-nums focus:bg-white focus:border-[#1a4734] focus:outline-none">
                    </div>
                </div>
                <div>
                    <label class="block font-semibold text-[14px] text-[#171717] mb-1.5">URL Foto Produk</label>
                    <input type="url" name="image_url" x-model="editProduct.image_url" class="w-full h-11 bg-[#F7F7F5] border border-neutral-300 px-3.5 rounded-lg text-[14px] text-[#171717] focus:bg-white focus:border-[#1a4734] focus:outline-none">
                </div>
                <div>
                    <label class="block font-semibold text-[14px] text-[#171717] mb-1.5">Deskripsi Singkat</label>
                    <textarea name="description" x-model="editProduct.description" rows="2" class="w-full bg-[#F7F7F5] border border-neutral-300 p-3 rounded-lg text-[14px] text-[#171717] focus:bg-white focus:border-[#1a4734] focus:outline-none"></textarea>
                </div>

                <div class="pt-2 flex gap-2.5">
                    <button type="submit" class="flex-1 bg-[#418b24] text-white min-h-[46px] py-2.5 px-4 rounded-lg font-semibold text-[15px] hover:opacity-95 active:scale-[0.99] transition-all">
                        Perbarui Barang
                    </button>
                    <button type="button" @click="showEditModal = false" class="bg-neutral-100 border border-neutral-300 text-[#171717] px-4 min-h-[46px] py-2.5 rounded-lg font-semibold text-[14px] hover:bg-neutral-200">
                        Batal
                    </button>
                </div>
            </form>
        </div>
    </div>

</div>
@endsection
