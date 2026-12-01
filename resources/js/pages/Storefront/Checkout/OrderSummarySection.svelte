<script lang="ts">
    let {
        primary,
        subtotal,
        discountAmount,
        coinDiscountAmount,
        isDigitalOnly,
        selectedShipping,
        shippingFee,
        shippingDiscount,
        adminFee,
        applicationFee,
        activeAdditionalCosts,
        grandTotal,
        isCheckoutLocked,
        checkoutLockedMessage,
        isStoreOpen,
        isSubmitting,
        isCheckoutDisabled,
        fmt,
        submitCheckout,
        isFoodPickMode = false,
        isWarisSelected = false,
    }: {
        primary: string;
        subtotal: number;
        discountAmount: number;
        coinDiscountAmount: number;
        isDigitalOnly: boolean;
        selectedShipping: any;
        shippingFee: number;
        shippingDiscount: number;
        adminFee: number;
        applicationFee: number;
        activeAdditionalCosts: any[];
        grandTotal: number;
        isCheckoutLocked: boolean;
        checkoutLockedMessage: string;
        isStoreOpen: boolean;
        isSubmitting: boolean;
        isCheckoutDisabled: boolean;
        fmt: (value: number) => string;
        submitCheckout: () => void;
        isFoodPickMode?: boolean;
        isWarisSelected?: boolean;
    } = $props();
</script>

<div
    class="bg-white rounded-2xl shadow-sm border border-slate-200/80 overflow-hidden lg:sticky lg:top-20"
>
    <div class="py-3.5 px-4 flex items-center justify-between border-b border-slate-100 bg-slate-50/60">
        <div class="flex items-center gap-2.5">
            <div
                class="w-8 h-8 rounded-lg flex items-center justify-center shrink-0"
                style="background-color: {primary}18; color: {primary};"
            >
                <i class="ti ti-receipt text-base"></i>
            </div>
            <div>
                <h2 class="font-bold text-slate-900 text-sm leading-tight">Ringkasan Pembayaran</h2>
                <p class="text-[11px] text-slate-500 mt-0.5">Rincian tagihan pesanan</p>
            </div>
        </div>
    </div>
    <div class="p-4">
        <div class="space-y-2 text-sm">
            <div class="flex justify-between">
                <span class="text-slate-600">{isFoodPickMode ? 'Subtotal Menu' : 'Subtotal Produk'}</span>
                <span class="font-semibold text-slate-800">{fmt(subtotal)}</span
                >
            </div>
            {#if discountAmount > 0}
                <div class="flex justify-between text-green-600">
                    <span>Diskon Voucher</span>
                    <span class="font-semibold">-{fmt(discountAmount)}</span>
                </div>
            {/if}
            {#if coinDiscountAmount > 0}
                <div class="flex justify-between text-emerald-600">
                    <span>Potongan Poin Saya</span>
                    <span class="font-semibold">-{fmt(coinDiscountAmount)}</span
                    >
                </div>
            {/if}
            {#if isFoodPickMode}
                <div class="flex justify-between items-center text-xs">
                    <span class="text-slate-600">Ongkir (Ambil di Resto)</span>
                    <span class="font-bold text-emerald-600">Gratis (Rp 0)</span>
                </div>
            {:else if !isDigitalOnly}
                <div class="flex justify-between">
                    <div class="flex items-center gap-1 group relative">
                        <span class="text-slate-600">Ongkos Kirim</span>
                        <i
                            class="ti ti-info-circle text-[10px] text-slate-400 cursor-help"
                        ></i>
                        <div
                            class="absolute bottom-full left-0 mb-1 hidden group-hover:block z-50 w-48 bg-slate-850 text-white text-[10px] rounded-lg p-2 shadow-lg leading-relaxed font-normal normal-case"
                        >
                            Biaya pengiriman barang berdasarkan lokasi dan kurir
                            pilihan Anda.
                        </div>
                    </div>
                    <span class="font-semibold {selectedShipping && shippingFee === 0 ? 'text-emerald-600 font-bold' : 'text-slate-800'}"
                        >{selectedShipping ? (shippingFee === 0 ? 'Gratis' : fmt(shippingFee)) : '-'}</span
                    >
                </div>
                {#if shippingDiscount > 0}
                    <div class="flex justify-between text-green-600">
                        <span>Gratis Ongkir</span>
                        <span class="font-semibold"
                            >-{fmt(shippingDiscount)}</span
                        >
                    </div>
                {/if}
            {/if}
            {#if adminFee > 0}
                <div class="flex justify-between">
                    <div class="flex items-center gap-1 group relative">
                        <span class="text-slate-600">Biaya Admin</span>
                        <i
                            class="ti ti-info-circle text-[10px] text-slate-400 cursor-help"
                        ></i>
                        <div
                            class="absolute bottom-full left-0 mb-1 hidden group-hover:block z-50 w-48 bg-slate-850 text-white text-[10px] rounded-lg p-2 shadow-lg leading-relaxed font-normal normal-case"
                        >
                            Biaya administrasi metode pembayaran yang Anda
                            pilih.
                        </div>
                    </div>
                    <span class="font-semibold text-slate-800"
                        >{fmt(adminFee)}</span
                    >
                </div>
            {/if}
            {#if applicationFee > 0}
                <div class="flex justify-between">
                    <div class="flex items-center gap-1 group relative">
                        <span class="text-slate-600">Biaya Aplikasi</span>
                        <i
                            class="ti ti-info-circle text-[10px] text-slate-400 cursor-help"
                        ></i>
                        <div
                            class="absolute bottom-full left-0 mb-1 hidden group-hover:block z-50 w-48 bg-slate-850 text-white text-[10px] rounded-lg p-2 shadow-lg leading-relaxed font-normal normal-case"
                        >
                            Biaya layanan platform untuk pemeliharaan sistem.
                        </div>
                    </div>
                    <span class="font-semibold text-slate-800"
                        >{fmt(applicationFee)}</span
                    >
                </div>
            {/if}
            {#each activeAdditionalCosts as cost (cost.id)}
                {#if Number(cost.value) > 0}
                    <div class="flex justify-between">
                        <div class="flex items-center gap-1 group relative">
                            <span class="text-slate-600">{cost.name}</span>
                            <i
                                class="ti ti-info-circle text-[10px] text-slate-400 cursor-help"
                            ></i>
                            <div
                                class="absolute bottom-full left-0 mb-1 hidden group-hover:block z-50 w-48 bg-slate-850 text-white text-[10px] rounded-lg p-2 shadow-lg leading-relaxed font-normal normal-case"
                            >
                                Biaya operasional tambahan: {cost.name}.
                            </div>
                        </div>
                        <span class="font-semibold text-slate-800"
                            >{fmt(Number(cost.value))}</span
                        >
                    </div>
                {/if}
            {/each}
            {#if isWarisSelected}
                <div class="flex justify-between items-center gap-2 rounded-lg bg-blue-50/75 border border-blue-100 px-2.5 py-2 text-xs text-blue-900">
                    <div class="flex items-center gap-1.5 min-w-0">
                        <i class="ti ti-sparkles text-blue-600 text-sm shrink-0"></i>
                        <span class="font-medium truncate">Kode Unik (3 Angka Acak)</span>
                    </div>
                    <span class="font-bold text-blue-700 shrink-0 whitespace-nowrap">+ Rp 100 – Rp 999</span>
                </div>
            {/if}
            <div class="border-t border-slate-100 pt-2 flex justify-between">
                <span class="font-bold text-slate-800">Total</span>
                <span class="font-black text-lg" style="color:{primary}"
                    >{fmt(grandTotal)}</span
                >
            </div>
            {#if isWarisSelected}
                <p class="text-[11px] text-slate-500 leading-relaxed">
                    * Tagihan QRIS akhir otomatis ditambah biaya kode unik 3 angka (Rp 100–Rp 999) saat pesanan dibuat.
                </p>
            {/if}
        </div>

        {#if isCheckoutLocked}
            <div
                class="bg-red-50/80 border border-red-200/60 rounded-xl p-3 flex gap-3 items-start mt-4 mb-2 text-left"
            >
                <div
                    class="w-8 h-8 rounded-full bg-red-100 flex items-center justify-center shrink-0 mt-0.5"
                >
                    <i class="ti ti-lock text-red-600 text-lg"></i>
                </div>
                <div class="min-w-0">
                    <h4
                        class="font-bold text-red-800 text-[11px] uppercase tracking-tight"
                    >
                        Checkout Tidak Tersedia
                    </h4>
                    <p
                        class="text-[9px] text-red-700 font-semibold mt-1 leading-snug"
                    >
                        {checkoutLockedMessage}
                    </p>
                </div>
            </div>
        {:else if !isStoreOpen}
            <div
                class="bg-amber-50/80 border border-amber-200/60 rounded-xl p-3 flex gap-3 items-start mt-4 mb-2 text-left"
            >
                <div
                    class="w-8 h-8 rounded-full bg-amber-100 flex items-center justify-center shrink-0 mt-0.5"
                >
                    <i class="ti ti-clock-pause text-amber-600 text-lg"></i>
                </div>
                <div class="min-w-0">
                    <h4
                        class="font-bold text-amber-800 text-[11px] uppercase tracking-tight"
                    >
                        Toko Sedang Tutup
                    </h4>
                    <p
                        class="text-[9px] text-amber-700 font-semibold mt-1 leading-snug"
                    >
                        Mohon maaf, proses pesanan dinonaktifkan sementara.
                    </p>
                </div>
            </div>
        {/if}
        <button
            onclick={submitCheckout}
            disabled={isCheckoutDisabled}
            class="hidden lg:flex w-full mt-4 items-center justify-center gap-2 px-6 py-3 rounded-xl font-bold text-white transition disabled:opacity-50 disabled:cursor-not-allowed"
            style="background:linear-gradient(to right, {primary}, {primary})"
        >
            {#if isSubmitting}
                <i class="ti ti-loader-2 animate-spin"></i>
                Memproses...
            {:else}
                <i class="ti ti-shopping-cart-check"></i>
                Pilih Menu
            {/if}
        </button>
    </div>
</div>
