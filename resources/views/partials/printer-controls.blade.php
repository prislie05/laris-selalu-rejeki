<!-- Bar Status Koneksi Printer (Bluetooth Print / Kabel Print) -->
<div class="bg-white rounded-xl border border-neutral-200 p-3.5 space-y-2.5">
    <div class="flex items-start justify-between gap-2.5">
        <div class="flex items-start gap-2.5 min-w-0">
            <span
                class="w-9 h-9 rounded-lg flex items-center justify-center flex-shrink-0"
                :class="printerConnected ? 'bg-[#418b24] text-white' : 'bg-[#f9dd9c] text-[#1a4734]'"
            >
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="1.75" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z"/>
                </svg>
            </span>
            <div class="min-w-0">
                <div class="flex flex-wrap items-center gap-1.5">
                    <span class="font-bold text-[14px] text-[#1a4734]">Printer Struk</span>
                    <span
                        class="px-2 py-0.5 rounded-md text-[11px] font-bold uppercase tracking-wide"
                        :class="printerConnected ? 'bg-[#418b24] text-white' : 'bg-[#870903]/10 text-[#870903]'"
                        x-text="printerConnected ? 'Tersambung' : 'Belum Tersambung'"
                    ></span>
                </div>
                <p class="text-[12px] text-neutral-600 leading-snug mt-0.5 break-words" x-show="printerConnected" x-cloak>
                    Aktif: <strong class="text-[#171717]" x-text="printerName"></strong> &mdash; struk siap langsung di-download &amp; cetak.
                </p>
                <p class="text-[12px] text-neutral-500 leading-snug mt-0.5" x-show="!printerConnected">
                    Sambungkan Bluetooth Print / Kabel Print agar struk bisa langsung di-download.
                </p>
            </div>
        </div>

        <button
            type="button"
            x-show="printerConnected"
            x-cloak
            @click="disconnectPrinter()"
            class="text-[12px] font-bold text-[#870903] bg-[#870903]/10 hover:bg-[#870903]/15 px-2.5 min-h-[34px] rounded-lg flex-shrink-0"
        >
            Putus
        </button>
    </div>

    <div class="flex flex-wrap gap-2" x-show="!printerConnected">
        <button
            type="button"
            @click="connectBluetooth()"
            class="flex-1 min-w-[125px] bg-[#1a4734] text-white hover:opacity-95 active:scale-[0.99] px-3 min-h-[38px] rounded-lg font-semibold text-[12px] inline-flex items-center justify-center gap-1.5 transition-all"
        >
            <svg class="w-4 h-4 text-[#f9dd9c] flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="1.85" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" d="M6.5 6.5l11 11L12 22V2l5.5 4.5-11 11"/>
            </svg>
            <span>Bluetooth Print</span>
        </button>

        <button
            type="button"
            @click="connectCable()"
            class="flex-1 min-w-[125px] bg-[#418b24] text-white hover:opacity-95 active:scale-[0.99] px-3 min-h-[38px] rounded-lg font-semibold text-[12px] inline-flex items-center justify-center gap-1.5 transition-all"
        >
            <svg class="w-4 h-4 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="1.85" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" d="M12 2v14m0-14l-3 3m3-3l3 3M9 12H6a2 2 0 01-2-2V8m8 4h3a2 2 0 002-2V8m-5 8v4m-3 0h6"/>
            </svg>
            <span>Kabel Print</span>
        </button>

        <button
            type="button"
            @click="openPrinterModal()"
            class="bg-[#f9dd9c] text-[#1a4734] hover:opacity-95 px-3 min-h-[38px] rounded-lg font-bold text-[12px] inline-flex items-center justify-center"
            title="Mode Printer Perangkat OS"
        >
            Printer OS
        </button>
    </div>

    <div
        x-cloak
        x-show="printerFeedback !== ''"
        class="px-3 py-2 rounded-lg text-[12px] font-semibold flex items-center justify-between gap-2"
        :class="printerFeedbackType === 'error' ? 'bg-[#870903]/10 text-[#870903]' : (printerFeedbackType === 'success' ? 'bg-[#418b24]/15 text-[#1a4734]' : 'bg-neutral-100 text-neutral-700')"
    >
        <span class="break-words" x-text="printerFeedback"></span>
        <button type="button" @click="printerFeedback = ''" class="text-xs font-bold opacity-70 hover:opacity-100 px-1" aria-label="Tutup pesan">&times;</button>
    </div>
</div>

<!-- Modal Hubungkan Bluetooth / Kabel Print -->
<div
    x-cloak
    x-show="printerModal"
    class="fixed inset-0 z-50 flex items-center justify-center bg-black/55 px-4 py-6"
    @click.self="printerModal = false"
>
    <div class="bg-white border border-neutral-200 w-full max-w-[420px] rounded-xl overflow-hidden text-[#171717]">
        <div class="bg-[#1a4734] text-white px-5 py-4 flex items-center justify-between">
            <h3 class="font-bold text-[16px] tracking-tight flex items-center gap-2">
                <svg class="w-5 h-5 text-[#f9dd9c]" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="1.75" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z"/>
                </svg>
                <span>Sambungkan Printer Struk</span>
            </h3>
            <button type="button" @click="printerModal = false" class="w-9 h-9 rounded-lg text-white/80 hover:text-white hover:bg-white/10 flex items-center justify-center" aria-label="Tutup">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/>
                </svg>
            </button>
        </div>

        <div class="p-5 space-y-3.5">
            <div class="bg-[#f9dd9c]/35 border border-[#1a4734]/15 rounded-xl p-3.5 text-[13px] text-[#171717] leading-relaxed">
                <p class="font-bold text-[#1a4734] mb-1" x-show="pendingReceipt">
                    Struk #<span x-text="pendingReceipt ? pendingReceipt.order.order_number : ''"></span> siap di-download
                </p>
                <p>Hubungkan ke <strong>Bluetooth Print</strong> atau <strong>Kabel Print</strong> terlebih dahulu agar struk bisa langsung di-download dan dicetak.</p>
            </div>

            <div
                x-cloak
                x-show="printerFeedback !== ''"
                class="px-3.5 py-2.5 rounded-lg text-[13px] font-medium"
                :class="printerFeedbackType === 'error' ? 'bg-[#870903]/10 text-[#870903] border border-[#870903]/25' : 'bg-[#418b24]/15 text-[#1a4734]'"
                x-text="printerFeedback"
            ></div>

            <div class="space-y-2.5">
                <button
                    type="button"
                    @click="connectBluetooth()"
                    class="w-full bg-[#1a4734] text-white min-h-[46px] py-2.5 px-4 rounded-lg font-bold text-[14px] flex items-center justify-center gap-2 hover:opacity-95 active:scale-[0.99] transition-all"
                >
                    <svg class="w-5 h-5 text-[#f9dd9c] flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="1.85" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M6.5 6.5l11 11L12 22V2l5.5 4.5-11 11"/>
                    </svg>
                    <span>Sambungkan Bluetooth Print</span>
                </button>

                <button
                    type="button"
                    @click="connectCable()"
                    class="w-full bg-[#418b24] text-white min-h-[46px] py-2.5 px-4 rounded-lg font-bold text-[14px] flex items-center justify-center gap-2 hover:opacity-95 active:scale-[0.99] transition-all"
                >
                    <svg class="w-5 h-5 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="1.85" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 2v14m0-14l-3 3m3-3l3 3M9 12H6a2 2 0 01-2-2V8m8 4h3a2 2 0 002-2V8m-5 8v4m-3 0h6"/>
                    </svg>
                    <span>Sambungkan Kabel Print (USB / Serial)</span>
                </button>

                <button
                    type="button"
                    @click="connectSystemPrinter('Bluetooth / Kabel Perangkat (OS)')"
                    class="w-full bg-[#f9dd9c] text-[#1a4734] min-h-[46px] py-2.5 px-4 rounded-lg font-bold text-[14px] flex items-center justify-center gap-2 hover:opacity-95 active:scale-[0.99] transition-all"
                >
                    <svg class="w-5 h-5 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="1.85" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/>
                    </svg>
                    <span>Sudah Tersambung ke Bluetooth / Kabel Perangkat</span>
                </button>
            </div>

            <button
                type="button"
                @click="printerModal = false"
                class="w-full bg-neutral-100 border border-neutral-300 text-[#171717] min-h-[42px] py-2 px-4 rounded-lg font-semibold text-[13px] hover:bg-neutral-200"
            >
                Batal
            </button>
        </div>
    </div>
</div>
