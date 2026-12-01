<script lang="ts">
    import StorefrontLayout from '@/components/layouts/StorefrontLayout.svelte';
    import OrderItemModifiers from '@/components/Storefront/OrderItemModifiers.svelte';
    import { page, router, Link } from '@inertiajs/svelte';
    import { showToast } from '@/utils/toast';
    import { fade, slide } from 'svelte/transition';

    let {
        transaction = null,
        searchTrx = '',
        searchContact = '',
        errorMessage = null,
        statusLabels = {} as Record<string, string>,
        returnStatusLabels = {} as Record<string, string>,
        storeName = '',
        storeLogo = '',
        storeWhatsapp = '',
        biteshipEnabled = false,
        isFoodPick = false,
        foodpickSettings = {} as Record<string, any>,
    } = $props();

    const isFoodOrder = $derived(
        Boolean(
            isFoodPick ||
            transaction?.resto_id ||
            transaction?.kitchen_status ||
            transaction?.fulfillment_type ||
            transaction?.table_number ||
            transaction?.scheduled_time_slot
        )
    );

    const isCodMethod = $derived(
        Boolean(
            transaction?.payment_method?.name?.toLowerCase().includes('cod') ||
            transaction?.payment_method?.name?.toLowerCase().includes('bayar di tempat')
        )
    );

    const kitchenStep = $derived.by(() => {
        if (!transaction) return 0;
        if (transaction.status === 'batal') return -1;
        if (transaction.status === 'belum_bayar' || transaction.status === 'menunggu') return 0;

        const ks = transaction.kitchen_status;
        if (ks === 'selesai' || transaction.status === 'selesai') return 4;
        if (ks === 'siap_diambil' || transaction.status === 'ready_for_pickup' || transaction.status === 'dikemas') return 3;
        if (ks === 'dimasak') return 2;
        return 1; // pesanan_masuk / diproses
    });

    const culinarySteps = [
        {
            step: 1,
            title: 'Pesanan Masuk',
            subtitle: 'Diterima Dapur Resto',
            icon: 'ti-receipt-2',
        },
        {
            step: 2,
            title: 'Sedang Dimasak',
            subtitle: 'Koki Mengolah Hidangan',
            icon: 'ti-flame',
        },
        {
            step: 3,
            title: 'Siap Diambil',
            subtitle: 'Makanan Telah Matang',
            icon: 'ti-bell-ringing',
        },
        {
            step: 4,
            title: 'Selesai',
            subtitle: 'Selamat Menikmati',
            icon: 'ti-circle-check',
        },
    ];

    const culinaryStatusMessage = $derived.by(() => {
        if (kitchenStep === -1) {
            return {
                title: 'Pesanan Dibatalkan',
                desc: 'Pesanan kuliner ini telah dibatalkan.',
                theme: 'rose',
                icon: 'ti-x',
            };
        }
        if (kitchenStep === 0) {
            return {
                title: 'Menunggu Pembayaran Dikonfirmasi',
                desc: 'Silakan selesaikan pembayaran agar pesanan segera masuk ke antrean koki resto.',
                theme: 'amber',
                icon: 'ti-wallet',
            };
        }
        if (kitchenStep === 1) {
            return {
                title: 'Pesanan Diterima Dapur!',
                desc: 'Pesanan telah diterima oleh dapur resto dan sedang disiapkan ke antrean koki.',
                theme: 'blue',
                icon: 'ti-receipt-2',
            };
        }
        if (kitchenStep === 2) {
            return {
                title: 'Koki Sedang Memasak Hidangan Anda!',
                desc: 'Hidangan Anda sedang dimasak hangat dan higienis oleh koki resto.',
                theme: 'orange',
                icon: 'ti-flame',
            };
        }
        if (kitchenStep === 3) {
            return {
                title: 'Pesanan Siap Diambil di Resto!',
                desc: 'Makanan hangat telah selesai dimasak & siap diserahkan. Tunjukkan kode kasir saat mengambil.',
                theme: 'emerald',
                icon: 'ti-bell-ringing',
            };
        }
        return {
            title: 'Pesanan Telah Selesai Diserahkan!',
            desc: 'Makanan telah diterima dengan baik. Selamat menikmati hidangan lezat Anda!',
            theme: 'emerald',
            icon: 'ti-circle-check',
        };
    });

    const restoWhatsAppLink = $derived.by(() => {
        const phone = transaction?.resto?.phone_number || storeWhatsapp || '';
        if (!phone || !transaction) return null;
        let clean = phone.replace(/\D/g, '');
        if (clean.startsWith('0')) clean = '62' + clean.slice(1);
        const restoName = transaction.restoProfile?.resto_name || transaction.resto?.store_name || storeName;
        const text = encodeURIComponent(
            `Halo Resto ${restoName}, saya ingin menanyakan pesanan makanan #${transaction.transaction_number}. Terima kasih.`
        );
        return `https://wa.me/${clean}?text=${text}`;
    });

    const restoMapLink = $derived.by(() => {
        const rp = transaction?.restoProfile;
        if (!rp) return null;
        if (rp.latitude && rp.longitude) {
            return `https://www.google.com/maps/search/?api=1&query=${rp.latitude},${rp.longitude}`;
        }
        if (rp.address) {
            return `https://www.google.com/maps/search/?api=1&query=${encodeURIComponent(rp.address)}`;
        }
        return null;
    });

    const backToStoreLink = $derived.by(() => {
        if (transaction?.restoProfile?.slug) {
            return `/${transaction.restoProfile.slug}`;
        }
        return '/';
    });

    function withOpacity(hex: string, opacity: number): string {
        if (!hex || !hex.startsWith('#')) return hex;
        const clean = hex.replace('#', '');
        const r = parseInt(clean.substring(0, 2), 16) || 0;
        const g = parseInt(clean.substring(2, 4), 16) || 0;
        const b = parseInt(clean.substring(4, 6), 16) || 0;
        return `rgba(${r}, ${g}, ${b}, ${opacity})`;
    }

    let showSearch = $state(false);

    const primary = $derived(
        (page.props as any).theme?.primary_color ?? '#0c4cb4',
    );
    const secondary = $derived(
        (page.props as any).theme?.secondary_color ?? '#fa7315',
    );
    const storeSettings = $derived((page.props as any).settings || {});

    // svelte-ignore state_referenced_locally
    let inputTrx = $state(searchTrx || '');
    // svelte-ignore state_referenced_locally
    let inputContact = $state(searchContact || '');
    let isSearching = $state(false);

    // Upload proof states
    let showUploadModal = $state(false);
    let proofFile = $state<File | null>(null);
    let proofPreview = $state('');
    let uploadingProof = $state(false);

    // Rating Toko / Resto State
    let selectedRating = $state(5);
    let hoverRating = $state(0);
    let reviewComment = $state('');
    let submittingReview = $state(false);

    function submitStoreReview() {
        if (!transaction) return;
        if (selectedRating < 1 || selectedRating > 5) {
            showToast('Silakan pilih rating 1-5 bintang.', 'error');
            return;
        }

        submittingReview = true;
        router.post(`/cek-pesanan/${transaction.id}/review`, {
            rating: selectedRating,
            comment: reviewComment,
        }, {
            preserveScroll: true,
            onSuccess: () => {
                showToast('Ulasan dan rating berhasil dikirim!', 'success');
            },
            onError: (errs) => {
                const msg = Object.values(errs)[0] || 'Gagal mengirim ulasan.';
                showToast(msg as string, 'error');
            },
            onFinish: () => {
                submittingReview = false;
            },
        });
    }

    // Countdown for unpaid transactions
    let countdownText = $state('');
    let checkingStatus = $state(false);

    function checkPaymentStatus() {
        if (!transaction) return;
        checkingStatus = true;
        router.reload({
            only: ['transaction'],
            preserveScroll: true,
            onFinish: () => {
                checkingStatus = false;
            },
        });
    }

    // Auto-poll payment status every 6 seconds if status is belum_bayar or menunggu
    $effect(() => {
        if (
            transaction &&
            (transaction.status === 'belum_bayar' || transaction.status === 'menunggu')
        ) {
            const pollTimer = setInterval(() => {
                router.reload({
                    only: ['transaction'],
                    preserveScroll: true,
                });
            }, 6000);
            return () => clearInterval(pollTimer);
        }
    });

    // Auto-poll kitchen & order status every 8 seconds for active food orders
    $effect(() => {
        if (
            transaction &&
            isFoodOrder &&
            transaction.kitchen_status !== 'selesai' &&
            transaction.status !== 'selesai' &&
            transaction.status !== 'batal'
        ) {
            const pollTimer = setInterval(() => {
                router.reload({
                    only: ['transaction'],
                    preserveScroll: true,
                });
            }, 8000);
            return () => clearInterval(pollTimer);
        }
    });

    const latestPayment = $derived(
        transaction?.payment ??
            (transaction?.payments && transaction.payments.length > 0
                ? transaction.payments[transaction.payments.length - 1]
                : null)
    );

    const isQris = $derived(
        transaction?.payment_method?.name?.toLowerCase().includes('qris') ||
        transaction?.payment_method?.type === 'waris_qris' ||
        transaction?.payment_method?.settings?.gateway === 'waris'
    );

    const qrisData = $derived.by(() => {
        if (!isQris || !latestPayment || !latestPayment.gateway_response)
            return null;
        try {
            let resp = latestPayment.gateway_response;
            while (typeof resp === 'string') {
                try {
                    resp = JSON.parse(resp);
                } catch {
                    break;
                }
            }
            const rawData = resp?.raw?.data;
            const qrStr = resp?.qr_string ?? resp?.qris_string ?? rawData?.qr_string ?? '';
            let qrImg = resp?.qr_image_data_uri ?? resp?.qr_image_url ?? resp?.qris_image ?? rawData?.qr_image_data_uri ?? rawData?.qr_image_url ?? '';
            if (!qrImg && qrStr) {
                qrImg = `https://api.qrserver.com/v1/create-qr-code/?size=300x300&data=${encodeURIComponent(qrStr)}`;
            }
            const apiError = resp?.error || (latestPayment?.gateway_status === 'FAILED_API' ? 'Gagal memuat QRIS dari gateway.' : null);
            return {
                image: qrImg,
                string: qrStr,
                nmid: resp?.qris_source?.nmid ?? rawData?.nmid ?? '',
                merchant: resp?.qris_source?.label ?? rawData?.merchant_name ?? '',
                error: apiError,
            };
        } catch {
            return null;
        }
    });

    function downloadQrisImage() {
        if (!qrisData?.image) return;
        const link = document.createElement('a');
        link.href = qrisData.image;
        link.download = `QRIS-${transaction.transaction_number}.png`;
        link.click();
    }

    $effect(() => {
        if (
            transaction &&
            transaction.status === 'belum_bayar' &&
            transaction.payment_expires_at
        ) {
            const updateCountdown = () => {
                const now = new Date().getTime();
                const expiry = new Date(
                    transaction.payment_expires_at,
                ).getTime();
                const distance = expiry - now;

                if (distance <= 0) {
                    countdownText = 'Waktu pembayaran telah habis';
                    return;
                }

                const hours = Math.floor(distance / (1000 * 60 * 60));
                const minutes = Math.floor(
                    (distance % (1000 * 60 * 60)) / (1000 * 60),
                );
                const seconds = Math.floor((distance % (1000 * 60)) / 1000);

                countdownText = `${hours.toString().padStart(2, '0')}:${minutes.toString().padStart(2, '0')}:${seconds.toString().padStart(2, '0')}`;
            };

            updateCountdown();
            const interval = setInterval(updateCountdown, 1000);
            return () => clearInterval(interval);
        }
    });

    function handleSearch(e: Event) {
        e.preventDefault();
        const trimmedTrx = inputTrx.trim();
        const trimmedContact = inputContact.trim();

        if (!trimmedTrx) {
            showToast('Silakan masukkan nomor pesanan Anda.', 'error');
            return;
        }

        isSearching = true;
        router.get(
            '/cek-pesanan',
            {
                trx: trimmedTrx,
                contact: trimmedContact,
            },
            {
                preserveState: true,
                preserveScroll: true,
                onFinish: () => {
                    isSearching = false;
                },
            },
        );
    }

    function copyToClipboard(text: string, label = 'Teks') {
        if (!text) return;
        navigator.clipboard.writeText(text);
        showToast(`${label} berhasil disalin!`, 'success');
    }

    function formatRupiah(amount: number) {
        return 'Rp ' + Number(amount || 0).toLocaleString('id-ID');
    }

    function formatDate(dateStr: string) {
        if (!dateStr) return '—';
        return new Date(dateStr).toLocaleDateString('id-ID', {
            day: 'numeric',
            month: 'long',
            year: 'numeric',
            hour: '2-digit',
            minute: '2-digit',
        });
    }

    function handleFileChange(e: Event) {
        const input = e.target as HTMLInputElement;
        if (input.files?.[0]) {
            proofFile = input.files[0];
            proofPreview = URL.createObjectURL(proofFile);
        }
    }

    function uploadProof() {
        if (!proofFile || !transaction) return;
        uploadingProof = true;

        const form = new FormData();
        form.append('proof_image', proofFile);

        router.post(`/cek-pesanan/${transaction.id}/upload-proof`, form as any, {
            onSuccess: () => {
                showUploadModal = false;
                proofFile = null;
                proofPreview = '';
                showToast('Bukti pembayaran berhasil diunggah!', 'success');
            },
            onError: (errs) => {
                const msg = Object.values(errs)[0] || 'Gagal mengunggah bukti.';
                showToast(msg as string, 'error');
            },
            onFinish: () => {
                uploadingProof = false;
            },
        });
    }

    const waLink = $derived.by(() => {
        const rawPhone = storeWhatsapp || storeSettings.store_phone || '';
        if (!rawPhone || !transaction) return '#';
        let clean = rawPhone.replace(/\D/g, '');
        if (clean.startsWith('0')) clean = '62' + clean.slice(1);
        const text = encodeURIComponent(
            `Halo Admin ${storeName}, saya ingin menanyakan pesanan dengan Nomor: #${transaction.transaction_number}. Terima kasih.`,
        );
        return `https://wa.me/${clean}?text=${text}`;
    });

    const statusBadgeClass = $derived.by(() => {
        const st = transaction?.status;
        switch (st) {
            case 'belum_bayar':
                return 'bg-amber-100 text-amber-800 border-amber-200 dark:bg-amber-950/40 dark:text-amber-400 dark:border-amber-900';
            case 'menunggu':
                return 'bg-blue-100 text-blue-800 border-blue-200 dark:bg-blue-950/40 dark:text-blue-400 dark:border-blue-900';
            case 'diproses':
            case 'dikemas':
                return 'bg-indigo-100 text-indigo-800 border-indigo-200 dark:bg-indigo-950/40 dark:text-indigo-400 dark:border-indigo-900';
            case 'out_for_pickup':
            case 'dikirim':
                return 'bg-cyan-100 text-cyan-800 border-cyan-200 dark:bg-cyan-950/40 dark:text-cyan-400 dark:border-cyan-900';
            case 'selesai':
                return 'bg-emerald-100 text-emerald-800 border-emerald-200 dark:bg-emerald-950/40 dark:text-emerald-400 dark:border-emerald-900';
            case 'batal':
                return 'bg-rose-100 text-rose-800 border-rose-200 dark:bg-rose-950/40 dark:text-rose-400 dark:border-rose-900';
            default:
                return 'bg-slate-100 text-slate-800 border-slate-200 dark:bg-slate-800 dark:text-slate-300 dark:border-slate-700';
        }
    });
</script>

<svelte:head>
    <title>Cek & Lacak Pesanan | {storeName || 'Toko Kami'}</title>
</svelte:head>

<StorefrontLayout>
    <div class="min-h-screen bg-slate-50/70 dark:bg-slate-950 py-6 sm:py-10 px-4 sm:px-6 lg:px-8">
        <div class="max-w-6xl mx-auto space-y-6">

            {#if !transaction}
                <!-- Initial State: Centered Hero & Search Card -->
                <div class="max-w-xl mx-auto space-y-6 py-6 sm:py-12">
                    <div class="text-center space-y-2">
                        <div
                            class="inline-flex items-center justify-center w-12 h-12 rounded-2xl text-white bg-slate-900 shadow-sm mx-auto"
                        >
                            <i class="ti ti-receipt-2 text-2xl"></i>
                        </div>
                        <h1 class="text-2xl sm:text-3xl font-black text-slate-900 dark:text-white tracking-tight">
                            Cek & Lacak Pesanan
                        </h1>
                        <p class="text-sm text-slate-500 dark:text-slate-400 max-w-md mx-auto">
                            Masukkan nomor pesanan serta email atau nomor WhatsApp Anda untuk memantau status pesanan dan pengiriman secara real-time.
                        </p>
                    </div>

                    <!-- Search Card -->
                    <div class="bg-white dark:bg-slate-900 rounded-3xl p-6 sm:p-7 shadow-2xs border border-slate-200/80 dark:border-slate-800">
                        <form onsubmit={handleSearch} class="space-y-4">
                            <div class="space-y-1.5">
                                <label for="order-number-input" class="block text-xs font-bold text-slate-700 dark:text-slate-300 uppercase tracking-wider">
                                    Nomor Pesanan / Kode Transaksi <span class="text-rose-500">*</span>
                                </label>
                                <div class="relative">
                                    <i class="ti ti-hash absolute left-3.5 top-1/2 -translate-y-1/2 text-slate-400 text-lg"></i>
                                    <input
                                        id="order-number-input"
                                        type="text"
                                        bind:value={inputTrx}
                                        placeholder="Contoh: TRX-20261117-00001"
                                        class="w-full pl-10 pr-4 py-3 text-sm font-semibold rounded-2xl bg-slate-50 dark:bg-slate-800/80 border border-slate-200 dark:border-slate-700 text-slate-900 dark:text-white focus:outline-none focus:ring-2 focus:ring-slate-900"
                                        required
                                    />
                                </div>
                            </div>

                            <div class="space-y-1.5">
                                <label for="contact-input" class="block text-xs font-bold text-slate-700 dark:text-slate-300 uppercase tracking-wider">
                                    Email atau No. WhatsApp Pemesan <span class="text-slate-400 font-normal lowercase">(untuk verifikasi)</span>
                                </label>
                                <div class="relative">
                                    <i class="ti ti-user-check absolute left-3.5 top-1/2 -translate-y-1/2 text-slate-400 text-lg"></i>
                                    <input
                                        id="contact-input"
                                        type="text"
                                        bind:value={inputContact}
                                        placeholder="Email atau nomor WhatsApp saat checkout"
                                        class="w-full pl-10 pr-4 py-3 text-sm font-medium rounded-2xl bg-slate-50 dark:bg-slate-800/80 border border-slate-200 dark:border-slate-700 text-slate-900 dark:text-white focus:outline-none focus:ring-2 focus:ring-slate-900"
                                    />
                                </div>
                            </div>

                            <button
                                type="submit"
                                disabled={isSearching}
                                class="w-full py-3.5 px-6 rounded-2xl font-bold text-sm text-white bg-slate-900 hover:bg-slate-800 shadow-sm transition active:scale-[0.99] flex items-center justify-center gap-2 cursor-pointer disabled:opacity-50"
                            >
                                {#if isSearching}
                                    <i class="ti ti-loader-2 animate-spin text-lg"></i>
                                    <span>Mencari Pesanan...</span>
                                {:else}
                                    <i class="ti ti-search text-lg"></i>
                                    <span>Lacak & Tampilkan Pesanan</span>
                                {/if}
                            </button>
                        </form>
                    </div>

                    <!-- Error Banner -->
                    {#if errorMessage}
                        <div
                            transition:slide={{ duration: 150 }}
                            class="bg-rose-50 dark:bg-rose-950/30 border border-rose-200 dark:border-rose-900/50 rounded-2xl p-4 flex items-start gap-3"
                        >
                            <i class="ti ti-alert-triangle text-xl text-rose-500 shrink-0 mt-0.5"></i>
                            <div class="text-sm text-rose-700 dark:text-rose-300 font-medium">
                                <p class="font-bold mb-0.5">Pesanan Tidak Ditemukan / Butuh Verifikasi</p>
                                <p>{errorMessage}</p>
                            </div>
                        </div>
                    {/if}
                </div>
            {:else}
                <!-- Active Transaction View -->
                <!-- Top Utility Bar: Back to Resto & Toggle Search -->
                <div class="flex items-center justify-between gap-3 text-xs flex-wrap">
                    <a
                        href={backToStoreLink}
                        class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl font-bold text-slate-700 bg-white border border-slate-200/80 hover:border-slate-300 hover:bg-slate-50 transition shadow-2xs"
                    >
                        <i class="ti ti-arrow-left text-sm"></i>
                        <span>Menu {transaction.restoProfile?.resto_name || transaction.resto?.store_name || storeName}</span>
                    </a>

                    <button
                        type="button"
                        onclick={() => (showSearch = !showSearch)}
                        class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl font-semibold text-slate-600 bg-white border border-slate-200/80 hover:border-slate-300 hover:bg-slate-50 transition shadow-2xs cursor-pointer"
                    >
                        <i class="ti ti-search text-xs"></i>
                        <span>{showSearch ? 'Tutup Pencarian' : 'Lacak Pesanan Lain'}</span>
                    </button>
                </div>

                {#if showSearch}
                    <div
                        transition:slide={{ duration: 180 }}
                        class="bg-white rounded-2xl p-4 border border-slate-200/80 shadow-xs"
                    >
                        <form onsubmit={handleSearch} class="flex flex-col sm:flex-row items-center gap-2.5">
                            <div class="relative flex-1 w-full">
                                <i class="ti ti-hash absolute left-3.5 top-1/2 -translate-y-1/2 text-slate-400 text-sm"></i>
                                <input
                                    type="text"
                                    bind:value={inputTrx}
                                    placeholder="Nomor pesanan lain (TRX-...)"
                                    class="w-full pl-9 pr-3 py-2 text-xs font-semibold rounded-xl bg-slate-50 border border-slate-200 text-slate-900 focus:outline-none focus:ring-1 focus:ring-slate-900"
                                    required
                                />
                            </div>
                            <div class="relative w-full sm:w-64">
                                <i class="ti ti-user-check absolute left-3.5 top-1/2 -translate-y-1/2 text-slate-400 text-sm"></i>
                                <input
                                    type="text"
                                    bind:value={inputContact}
                                    placeholder="Email/No. WA pemesan (opsional)"
                                    class="w-full pl-9 pr-3 py-2 text-xs font-medium rounded-xl bg-slate-50 border border-slate-200 text-slate-900 focus:outline-none focus:ring-1 focus:ring-slate-900"
                                />
                            </div>
                            <button
                                type="submit"
                                disabled={isSearching}
                                class="w-full sm:w-auto px-5 py-2 rounded-xl text-xs font-bold text-white bg-slate-900 hover:bg-slate-800 transition flex items-center justify-center gap-1.5 shrink-0 cursor-pointer shadow-xs disabled:opacity-50"
                            >
                                {#if isSearching}
                                    <i class="ti ti-loader-2 animate-spin text-sm"></i>
                                    <span>Mencari...</span>
                                {:else}
                                    <i class="ti ti-search text-sm"></i>
                                    <span>Cari</span>
                                {/if}
                            </button>
                        </form>
                    </div>
                {/if}

                <!-- Error Banner if any -->
                {#if errorMessage}
                    <div
                        transition:slide={{ duration: 150 }}
                        class="bg-rose-50 border border-rose-200 rounded-2xl p-4 flex items-start gap-3"
                    >
                        <i class="ti ti-alert-triangle text-xl text-rose-500 shrink-0 mt-0.5"></i>
                        <div class="text-sm text-rose-700 font-medium">
                            <p class="font-bold mb-0.5">Pesanan Tidak Ditemukan / Butuh Verifikasi</p>
                            <p>{errorMessage}</p>
                        </div>
                    </div>
                {/if}

                <!-- Responsive 2-Column Grid (Left: Kitchen Status & Stepper, Right: Payment & Menu Items) -->
                <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">
                    <!-- ════════════════════════════════════════════════════════
                         LEFT COLUMN (7 cols): Order Status, Kitchen Progress, Details
                         ════════════════════════════════════════════════════════ -->
                    <div class="lg:col-span-7 space-y-5">
                        <!-- Main Culinary Kitchen Card -->
                        <div class="bg-white rounded-2xl shadow-sm border border-slate-200/80 overflow-hidden">
                            <!-- Header: Resto identity + Live Status Badge + Thermal Print & Refresh -->
                            <div class="py-3.5 px-4 sm:px-5 flex items-center justify-between border-b border-slate-100 bg-slate-50/60 flex-wrap gap-2.5">
                                <div class="flex items-center gap-3 min-w-0">
                                    {#if transaction.restoProfile?.logo_path}
                                        <img
                                            src={`/storage/${transaction.restoProfile.logo_path}`}
                                            alt={transaction.restoProfile.resto_name}
                                            class="w-10 h-10 rounded-xl object-cover border border-slate-200 shrink-0 shadow-2xs"
                                            onerror={(e: any) => { e.target.style.display = 'none'; }}
                                        />
                                    {:else}
                                        <div
                                            class="w-10 h-10 rounded-xl flex items-center justify-center shrink-0 shadow-2xs"
                                            style="background-color: {primary}18; color: {primary};"
                                        >
                                            <i class="ti ti-tools-kitchen-2 text-lg"></i>
                                        </div>
                                    {/if}
                                    <div class="min-w-0">
                                        <div class="flex items-center gap-2 flex-wrap">
                                            <h2 class="font-extrabold text-slate-900 text-sm sm:text-base leading-tight truncate">
                                                {transaction.restoProfile?.resto_name || transaction.resto?.store_name || storeName}
                                            </h2>
                                            {#if transaction.restoProfile?.culinary_category}
                                                <span class="text-[10px] font-bold text-amber-800 bg-amber-50 border border-amber-200/70 px-2 py-0.5 rounded-full">
                                                    {transaction.restoProfile.culinary_category}
                                                </span>
                                            {/if}
                                        </div>
                                        <p class="text-[11px] text-slate-500 mt-0.5 flex items-center gap-1.5">
                                            <span class="w-1.5 h-1.5 rounded-full bg-emerald-500 animate-pulse"></span>
                                            <span>Status Dapur Resto Real-Time</span>
                                        </p>
                                    </div>
                                </div>

                                <div class="flex items-center gap-2 shrink-0">
                                    <a
                                        href={`/transactions/${transaction.id}/print-thermal?format=58mm&type=cashier&contact=${encodeURIComponent(inputContact || transaction.customer_phone || transaction.customer_email || '')}`}
                                        target="_blank"
                                        class="inline-flex items-center gap-1 px-2.5 py-1.5 rounded-xl border border-slate-200 bg-white text-xs font-bold text-slate-700 hover:bg-slate-50 transition shadow-2xs"
                                        title="Cetak Bukti Struk Thermal"
                                    >
                                        <i class="ti ti-printer text-xs text-slate-500"></i>
                                        <span class="hidden sm:inline">Struk</span>
                                    </a>
                                    <button
                                        type="button"
                                        onclick={checkPaymentStatus}
                                        disabled={checkingStatus}
                                        class="px-3 py-1.5 rounded-xl text-xs font-bold bg-white text-slate-700 border border-slate-200 hover:bg-slate-50 transition flex items-center gap-1 shadow-2xs cursor-pointer"
                                        title="Perbarui status dapur"
                                    >
                                        <i class="ti ti-refresh text-xs {checkingStatus ? 'animate-spin' : ''}"></i>
                                        <span class="hidden sm:inline">Perbarui</span>
                                    </button>
                                </div>
                            </div>

                            <div class="p-4 sm:p-5 space-y-4">
                                <!-- Order Identification Strip (Clean, prominent pickup token) -->
                                <div class="p-3.5 bg-slate-50/80 rounded-xl border border-slate-100 flex items-center justify-between gap-3 flex-wrap sm:flex-nowrap">
                                    <div class="min-w-0">
                                        <span class="text-[10px] font-semibold text-slate-400 uppercase tracking-wider block">Nomor Pesanan</span>
                                        <div class="flex items-center gap-1.5 mt-0.5">
                                            <span class="font-bold text-slate-800 text-xs sm:text-sm font-mono truncate">
                                                #{transaction.transaction_number}
                                            </span>
                                            <button
                                                type="button"
                                                onclick={() => copyToClipboard(transaction.transaction_number, 'Nomor pesanan')}
                                                class="p-1 text-slate-400 hover:text-slate-600 transition cursor-pointer"
                                                title="Salin nomor pesanan"
                                            >
                                                <i class="ti ti-copy text-xs"></i>
                                            </button>
                                        </div>
                                        <span class="text-[10.5px] text-slate-400 block mt-0.5">
                                            Dipesan: {formatDate(transaction.created_at)}
                                        </span>
                                    </div>

                                    <div class="bg-white px-3.5 py-2 rounded-xl border border-slate-200/80 shadow-2xs text-right shrink-0">
                                        <span class="text-[9.5px] font-bold text-slate-400 uppercase tracking-widest block">Kode Kasir / Ambil</span>
                                        <div class="flex items-center gap-1.5 justify-end">
                                            <span class="text-sm sm:text-base font-black font-mono tracking-wider text-slate-900" style="color: {primary};">
                                                #{transaction.transaction_number.slice(-8).toUpperCase()}
                                            </span>
                                            <button
                                                type="button"
                                                onclick={() => copyToClipboard(transaction.transaction_number.slice(-8).toUpperCase(), 'Kode kasir')}
                                                class="p-1 text-slate-400 hover:text-slate-600 transition cursor-pointer"
                                                title="Salin kode"
                                            >
                                                <i class="ti ti-copy text-xs"></i>
                                            </button>
                                        </div>
                                    </div>
                                </div>

                                <!-- Status Hero Banner -->
                                <div class="p-3.5 rounded-xl border transition-all {
                                    culinaryStatusMessage.theme === 'rose'
                                        ? 'bg-rose-50/80 border-rose-200 text-rose-900'
                                        : culinaryStatusMessage.theme === 'amber'
                                          ? 'bg-amber-50/80 border-amber-200 text-amber-900'
                                          : culinaryStatusMessage.theme === 'orange'
                                            ? 'bg-orange-50/80 border-orange-200 text-orange-900'
                                            : culinaryStatusMessage.theme === 'blue'
                                              ? 'bg-blue-50/80 border-blue-200 text-blue-900'
                                              : 'bg-emerald-50/80 border-emerald-200 text-emerald-900'
                                }">
                                    <div class="flex items-start justify-between gap-3 flex-wrap sm:flex-nowrap">
                                        <div class="flex items-start gap-3">
                                            <div class="w-8 h-8 rounded-lg bg-white shadow-2xs flex items-center justify-center shrink-0 mt-0.5 {
                                                kitchenStep === 2 ? 'text-orange-500 animate-bounce' : ''
                                            }">
                                                <i class={`ti ${culinaryStatusMessage.icon} text-base`}></i>
                                            </div>
                                            <div class="space-y-0.5">
                                                <h4 class="font-extrabold text-xs sm:text-sm">
                                                    {culinaryStatusMessage.title}
                                                </h4>
                                                <p class="text-[11px] opacity-90 leading-relaxed">
                                                    {culinaryStatusMessage.desc}
                                                </p>
                                            </div>
                                        </div>
                                        {#if countdownText && transaction.status === 'belum_bayar'}
                                            <div class="px-2.5 py-1 rounded-lg bg-white/90 border border-amber-200/80 text-[11px] font-bold text-amber-700 flex items-center gap-1 shrink-0 shadow-2xs">
                                                <i class="ti ti-clock text-xs"></i>
                                                <span>Batas: {countdownText}</span>
                                            </div>
                                        {/if}
                                    </div>
                                </div>

                                <!-- 4-Step Cooking Progress Stepper (No 'Diantar') -->
                                <div class="pt-3 pb-2 px-1 sm:px-3">
                                    <div class="relative">
                                        <!-- Background Line -->
                                        <div class="absolute top-5 left-6 right-6 h-1 bg-slate-100 rounded-full"></div>
                                        <!-- Filled Progress Line -->
                                        <div
                                            class="absolute top-5 left-6 h-1 rounded-full transition-all duration-500"
                                            style="width: {kitchenStep <= 1 ? '0%' : kitchenStep === 2 ? '33%' : kitchenStep === 3 ? '66%' : 'calc(100% - 3rem)'}; background-color: {primary};"
                                        ></div>

                                        <!-- Steps Grid -->
                                        <div class="grid grid-cols-4 gap-1 relative z-10 text-center">
                                            {#each culinarySteps as step}
                                                {@const isDone = kitchenStep > step.step || (kitchenStep === 4 && step.step === 4)}
                                                {@const isCurrent = kitchenStep === step.step}
                                                <div class="flex flex-col items-center">
                                                    <div
                                                        class="w-10 h-10 rounded-xl flex items-center justify-center text-sm transition-all duration-300 shadow-2xs {
                                                            isCurrent
                                                                ? 'text-white font-bold ring-4 ring-offset-1 scale-105'
                                                                : isDone
                                                                  ? 'bg-emerald-500 text-white'
                                                                  : 'bg-white border border-slate-200 text-slate-400'
                                                        }"
                                                        style={isCurrent ? `background-color: ${primary}; --tw-ring-color: ${withOpacity(primary, 0.2)};` : ''}
                                                    >
                                                        {#if isDone && !isCurrent}
                                                            <i class="ti ti-check text-base"></i>
                                                        {:else}
                                                            <i class={`ti ${step.icon}`}></i>
                                                        {/if}
                                                    </div>
                                                    <p class="text-[11px] font-bold mt-2 leading-tight {
                                                        isCurrent
                                                            ? 'text-slate-900 font-extrabold'
                                                            : isDone
                                                              ? 'text-emerald-700 font-semibold'
                                                              : 'text-slate-400'
                                                    }">
                                                        {step.title}
                                                    </p>
                                                    <span class="text-[10px] text-slate-400 hidden sm:block mt-0.5">
                                                        {step.subtitle}
                                                    </span>
                                                </div>
                                            {/each}
                                        </div>
                                    </div>
                                </div>

                                <!-- Detail Pengambilan di Resto (Strictly Takeaway, No Dine-In) -->
                                <div class="pt-2 border-t border-slate-100 space-y-3">
                                    <div class="flex items-center justify-between flex-wrap gap-2">
                                        <div class="flex items-center gap-2">
                                            <i class="ti ti-building-store text-base" style="color: {primary};"></i>
                                            <span class="text-xs font-bold text-slate-800">Detail Pengambilan di Resto</span>
                                        </div>
                                        <span class="text-[10px] font-bold text-emerald-700 bg-emerald-50 border border-emerald-200/80 px-2.5 py-0.5 rounded-full">
                                            Ambil Mandiri (Takeaway) • Bebas Ongkir (Rp 0)
                                        </span>
                                    </div>

                                    <div class="p-3.5 bg-slate-50/70 rounded-xl border border-slate-100 space-y-2.5">
                                        <div class="flex items-start justify-between gap-3 flex-wrap sm:flex-nowrap">
                                            <div class="min-w-0">
                                                <p class="text-xs font-bold text-slate-900">
                                                    {transaction.restoProfile?.resto_name || transaction.resto?.store_name || storeName}
                                                </p>
                                                <p class="text-[11px] text-slate-600 leading-relaxed mt-0.5">
                                                    {transaction.restoProfile?.address || 'Alamat gerai resto'}
                                                </p>
                                                {#if transaction.restoProfile?.avg_prep_time_minutes}
                                                    <div class="mt-1.5 flex items-center gap-2 text-[10.5px] font-semibold text-slate-600">
                                                        <span class="inline-flex items-center gap-1 text-amber-700 font-bold bg-amber-50 px-2 py-0.5 rounded-full border border-amber-200/70">
                                                            <i class="ti ti-flame text-xs"></i>
                                                            Masak ~{transaction.restoProfile.avg_prep_time_minutes} mnt
                                                        </span>
                                                        <span class="text-slate-300">•</span>
                                                        <span class="text-slate-500">Dapur memasak segar sesuai waktu ambil</span>
                                                    </div>
                                                {/if}
                                            </div>

                                            <div class="flex items-center gap-2 shrink-0">
                                                {#if restoMapLink}
                                                    <a
                                                        href={restoMapLink}
                                                        target="_blank"
                                                        rel="noopener noreferrer"
                                                        class="inline-flex items-center gap-1 px-3 py-1.5 rounded-lg text-xs font-bold text-slate-700 bg-white border border-slate-200 hover:border-slate-300 transition shadow-2xs"
                                                    >
                                                        <i class="ti ti-map-pin text-rose-500 text-xs"></i>
                                                        <span>Peta</span>
                                                    </a>
                                                {/if}
                                                {#if restoWhatsAppLink}
                                                    <a
                                                        href={restoWhatsAppLink}
                                                        target="_blank"
                                                        rel="noopener noreferrer"
                                                        class="inline-flex items-center gap-1 px-3 py-1.5 rounded-lg text-xs font-bold text-emerald-700 bg-emerald-50 border border-emerald-200/80 hover:bg-emerald-100 transition shadow-2xs"
                                                    >
                                                        <i class="ti ti-brand-whatsapp text-emerald-600 text-xs"></i>
                                                        <span>Hubungi Dapur</span>
                                                    </a>
                                                {/if}
                                            </div>
                                        </div>

                                        {#if transaction.scheduled_date || transaction.scheduled_time_slot || transaction.pickup_at}
                                            <div class="p-2.5 bg-white rounded-lg border border-slate-200/80 flex items-center gap-2 text-xs text-slate-800">
                                                <i class="ti ti-calendar-time text-emerald-600 text-base shrink-0"></i>
                                                <div class="min-w-0">
                                                    <span class="text-[10px] font-semibold text-slate-400 uppercase tracking-wider block">
                                                        Jadwal Kesiapan Pengambilan
                                                    </span>
                                                    <span class="font-extrabold text-slate-900 text-xs">
                                                        {transaction.pickup_at_formatted || `${transaction.scheduled_date || 'Hari Ini'} pukul ${transaction.scheduled_time_slot || '-'} WIB`}
                                                    </span>
                                                </div>
                                            </div>
                                        {/if}
                                    </div>
                                </div>

                                <!-- Data Pemesan -->
                                <div class="pt-2 border-t border-slate-100 flex items-center justify-between text-xs text-slate-600 flex-wrap gap-2">
                                    <div>
                                        <span class="text-[10px] font-semibold text-slate-400 uppercase tracking-wider block">Pemesan</span>
                                        <span class="font-bold text-slate-800">{transaction.customer_name || 'Pelanggan'}</span>
                                        <span class="text-slate-400 ml-1">({transaction.customer_phone || '-'})</span>
                                    </div>
                                    {#if transaction.notes}
                                        <div class="text-right">
                                            <span class="text-[10px] font-semibold text-slate-400 uppercase tracking-wider block">Catatan Khusus Koki</span>
                                            <span class="font-medium text-slate-700 italic">"{transaction.notes}"</span>
                                        </div>
                                    {/if}
                                </div>
                            </div>
                        </div>

                        <!-- ── STORE / RESTO RATING CARD ──────────────────── -->
                        {#if transaction.status === 'selesai'}
                            <div class="bg-white rounded-2xl p-5 shadow-sm border border-slate-200/80 space-y-4">
                                {#if transaction.store_review}
                                    <div class="flex items-start justify-between gap-3">
                                        <div class="space-y-1">
                                            <div class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-xs font-bold bg-amber-50 text-amber-700 border border-amber-200/80">
                                                <svg class="w-3.5 h-3.5 text-amber-500 fill-amber-500" viewBox="0 0 24 24">
                                                    <path d="M12 2l3.09 6.26L22 9.27l-5 4.87 1.18 6.88L12 17.77l-6.18 3.25L7 14.14 2 9.27l6.91-1.01L12 2z" />
                                                </svg>
                                                <span>Penilaian Anda</span>
                                            </div>
                                            <h3 class="text-base font-bold text-slate-900 pt-1">
                                                Ulasan untuk {transaction.resto_profile?.resto_name || transaction.resto?.store_name || storeName || 'Resto'}
                                            </h3>
                                        </div>
                                        <span class="inline-flex items-center gap-1 text-[11px] font-semibold text-emerald-600 bg-emerald-50 px-2.5 py-1 rounded-full border border-emerald-200">
                                            <i class="ti ti-circle-check text-xs"></i>
                                            Terverifikasi
                                        </span>
                                    </div>

                                    <div class="p-4 rounded-xl bg-slate-50/80 border border-slate-200/80 space-y-2">
                                        <div class="flex items-center gap-1">
                                            {#each [1, 2, 3, 4, 5] as star}
                                                <svg
                                                    class="w-5 h-5 {transaction.store_review.rating >= star ? 'text-amber-400 fill-amber-400' : 'text-slate-300 fill-slate-100'}"
                                                    viewBox="0 0 24 24"
                                                    fill="currentColor"
                                                    stroke="currentColor"
                                                    stroke-width="1"
                                                >
                                                    <path d="M12 2l3.09 6.26L22 9.27l-5 4.87 1.18 6.88L12 17.77l-6.18 3.25L7 14.14 2 9.27l6.91-1.01L12 2z" />
                                                </svg>
                                            {/each}
                                            <span class="ml-2 text-xs font-bold text-slate-700">
                                                {transaction.store_review.rating}.0 / 5.0
                                            </span>
                                        </div>
                                        {#if transaction.store_review.comment}
                                            <p class="text-xs text-slate-700 italic leading-relaxed pt-1">
                                                "{transaction.store_review.comment}"
                                            </p>
                                        {/if}
                                        <p class="text-[10px] text-slate-400 pt-1">
                                            Diberikan pada {formatDate(transaction.store_review.created_at)}
                                        </p>
                                    </div>
                                {:else}
                                    <div class="space-y-3">
                                        <div class="flex items-start justify-between gap-2">
                                            <div>
                                                <span class="text-xs font-bold text-amber-700 uppercase tracking-widest block">
                                                    Pesanan Selesai
                                                </span>
                                                <h3 class="text-base font-bold text-slate-900">
                                                    Beri Rating & Ulasan Resto
                                                </h3>
                                                <p class="text-xs text-slate-500 mt-0.5">
                                                    Penilaian Anda akan langsung tampil dan membantu pelanggan lain.
                                                </p>
                                            </div>
                                        </div>

                                        <!-- Interactive Star Picker -->
                                        <div class="py-2 flex flex-col sm:flex-row sm:items-center gap-3">
                                            <div class="flex items-center gap-1">
                                                {#each [1, 2, 3, 4, 5] as star}
                                                    {@const isFilled = (hoverRating || selectedRating) >= star}
                                                    <button
                                                        type="button"
                                                        onclick={() => (selectedRating = star)}
                                                        onmouseenter={() => (hoverRating = star)}
                                                        onmouseleave={() => (hoverRating = 0)}
                                                        class="p-1 rounded-xl transition-all duration-150 hover:scale-115 active:scale-95 cursor-pointer focus:outline-none focus:ring-2 focus:ring-amber-400/40"
                                                        aria-label={`Beri bintang ${star}`}
                                                    >
                                                        <svg
                                                            class="w-8 h-8 sm:w-9 sm:h-9 transition-colors duration-150 {isFilled ? 'text-amber-400 fill-amber-400 drop-shadow-sm' : 'text-slate-300 fill-slate-100'}"
                                                            viewBox="0 0 24 24"
                                                            stroke="currentColor"
                                                            stroke-width="1.2"
                                                        >
                                                            <path stroke-linecap="round" stroke-linejoin="round" d="M12 2l3.09 6.26L22 9.27l-5 4.87 1.18 6.88L12 17.77l-6.18 3.25L7 14.14 2 9.27l6.91-1.01L12 2z" />
                                                        </svg>
                                                    </button>
                                                {/each}
                                            </div>

                                            <div class="inline-flex items-center gap-1.5 text-xs font-bold text-amber-800 bg-amber-50 px-3 py-1.5 rounded-full border border-amber-200/80 shadow-2xs">
                                                <span class="w-1.5 h-1.5 rounded-full bg-amber-500 animate-pulse"></span>
                                                <span class="font-extrabold">{hoverRating || selectedRating} / 5</span>
                                                <span class="text-amber-400">•</span>
                                                <span>
                                                    {#if (hoverRating || selectedRating) === 5}
                                                        Luar Biasa Puas!
                                                    {:else if (hoverRating || selectedRating) === 4}
                                                        Enak & Puas
                                                    {:else if (hoverRating || selectedRating) === 3}
                                                        Cukup Baik
                                                    {:else if (hoverRating || selectedRating) === 2}
                                                        Kurang Puas
                                                    {:else}
                                                        Sangat Kurang
                                                    {/if}
                                                </span>
                                            </div>
                                        </div>

                                        <div class="space-y-1.5">
                                            <label for="rating-comment-input" class="block text-xs font-bold text-slate-700">
                                                Catatan / Ulasan Anda (Opsional)
                                            </label>
                                            <textarea
                                                id="rating-comment-input"
                                                bind:value={reviewComment}
                                                rows="3"
                                                placeholder="Ceritakan kepuasan rasa masakan, kemasan, atau keramahan pelayanan..."
                                                class="w-full text-xs rounded-xl border border-slate-200 bg-white p-3 text-slate-800 focus:outline-none focus:ring-2 focus:ring-amber-500 transition"
                                            ></textarea>
                                        </div>

                                        <div class="flex justify-end pt-1">
                                            <button
                                                type="button"
                                                onclick={submitStoreReview}
                                                disabled={submittingReview}
                                                class="px-5 py-2.5 rounded-xl text-xs font-bold text-white shadow-xs transition hover:opacity-95 active:scale-95 disabled:opacity-50 cursor-pointer flex items-center gap-1.5"
                                                style="background-color: {primary};"
                                            >
                                                {#if submittingReview}
                                                    <i class="ti ti-loader-2 animate-spin text-sm"></i>
                                                    <span>Mengirim Ulasan...</span>
                                                {:else}
                                                    <i class="ti ti-send text-sm"></i>
                                                    <span>Kirim Penilaian Resto</span>
                                                {/if}
                                            </button>
                                        </div>
                                    </div>
                                {/if}
                            </div>
                        {/if}
                    </div>
                    <!-- ════════════════════════════════════════════════════════
                         END LEFT COLUMN
                         ════════════════════════════════════════════════════════ -->

                    <!-- ════════════════════════════════════════════════════════
                         RIGHT COLUMN (5 cols): Payment, Order Items, Actions
                         ════════════════════════════════════════════════════════ -->
                    <div class="lg:col-span-5 space-y-5 lg:sticky lg:top-6">
                        <!-- Payment Information Card -->
                        <div class="bg-white rounded-2xl shadow-sm border border-slate-200/80 overflow-hidden">
                            <div class="py-3.5 px-4 flex items-center justify-between border-b border-slate-100 bg-slate-50/60">
                                <div class="flex items-center gap-2">
                                    <i class="ti ti-wallet text-base" style="color: {primary};"></i>
                                    <h3 class="font-bold text-slate-900 text-sm">Informasi Pembayaran</h3>
                                </div>
                                <span class="text-[11px] font-semibold text-slate-500">
                                    {transaction.payment_method?.name || 'Metode Pembayaran'}
                                </span>
                            </div>

                            <div class="p-4 space-y-3.5">
                                <div class="p-3.5 rounded-xl bg-slate-50/80 border border-slate-100 flex items-center justify-between gap-2">
                                    <div>
                                        <span class="text-[10.5px] font-semibold text-slate-400 uppercase tracking-wider block">Total Tagihan</span>
                                        <span class="text-xl sm:text-2xl font-black text-slate-900" style="color: {primary};">
                                            {formatRupiah(transaction.grand_total)}
                                        </span>
                                    </div>
                                    <button
                                        type="button"
                                        onclick={() => copyToClipboard(String(Math.round(transaction.grand_total)), 'Nominal tagihan')}
                                        class="px-3 py-1.5 rounded-lg text-xs font-bold bg-white text-slate-700 border border-slate-200 hover:bg-slate-50 transition shadow-2xs cursor-pointer flex items-center gap-1"
                                    >
                                        <i class="ti ti-copy text-xs"></i>
                                        <span>Salin</span>
                                    </button>
                                </div>

                                <!-- Payment Status Alerts -->
                                {#if isCodMethod}
                                    {#if transaction.status === 'selesai' || transaction.payment_status === 'paid'}
                                        <div class="p-3.5 rounded-xl bg-emerald-50 border border-emerald-200 text-xs text-emerald-950 space-y-1">
                                            <p class="font-bold flex items-center gap-1.5 text-emerald-800">
                                                <i class="ti ti-circle-check-filled text-base text-emerald-600"></i>
                                                Pembayaran Tunai Lunas
                                            </p>
                                            <p class="text-[11px] text-emerald-800">
                                                Uang tunai telah diterima di kasir resto.
                                            </p>
                                        </div>
                                    {:else}
                                        <div class="p-3.5 rounded-xl bg-amber-50/80 border border-amber-200 text-xs text-amber-950 space-y-1.5">
                                            <p class="font-bold flex items-center gap-1.5 text-amber-800">
                                                <i class="ti ti-cash text-base text-amber-600"></i>
                                                Bayar Tunai di Kasir Resto
                                            </p>
                                            <p class="text-[11px] text-amber-800 leading-relaxed">
                                                Silakan siapkan uang tunai pas sebesar <strong class="font-bold">{formatRupiah(transaction.grand_total)}</strong> untuk dibayarkan langsung di kasir resto saat pengambilan pesanan.
                                            </p>
                                        </div>
                                    {/if}
                                {:else if isQris && qrisData && transaction.status === 'belum_bayar'}
                                    <!-- Dynamic QRIS Block -->
                                    <div class="p-4 rounded-xl bg-slate-50/70 border border-slate-200/80 flex flex-col items-center justify-center space-y-3">
                                        <div class="text-center">
                                            <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-[10.5px] font-bold bg-blue-50 text-blue-700 border border-blue-200 mb-1">
                                                <i class="ti ti-qrcode"></i> QRIS Dinamis Otomatis
                                            </span>
                                            <p class="text-[11px] text-slate-500 leading-snug">
                                                Scan QRIS dengan GoPay, OVO, DANA, ShopeePay, atau m-Banking apapun.
                                            </p>
                                            {#if qrisData.nmid}
                                                <p class="text-[10px] text-slate-400 mt-0.5 font-mono">NMID: {qrisData.nmid}</p>
                                            {/if}
                                        </div>

                                        <div class="p-2.5 bg-white rounded-xl border border-slate-200 shadow-xs flex items-center justify-center">
                                            {#if qrisData.image}
                                                <img
                                                    src={qrisData.image}
                                                    alt="QRIS Dinamis"
                                                    class="w-48 h-48 sm:w-52 sm:h-52 object-contain rounded-lg"
                                                    onerror={(e: any) => {
                                                        if (qrisData.string) {
                                                            const fallback = `https://api.qrserver.com/v1/create-qr-code/?size=300x300&data=${encodeURIComponent(qrisData.string)}`;
                                                            if (e.target.src !== fallback) {
                                                                e.target.src = fallback;
                                                            }
                                                        }
                                                    }}
                                                />
                                            {:else if qrisData.string}
                                                <img
                                                    src={`https://api.qrserver.com/v1/create-qr-code/?size=300x300&data=${encodeURIComponent(qrisData.string)}`}
                                                    alt="QRIS Dinamis"
                                                    class="w-48 h-48 sm:w-52 sm:h-52 object-contain rounded-lg"
                                                />
                                            {:else if qrisData.error}
                                                <div class="w-52 min-h-48 p-3 flex flex-col items-center justify-center text-center space-y-1.5">
                                                    <i class="ti ti-alert-circle text-2xl text-rose-500"></i>
                                                    <p class="text-xs font-bold text-rose-700">QRIS Belum Tersedia</p>
                                                    <p class="text-[10.5px] text-rose-600 leading-snug">{qrisData.error}</p>
                                                </div>
                                            {:else}
                                                <div class="w-48 h-48 flex items-center justify-center bg-slate-100 rounded-lg">
                                                    <i class="ti ti-qrcode text-3xl text-slate-400"></i>
                                                </div>
                                            {/if}
                                        </div>

                                        <div class="flex items-center gap-2 w-full pt-1">
                                            {#if qrisData.image}
                                                <button
                                                    type="button"
                                                    onclick={downloadQrisImage}
                                                    class="flex-1 py-2 px-3 rounded-xl text-xs font-bold text-white transition flex items-center justify-center gap-1.5 shadow-2xs cursor-pointer"
                                                    style="background-color: {primary};"
                                                >
                                                    <i class="ti ti-download text-xs"></i> Unduh QR
                                                </button>
                                            {/if}
                                            <button
                                                type="button"
                                                onclick={checkPaymentStatus}
                                                disabled={checkingStatus}
                                                class="flex-1 py-2 px-3 rounded-xl text-xs font-bold bg-white hover:bg-slate-50 text-slate-700 transition flex items-center justify-center gap-1.5 border border-slate-200 shadow-2xs cursor-pointer"
                                            >
                                                <i class="ti ti-refresh text-xs {checkingStatus ? 'animate-spin' : ''}"></i>
                                                <span>{checkingStatus ? 'Mengecek...' : 'Cek Status'}</span>
                                            </button>
                                        </div>

                                        <div class="flex items-center justify-center gap-1.5 text-[10.5px] text-slate-500">
                                            <span class="w-2 h-2 rounded-full bg-emerald-500 animate-pulse"></span>
                                            <span>Mengecek status pembayaran otomatis real-time...</span>
                                        </div>

                                        <div class="w-full text-xs text-slate-600 bg-white p-3 rounded-xl border border-slate-100 space-y-1">
                                            <p class="font-bold text-slate-800 text-[11px]">Cara Pembayaran QRIS:</p>
                                            <ol class="list-decimal pl-4 space-y-0.5 text-[10.5px] text-slate-500">
                                                <li>Buka aplikasi m-Banking atau E-Wallet (BCA, Mandiri, GoPay, OVO, ShopeePay, dll).</li>
                                                <li>Pilih menu <strong>Scan / QRIS</strong>.</li>
                                                <li>Arahkan kamera ke QR Code di atas.</li>
                                                <li>Konfirmasi nominal tagihan ({formatRupiah(transaction.grand_total)}).</li>
                                            </ol>
                                        </div>
                                    </div>
                                {:else if transaction.payment_method?.type === 'manual' && (transaction.status === 'belum_bayar' || transaction.status === 'menunggu')}
                                    <!-- Manual Bank Transfer -->
                                    <div class="p-3.5 rounded-xl bg-amber-50/70 border border-amber-200 space-y-2 text-xs text-amber-900">
                                        <p class="font-bold flex items-center gap-1.5 text-sm">
                                            <i class="ti ti-building-bank"></i>
                                            Transfer ke Rekening Toko:
                                        </p>
                                        <div class="bg-white p-3 rounded-xl border border-amber-200 flex items-center justify-between">
                                            <div>
                                                <p class="font-bold text-slate-900 text-sm">
                                                    {transaction.payment_method?.account_number || '—'}
                                                </p>
                                                <p class="text-slate-500">
                                                    a.n. {transaction.payment_method?.account_holder || storeName}
                                                </p>
                                            </div>
                                            <button
                                                type="button"
                                                onclick={() => copyToClipboard(transaction.payment_method?.account_number || '', 'Nomor rekening')}
                                                class="px-2.5 py-1 text-xs font-bold text-white rounded-lg"
                                                style="background: {primary};"
                                            >
                                                Salin
                                            </button>
                                        </div>
                                    </div>

                                    <div class="pt-1">
                                        {#if transaction.status === 'menunggu'}
                                            <div class="p-3.5 rounded-xl bg-blue-50 border border-blue-200 flex items-center gap-3 text-xs text-blue-800 font-medium">
                                                <i class="ti ti-clock-check text-xl text-blue-600 shrink-0"></i>
                                                <div>
                                                    <p class="font-bold">Bukti Transfer Berhasil Dikirim</p>
                                                    <p>Pembayaran Anda sedang diverifikasi oleh admin resto.</p>
                                                </div>
                                            </div>
                                        {:else}
                                            <button
                                                type="button"
                                                onclick={() => (showUploadModal = true)}
                                                class="w-full py-3 px-4 rounded-xl font-bold text-xs text-white shadow-xs transition flex items-center justify-center gap-2 cursor-pointer"
                                                style="background: {secondary};"
                                            >
                                                <i class="ti ti-upload text-sm"></i>
                                                Upload Bukti Transfer Pembayaran
                                            </button>
                                        {/if}
                                    </div>
                                {:else}
                                    <div class="p-3.5 rounded-xl bg-emerald-50 border border-emerald-200 text-xs text-emerald-950 space-y-1">
                                        <p class="font-bold flex items-center gap-1.5 text-emerald-800">
                                            <i class="ti ti-circle-check-filled text-base text-emerald-600"></i>
                                            Pembayaran Telah Lunas
                                        </p>
                                        <p class="text-[11px] text-emerald-800">
                                            Tagihan sebesar <strong class="font-bold">{formatRupiah(transaction.grand_total)}</strong> telah diselesaikan via {transaction.payment_method?.name || 'Metode Pembayaran'}.
                                        </p>
                                    </div>
                                {/if}
                            </div>
                        </div>

                        <!-- Menu Dipesan Card -->
                        <div class="bg-white rounded-2xl shadow-sm border border-slate-200/80 overflow-hidden">
                            <div class="py-3.5 px-4 flex items-center justify-between border-b border-slate-100 bg-slate-50/60">
                                <div class="flex items-center gap-2">
                                    <i class="ti ti-tools-kitchen-2 text-base" style="color: {primary};"></i>
                                    <h3 class="font-bold text-slate-900 text-sm">Menu Dipesan ({transaction.items?.length || 0})</h3>
                                </div>
                            </div>

                            <div class="p-4 space-y-3">
                                <div class="divide-y divide-slate-100">
                                    {#each transaction.items || [] as item}
                                        {@const unitPrice = Number(item.price) > 0 ? Number(item.price) : (Number(item.subtotal) > 0 && item.quantity > 0 ? Number(item.subtotal) / item.quantity : 0)}
                                        <div class="py-3 first:pt-0 last:pb-0 flex items-start gap-3">
                                            {#if item.product?.image}
                                                <img
                                                    src={item.product.image.startsWith('http') ? item.product.image : `/storage/${item.product.image}`}
                                                    alt={item.product_name}
                                                    class="w-12 h-12 rounded-xl object-cover shrink-0 border border-slate-100 bg-slate-50"
                                                />
                                            {:else}
                                                <div class="w-12 h-12 rounded-xl bg-slate-100 flex items-center justify-center shrink-0 text-slate-400">
                                                    <i class="ti ti-tools-kitchen-2 text-lg"></i>
                                                </div>
                                            {/if}

                                            <div class="flex-1 min-w-0">
                                                <p class="font-bold text-xs sm:text-sm text-slate-900 leading-snug line-clamp-2">
                                                    {item.product_name}
                                                </p>
                                                {#if item.product_variant_name}
                                                    <span class="inline-block px-1.5 py-0.5 text-[10px] font-semibold bg-slate-100 text-slate-600 rounded mt-0.5">
                                                        Varian: {item.product_variant_name}
                                                    </span>
                                                {/if}
                                                <OrderItemModifiers {item} compact={true} class="mt-1" />
                                                <div class="flex items-center justify-between text-xs text-slate-500 mt-1.5">
                                                    <span>{item.quantity}x {formatRupiah(unitPrice)}</span>
                                                    <span class="font-bold text-slate-900">
                                                        {formatRupiah(item.subtotal || unitPrice * item.quantity)}
                                                    </span>
                                                </div>
                                            </div>
                                        </div>
                                    {/each}
                                </div>

                                <!-- Price Breakdown -->
                                <div class="pt-3 border-t border-slate-100 space-y-1.5 text-xs text-slate-600">
                                    <div class="flex justify-between">
                                        <span>Subtotal Menu</span>
                                        <span class="font-semibold text-slate-800">{formatRupiah(transaction.subtotal)}</span>
                                    </div>

                                    {#if Number(transaction.discount_amount) > 0}
                                        <div class="flex justify-between text-emerald-600">
                                            <span>Diskon Voucher</span>
                                            <span class="font-semibold">- {formatRupiah(transaction.discount_amount)}</span>
                                        </div>
                                    {/if}

                                    <div class="flex justify-between">
                                        <span>Pengambilan (Ambil di Resto)</span>
                                        <span class="font-bold text-emerald-600">Gratis (Rp 0)</span>
                                    </div>

                                    {#if Number(transaction.admin_fee) > 0}
                                        <div class="flex justify-between">
                                            <span>Biaya Layanan</span>
                                            <span class="font-semibold text-slate-800">{formatRupiah(transaction.admin_fee)}</span>
                                        </div>
                                    {/if}

                                    {#if Number(transaction.application_fee) > 0}
                                        <div class="flex justify-between">
                                            <span>Biaya Aplikasi</span>
                                            <span class="font-semibold text-slate-800">{formatRupiah(transaction.application_fee)}</span>
                                        </div>
                                    {/if}

                                    {#if transaction.additional_costs && Array.isArray(transaction.additional_costs)}
                                        {#each transaction.additional_costs as cost}
                                            {#if Number(cost.value) > 0}
                                                <div class="flex justify-between">
                                                    <span>{cost.name}</span>
                                                    <span class="font-semibold text-slate-800">{formatRupiah(cost.value)}</span>
                                                </div>
                                            {/if}
                                        {/each}
                                    {/if}

                                    <div class="flex justify-between items-center pt-2.5 border-t border-slate-100 text-sm font-black text-slate-900">
                                        <span>Total Pembayaran</span>
                                        <span class="text-base" style="color: {primary};">
                                            {formatRupiah(transaction.grand_total)}
                                        </span>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- Bottom Actions -->
                        <div class="flex items-center justify-between gap-3 pt-1">
                            <a
                                href={backToStoreLink}
                                class="px-4 py-2.5 rounded-xl text-xs font-bold text-slate-700 bg-white border border-slate-200 hover:bg-slate-50 transition flex items-center gap-1.5 shadow-2xs"
                            >
                                <i class="ti ti-arrow-left"></i>
                                <span>Kembali ke Menu</span>
                            </a>

                            {#if restoWhatsAppLink}
                                <a
                                    href={restoWhatsAppLink}
                                    target="_blank"
                                    rel="noopener noreferrer"
                                    class="px-4 py-2.5 rounded-xl text-xs font-bold text-emerald-700 bg-emerald-50 border border-emerald-200/80 hover:bg-emerald-100 transition flex items-center gap-1.5 shadow-2xs"
                                >
                                    <i class="ti ti-brand-whatsapp text-sm text-emerald-600"></i>
                                    <span>Hubungi Dapur</span>
                                </a>
                            {/if}
                        </div>
                    </div>
                    <!-- ════════════════════════════════════════════════════════
                         END RIGHT COLUMN
                         ════════════════════════════════════════════════════════ -->

                </div>
            {/if}

        </div>
    </div>

    <!-- Upload Proof Modal -->
    {#if showUploadModal}
        <div class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-black/60 backdrop-blur-sm" transition:fade={{ duration: 150 }}>
            <div class="bg-white dark:bg-slate-900 rounded-3xl max-w-md w-full p-6 shadow-2xl border border-slate-100 dark:border-slate-800 space-y-4">
                <div class="flex items-center justify-between border-b border-slate-100 dark:border-slate-800 pb-3">
                    <h3 class="font-bold text-slate-900 dark:text-white text-base">Upload Bukti Transfer</h3>
                    <button
                        type="button"
                        onclick={() => (showUploadModal = false)}
                        class="p-1 rounded-full text-slate-400 hover:text-slate-600"
                    >
                        <i class="ti ti-x text-lg"></i>
                    </button>
                </div>

                <div class="space-y-3">
                    <p class="text-xs text-slate-500 dark:text-slate-400 leading-relaxed">
                        Unggah foto atau tangkapan layar (screenshot) bukti transfer Anda untuk pesanan #{transaction?.transaction_number}. Format JPG/PNG maksimal 5MB.
                    </p>

                    {#if proofPreview}
                        <div class="relative rounded-2xl overflow-hidden border border-slate-200 dark:border-slate-700">
                            <img src={proofPreview} alt="Preview Bukti" class="w-full h-48 object-cover" />
                            <button
                                type="button"
                                onclick={() => {
                                    proofFile = null;
                                    proofPreview = '';
                                }}
                                class="absolute top-2 right-2 p-1.5 rounded-full bg-black/60 text-white hover:bg-black/80"
                            >
                                <i class="ti ti-trash"></i>
                            </button>
                        </div>
                    {:else}
                        <label class="border-2 border-dashed border-slate-300 dark:border-slate-700 rounded-2xl p-6 flex flex-col items-center justify-center cursor-pointer hover:border-slate-400 transition bg-slate-50 dark:bg-slate-800/50">
                            <i class="ti ti-cloud-upload text-3xl text-slate-400 mb-2"></i>
                            <span class="text-xs font-bold text-slate-700 dark:text-slate-300">Pilih Foto Bukti Transfer</span>
                            <span class="text-[10px] text-slate-400 mt-1">PNG, JPG atau WEBP (Maks 5MB)</span>
                            <input type="file" accept="image/*" onchange={handleFileChange} class="hidden" />
                        </label>
                    {/if}
                </div>

                <div class="flex items-center justify-end gap-2 pt-2 border-t border-slate-100 dark:border-slate-800">
                    <button
                        type="button"
                        onclick={() => (showUploadModal = false)}
                        class="px-4 py-2.5 rounded-xl text-xs font-bold text-slate-600 dark:text-slate-300 hover:bg-slate-100 dark:hover:bg-slate-800"
                    >
                        Batal
                    </button>
                    <button
                        type="button"
                        onclick={uploadProof}
                        disabled={!proofFile || uploadingProof}
                        class="px-5 py-2.5 rounded-xl text-xs font-bold text-white shadow disabled:opacity-50 flex items-center gap-1.5"
                        style="background: {primary};"
                    >
                        {#if uploadingProof}
                            <i class="ti ti-loader-2 animate-spin"></i>
                            Mengunggah...
                        {:else}
                            Kirim Bukti Pembayaran
                        {/if}
                    </button>
                </div>
            </div>
        </div>
    {/if}
</StorefrontLayout>
