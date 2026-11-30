<script lang="ts">
    let {
        primary,
        orderNotes = $bindable(),
        isFoodPickMode = false,
    }: {
        primary: string;
        orderNotes: string;
        isFoodPickMode?: boolean;
    } = $props();
</script>

<div
    class="bg-white rounded-2xl shadow-sm border border-slate-200/80 overflow-hidden"
>
    <div class="py-3.5 px-4 flex items-center justify-between border-b border-slate-100 bg-slate-50/60">
        <div class="flex items-center gap-2.5">
            <div
                class="w-8 h-8 rounded-lg flex items-center justify-center shrink-0"
                style="background-color: {primary}18; color: {primary};"
            >
                <i class="ti {isFoodPickMode ? 'ti-chef-hat' : 'ti-notes'} text-base"></i>
            </div>
            <div>
                <h2 class="font-bold text-slate-900 text-sm leading-tight">
                    {isFoodPickMode ? 'Catatan Dapur & Koki' : 'Catatan Pesanan'}
                </h2>
                <p class="text-[11px] text-slate-500 mt-0.5">
                    {isFoodPickMode ? 'Permintaan khusus racikan atau kemasan hidangan' : 'Catatan untuk penjual'}
                </p>
            </div>
        </div>
        <span class="text-[11px] font-semibold text-slate-400">Opsional</span>
    </div>
    <div class="p-4">
        <textarea
            bind:value={orderNotes}
            rows="2"
            placeholder={isFoodPickMode
                ? 'Contoh: Jangan terlalu pedas, kuah & sambal dipisah, minta sendok ekstra...'
                : 'Tambahkan catatan untuk penjual (opsional)...'}
            class="w-full p-3 text-xs border border-slate-200 rounded-xl focus:outline-none focus:ring-2 bg-white font-medium text-slate-800 transition"
            style="--tw-ring-color: {primary};"
        ></textarea>
    </div>
</div>
