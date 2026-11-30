<script lang="ts">
    let {
        primary,
        guestName = $bindable(),
        guestPhone = $bindable(),
        guestEmail = $bindable(),
    }: {
        primary: string;
        guestName: string;
        guestPhone: string;
        guestEmail: string;
    } = $props();
</script>

<div
    class="bg-white rounded-2xl shadow-sm border border-slate-200/80 overflow-hidden"
>
    <div
        class="py-3.5 px-4 flex items-center justify-between border-b border-slate-100 bg-slate-50/60"
    >
        <div class="flex items-center gap-2.5">
            <div
                class="w-8 h-8 rounded-lg flex items-center justify-center shrink-0"
                style="background-color: {primary}18; color: {primary};"
            >
                <i class="ti ti-user-check text-base"></i>
            </div>
            <div>
                <h2 class="font-bold text-slate-900 text-sm leading-tight">Informasi Pemesan</h2>
                <p class="text-[11px] text-slate-500 mt-0.5">Data kontak untuk konfirmasi & pengambilan pesanan</p>
            </div>
        </div>
    </div>
    <div class="p-4 space-y-3.5">
        <div class="grid grid-cols-1 md:grid-cols-2 gap-3.5">
            <div>
                <label class="block text-xs font-bold text-slate-700 mb-1.5">
                    Nama Lengkap <span class="text-rose-500">*</span>
                </label>
                <div class="relative">
                    <i
                        class="ti ti-user absolute left-3 top-1/2 -translate-y-1/2 text-slate-400 text-base pointer-events-none"
                    ></i>
                    <input
                        type="text"
                        bind:value={guestName}
                        placeholder="Ketik nama lengkap Anda..."
                        class="w-full pl-9 pr-3 py-2.5 rounded-xl border border-slate-200 text-xs font-medium focus:outline-none focus:ring-2 bg-white transition"
                        style="--tw-ring-color: {primary};"
                        required
                    />
                </div>
            </div>

            <div>
                <label class="block text-xs font-bold text-slate-700 mb-1.5">
                    Nomor WhatsApp / HP <span class="text-rose-500">*</span>
                </label>
                <div class="relative">
                    <i
                        class="ti ti-brand-whatsapp absolute left-3 top-1/2 -translate-y-1/2 text-emerald-600 text-base pointer-events-none"
                    ></i>
                    <input
                        type="tel"
                        bind:value={guestPhone}
                        placeholder="Contoh: 081234567890"
                        class="w-full pl-9 pr-3 py-2.5 rounded-xl border border-slate-200 text-xs font-medium focus:outline-none focus:ring-2 bg-white transition"
                        style="--tw-ring-color: {primary};"
                        required
                    />
                </div>
            </div>

            <div class="md:col-span-2">
                <label class="block text-xs font-bold text-slate-700 mb-1.5">
                    Alamat Email <span class="text-rose-500">*</span>
                </label>
                <div class="relative">
                    <i
                        class="ti ti-mail absolute left-3 top-1/2 -translate-y-1/2 text-slate-400 text-base pointer-events-none"
                    ></i>
                    <input
                        type="email"
                        bind:value={guestEmail}
                        placeholder="Contoh: nama@gmail.com"
                        class="w-full pl-9 pr-3 py-2.5 rounded-xl border border-slate-200 text-xs font-medium focus:outline-none focus:ring-2 bg-white transition"
                        style="--tw-ring-color: {primary};"
                        required
                    />
                </div>
                <p
                    class="text-[11px] text-slate-500 mt-2 flex items-center gap-1.5 font-medium"
                >
                    <i class="ti ti-shield-check text-emerald-600 text-sm"></i>
                    Bukti transaksi dan kode pengambilan akan dikirimkan ke kontak di atas.
                </p>
            </div>
        </div>
    </div>
</div>
