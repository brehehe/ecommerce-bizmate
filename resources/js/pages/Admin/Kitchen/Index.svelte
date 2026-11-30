<script lang="ts">
    import { page, router } from '@inertiajs/svelte';
    import AdminLayout from '@/components/layouts/AdminLayout.svelte';
    import OrderItemModifiers from '@/components/Storefront/OrderItemModifiers.svelte';
    import { updateStatus as updateKitchenStatusRoute } from '@/routes/admin/kitchen';
    import { showToast } from '@/utils/toast';
    import { onMount, onDestroy } from 'svelte';

    let {
        tickets = {
            pesanan_masuk: [],
            dimasak: [],
            siap_diambil: [],
            selesai: [],
        },
        counts = {
            incoming: 0,
            cooking: 0,
            ready: 0,
            completed: 0,
            total_active: 0,
        },
        isSeller = false,
        selectedRestoId = null,
        restos = [],
        storeName = 'Bizmate Resto',
        filters = {
            date_filter: 'semua',
            search: '',
        },
    } = $props();

    const primary = $derived(
        (page.props as any).theme?.primary_color ?? '#0c4cb4',
    );
    const secondary = $derived(
        (page.props as any).theme?.secondary_color ?? '#fa7315',
    );

    let currentTime = $state('');
    let processingTicketId = $state<string | null>(null);
    let activeFilter = $state('hari_ini');
    let searchQuery = $state('');
    let autoRefreshTimer: any = null;
    let clockTimer: any = null;

    const updateClock = () => {
        const now = new Date();
        currentTime =
            now.toLocaleTimeString('id-ID', {
                hour: '2-digit',
                minute: '2-digit',
                second: '2-digit',
            }) + ' WIB';
    };

    onMount(() => {
        updateClock();
        clockTimer = setInterval(updateClock, 1000);

        // Otomatis membaca & memperbarui tiket pesanan baru setiap 10 detik secara senyap
        autoRefreshTimer = setInterval(() => {
            router.reload({
                only: ['tickets', 'counts'],
                preserveScroll: true,
                preserveState: true,
            });
        }, 10000);

        // Jika koneksi WebSocket Echo tersedia, dengarkan event pesanan lunas secara instan
        if (typeof window !== 'undefined' && (window as any).Echo) {
            try {
                (window as any).Echo.channel('orders').listen(
                    '.OrderPaid',
                    () => {
                        router.reload({
                            only: ['tickets', 'counts'],
                            preserveScroll: true,
                            preserveState: true,
                        });
                    },
                );
            } catch {
                // Gunakan auto-polling 10 detik
            }
        }
    });

    onDestroy(() => {
        if (clockTimer) clearInterval(clockTimer);
        if (autoRefreshTimer) clearInterval(autoRefreshTimer);
    });

    const updateKitchenStatus = (transactionId: string, nextStatus: string) => {
        processingTicketId = transactionId;
        router.post(
            updateKitchenStatusRoute.url({ transaction: transactionId }),
            { kitchen_status: nextStatus },
            {
                preserveScroll: true,
                onSuccess: () => {
                    processingTicketId = null;
                    showToast(
                        'Status tiket berhasil diperbarui!',
                        'success',
                        'top',
                    );
                },
                onError: (err) => {
                    processingTicketId = null;
                    const msg =
                        Object.values(err)[0] || 'Gagal memperbarui status';
                    showToast(msg as string, 'error', 'top');
                },
            },
        );
    };

    const manualRefresh = () => {
        router.reload({
            only: ['tickets', 'counts'],
            onSuccess: () =>
                showToast('Data tiket dapur diperbarui', 'info', 'top'),
        });
    };

    const printTicket = (ticketId: string) => {
        window.open(
            `/admin/kitchen/${ticketId}/print?format=58mm&type=kitchen`,
            '_blank',
        );
    };

    const sendWhatsAppReadyNotice = (ticket: any) => {
        if (!ticket.customer_phone) {
            showToast(
                'Nomor WhatsApp pelanggan tidak tersedia',
                'warning',
                'top',
            );
            return;
        }
        let phone = ticket.customer_phone.replace(/\D/g, '');
        if (phone.startsWith('0')) phone = '62' + phone.substring(1);

        const text = encodeURIComponent(
            `Halo kak ${ticket.customer_name}, pesanan makanan Anda (Kode: #${ticket.short_code || ticket.transaction_number}) di *${ticket.resto_name || storeName}* sudah matang dan siap diambil di outlet resto! Silakan merapat untuk menikmati hidangan hangat dari kami. Terima kasih! 🙏🍲`,
        );
        window.open(`https://wa.me/${phone}?text=${text}`, '_blank');
    };

    // Calculate total today & future counts
    const allActiveTickets = $derived([
        ...(tickets.pesanan_masuk || []),
        ...(tickets.dimasak || []),
        ...(tickets.siap_diambil || []),
    ]);

    const todayCount = $derived(
        allActiveTickets.filter((t) => t.is_today).length,
    );

    const futureCount = $derived(
        allActiveTickets.filter((t) => {
            const todayStr = new Date().toISOString().slice(0, 10);
            return t.scheduled_date && t.scheduled_date > todayStr;
        }).length,
    );

    // Live reactive filtering for quick responsive operation
    const filterTicketList = (list: any[]) => {
        return list.filter((ticket) => {
            // Date filter
            if (activeFilter === 'hari_ini' && !ticket.is_today) {
                return false;
            }
            if (activeFilter === 'mendatang') {
                const todayStr = new Date().toISOString().slice(0, 10);
                if (
                    !ticket.scheduled_date ||
                    ticket.scheduled_date <= todayStr
                ) {
                    return false;
                }
            }

            // Keyword Search (Name, Phone, Trx, Item Name)
            if (searchQuery.trim()) {
                const q = searchQuery.toLowerCase().trim();
                const matchName = ticket.customer_name
                    ?.toLowerCase()
                    .includes(q);
                const matchPhone = ticket.customer_phone
                    ?.toLowerCase()
                    .includes(q);
                const matchTrx = ticket.transaction_number
                    ?.toLowerCase()
                    .includes(q);
                const matchCode = ticket.short_code?.toLowerCase().includes(q);
                const matchItems = ticket.items?.some((i: any) =>
                    i.name?.toLowerCase().includes(q),
                );
                if (
                    !matchName &&
                    !matchPhone &&
                    !matchTrx &&
                    !matchCode &&
                    !matchItems
                ) {
                    return false;
                }
            }

            return true;
        });
    };

    const filteredTickets = $derived({
        pesanan_masuk: filterTicketList(tickets.pesanan_masuk || []),
        dimasak: filterTicketList(tickets.dimasak || []),
        siap_diambil: filterTicketList(tickets.siap_diambil || []),
        selesai: filterTicketList(tickets.selesai || []),
    });
</script>

<svelte:head>
    <title>Dapur & KDS — Admin</title>
</svelte:head>

<AdminLayout>
    <main class="w-full max-w-[1600px] mx-auto px-4 sm:px-6 py-6 space-y-5">
        <!-- Page Header -->
        <div
            class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between"
        >
            <div>
                <div class="flex items-center gap-2">
                    <h1 class="text-xl font-bold tracking-tight text-slate-900">
                        Kitchen Display System (KDS)
                    </h1>
                    <span
                        class="inline-flex items-center gap-1 rounded-full bg-emerald-50 border border-emerald-200 px-2.5 py-0.5 text-[11px] font-bold text-emerald-700"
                    >
                        <span class="relative flex h-2 w-2">
                            <span
                                class="absolute inline-flex h-full w-full animate-ping rounded-full bg-emerald-400 opacity-75"
                            ></span>
                            <span
                                class="relative inline-flex h-2 w-2 rounded-full bg-emerald-500"
                            ></span>
                        </span>
                        Live Dapur
                    </span>
                </div>
                <p class="mt-0.5 text-xs sm:text-sm text-slate-500">
                    Monitor antrean masak & utamakan jam pengambilan terdekat di
                    outlet resto
                </p>
            </div>

            <!-- Header Action Controls -->
            <div class="flex items-center flex-wrap gap-2.5">
                <!-- Clock Pill -->
                <div
                    class="inline-flex items-center gap-1.5 rounded-lg border border-slate-200 bg-white px-3 py-2 text-xs font-mono font-semibold text-slate-700 shadow-xs"
                >
                    <i class="ti ti-clock text-slate-400"></i>
                    {currentTime || '12:00:00 WIB'}
                </div>

                <!-- Refresh Button -->
                <button
                    type="button"
                    onclick={manualRefresh}
                    class="inline-flex items-center gap-1.5 rounded-lg border border-slate-200 bg-white px-3 py-2 text-xs font-semibold text-slate-700 shadow-xs hover:bg-slate-50 active:scale-95 transition-all cursor-pointer"
                    title="Segarkan Tiket"
                >
                    <i class="ti ti-refresh text-sm"></i>
                    <span>Segarkan</span>
                </button>

                <!-- Resto Filter (Super Admin) -->
                {#if !isSeller && restos.length > 0}
                    <div class="relative">
                        <select
                            value={selectedRestoId || ''}
                            onchange={(e) => {
                                const val = (e.target as HTMLSelectElement)
                                    .value;
                                router.get(
                                    '/admin/kitchen',
                                    val ? { resto_id: val } : {},
                                    { preserveState: true },
                                );
                            }}
                            class="h-9 rounded-lg border border-slate-200 bg-white px-3 pr-8 text-xs font-semibold text-slate-700 focus:border-slate-400 focus:outline-none transition-colors cursor-pointer"
                        >
                            <option value="">Semua Resto</option>
                            {#each restos as r}
                                <option value={r.id}>{r.name}</option>
                            {/each}
                        </select>
                    </div>
                {/if}
            </div>
        </div>

        <!-- Metric KPI Cards -->
        <div class="grid grid-cols-2 gap-3 sm:grid-cols-4">
            <!-- 1. Pesanan Baru -->
            <div
                class="rounded-xl border border-slate-200 bg-white p-3.5 sm:p-4 shadow-xs flex items-center justify-between"
            >
                <div>
                    <p
                        class="text-[11px] font-medium text-slate-500 uppercase tracking-wider"
                    >
                        Pesanan Masuk
                    </p>
                    <p
                        class="mt-1 text-2xl font-bold tracking-tight text-slate-900 tabular-nums"
                    >
                        {counts.incoming}
                    </p>
                </div>
                <div
                    class="flex h-10 w-10 items-center justify-center rounded-lg bg-amber-50 text-amber-600 border border-amber-100 text-lg"
                >
                    <i class="ti ti-inbox"></i>
                </div>
            </div>

            <!-- 2. Sedang Dimasak -->
            <div
                class="rounded-xl border border-slate-200 bg-white p-3.5 sm:p-4 shadow-xs flex items-center justify-between"
            >
                <div>
                    <p
                        class="text-[11px] font-medium text-slate-500 uppercase tracking-wider"
                    >
                        Sedang Dimasak
                    </p>
                    <p
                        class="mt-1 text-2xl font-bold tracking-tight text-slate-900 tabular-nums"
                    >
                        {counts.cooking}
                    </p>
                </div>
                <div
                    class="flex h-10 w-10 items-center justify-center rounded-lg bg-blue-50 text-blue-600 border border-blue-100 text-lg"
                >
                    <i class="ti ti-flame"></i>
                </div>
            </div>

            <!-- 3. Siap Diambil -->
            <div
                class="rounded-xl border border-slate-200 bg-white p-3.5 sm:p-4 shadow-xs flex items-center justify-between"
            >
                <div>
                    <p
                        class="text-[11px] font-medium text-slate-500 uppercase tracking-wider"
                    >
                        Siap Diambil
                    </p>
                    <p
                        class="mt-1 text-2xl font-bold tracking-tight text-slate-900 tabular-nums"
                    >
                        {counts.ready}
                    </p>
                </div>
                <div
                    class="flex h-10 w-10 items-center justify-center rounded-lg bg-emerald-50 text-emerald-600 border border-emerald-100 text-lg"
                >
                    <i class="ti ti-package"></i>
                </div>
            </div>

            <!-- 4. Selesai Hari Ini -->
            <div
                class="rounded-xl border border-slate-200 bg-white p-3.5 sm:p-4 shadow-xs flex items-center justify-between"
            >
                <div>
                    <p
                        class="text-[11px] font-medium text-slate-500 uppercase tracking-wider"
                    >
                        Selesai Hari Ini
                    </p>
                    <p
                        class="mt-1 text-2xl font-bold tracking-tight text-slate-900 tabular-nums"
                    >
                        {counts.completed}
                    </p>
                </div>
                <div
                    class="flex h-10 w-10 items-center justify-center rounded-lg bg-slate-100 text-slate-600 border border-slate-200 text-lg"
                >
                    <i class="ti ti-check"></i>
                </div>
            </div>
        </div>

        <!-- Filter & Search Toolbar (Utamakan Jam Terdekat & Antrean Hari Ini) -->
        <div
            class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 bg-white p-3 rounded-xl border border-slate-200 shadow-xs"
        >
            <!-- Filter Pills -->
            <div class="flex items-center gap-1.5 flex-wrap">
                <span
                    class="text-xs font-bold text-slate-500 mr-1 inline-flex items-center gap-1"
                >
                    <i class="ti ti-filter text-slate-400"></i>
                    Urutan:
                </span>
                <button
                    type="button"
                    onclick={() => (activeFilter = 'hari_ini')}
                    class="inline-flex items-center gap-1.5 rounded-lg px-3 py-1.5 text-xs font-bold transition-all cursor-pointer {activeFilter ===
                    'hari_ini'
                        ? 'bg-orange-600 text-white shadow-xs'
                        : 'bg-slate-100 text-slate-700 hover:bg-slate-200'}"
                >
                    <i class="ti ti-clock-check"></i>
                    <span>Hari Ini (Jam Terdekat)</span>
                    <span
                        class="ml-0.5 rounded-full px-1.5 py-0.5 text-[10px] tabular-nums {activeFilter ===
                        'hari_ini'
                            ? 'bg-orange-700 text-white'
                            : 'bg-slate-200 text-slate-700'}"
                    >
                        {todayCount}
                    </span>
                </button>

                <button
                    type="button"
                    onclick={() => (activeFilter = 'semua')}
                    class="inline-flex items-center gap-1.5 rounded-lg px-3 py-1.5 text-xs font-bold transition-all cursor-pointer {activeFilter ===
                    'semua'
                        ? 'bg-slate-900 text-white shadow-xs'
                        : 'bg-slate-100 text-slate-700 hover:bg-slate-200'}"
                >
                    <span>Semua Antrean</span>
                    <span
                        class="ml-0.5 rounded-full px-1.5 py-0.5 text-[10px] tabular-nums {activeFilter ===
                        'semua'
                            ? 'bg-slate-800 text-white'
                            : 'bg-slate-200 text-slate-700'}"
                    >
                        {counts.total_active}
                    </span>
                </button>

                <button
                    type="button"
                    onclick={() => (activeFilter = 'mendatang')}
                    class="inline-flex items-center gap-1.5 rounded-lg px-3 py-1.5 text-xs font-bold transition-all cursor-pointer {activeFilter ===
                    'mendatang'
                        ? 'bg-blue-600 text-white shadow-xs'
                        : 'bg-slate-100 text-slate-700 hover:bg-slate-200'}"
                >
                    <i class="ti ti-calendar"></i>
                    <span>Mendatang</span>
                    <span
                        class="ml-0.5 rounded-full px-1.5 py-0.5 text-[10px] tabular-nums {activeFilter ===
                        'mendatang'
                            ? 'bg-blue-700 text-white'
                            : 'bg-slate-200 text-slate-700'}"
                    >
                        {futureCount}
                    </span>
                </button>
            </div>

            <!-- Instant Search Box -->
            <div class="relative w-full sm:w-72">
                <div
                    class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-3 text-slate-400"
                >
                    <i class="ti ti-search text-sm"></i>
                </div>
                <input
                    type="text"
                    bind:value={searchQuery}
                    placeholder="Cari pemesan, item, atau kode..."
                    class="w-full rounded-lg border border-slate-200 bg-slate-50/60 py-1.5 pl-9 pr-8 text-xs font-medium text-slate-800 placeholder-slate-400 focus:border-slate-400 focus:bg-white focus:outline-none transition-colors"
                />
                {#if searchQuery}
                    <button
                        type="button"
                        onclick={() => (searchQuery = '')}
                        class="absolute inset-y-0 right-0 flex items-center pr-2.5 text-slate-400 hover:text-slate-600 cursor-pointer"
                        aria-label="Hapus pencarian"
                    >
                        <i class="ti ti-x text-xs"></i>
                    </button>
                {/if}
            </div>
        </div>

        <!-- Kanban Board Pipeline -->
        <div
            class="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-4 gap-4 items-start"
        >
            <!-- KOLOM 1: PESANAN MASUK -->
            <div
                class="rounded-xl border border-slate-200 bg-slate-50/70 p-3.5 flex flex-col min-h-[550px]"
            >
                <div
                    class="flex items-center justify-between pb-3 mb-3 border-b border-slate-200"
                >
                    <div class="flex items-center gap-2">
                        <i class="ti ti-inbox text-amber-600 text-base"></i>
                        <span class="text-sm font-bold text-slate-900"
                            >Pesanan Masuk</span
                        >
                        <span
                            class="rounded-full bg-amber-100 px-2 py-0.5 text-xs font-bold text-amber-800 tabular-nums"
                        >
                            {filteredTickets.pesanan_masuk.length}
                        </span>
                    </div>
                    <span
                        class="text-[10px] font-semibold text-slate-400 uppercase tracking-wider"
                        >Antrean</span
                    >
                </div>

                <div class="space-y-3 flex-1 overflow-y-auto">
                    {#if filteredTickets.pesanan_masuk.length === 0}
                        <div
                            class="text-center py-16 text-slate-400 text-xs italic"
                        >
                            {#if activeFilter === 'hari_ini' && counts.incoming > 0}
                                Tidak ada pesanan masuk untuk hari ini.
                                <button
                                    type="button"
                                    onclick={() => (activeFilter = 'semua')}
                                    class="block mx-auto mt-2 text-xs font-bold text-orange-600 hover:underline cursor-pointer"
                                >
                                    Lihat Semua Antrean ({counts.incoming})
                                </button>
                            {:else}
                                Tidak ada antrean pesanan masuk
                            {/if}
                        </div>
                    {/if}

                    {#each filteredTickets.pesanan_masuk as ticket}
                        <!-- Ticket Card Sesuai Hirarki Pengambilan (Terpisah Atas-Bawah Bebas Tumpang Tindih) -->
                        <div
                            class="rounded-xl border border-slate-200 bg-white p-3.5 shadow-xs hover:border-slate-300 transition-all space-y-2.5"
                        >
                            <!-- 1. Header Waktu & Tiket (Terpisah Atas - Bawah) -->
                            <div
                                class="border-b border-slate-100 pb-2.5 space-y-2"
                            >
                                <!-- Baris Atas: Waktu Pengambilan & Nomor Tiket -->
                                <div
                                    class="flex items-center justify-between gap-2"
                                >
                                    <span
                                        class="inline-flex items-center gap-1.5 rounded-lg px-2.5 py-1 text-xs font-bold whitespace-nowrap {ticket.is_urgent
                                            ? 'bg-amber-100 text-amber-950 border border-amber-300'
                                            : 'bg-amber-50 text-amber-900 border border-amber-200/80'}"
                                    >
                                        <i
                                            class="ti ti-clock-filled text-amber-600 text-xs"
                                        ></i>
                                        <span>{ticket.pickup_display}</span>
                                    </span>

                                    <div
                                        class="flex items-center gap-1 shrink-0"
                                    >
                                        <span
                                            class="text-xs font-mono font-bold text-slate-500"
                                            title="Kode Kasir / Ambil"
                                        >
                                            #{ticket.short_code}
                                        </span>
                                        <button
                                            type="button"
                                            onclick={() =>
                                                printTicket(ticket.id)}
                                            class="p-1 rounded text-slate-400 hover:text-slate-700 hover:bg-slate-100 transition-colors cursor-pointer"
                                            title="Cetak Tiket Dapur Thermal"
                                            aria-label="Cetak Struk Thermal"
                                        >
                                            <i class="ti ti-printer text-xs"
                                            ></i>
                                        </button>
                                    </div>
                                </div>

                                <!-- Baris Bawah: Badge Segera & Mode Ambil di Resto -->
                                <div
                                    class="flex items-center justify-between gap-2"
                                >
                                    <div>
                                        {#if ticket.is_urgent}
                                            <span
                                                class="inline-flex items-center gap-1 rounded-md bg-rose-50 border border-rose-200 px-2 py-0.5 text-[10px] font-bold text-rose-700"
                                            >
                                                <span
                                                    class="h-1.5 w-1.5 rounded-full bg-rose-500 animate-pulse"
                                                ></span>
                                                Segera
                                            </span>
                                        {/if}
                                    </div>
                                    <span
                                        class="text-[10px] font-semibold text-slate-500 bg-slate-100 px-2 py-0.5 rounded shrink-0"
                                    >
                                        Ambil di Resto
                                    </span>
                                </div>
                            </div>

                            <!-- 2. Nama Pemesan -->
                            <div class="pt-0.5">
                                <h3
                                    class="text-sm font-bold text-slate-900 leading-tight"
                                >
                                    {ticket.customer_name}
                                </h3>
                                {#if ticket.customer_phone}
                                    <p
                                        class="text-[11px] text-slate-500 font-mono mt-0.5"
                                    >
                                        {ticket.customer_phone}
                                    </p>
                                {/if}
                            </div>

                            <!-- 3. Divider Line (-----------) -->
                            <div class="border-t border-slate-200"></div>

                            <!-- 4. Detail Item Pesanannya -->
                            <div class="space-y-2.5 text-xs">
                                {#each ticket.items as item}
                                    <div class="space-y-0.5">
                                        <div class="flex items-start gap-2">
                                            <span
                                                class="font-black text-slate-900 text-sm tabular-nums w-6 shrink-0"
                                            >
                                                {item.quantity}x
                                            </span>
                                            <div class="min-w-0 flex-1">
                                                <span
                                                    class="font-bold text-slate-900 leading-tight"
                                                >
                                                    {item.name}
                                                </span>
                                                {#if item.variant_name}
                                                    <span
                                                        class="text-[11px] font-medium text-slate-500 block"
                                                    >
                                                        ({item.variant_name})
                                                    </span>
                                                {/if}
                                            </div>
                                        </div>

                                        <!-- Modifiers & Catatan Khusus Bersih -->
                                        <OrderItemModifiers
                                            {item}
                                            compact={true}
                                            class="ml-8 text-[11px]"
                                        />
                                    </div>
                                {/each}
                            </div>

                            {#if ticket.notes}
                                <div
                                    class="text-[11px] text-slate-700 bg-slate-50 border border-slate-200 rounded p-2 italic"
                                >
                                    <span
                                        class="font-bold not-italic text-slate-800"
                                        >Catatan Pesanan:</span
                                    >
                                    "{ticket.notes}"
                                </div>
                            {/if}

                            <!-- Action: Mulai Masak -->
                            <button
                                type="button"
                                disabled={processingTicketId === ticket.id}
                                onclick={() =>
                                    updateKitchenStatus(ticket.id, 'dimasak')}
                                class="w-full inline-flex items-center justify-center gap-2 rounded-lg px-4 py-2 text-xs font-bold text-white shadow-xs transition-opacity hover:opacity-90 active:scale-95 disabled:opacity-50 cursor-pointer"
                                style="background-color: {secondary};"
                            >
                                {#if processingTicketId === ticket.id}
                                    <i class="ti ti-loader animate-spin text-sm"
                                    ></i>
                                    <span>Memproses...</span>
                                {:else}
                                    <i class="ti ti-flame text-sm"></i>
                                    <span>Mulai Masak</span>
                                {/if}
                            </button>
                        </div>
                    {/each}
                </div>
            </div>

            <!-- KOLOM 2: SEDANG DIMASAK -->
            <div
                class="rounded-xl border border-slate-200 bg-slate-50/70 p-3.5 flex flex-col min-h-[550px]"
            >
                <div
                    class="flex items-center justify-between pb-3 mb-3 border-b border-slate-200"
                >
                    <div class="flex items-center gap-2">
                        <i class="ti ti-flame text-blue-600 text-base"></i>
                        <span class="text-sm font-bold text-slate-900"
                            >Sedang Dimasak</span
                        >
                        <span
                            class="rounded-full bg-blue-100 px-2 py-0.5 text-xs font-bold text-blue-800 tabular-nums"
                        >
                            {filteredTickets.dimasak.length}
                        </span>
                    </div>
                    <span
                        class="text-[10px] font-semibold text-blue-600 uppercase tracking-wider animate-pulse"
                        >Di Kompor</span
                    >
                </div>

                <div class="space-y-3 flex-1 overflow-y-auto">
                    {#if filteredTickets.dimasak.length === 0}
                        <div
                            class="text-center py-16 text-slate-400 text-xs italic"
                        >
                            Dapur sedang senggang
                        </div>
                    {/if}

                    {#each filteredTickets.dimasak as ticket}
                        <div
                            class="rounded-xl border border-blue-200 bg-white p-3.5 shadow-xs hover:border-blue-300 transition-all space-y-2.5"
                        >
                            <!-- 1. Header Waktu & Tiket (Terpisah Atas - Bawah) -->
                            <div
                                class="border-b border-blue-100 pb-2.5 space-y-2"
                            >
                                <!-- Baris Atas: Waktu Pengambilan & Nomor Tiket -->
                                <div
                                    class="flex items-center justify-between gap-2"
                                >
                                    <span
                                        class="inline-flex items-center gap-1.5 rounded-lg px-2.5 py-1 text-xs font-bold whitespace-nowrap bg-blue-50 text-blue-900 border border-blue-200/80"
                                    >
                                        <i
                                            class="ti ti-clock-filled text-blue-600 text-xs"
                                        ></i>
                                        <span>{ticket.pickup_display}</span>
                                    </span>

                                    <div
                                        class="flex items-center gap-1 shrink-0"
                                    >
                                        <span
                                            class="text-xs font-mono font-bold text-slate-500"
                                            title="Kode Kasir / Ambil"
                                        >
                                            #{ticket.short_code}
                                        </span>
                                        <button
                                            type="button"
                                            onclick={() =>
                                                printTicket(ticket.id)}
                                            class="p-1 rounded text-slate-400 hover:text-slate-700 hover:bg-slate-100 transition-colors cursor-pointer"
                                            title="Cetak Tiket Dapur Thermal"
                                            aria-label="Cetak Struk Thermal"
                                        >
                                            <i class="ti ti-printer text-xs"
                                            ></i>
                                        </button>
                                    </div>
                                </div>

                                <!-- Baris Bawah: Badge Segera & Mode Ambil di Resto -->
                                <div
                                    class="flex items-center justify-between gap-2"
                                >
                                    <div>
                                        {#if ticket.is_urgent}
                                            <span
                                                class="inline-flex items-center gap-1 rounded-md bg-rose-50 border border-rose-200 px-2 py-0.5 text-[10px] font-bold text-rose-700"
                                            >
                                                <span
                                                    class="h-1.5 w-1.5 rounded-full bg-rose-500 animate-pulse"
                                                ></span>
                                                Segera
                                            </span>
                                        {/if}
                                    </div>
                                    <span
                                        class="text-[10px] font-semibold text-slate-500 bg-slate-100 px-2 py-0.5 rounded shrink-0"
                                    >
                                        Ambil di Resto
                                    </span>
                                </div>
                            </div>

                            <!-- 2. Nama Pemesan -->
                            <div class="pt-0.5">
                                <h3
                                    class="text-sm font-bold text-slate-900 leading-tight"
                                >
                                    {ticket.customer_name}
                                </h3>
                                {#if ticket.customer_phone}
                                    <p
                                        class="text-[11px] text-slate-500 font-mono mt-0.5"
                                    >
                                        {ticket.customer_phone}
                                    </p>
                                {/if}
                            </div>

                            <!-- 3. Divider Line (-----------) -->
                            <div class="border-t border-slate-200"></div>

                            <!-- 4. Detail Item Pesanannya -->
                            <div class="space-y-2.5 text-xs">
                                {#each ticket.items as item}
                                    <div class="space-y-0.5">
                                        <div class="flex items-start gap-2">
                                            <span
                                                class="font-black text-blue-900 text-sm tabular-nums w-6 shrink-0"
                                            >
                                                {item.quantity}x
                                            </span>
                                            <div class="min-w-0 flex-1">
                                                <span
                                                    class="font-bold text-slate-900 leading-tight"
                                                >
                                                    {item.name}
                                                </span>
                                                {#if item.variant_name}
                                                    <span
                                                        class="text-[11px] font-medium text-slate-500 block"
                                                    >
                                                        ({item.variant_name})
                                                    </span>
                                                {/if}
                                            </div>
                                        </div>

                                        <!-- Modifiers & Catatan Khusus Bersih -->
                                        <OrderItemModifiers
                                            {item}
                                            compact={true}
                                            class="ml-8 text-[11px]"
                                        />
                                    </div>
                                {/each}
                            </div>

                            <!-- Action: Selesai Masak & Siap -->
                            <button
                                type="button"
                                disabled={processingTicketId === ticket.id}
                                onclick={() =>
                                    updateKitchenStatus(
                                        ticket.id,
                                        'siap_diambil',
                                    )}
                                class="w-full inline-flex items-center justify-center gap-2 rounded-lg px-4 py-2 text-xs font-bold text-white shadow-xs transition-opacity hover:opacity-90 active:scale-95 disabled:opacity-50 cursor-pointer"
                                style="background-color: {primary};"
                            >
                                {#if processingTicketId === ticket.id}
                                    <i class="ti ti-loader animate-spin text-sm"
                                    ></i>
                                    <span>Memproses...</span>
                                {:else}
                                    <i class="ti ti-package text-sm"></i>
                                    <span>Selesai Masak & Siap</span>
                                {/if}
                            </button>
                        </div>
                    {/each}
                </div>
            </div>

            <!-- KOLOM 3: SIAP DIAMBIL -->
            <div
                class="rounded-xl border border-slate-200 bg-slate-50/70 p-3.5 flex flex-col min-h-[550px]"
            >
                <div
                    class="flex items-center justify-between pb-3 mb-3 border-b border-slate-200"
                >
                    <div class="flex items-center gap-2">
                        <i class="ti ti-package text-emerald-600 text-base"></i>
                        <span class="text-sm font-bold text-slate-900"
                            >Siap Diambil</span
                        >
                        <span
                            class="rounded-full bg-emerald-100 px-2 py-0.5 text-xs font-bold text-emerald-800 tabular-nums"
                        >
                            {filteredTickets.siap_diambil.length}
                        </span>
                    </div>
                    <span
                        class="text-[10px] font-semibold text-emerald-600 uppercase tracking-wider"
                        >Siap Saji</span
                    >
                </div>

                <div class="space-y-3 flex-1 overflow-y-auto">
                    {#if filteredTickets.siap_diambil.length === 0}
                        <div
                            class="text-center py-16 text-slate-400 text-xs italic"
                        >
                            Belum ada pesanan yang siap
                        </div>
                    {/if}

                    {#each filteredTickets.siap_diambil as ticket}
                        <div
                            class="rounded-xl border border-emerald-200 bg-white p-3.5 shadow-xs hover:border-emerald-300 transition-all space-y-2.5"
                        >
                            <!-- 1. Header Waktu & Tiket (Terpisah Atas - Bawah) -->
                            <div
                                class="border-b border-emerald-100 pb-2.5 space-y-2"
                            >
                                <!-- Baris Atas: Waktu Pengambilan & Nomor Tiket -->
                                <div
                                    class="flex items-center justify-between gap-2"
                                >
                                    <span
                                        class="inline-flex items-center gap-1.5 rounded-lg px-2.5 py-1 text-xs font-bold whitespace-nowrap bg-emerald-50 text-emerald-900 border border-emerald-200/80"
                                    >
                                        <i
                                            class="ti ti-clock-filled text-emerald-600 text-xs"
                                        ></i>
                                        <span>{ticket.pickup_display}</span>
                                    </span>

                                    <div
                                        class="flex items-center gap-1 shrink-0"
                                    >
                                        <span
                                            class="text-xs font-mono font-bold text-slate-500"
                                            title="Kode Kasir / Ambil"
                                        >
                                            #{ticket.short_code}
                                        </span>
                                        <button
                                            type="button"
                                            onclick={() =>
                                                printTicket(ticket.id)}
                                            class="p-1 rounded text-slate-400 hover:text-slate-700 hover:bg-slate-100 transition-colors cursor-pointer"
                                            title="Cetak Tiket Dapur Thermal"
                                            aria-label="Cetak Struk Thermal"
                                        >
                                            <i class="ti ti-printer text-xs"
                                            ></i>
                                        </button>
                                    </div>
                                </div>

                                <!-- Baris Bawah: Mode Ambil di Resto -->
                                <div
                                    class="flex items-center justify-between gap-2"
                                >
                                    <span
                                        class="inline-flex items-center gap-1 rounded-md bg-emerald-100/80 text-emerald-800 px-2 py-0.5 text-[10px] font-bold"
                                    >
                                        Siap Diambil
                                    </span>
                                    <span
                                        class="text-[10px] font-semibold text-slate-500 bg-slate-100 px-2 py-0.5 rounded shrink-0"
                                    >
                                        Ambil di Resto
                                    </span>
                                </div>
                            </div>

                            <!-- 2. Nama Pemesan -->
                            <div class="pt-0.5">
                                <h3
                                    class="text-sm font-bold text-slate-900 leading-tight"
                                >
                                    {ticket.customer_name}
                                </h3>
                                {#if ticket.customer_phone}
                                    <p
                                        class="text-[11px] text-slate-500 font-mono mt-0.5"
                                    >
                                        {ticket.customer_phone}
                                    </p>
                                {/if}
                            </div>

                            <!-- 3. Divider Line (-----------) -->
                            <div class="border-t border-slate-200"></div>

                            <!-- 4. Detail Item Pesanannya -->
                            <div class="space-y-2.5 text-xs">
                                {#each ticket.items as item}
                                    <div class="space-y-0.5">
                                        <div class="flex items-start gap-2">
                                            <span
                                                class="font-black text-emerald-900 text-sm tabular-nums w-6 shrink-0"
                                            >
                                                {item.quantity}x
                                            </span>
                                            <div class="min-w-0 flex-1">
                                                <span
                                                    class="font-bold text-slate-900 leading-tight"
                                                >
                                                    {item.name}
                                                </span>
                                                {#if item.variant_name}
                                                    <span
                                                        class="text-[11px] font-medium text-slate-500 block"
                                                    >
                                                        ({item.variant_name})
                                                    </span>
                                                {/if}
                                            </div>
                                        </div>

                                        <!-- Modifiers & Catatan Khusus Bersih -->
                                        <OrderItemModifiers
                                            {item}
                                            compact={true}
                                            class="ml-8 text-[11px]"
                                        />
                                    </div>
                                {/each}
                            </div>

                            <!-- WhatsApp Notification Button -->
                            {#if ticket.customer_phone}
                                <button
                                    type="button"
                                    onclick={() =>
                                        sendWhatsAppReadyNotice(ticket)}
                                    class="w-full inline-flex items-center justify-center gap-1.5 rounded-lg border border-emerald-300 bg-emerald-50 px-3 py-1.5 text-xs font-semibold text-emerald-800 hover:bg-emerald-100 transition-colors cursor-pointer"
                                >
                                    <i
                                        class="ti ti-brand-whatsapp text-sm text-emerald-600"
                                    ></i>
                                    <span>Kabari Pembeli via WA</span>
                                </button>
                            {/if}

                            <!-- Action: Complete -->
                            <button
                                type="button"
                                disabled={processingTicketId === ticket.id}
                                onclick={() =>
                                    updateKitchenStatus(ticket.id, 'selesai')}
                                class="w-full inline-flex items-center justify-center gap-2 rounded-lg bg-emerald-600 hover:bg-emerald-700 px-4 py-2 text-xs font-bold text-white shadow-xs transition-opacity hover:opacity-90 active:scale-95 disabled:opacity-50 cursor-pointer"
                            >
                                {#if processingTicketId === ticket.id}
                                    <i class="ti ti-loader animate-spin text-sm"
                                    ></i>
                                    <span>Memproses...</span>
                                {:else}
                                    <i class="ti ti-check text-sm"></i>
                                    <span>Pesanan Diambil (Selesai)</span>
                                {/if}
                            </button>
                        </div>
                    {/each}
                </div>
            </div>

            <!-- KOLOM 4: SELESAI HARI INI -->
            <div
                class="rounded-xl border border-slate-200 bg-slate-50/70 p-3.5 flex flex-col min-h-[550px]"
            >
                <div
                    class="flex items-center justify-between pb-3 mb-3 border-b border-slate-200"
                >
                    <div class="flex items-center gap-2">
                        <i class="ti ti-check text-slate-600 text-base"></i>
                        <span class="text-sm font-bold text-slate-900"
                            >Selesai</span
                        >
                        <span
                            class="rounded-full bg-slate-200 px-2 py-0.5 text-xs font-bold text-slate-700 tabular-nums"
                        >
                            {filteredTickets.selesai.length}
                        </span>
                    </div>
                    <span
                        class="text-[10px] font-semibold text-slate-400 uppercase tracking-wider"
                        >Riwayat</span
                    >
                </div>

                <div class="space-y-2.5 flex-1 overflow-y-auto">
                    {#if filteredTickets.selesai.length === 0}
                        <div
                            class="text-center py-16 text-slate-400 text-xs italic"
                        >
                            Belum ada pesanan selesai
                        </div>
                    {/if}

                    {#each filteredTickets.selesai as ticket}
                        <div
                            class="rounded-xl border border-slate-200 bg-white p-3.5 shadow-xs opacity-90 hover:opacity-100 transition-opacity text-xs space-y-2"
                        >
                            <!-- Tanggal & Jam Pengambilan -->
                            <div
                                class="flex items-center justify-between text-[11px]"
                            >
                                <span class="font-bold text-slate-700"
                                    >{ticket.pickup_display}</span
                                >
                                <span class="font-mono text-slate-400"
                                    >#{ticket.short_code}</span
                                >
                            </div>
                            <!-- Nama Pemesan -->
                            <p class="text-slate-900 font-bold">
                                {ticket.customer_name}
                            </p>
                            <!-- Divider -->
                            <div class="border-t border-slate-100"></div>
                            <!-- Detail Item -->
                            <p class="text-[11px] text-slate-600 truncate">
                                {ticket.items
                                    .map((i: any) => `${i.quantity}x ${i.name}`)
                                    .join(', ')}
                            </p>
                        </div>
                    {/each}
                </div>
            </div>
        </div>
    </main>
</AdminLayout>
