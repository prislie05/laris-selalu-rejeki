@props([
    'compact' => false,
])

@php
    $paymentOptions = [
        ['value' => 'qris', 'label' => 'QRIS', 'desc' => 'Scan QR Toko'],
        ['value' => 'cash', 'label' => 'Tunai', 'desc' => 'Bayar di Toko'],
        ['value' => 'transfer', 'label' => 'Transfer', 'desc' => 'Bank / Seller'],
    ];
@endphp

<div class="space-y-3">
    <div>
        <label class="block text-[14px] font-semibold text-[#171717] mb-1.5">Metode Pembayaran</label>
        <div class="grid grid-cols-3 gap-2">
            @foreach($paymentOptions as $opt)
                <label
                    class="border rounded-lg min-h-[54px] px-2.5 py-2 flex flex-col justify-center cursor-pointer transition-colors"
                    :class="paymentMethod === '{{ $opt['value'] }}' ? 'border-[#418b24] bg-[#418b24]/[0.08] text-[#1a4734]' : 'border-neutral-300 bg-[#F7F7F5] text-[#171717] hover:border-[#1a4734]/40'"
                >
                    <div class="flex items-center gap-1.5">
                        <input
                            type="radio"
                            name="payment_method"
                            value="{{ $opt['value'] }}"
                            x-model="paymentMethod"
                            class="w-4 h-4 accent-[#418b24] flex-shrink-0"
                        >
                        <span class="text-[13px] font-bold leading-none">{{ $opt['label'] }}</span>
                    </div>
                    <span class="text-[11px] font-medium text-neutral-500 mt-1 pl-5 leading-tight">{{ $opt['desc'] }}</span>
                </label>
            @endforeach
        </div>
    </div>

    <div x-show="paymentMethod === 'qris'" x-cloak>
        <x-qris-payment-panel role="user" :compact="$compact" />
    </div>
</div>
