<script lang="ts">
    import AdminLayout from '@/components/layouts/AdminLayout.svelte';
    import OrderItemModifiers from '@/components/Storefront/OrderItemModifiers.svelte';
    import { updateStatus as updateTransactionStatusRoute } from '@/routes/admin/transactions';
    import { page, router } from '@inertiajs/svelte';
    import { showToast } from '@/utils/toast';

    let {
        transaction,
        statusLabels = {},
        storeName = '',
        storeLogo = '',
        biteshipEnabled = false,
        storeCouriers = [],
    } = $props();

    const primary = $derived(
        (page.props as any).theme?.primary_color ?? '#0c4cb4',
    );
    const secondary = $derived(
        (page.props as any).theme?.secondary_color ?? '#fa7315',
    );
    const storeSettings = $derived((page.props as any).settings ?? {});

    const deliverySteps = [
        {
            key: 'dikemas',
            label: 'Dikemas',
            icon: 'ti-package',
            desc: 'Paket sedang dikemas',
        },
        {
            key: 'out_for_pickup',
            label: 'Dijemput',
            icon: 'ti-building-warehouse',
            desc: 'Paket sudah dipick oleh kurir',
        },
        {
            key: 'dikirim',
            label: 'Dikirim',
            icon: 'ti-truck',
            desc: 'Dalam perjalanan ke tujuan',
        },
        {
            key: 'arrived',
            label: 'Tiba',
            icon: 'ti-map-pin-check',
            desc: 'Paket telah tiba di tujuan',
        },
        {
            key: 'selesai',
            label: 'Selesai',
            icon: 'ti-circle-check',
            desc: 'Pesanan selesai dikonfirmasi pelanggan',
        },
    ];

    const storeCourierCurrentStatus = $derived(
        transaction.status === 'selesai'
            ? 'selesai'
            : transaction.delivery_arrived_at
              ? 'arrived'
              : transaction.status,
    );

    function getStoreCourierStepState(
        stepKey: string,
    ): 'done' | 'active' | 'pending' {
        const statusOrder = [
            'dikemas',
            'out_for_pickup',
            'dikirim',
            'arrived',
            'selesai',
        ];
        const currentIdx = statusOrder.indexOf(storeCourierCurrentStatus);
        const stepIdx = statusOrder.indexOf(stepKey);

        if (stepIdx < currentIdx) {
            return 'done';
        }
        if (stepIdx === currentIdx) {
            return 'active';
        }
        return 'pending';
    }

    // svelte-ignore state_referenced_locally
    let newStatus = $state(transaction.status);
    let cancelReason = $state('');
    let showStatusModal = $state(false);
    let showRejectModal = $state(false);
    let rejectNotes = $state('');
    let isUpdating = $state(false);

    // Resi tracking modal state and method
    let showResiModal = $state(false);

    let itemDigitalNotes = $state<Record<string, string>>({});
    let savingDigitalNote = $state<Record<string, boolean>>({});

    $effect(() => {
        if (transaction?.items) {
            transaction.items.forEach((item: any) => {
                if (item.product?.is_digital) {
                    if (itemDigitalNotes[item.id] === undefined) {
                        itemDigitalNotes[item.id] = item.note || '';
                    }
                }
            });
        }
    });

    function saveDigitalNote(itemId: string) {
        const noteValue = itemDigitalNotes[itemId] || '';
        savingDigitalNote[itemId] = true;
        router.post(
            `/admin/transactions/${transaction.id}/items/${itemId}/note`,
            {
                note: noteValue,
            },
            {
                onSuccess: () => {
                    showToast(
                        'Informasi produk digital berhasil disimpan & email terkirim!',
                        'success',
                    );
                },
                onError: (err: any) => {
                    const first = Object.values(err)[0] as string;
                    showToast(first ?? 'Gagal menyimpan catatan.', 'error');
                },
                onFinish: () => {
                    savingDigitalNote[itemId] = false;
                },
            },
        );
    }

    // Image/Video Gallery Preview Modal
    let showPreviewModal = $state(false);
    let previewItems = $state<string[]>([]);
    let previewIndex = $state(0);

    function openPreview(items: string[], index: number) {
        previewItems = items;
        previewIndex = index;
        showPreviewModal = true;
    }

    function closePreview() {
        showPreviewModal = false;
    }

    function nextPreview() {
        if (previewItems.length > 0) {
            previewIndex = (previewIndex + 1) % previewItems.length;
        }
    }

    function prevPreview() {
        if (previewItems.length > 0) {
            previewIndex =
                (previewIndex - 1 + previewItems.length) % previewItems.length;
        }
    }

    function handleKeydown(event: KeyboardEvent) {
        if (!showPreviewModal) return;
        if (event.key === 'Escape') closePreview();
        if (event.key === 'ArrowRight') nextPreview();
        if (event.key === 'ArrowLeft') prevPreview();
    }

    function isVideo(path: string): boolean {
        const ext = path.split('.').pop()?.toLowerCase();
        return ['mp4', 'webm', 'ogg', 'mov', 'm4v'].includes(ext ?? '');
    }
    // svelte-ignore state_referenced_locally
    let resiInput = $state(transaction.tracking_number ?? '');
    // svelte-ignore state_referenced_locally
    let courierInput = $state(transaction.courier_name ?? '');
    let submittingResi = $state(false);

    function submitResi() {
        if (!resiInput.trim()) {
            showToast('Nomor resi tidak boleh kosong.', 'error');
            return;
        }
        submittingResi = true;
        router.post(
            `/admin/transactions/${transaction.id}/tracking`,
            {
                tracking_number: resiInput.trim(),
                courier_name: courierInput.trim() || null,
            },
            {
                onSuccess: () => {
                    showToast(
                        'Nomor resi berhasil disimpan. Status diubah ke Dikirim.',
                        'success',
                    );
                    showResiModal = false;
                },
                onError: (err: any) => {
                    const first = Object.values(err)[0] as string;
                    showToast(first ?? 'Gagal menyimpan nomor resi.', 'error');
                },
                onFinish: () => {
                    submittingResi = false;
                },
            },
        );
    }

    const paymentMethod = $derived(
        transaction.payment_method ?? transaction.paymentMethod,
    );
    const pm = $derived(
        transaction.payment_method ?? (transaction as any).paymentMethod,
    );
    const extractedChannel = $derived.by(() => {
        if (!transaction.notes) return '';
        const match = transaction.notes.match(
            /\[(?:Channel|Midtrans Channel):\s*([^\]]+)\]/i,
        );
        return match ? match[1].trim() : '';
    });
    const isQRIS = $derived.by(() => {
        const type = (pm?.type || '').toLowerCase();
        const name = (pm?.name || '').toLowerCase();
        const ch = extractedChannel.toLowerCase();
        return type === 'qris' || name.includes('qris') || ch.includes('qris');
    });
    const isVA = $derived.by(() => {
        const type = (pm?.type || '').toLowerCase();
        const name = (pm?.name || '').toLowerCase();
        const ch = extractedChannel.toLowerCase();
        return (
            type.includes('va') ||
            type.includes('virtual_account') ||
            name.includes('virtual account') ||
            name.includes('va') ||
            ch.includes('va') ||
            ch.includes('virtual account')
        );
    });
    const isBankTransfer = $derived.by(() => {
        const type = (pm?.type || '').toLowerCase();
        const name = (pm?.name || '').toLowerCase();
        return (
            type === 'bank_transfer' ||
            type === 'manual_bank' ||
            name.includes('transfer bank') ||
            !!pm?.account_number
        );
    });
    const qrImageUrl = $derived.by(() => {
        if (pm?.settings?.qr_code)
            return pm.settings.qr_code.startsWith('http')
                ? pm.settings.qr_code
                : `/storage/${pm.settings.qr_code}`;
        if (pm?.settings?.qr_image)
            return pm.settings.qr_image.startsWith('http')
                ? pm.settings.qr_image
                : `/storage/${pm.settings.qr_image}`;
        return null;
    });
    const vaNumber = $derived(
        pm?.account_number ||
            pm?.settings?.account_number ||
            pm?.settings?.va_number ||
            (transaction as any).va_number ||
            null,
    );
    const bankName = $derived(
        pm?.bank_name || pm?.settings?.bank || extractedChannel || 'Bank Transfer',
    );
    const customerAddress = $derived(
        transaction.customer_address ?? transaction.customerAddress,
    );

    const coreApiPaymentInstructions = $derived.by(() => {
        const latestPay = transaction.payments?.[transaction.payments.length - 1] ?? null;
        if (!latestPay?.gateway_response) return null;
        try {
            const resp = typeof latestPay.gateway_response === 'string'
                ? JSON.parse(latestPay.gateway_response)
                : latestPay.gateway_response;
            return resp?._payment_instructions ?? null;
        } catch (e) {
            return null;
        }
    });

    const qrCodeDataUrl = $derived.by(() => {
        if (coreApiPaymentInstructions?.qr_image) return coreApiPaymentInstructions.qr_image;
        if (qrImageUrl) return qrImageUrl;
        const payloadStr = `https://qris.id/pay/${transaction.transaction_number || transaction.id}`;
        return `https://api.qrserver.com/v1/create-qr-code/?size=250x250&data=${encodeURIComponent(payloadStr)}`;
    });

    // Change Payment Method State & Helpers
    let showChangePaymentModal = $state(false);
    let selectedNewPaymentId = $state<string>('');
    let selectedMidtransChannelKey = $state<string>('qris');
    let isSubmittingPaymentChange = $state(false);

    const paymentMethodOptions = $derived(
        paymentMethods.map((p: any) => ({
            id: p.id.toString(),
            name: `${p.name} (${p.type ? p.type.toUpperCase() : 'METODE'})`,
        })),
    );

    function openChangePaymentModal() {
        selectedNewPaymentId = transaction.payment_method_id ? transaction.payment_method_id.toString() : '';
        showChangePaymentModal = true;
    }

    function submitChangePaymentMethod() {
        if (!selectedNewPaymentId) {
            showToast('Pilih metode pembayaran terlebih dahulu.', 'error');
            return;
        }
        isSubmittingPaymentChange = true;

        const payload = {
            payment_method_id: selectedNewPaymentId,
            midtrans_payment_type_key: selectedMidtransChannelKey || null,
        };

        router.post(`/admin/transactions/${transaction.id}/change-payment-method`, payload, {
            onSuccess: () => {
                showToast('Metode pembayaran berhasil diperbarui!', 'success');
                showChangePaymentModal = false;
            },
            onError: (err: any) => {
                const first = Object.values(err)[0] as string;
                showToast(first ?? 'Gagal memperbarui metode pembayaran.', 'error');
            },
            onFinish: () => {
                isSubmittingPaymentChange = false;
            },
        });
    }

    function fmt(price: any): string {
        return new Intl.NumberFormat('id-ID', {
            style: 'currency',
            currency: 'IDR',
            minimumFractionDigits: 0,
        }).format(Number(price) || 0);
    }

    function fmtDate(dateStr: string): string {
        if (!dateStr) return '-';
        return new Date(dateStr).toLocaleDateString('id-ID', {
            day: 'numeric',
            month: 'long',
            year: 'numeric',
            hour: '2-digit',
            minute: '2-digit',
        });
    }

    const statusSteps = [
        { key: 'belum_bayar', label: 'Belum Bayar', icon: 'ti-cash' },
        { key: 'menunggu', label: 'Menunggu', icon: 'ti-clock' },
        { key: 'diproses', label: 'Diproses', icon: 'ti-settings' },
        { key: 'dikemas', label: 'Dikemas', icon: 'ti-package' },
        {
            key: 'out_for_pickup',
            label: 'Out for Pickup',
            icon: 'ti-truck-delivery',
        },
        { key: 'dikirim', label: 'Dikirim', icon: 'ti-truck' },
        { key: 'selesai', label: 'Selesai', icon: 'ti-circle-check' },
    ];

    const statusIndex = $derived(
        transaction.status === 'batal'
            ? -1
            : statusSteps.findIndex((s) => s.key === transaction.status),
    );

    const statusColors: Record<string, { bg: string; text: string }> = {
        belum_bayar: { bg: '#fef3c7', text: '#92400e' },
        menunggu: { bg: '#dbeafe', text: '#1e40af' },
        diproses: { bg: '#ede9fe', text: '#5b21b6' },
        dikemas: { bg: '#cffafe', text: '#0e7490' },
        out_for_pickup: { bg: '#fef3c7', text: '#b45309' }, // Amber-100 / Amber-700
        dikirim: { bg: '#ffedd5', text: '#9a3412' },
        selesai: { bg: '#dcfce7', text: '#166534' },
        batal: { bg: '#fee2e2', text: '#991b1b' },
    };

    const latestPayment = $derived(
        transaction.payments?.[transaction.payments.length - 1] ?? null,
    );

    const isPaymentPaid = $derived(
        transaction.payment_status === 'paid' ||
            latestPayment?.status === 'confirmed' ||
            !['belum_bayar', 'menunggu', 'batal'].includes(transaction.status),
    );

    function updateStatus() {
        if (isUpdating) return;
        isUpdating = true;
        router.post(
            updateTransactionStatusRoute.url({ transaction: transaction.id }),
            {
                status: newStatus,
                cancel_reason: cancelReason,
            },
            {
                preserveScroll: true,
                onSuccess: () => {
                    showToast(
                        'Status transaksi berhasil diperbarui.',
                        'success',
                    );
                    showStatusModal = false;
                },
                onError: () => {
                    showToast('Gagal memperbarui status.', 'error');
                },
                onFinish: () => {
                    isUpdating = false;
                },
            },
        );
    }

    function confirmPickup() {
        if (isUpdating) return;
        isUpdating = true;
        router.post(
            updateTransactionStatusRoute.url({ transaction: transaction.id }),
            {
                status: 'selesai',
            },
            {
                preserveScroll: true,
                onSuccess: () => {
                    showToast(
                        'Pesanan berhasil diserahterimakan (diambil)!',
                        'success',
                    );
                },
                onError: () => {
                    showToast('Gagal memproses pengambilan.', 'error');
                },
                onFinish: () => {
                    isUpdating = false;
                },
            },
        );
    }

    function markReadyForPickup() {
        updateTransactionStatus('out_for_pickup', 'Status berhasil diubah: Pesanan Siap Diambil di Toko!');
    }

    function updateTransactionStatus(targetStatus: string, successMsg: string) {
        if (isUpdating) return;
        isUpdating = true;
        router.post(
            updateTransactionStatusRoute.url({ transaction: transaction.id }),
            {
                status: targetStatus,
            },
            {
                preserveScroll: true,
                onSuccess: () => {
                    showToast(successMsg, 'success');
                },
                onError: () => {
                    showToast('Gagal mengubah status transaksi.', 'error');
                },
                onFinish: () => {
                    isUpdating = false;
                },
            },
        );
    }

    let storeBookingCode = $state('');
    let storeTrackingNumber = $state('');
    let customDeliveryLog = $state('');
    let showStoreResiForm = $state(false);
    let storeActionLoading = $state(false);
    let selectedCourierId = $state('');
    let deliveryFileInput: HTMLInputElement | null = $state(null);
    let isUploadingPhotos = $state(false);

    $effect(() => {
        storeBookingCode = transaction.booking_code ?? '';
        storeTrackingNumber = transaction.tracking_number ?? '';
        showStoreResiForm = !transaction.tracking_number;
        selectedCourierId = transaction.courier_user_id ?? '';
    });

    function assignCourier(courierId: string) {
        storeActionLoading = true;
        router.post(
            `/admin/transactions/${transaction.id}/tracking`,
            {
                courier_user_id: courierId || null,
            },
            {
                onSuccess: () => {
                    showToast('Petugas kurir toko berhasil diperbarui!', 'success');
                },
                onError: () => {
                    showToast('Gagal menugaskan kurir toko.', 'error');
                },
                onFinish: () => {
                    storeActionLoading = false;
                },
            },
        );
    }

    function generateStoreBooking() {
        storeActionLoading = true;
        const autoCode = 'ST-' + transaction.transaction_number;
        const autoResi =
            'RSI-' +
            transaction.transaction_number.replace('TRX-', '') +
            '-' +
            new Date().toISOString().slice(0, 10).replace(/-/g, '');
        router.post(
            `/admin/transactions/${transaction.id}/tracking`,
            {
                booking_code: autoCode,
                tracking_number: autoResi,
                status: 'dikemas',
            },
            {
                onSuccess: () => {
                    showToast(
                        'Kode booking & Resi kurir toko berhasil dibuat!',
                        'success',
                    );
                },
                onError: () => {
                    showToast('Gagal membuat kode booking.', 'error');
                },
                onFinish: () => {
                    storeActionLoading = false;
                },
            },
        );
    }

    function generateStoreResi() {
        const autoResi =
            'RSI-' +
            transaction.transaction_number.replace('TRX-', '') +
            '-' +
            new Date().toISOString().slice(0, 10).replace(/-/g, '');
        storeTrackingNumber = autoResi;
    }

    function saveStoreTracking() {
        if (!storeTrackingNumber.trim()) {
            showToast('Nomor resi tidak boleh kosong.', 'warning');
            return;
        }
        storeActionLoading = true;
        router.post(
            `/admin/transactions/${transaction.id}/tracking`,
            {
                tracking_number: storeTrackingNumber,
            },
            {
                onSuccess: () => {
                    showToast(
                        'Nomor resi kurir toko berhasil disimpan!',
                        'success',
                    );
                    showStoreResiForm = false;
                },
                onError: () => {
                    showToast('Gagal menyimpan nomor resi.', 'error');
                },
                onFinish: () => {
                    storeActionLoading = false;
                },
            },
        );
    }

    function addCustomLog() {
        if (!customDeliveryLog.trim()) {
            showToast('Catatan riwayat tidak boleh kosong.', 'warning');
            return;
        }
        storeActionLoading = true;
        router.post(
            `/admin/transactions/${transaction.id}/delivery-history`,
            {
                description: customDeliveryLog,
            },
            {
                onSuccess: () => {
                    showToast(
                        'Riwayat pengiriman berhasil ditambahkan!',
                        'success',
                    );
                    customDeliveryLog = '';
                },
                onError: () => {
                    showToast('Gagal menambahkan riwayat.', 'error');
                },
                onFinish: () => {
                    storeActionLoading = false;
                },
            },
        );
    }

    function handleDeliveryPhotosUpload(e: Event) {
        const input = e.target as HTMLInputElement;
        if (!input.files || input.files.length === 0) return;

        const formData = new FormData();
        for (let i = 0; i < input.files.length; i++) {
            formData.append('photos[]', input.files[i]);
        }

        isUploadingPhotos = true;
        router.post(
            `/admin/transactions/${transaction.id}/delivery-photos`,
            formData,
            {
                forceFormData: true,
                onSuccess: () => {
                    showToast('Foto bukti pengiriman berhasil diunggah.', 'success');
                    if (deliveryFileInput) deliveryFileInput.value = '';
                },
                onError: (err: any) => {
                    const msg = Object.values(err)[0] as string;
                    showToast(msg || 'Gagal mengunggah foto.', 'error');
                },
                onFinish: () => {
                    isUploadingPhotos = false;
                },
            },
        );
    }

    function deleteDeliveryPhoto(idx: number) {
        if (!confirm('Hapus foto bukti pengiriman ini?')) return;
        router.delete(
            `/admin/transactions/${transaction.id}/delivery-photos/${idx}`,
            {
                onSuccess: () => {
                    showToast('Foto bukti pengiriman berhasil dihapus.', 'success');
                },
                onError: () => {
                    showToast('Gagal menghapus foto.', 'error');
                },
            },
        );
    }

    function confirmPayment() {
        isUpdating = true;
        router.post(
            `/admin/transactions/${transaction.id}/confirm-payment`,
            {},
            {
                onSuccess: () => {
                    showToast('Pembayaran berhasil dikonfirmasi.', 'success');
                },
                onError: () => {
                    showToast('Gagal mengkonfirmasi pembayaran.', 'error');
                },
                onFinish: () => {
                    isUpdating = false;
                },
            },
        );
    }

    function rejectPayment() {
        if (!rejectNotes.trim()) {
            showToast('Masukkan alasan penolakan.', 'error');
            return;
        }
        isUpdating = true;
        router.post(
            `/admin/transactions/${transaction.id}/reject-payment`,
            {
                notes: rejectNotes,
            },
            {
                onSuccess: () => {
                    showToast('Pembayaran ditolak.', 'success');
                    showRejectModal = false;
                    rejectNotes = '';
                },
                onError: () => {
                    showToast('Gagal menolak pembayaran.', 'error');
                },
                onFinish: () => {
                    isUpdating = false;
                },
            },
        );
    }

    function formatImagePath(path: string | null | undefined): string {
        if (!path) return '/noimage/image.png';
        if (
            path.startsWith('http://') ||
            path.startsWith('https://') ||
            path.startsWith('/')
        ) {
            return path;
        }
        return '/storage/' + path;
    }

    function fmtRp(val: any): string {
        const num = parseFloat(val);
        if (isNaN(num) || num === 0) return 'Rp 0';
        return new Intl.NumberFormat('id-ID', {
            style: 'currency',
            currency: 'IDR',
            minimumFractionDigits: 0,
        }).format(num);
    }

    let pickupTime = $state('');
    let showPickupModal = $state(false);
    let vehicleType = $state('motorcycle');
    let bookingLoading = $state(false);
    let trackingTimeline = $state<any[]>([]);
    let trackingLoading = $state(false);
    let trackingErr = $state('');

    let showEditPickupModal = $state(false);
    let adminPickupDateTime = $state('');
    let updatingPickupTime = $state(false);

    function openEditPickupModal() {
        if (transaction.pickup_at) {
            const d = new Date(transaction.pickup_at);
            const year = d.getFullYear();
            const month = String(d.getMonth() + 1).padStart(2, '0');
            const date = String(d.getDate()).padStart(2, '0');
            const hours = String(d.getHours()).padStart(2, '0');
            const minutes = String(d.getMinutes()).padStart(2, '0');
            adminPickupDateTime = `${year}-${month}-${date}T${hours}:${minutes}`;
        } else {
            const now = new Date();
            now.setMinutes(now.getMinutes() + 60);
            const year = now.getFullYear();
            const month = String(now.getMonth() + 1).padStart(2, '0');
            const date = String(now.getDate()).padStart(2, '0');
            const hours = String(now.getHours()).padStart(2, '0');
            const minutes = String(now.getMinutes()).padStart(2, '0');
            adminPickupDateTime = `${year}-${month}-${date}T${hours}:${minutes}`;
        }
        showEditPickupModal = true;
    }

    function submitUpdatePickupTime() {
        if (!adminPickupDateTime) {
            showToast('Pilih tanggal dan jam pickup.', 'error');
            return;
        }
        updatingPickupTime = true;
        router.post(
            `/admin/transactions/${transaction.id}/pickup-time`,
            {
                pickup_at: adminPickupDateTime.replace('T', ' ') + ':00',
            },
            {
                onSuccess: () => {
                    showEditPickupModal = false;
                    showToast('Jadwal pengambilan berhasil diperbarui.', 'success');
                },
                onError: (err: any) => {
                    const first = Object.values(err)[0] as string;
                    showToast(first ?? 'Gagal memperbarui jadwal pengambilan.', 'error');
                },
                onFinish: () => {
                    updatingPickupTime = false;
                },
            }
        );
    }

    function translateBiteshipDesc(desc) {
        if (!desc) return '';
        const descLower = desc.toLowerCase();

        if (descLower.includes('confirmed') && descLower.includes('notified')) {
            return 'Pesanan kurir terkonfirmasi. Kurir telah dinotifikasi untuk menjemput paket.';
        }
        if (
            descLower.includes('allocated') &&
            descLower.includes('ready to pick up')
        ) {
            return 'Kurir telah dialokasikan dan bersiap untuk menjemput paket.';
        }
        if (descLower.includes('on the way to pick up')) {
            return 'Kurir sedang dalam perjalanan menuju lokasi penjemputan.';
        }
        if (
            descLower.includes('picked') ||
            descLower.includes('dijemput') ||
            descLower.includes('diserahkan')
        ) {
            return 'Paket telah diambil oleh kurir.';
        }
        if (
            descLower.includes('in transit') ||
            descLower.includes('on the way to the destination')
        ) {
            return 'Paket sedang dalam perjalanan ke alamat penerima.';
        }
        if (
            descLower.includes('dropping off') ||
            descLower.includes('on the way to customer')
        ) {
            return 'Kurir sedang dalam perjalanan mengirimkan paket ke pelanggan.';
        }
        if (
            descLower.includes('delivered') ||
            descLower.includes('diterima') ||
            descLower.includes('sampai')
        ) {
            return 'Paket telah berhasil diterima oleh penerima.';
        }
        if (descLower.includes('returned') || descLower.includes('kembali')) {
            return 'Paket berhasil dikembalikan ke pengirim.';
        }
        if (
            descLower.includes('cancelled') ||
            descLower.includes('batal') ||
            descLower.includes('canceled')
        ) {
            return 'Pengiriman dibatalkan.';
        }
        if (descLower.includes('rejected') || descLower.includes('ditolak')) {
            return 'Pengiriman ditolak.';
        }
        if (
            descLower.includes('courier not found') ||
            descLower.includes('couriernotfound')
        ) {
            return 'Pengiriman dibatalkan karena tidak ada kurir yang tersedia.';
        }
        if (
            descLower.includes('on hold') ||
            descLower.includes('ditangguhkan')
        ) {
            return 'Pengiriman ditangguhkan sementara.';
        }
        if (descLower.includes('disposed')) {
            return 'Paket berhasil dimusnahkan.';
        }

        return desc;
    }

    function getStatusLabel(status: string, courier?: string | null): string {
        if (courier === 'self_pickup') {
            if (status === 'diproses') return 'Dipersiapkan di Toko';
            if (status === 'out_for_pickup') return 'Siap Diambil di Toko';
            if (status === 'selesai') return 'Pesanan Telah Diambil';
        } else if (courier === 'store_courier') {
            if (status === 'out_for_pickup') return 'Paket Diambil Kurir';
            if (status === 'dikirim') return 'Dalam Pengantaran';
            if (status === 'selesai') return 'Pesanan Diterima';
        }
        return statusLabels[status] ?? status;
    }

    const availableStatusOptions = $derived.by(() => {
        if (transaction.shipping_courier === 'self_pickup') {
            return [
                ['belum_bayar', 'Belum Bayar'],
                ['menunggu', 'Menunggu Konfirmasi'],
                ['diproses', 'Dipersiapkan di Toko'],
                ['out_for_pickup', 'Siap Diambil di Toko'],
                ['selesai', 'Pesanan Telah Diambil'],
                ['batal', 'Batal'],
            ];
        }
        if (transaction.shipping_courier === 'store_courier') {
            return [
                ['belum_bayar', 'Belum Bayar'],
                ['menunggu', 'Menunggu Konfirmasi'],
                ['diproses', 'Diproses'],
                ['dikemas', 'Dikemas'],
                ['out_for_pickup', 'Paket Diambil Kurir'],
                ['dikirim', 'Dalam Pengantaran (Kurir Toko)'],
                ['selesai', 'Pesanan Diterima'],
                ['batal', 'Batal'],
            ];
        }
        return Object.entries(statusLabels);
    });

    async function loadAdminTracking() {
        if (!transaction.tracking_number && transaction.shipping_courier !== 'store_courier' && transaction.shipping_courier !== 'self_pickup') return;
        trackingLoading = true;
        trackingErr = '';
        try {
            const resp = await fetch(
                `/admin/transactions/${transaction.id}/komerce/track`,
            );
            const data = await resp.json();
            if (resp.ok && data.success) {
                const isInternal = transaction.shipping_courier === 'store_courier' || transaction.shipping_courier === 'self_pickup';
                trackingTimeline = (data.history || [])
                    .map((step: any) => ({
                        ...step,
                        desc: isInternal ? step.desc : translateBiteshipDesc(step.desc),
                    }))
                    .reverse();
            } else {
                trackingErr = data.error ?? 'Gagal memuat history tracking.';
            }
        } catch {
            trackingErr = 'Gagal melacak pengiriman.';
        } finally {
            trackingLoading = false;
        }
    }

    $effect(() => {
        if (transaction.status_histories && transaction.status_histories.length > 0 && (transaction.shipping_courier === 'store_courier' || transaction.shipping_courier === 'self_pickup')) {
            trackingTimeline = [...transaction.status_histories]
                .map((h: any) => ({
                    desc: h.description,
                    date: h.created_at,
                    status: h.status,
                }))
                .reverse();
        } else if (transaction.tracking_number) {
            loadAdminTracking();
        }
    });

    function storeKomerceShipment() {
        bookingLoading = true;
        router.post(
            `/admin/transactions/${transaction.id}/komerce/store`,
            {},
            {
                onError: (err) => {
                    const first = Object.values(err)[0] as string;
                    showToast(first ?? 'Gagal booking pengiriman.', 'error');
                },
                onFinish: () => {
                    bookingLoading = false;
                },
            },
        );
    }

    function cancelKomerceShipment() {
        bookingLoading = true;
        router.post(
            `/admin/transactions/${transaction.id}/komerce/cancel`,
            {},
            {
                onError: (err) => {
                    const first = Object.values(err)[0] as string;
                    showToast(first ?? 'Gagal membatalkan booking.', 'error');
                },
                onFinish: () => {
                    bookingLoading = false;
                },
            },
        );
    }

    function requestPickupKomerce() {
        if (biteshipEnabled) {
            bookingLoading = true;
            router.post(
                `/admin/transactions/${transaction.id}/komerce/pickup`,
                {},
                {
                    onSuccess: () => {
                        showPickupModal = false;
                        showToast(
                            'Request pickup Biteship berhasil diproses.',
                            'success',
                        );
                    },
                    onError: (err: any) => {
                        const first = Object.values(err)[0] as string;
                        showToast(
                            first ?? 'Gagal mengajukan request pickup.',
                            'error',
                        );
                    },
                    onFinish: () => {
                        bookingLoading = false;
                    },
                },
            );
            return;
        }
        if (!pickupTime) {
            showToast('Silakan pilih waktu pickup.', 'error');
            return;
        }
        bookingLoading = true;
        router.post(
            `/admin/transactions/${transaction.id}/komerce/pickup`,
            {
                pickup_time: pickupTime,
                vehicle_type: vehicleType,
            },
            {
                onSuccess: () => {
                    showPickupModal = false;
                },
                onError: (err: any) => {
                    const first = Object.values(err)[0] as string;
                    showToast(
                        first ?? 'Gagal mengajukan request pickup.',
                        'error',
                    );
                },
                onFinish: () => {
                    bookingLoading = false;
                },
            },
        );
    }

    // ── Extra state for redesigned template
    let previewImageUrl = $state<string | null>(null);

    const formattedAddress = $derived.by(() => {
        const addr = transaction.customer_address ?? (transaction as any).customerAddress;
        if (!addr) return null;
        if (typeof addr === 'string') return addr;
        const parts = [
            addr.receiver_name ? `Penerima: ${addr.receiver_name} (${addr.phone_number ?? ''})` : null,
            addr.full_address,
            addr.district_name,
            addr.regency_name,
            addr.province_name,
            addr.postal_code
        ].filter(Boolean);
        return parts.join(', ');
    });

    const paymentMethodLabel = $derived.by(() => {
        const pm = transaction.payment_method ?? (transaction as any).paymentMethod;
        if (!pm) return null;
        return typeof pm === 'object' ? pm.name : pm;
    });
</script>

<svelte:head>
    <title>Transaksi {transaction.transaction_number} — Admin</title>
</svelte:head>

<AdminLayout>
    <main class="w-full max-w-[1400px] mx-auto px-4 sm:px-6 py-6">

        <!-- Page header -->
        <div class="mb-6 flex flex-col gap-4 sm:flex-row sm:items-start sm:justify-between">
            <!-- Left: back + title -->
            <div class="flex items-center gap-3">
                <a
                    href="/admin/transactions"
                    class="flex h-8 w-8 shrink-0 items-center justify-center rounded-lg border border-slate-200 text-slate-500 transition-colors hover:bg-slate-50 hover:text-slate-800"
                    aria-label="Kembali"
                >
                    <i class="ti ti-arrow-left text-sm"></i>
                </a>
                <div>
                    <div class="flex items-center gap-2 flex-wrap">
                        <h1 class="font-mono text-lg font-bold tracking-tight text-slate-900">
                            {transaction.transaction_number}
                        </h1>
                        <span
                            class="rounded-md px-2 py-0.5 text-[11px] font-semibold"
                            style="background-color: {(statusColors[transaction.status] ?? { bg: '#f1f5f9', text: '#475569' }).bg}; color: {(statusColors[transaction.status] ?? { bg: '#f1f5f9', text: '#475569' }).text};"
                        >
                            {getStatusLabel(transaction.status, transaction.shipping_courier)}
                        </span>
                        {#if transaction.shipping_courier === 'self_pickup'}
                            <span class="inline-flex items-center gap-1 rounded-md px-2 py-0.5 text-[11px] font-bold bg-purple-50 text-purple-700 border border-purple-200">
                                <i class="ti ti-building-store text-xs"></i> Self Pickup
                            </span>
                        {/if}
                    </div>
                    <div class="mt-0.5 flex items-center gap-3 text-xs text-slate-400 flex-wrap">
                        <span>Dibuat: {fmtDate(transaction.created_at)}</span>
                        {#if transaction.shipping_courier === 'self_pickup' && transaction.pickup_at_formatted}
                            <span class="font-semibold text-purple-700 flex items-center gap-1">
                                <i class="ti ti-clock text-xs"></i> Jadwal Pickup: {transaction.pickup_at_formatted}
                            </span>
                        {/if}
                    </div>
                </div>
            </div>

            <!-- Right: actions -->
            <div class="flex flex-wrap items-center gap-2">
                <!-- Print invoice -->
                <a
                    href="/admin/transactions/{transaction.id}/print-invoice"
                    target="_blank"
                    class="inline-flex items-center gap-1.5 rounded-lg border border-slate-200 px-3 py-1.5 text-xs font-medium text-slate-700 transition-colors hover:bg-slate-50"
                >
                    <i class="ti ti-printer text-sm text-slate-400"></i>
                    Invoice
                </a>

                <!-- Print thermal receipt -->
                <a
                    href="/admin/transactions/{transaction.id}/print-thermal?format=58mm&type=cashier"
                    target="_blank"
                    class="inline-flex items-center gap-1.5 rounded-lg border border-slate-200 px-3 py-1.5 text-xs font-medium text-slate-700 transition-colors hover:bg-slate-50 hover:text-orange-600"
                    title="Cetak Struk Thermal (58mm/80mm)"
                >
                    <i class="ti ti-receipt text-sm text-slate-400"></i>
                    Struk Thermal
                </a>

                <!-- Print shipping label -->
                {#if transaction.tracking_number}
                    <a
                        href="/admin/transactions/{transaction.id}/print-shipping-label"
                        target="_blank"
                        class="inline-flex items-center gap-1.5 rounded-lg border border-slate-200 px-3 py-1.5 text-xs font-medium text-slate-700 transition-colors hover:bg-slate-50"
                    >
                        <i class="ti ti-barcode text-sm text-slate-400"></i>
                        Label Kirim
                    </a>
                {/if}

                <!-- Self Pickup Actions -->
                {#if transaction.shipping_courier === 'self_pickup' && transaction.status !== 'selesai' && transaction.status !== 'batal'}
                    {#if ['diproses', 'dikemas', 'menunggu'].includes(transaction.status)}
                        <button
                            type="button"
                            onclick={markReadyForPickup}
                            disabled={isUpdating}
                            class="inline-flex items-center gap-1.5 rounded-lg bg-indigo-600 px-3 py-1.5 text-xs font-semibold text-white transition-opacity hover:opacity-90 disabled:opacity-50 shadow-2xs cursor-pointer"
                        >
                            <i class="ti ti-package-export text-sm"></i>
                            Siap Diambil di Toko
                        </button>
                    {/if}
                    {#if transaction.status === 'out_for_pickup'}
                        <button
                            type="button"
                            onclick={confirmPickup}
                            disabled={isUpdating}
                            class="inline-flex items-center gap-1.5 rounded-lg bg-emerald-600 px-3 py-1.5 text-xs font-semibold text-white transition-opacity hover:opacity-90 disabled:opacity-50 shadow-2xs cursor-pointer"
                        >
                            <i class="ti ti-circle-check text-sm"></i>
                            Konfirmasi Pengambilan
                        </button>
                    {/if}
                {/if}

                <!-- Biteship booking actions -->
                {#if transaction.status !== 'selesai' && transaction.status !== 'batal' && transaction.shipping_courier !== 'digital' && transaction.shipping_courier !== 'store_courier' && transaction.shipping_courier !== 'self_pickup'}
                    {#if !transaction.booking_code}
                        {#if biteshipEnabled}
                            <button
                                onclick={storeKomerceShipment}
                                disabled={bookingLoading}
                                class="inline-flex items-center gap-1.5 rounded-lg bg-blue-600 px-3 py-1.5 text-xs font-semibold text-white transition-opacity hover:opacity-90 disabled:opacity-50"
                            >
                                <i class="ti ti-send text-sm"></i>
                                {bookingLoading ? 'Booking...' : 'Booking Biteship'}
                            </button>
                        {:else}
                            <span class="inline-flex items-center gap-1.5 rounded-lg border border-amber-200 bg-amber-50 px-3 py-1.5 text-xs font-medium text-amber-700">
                                <i class="ti ti-alert-circle text-sm"></i>
                                Biteship belum aktif
                            </span>
                        {/if}
                    {:else if biteshipEnabled}
                        {#if ['diproses', 'dikemas'].includes(transaction.status)}
                            <button
                                onclick={requestPickupKomerce}
                                disabled={bookingLoading}
                                class="inline-flex items-center gap-1.5 rounded-lg bg-amber-500 px-3 py-1.5 text-xs font-semibold text-white transition-opacity hover:opacity-90 disabled:opacity-50"
                            >
                                <i class="ti ti-truck text-sm"></i>
                                {bookingLoading ? 'Requesting...' : 'Request Pickup'}
                            </button>
                        {/if}
                        <button
                            onclick={cancelKomerceShipment}
                            disabled={bookingLoading}
                            class="inline-flex items-center gap-1.5 rounded-lg bg-rose-600 px-3 py-1.5 text-xs font-semibold text-white transition-opacity hover:opacity-90 disabled:opacity-50"
                        >
                            <i class="ti ti-x text-sm"></i>
                            {bookingLoading ? 'Membatalkan...' : 'Batal Booking'}
                        </button>
                    {/if}
                {/if}

                <!-- Input resi -->
                {#if biteshipEnabled && transaction.status !== 'selesai' && transaction.status !== 'batal' && transaction.shipping_courier !== 'digital' && transaction.shipping_courier !== 'store_courier' && transaction.shipping_courier !== 'self_pickup'}
                    <button
                        onclick={() => (showResiModal = true)}
                        class="inline-flex items-center gap-1.5 rounded-lg px-3 py-1.5 text-xs font-semibold text-white transition-opacity hover:opacity-90"
                        style="background-color: {secondary};"
                    >
                        <i class="ti ti-truck-delivery text-sm"></i>
                        {transaction.tracking_number ? 'Ubah Resi' : 'Input Resi'}
                    </button>
                {/if}

                <!-- Kurir Toko actions -->
                {#if transaction.status !== 'selesai' && transaction.status !== 'batal' && transaction.shipping_courier === 'store_courier'}
                    {#if !transaction.booking_code || !transaction.tracking_number}
                        <button
                            type="button"
                            onclick={generateStoreBooking}
                            disabled={storeActionLoading}
                            class="inline-flex items-center gap-1.5 rounded-lg bg-emerald-600 px-3 py-1.5 text-xs font-semibold text-white transition-opacity hover:opacity-90 disabled:opacity-50 shadow-2xs cursor-pointer"
                        >
                            <i class="ti ti-truck-loading text-sm"></i>
                            {storeActionLoading ? 'Memproses...' : 'Siapkan Pengiriman Kurir Toko'}
                        </button>
                    {:else}
                        <a
                            href="/kurir/transactions/{transaction.id}"
                            target="_blank"
                            class="inline-flex items-center gap-1.5 rounded-lg border border-slate-200 bg-white px-3 py-1.5 text-xs font-semibold text-slate-700 hover:bg-slate-50 transition-colors shadow-2xs"
                        >
                            <i class="ti ti-external-link text-sm text-slate-400"></i>
                            Portal Kurir
                        </a>
                        <a
                            href="/admin/transactions/{transaction.id}/print-shipping-label"
                            target="_blank"
                            class="inline-flex items-center gap-1.5 rounded-lg border border-slate-200 bg-white px-3 py-1.5 text-xs font-semibold text-slate-700 hover:bg-slate-50 transition-colors shadow-2xs"
                        >
                            <i class="ti ti-printer text-sm text-slate-400"></i>
                            Cetak Label
                        </a>
                        <a
                            href="/admin/transactions/{transaction.id}/print-surat-jalan"
                            target="_blank"
                            class="inline-flex items-center gap-1.5 rounded-lg border border-slate-200 bg-white px-3 py-1.5 text-xs font-semibold text-slate-700 hover:bg-slate-50 transition-colors shadow-2xs"
                        >
                            <i class="ti ti-file-text text-sm text-slate-400"></i>
                            Surat Jalan
                        </a>
                    {/if}
                {/if}

                <!-- Update status -->
                {#if transaction.status !== 'selesai' && transaction.status !== 'batal'}
                    <button
                        onclick={() => (showStatusModal = true)}
                        class="inline-flex items-center gap-1.5 rounded-lg px-3 py-1.5 text-xs font-semibold text-white transition-opacity hover:opacity-90"
                        style="background-color: {primary};"
                    >
                        <i class="ti ti-edit text-sm"></i>
                        Ubah Status
                    </button>
                {/if}
            </div>
        </div>

        <div class="grid grid-cols-1 gap-5 lg:grid-cols-3">

            <!-- Main: left 2 cols -->
            <div class="space-y-5 lg:col-span-2">

                <!-- Order progress tracker -->
                {#if transaction.status !== 'batal'}
                    <div class="overflow-hidden rounded-xl border border-slate-200 bg-white">
                        <div class="border-b border-slate-100 px-5 py-3.5">
                            <p class="text-sm font-semibold text-slate-800">Perjalanan Pesanan</p>
                        </div>
                        <div class="px-5 py-5 overflow-x-auto custom-scrollbar">
                            <div class="relative flex items-start justify-between min-w-[560px]">
                                <!-- Progress line -->
                                <div class="absolute left-5 right-5 top-4 h-0.5 bg-slate-100"></div>
                                <div
                                    class="absolute left-5 top-4 h-0.5 transition-all duration-500"
                                    style="width: {statusIndex > 0 ? Math.min((statusIndex / (statusSteps.length - 1)) * 100, 100) : 0}%; background-color: {primary}; right: auto;"
                                ></div>

                                {#each statusSteps as step, i}
                                    {@const isCompleted = statusIndex >= i}
                                    {@const isCurrent = statusIndex === i}
                                    <div class="relative z-10 flex flex-col items-center gap-1.5">
                                        <div
                                            class="flex h-8 w-8 items-center justify-center rounded-full border-2 transition-all"
                                            style={isCompleted
                                                ? `background-color: ${primary}; border-color: ${primary};`
                                                : 'background-color: #fff; border-color: #e2e8f0;'}
                                        >
                                            <i
                                                class="ti {step.icon} text-xs"
                                                style={isCompleted ? 'color: #fff;' : 'color: #94a3b8;'}
                                            ></i>
                                        </div>
                                        <span
                                            class="text-[9px] font-semibold uppercase tracking-wide text-center w-14"
                                            style={isCurrent ? `color: ${primary};` : isCompleted ? 'color: #64748b;' : 'color: #94a3b8;'}
                                        >
                                            {step.label}
                                        </span>
                                    </div>
                                {/each}
                            </div>
                        </div>
                    </div>
                {:else}
                    <div class="rounded-xl border border-rose-200 bg-rose-50 px-5 py-4">
                        <div class="flex items-start gap-3">
                            <div class="flex h-8 w-8 shrink-0 items-center justify-center rounded-lg bg-rose-100 text-rose-600">
                                <i class="ti ti-circle-x text-base"></i>
                            </div>
                            <div>
                                <p class="text-sm font-semibold text-rose-800">Pesanan Dibatalkan</p>
                                {#if transaction.cancel_reason}
                                    <p class="mt-1 text-xs leading-relaxed text-rose-600/90">{transaction.cancel_reason}</p>
                                {/if}
                            </div>
                        </div>
                    </div>
                {/if}

                <!-- Product items -->
                <div class="overflow-hidden rounded-xl border border-slate-200 bg-white">
                    <div class="border-b border-slate-100 px-5 py-3.5">
                        <p class="text-sm font-semibold text-slate-800">Detail Pesanan</p>
                    </div>
                    <div class="divide-y divide-slate-100">
                        {#each transaction.items ?? [] as item}
                            <div class="flex items-start gap-3 px-5 py-4">
                                {#if item.product_image}
                                    <img src={item.product_image} alt={item.product_name} class="h-12 w-12 shrink-0 rounded-lg object-cover border border-slate-200 bg-slate-100" />
                                {:else}
                                    <div class="flex h-12 w-12 shrink-0 items-center justify-center rounded-lg border border-slate-200 bg-slate-100 text-slate-400">
                                        <i class="ti ti-package text-xl"></i>
                                    </div>
                                {/if}
                                <div class="min-w-0 flex-1">
                                    <p class="text-sm font-medium text-slate-800">{item.product_name}</p>
                                    {#if item.variant_name}
                                        <p class="text-xs text-slate-400">{item.variant_name}</p>
                                    {/if}
                                    <OrderItemModifiers {item} class="mt-1.5" />
                                </div>
                                <div class="shrink-0 text-right">
                                    <p class="text-sm font-semibold text-slate-800">
                                        {new Intl.NumberFormat('id-ID', { style: 'currency', currency: 'IDR', minimumFractionDigits: 0 }).format(item.subtotal)}
                                    </p>
                                    <p class="text-xs text-slate-400">
                                        {item.quantity}x {new Intl.NumberFormat('id-ID', { style: 'currency', currency: 'IDR', minimumFractionDigits: 0 }).format(item.harga_akhir)}
                                    </p>
                                </div>
                            </div>
                        {/each}
                    </div>

                    <!-- Price summary -->
                    <div class="border-t border-slate-100 bg-slate-50/50 px-5 py-4">
                        <div class="space-y-2">
                            <div class="flex justify-between text-sm text-slate-600">
                                <span>Subtotal</span>
                                <span class="font-medium">{transaction.subtotal_formatted ?? '—'}</span>
                            </div>
                            {#if parseFloat(transaction.shipping_fee) > 0}
                                <div class="flex justify-between text-sm text-slate-600">
                                    <span>Ongkos Kirim</span>
                                    <span class="font-medium">{transaction.shipping_cost_formatted ?? '—'}</span>
                                </div>
                            {/if}
                            {#if parseFloat(transaction.shipping_discount) > 0}
                                <div class="flex justify-between text-sm text-emerald-600">
                                    <span>Potongan Ongkir</span>
                                    <span class="font-medium">-{fmtRp(transaction.shipping_discount)}</span>
                                </div>
                            {/if}
                            {#if parseFloat(transaction.discount_amount) > 0}
                                <div class="flex justify-between text-sm text-emerald-600">
                                    <span>Diskon</span>
                                    <span class="font-medium">-{transaction.discount_amount_formatted ?? '—'}</span>
                                </div>
                            {/if}
                            {#if parseFloat(transaction.coins_value) > 0}
                                <div class="flex justify-between text-sm text-emerald-600">
                                    <span>Poin Digunakan</span>
                                    <span class="font-medium">-{fmtRp(transaction.coins_value)}</span>
                                </div>
                            {/if}
                            {#if parseFloat(transaction.admin_fee) > 0}
                                <div class="flex justify-between text-sm text-slate-600">
                                    <span>Biaya Admin</span>
                                    <span class="font-medium">{fmtRp(transaction.admin_fee)}</span>
                                </div>
                            {/if}
                            {#if parseFloat(transaction.application_fee) > 0}
                                <div class="flex justify-between text-sm text-slate-600">
                                    <span>Biaya Aplikasi</span>
                                    <span class="font-medium">{fmtRp(transaction.application_fee)}</span>
                                </div>
                            {/if}
                            {#if transaction.additional_costs && Array.isArray(transaction.additional_costs)}
                                {#each transaction.additional_costs as cost}
                                    {#if parseFloat(cost.value) > 0}
                                        <div class="flex justify-between text-sm text-slate-600">
                                            <span>{cost.name}</span>
                                            <span class="font-medium">{fmtRp(parseFloat(cost.value))}</span>
                                        </div>
                                    {/if}
                                {/each}
                            {/if}
                            <div class="flex justify-between border-t border-slate-200 pt-2 text-base font-bold text-slate-900">
                                <span>Total</span>
                                <span>{transaction.grand_total_formatted ?? '—'}</span>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Payment proof -->
                {#if transaction.payments && transaction.payments.length > 0}
                    <div class="overflow-hidden rounded-xl border border-slate-200 bg-white">
                        <div class="flex items-center justify-between border-b border-slate-100 px-5 py-3.5">
                            <p class="text-sm font-semibold text-slate-800">Bukti Pembayaran</p>
                        </div>
                        <div class="divide-y divide-slate-100">
                            {#each transaction.payments as payment}
                                <div class="px-5 py-4">
                                    <div class="flex items-start justify-between gap-4">
                                        <div class="min-w-0 flex-1">
                                            <p class="text-sm font-medium text-slate-800">{payment.payment_method?.name ?? (typeof payment.payment_method === 'string' ? payment.payment_method : '—')}</p>
                                            <p class="text-xs text-slate-400">{payment.created_at_formatted ?? '—'}</p>
                                            {#if payment.amount_formatted}
                                                <p class="mt-1 text-sm font-semibold" style="color: {primary};">{payment.amount_formatted}</p>
                                            {/if}
                                        </div>
                                        <div class="flex items-center gap-2 shrink-0">
                                            {#if payment.status === 'confirmed'}
                                                <span class="rounded-md bg-emerald-50 px-2 py-0.5 text-[11px] font-semibold text-emerald-700">Dikonfirmasi</span>
                                            {:else if payment.status === 'pending'}
                                                <button
                                                    onclick={confirmPayment}
                                                    disabled={isUpdating}
                                                    class="inline-flex items-center gap-1.5 rounded-lg bg-emerald-500 px-3 py-1.5 text-xs font-semibold text-white transition-opacity hover:opacity-90 disabled:opacity-50"
                                                >
                                                    <i class="ti ti-check text-xs"></i>
                                                    Konfirmasi
                                                </button>
                                            {/if}
                                        </div>
                                    </div>
                                    {#if payment.proof_image}
                                        <div class="mt-3">
                                            <button
                                                type="button"
                                                onclick={() => (previewImageUrl = formatImagePath(payment.proof_image))}
                                                class="overflow-hidden rounded-lg border border-slate-200 cursor-zoom-in"
                                            >
                                                <img src={formatImagePath(payment.proof_image)} alt="Bukti pembayaran" class="max-h-40 w-auto object-contain transition-opacity hover:opacity-90" />
                                            </button>
                                        </div>
                                    {/if}
                                </div>
                            {/each}
                        </div>
                    </div>
                {/if}

                <!-- Shipping / Pickup tracking -->
                {#if transaction.tracking_number || transaction.shipping_courier === 'self_pickup' || transaction.shipping_courier === 'store_courier' || (trackingTimeline && trackingTimeline.length > 0)}
                    <div class="overflow-hidden rounded-xl border border-slate-200 bg-white shadow-2xs">
                        <div class="flex items-center justify-between border-b border-slate-100 px-5 py-3.5">
                            <div class="flex items-center gap-2">
                                <i class="ti {transaction.shipping_courier === 'self_pickup' ? 'ti-building-store text-purple-600' : transaction.shipping_courier === 'store_courier' ? 'ti-moped text-emerald-600' : 'ti-truck-delivery text-blue-600'} text-base"></i>
                                <p class="text-sm font-semibold text-slate-800">
                                    {transaction.shipping_courier === 'store_courier'
                                        ? 'Riwayat Pengiriman Kurir Toko'
                                        : transaction.shipping_courier === 'self_pickup'
                                          ? 'Riwayat Pengambilan di Toko'
                                          : 'Riwayat Pengiriman (Biteship/Komerce)'}
                                </p>
                            </div>
                            {#if trackingLoading}
                                <span class="text-xs text-slate-400 flex items-center gap-1">
                                    <i class="ti ti-loader animate-spin text-sm"></i> Loading...
                                </span>
                            {/if}
                        </div>
                        <div class="px-5 py-4">
                            {#if trackingLoading && trackingTimeline.length === 0}
                                <div class="flex justify-center py-6">
                                    <i class="ti ti-loader animate-spin text-xl text-slate-400"></i>
                                </div>
                            {:else if trackingErr && trackingTimeline.length === 0}
                                <div class="text-xs text-rose-500 py-2">
                                    <i class="ti ti-alert-circle"></i> {trackingErr}
                                </div>
                            {:else if trackingTimeline.length > 0}
                                <div class="relative space-y-4 pl-4 before:absolute before:left-1 before:top-2 before:bottom-2 before:w-0.5 before:bg-slate-200">
                                    {#each trackingTimeline as track, idx}
                                        <div class="relative pl-4 before:absolute before:left-[-15px] before:top-1.5 before:h-2 before:w-2 before:rounded-full {idx === 0 ? 'before:bg-emerald-500 before:ring-2 before:ring-emerald-200' : 'before:bg-slate-300'} before:content-['']">
                                            <p class="text-xs font-semibold {idx === 0 ? 'text-slate-900 font-bold' : 'text-slate-700'}">{track.desc || track.description}</p>
                                            <p class="text-[10px] text-slate-400 font-medium">{fmtDate(track.date)}</p>
                                        </div>
                                    {/each}
                                </div>
                            {:else}
                                <p class="text-xs text-slate-400 text-center py-4">
                                    {transaction.shipping_courier === 'self_pickup'
                                        ? 'Belum ada riwayat pengambilan di toko.'
                                        : 'Tidak ada riwayat pengiriman terbaru.'}
                                </p>
                            {/if}
                        </div>
                    </div>
                {/if}
            </div>

            <!-- Sidebar: right 1 col -->
            <div class="space-y-5">

                <!-- Customer info -->
                <div class="overflow-hidden rounded-xl border border-slate-200 bg-white">
                    <div class="border-b border-slate-100 px-5 py-3.5">
                        <p class="text-sm font-semibold text-slate-800">Pelanggan</p>
                    </div>
                    <div class="px-5 py-4">
                        <div class="flex items-center gap-3 mb-4">
                            <div class="flex h-9 w-9 shrink-0 items-center justify-center rounded-full text-xs font-bold uppercase text-white" style="background-color: {primary};">
                                {transaction.customer_name?.substring(0, 2) ?? 'PL'}
                            </div>
                            <div class="min-w-0">
                                <p class="text-sm font-semibold text-slate-800 truncate">{transaction.customer_name ?? '—'}</p>
                                <p class="text-xs text-slate-400 truncate">{transaction.customer_email ?? '—'}</p>
                            </div>
                        </div>
                        {#if transaction.customer_phone}
                            <div class="flex items-center gap-2 text-xs text-slate-600">
                                <i class="ti ti-phone text-slate-400"></i>
                                {transaction.customer_phone}
                            </div>
                        {/if}
                    </div>
                </div>

                <!-- Shipping address -->
                {#if transaction.shipping_courier === 'store_courier'}
                    <!-- Kurir Toko Specialized Card -->
                    <div class="overflow-hidden rounded-xl border border-slate-200 bg-white shadow-2xs">
                        <div class="border-b border-slate-100 px-5 py-3.5 flex items-center justify-between">
                            <div class="flex items-center gap-2">
                                <i class="ti ti-truck text-base text-emerald-600"></i>
                                <p class="text-sm font-bold text-slate-800">Pengiriman Kurir Toko</p>
                            </div>
                            <span class="px-2.5 py-0.5 rounded-full text-[10px] font-black uppercase tracking-wider {
                                transaction.status === 'selesai' ? 'bg-emerald-50 text-emerald-700 border border-emerald-200' :
                                transaction.delivery_arrived_at ? 'bg-teal-50 text-teal-700 border border-teal-200' :
                                transaction.status === 'dikirim' ? 'bg-cyan-50 text-cyan-700 border border-cyan-200' :
                                transaction.status === 'out_for_pickup' ? 'bg-orange-50 text-orange-700 border border-orange-200' :
                                transaction.booking_code ? 'bg-indigo-50 text-indigo-700 border border-indigo-200' :
                                'bg-amber-50 text-amber-700 border border-amber-200'
                            }">
                                {transaction.status === 'selesai' ? 'Selesai' :
                                 transaction.delivery_arrived_at ? 'Paket Tiba' :
                                 transaction.status === 'dikirim' ? 'Dikirim' :
                                 transaction.status === 'out_for_pickup' ? 'Out for Pickup' :
                                 transaction.booking_code ? 'Menunggu Pickup' : 'Belum Disiapkan'}
                            </span>
                        </div>

                        <div class="p-5 space-y-4">
                            <!-- Alamat Tujuan -->
                            {#if formattedAddress}
                                <div class="bg-slate-50 p-3 rounded-xl border border-slate-200/80">
                                    <div class="flex items-start gap-2">
                                        <i class="ti ti-map-pin text-sm text-slate-400 mt-0.5 shrink-0"></i>
                                        <div>
                                            <p class="text-[11px] font-bold text-slate-500 uppercase tracking-wider mb-0.5">Alamat Penerima</p>
                                            <p class="text-xs leading-relaxed text-slate-700">{formattedAddress}</p>
                                        </div>
                                    </div>
                                </div>
                            {/if}

                            <!-- Kode Booking & Nomor Resi -->
                            <div class="space-y-2.5">
                                {#if transaction.booking_code}
                                    <div class="flex items-center justify-between p-2.5 bg-blue-50/60 rounded-xl border border-blue-100">
                                        <div>
                                            <p class="text-[10px] font-bold text-blue-600 uppercase tracking-wider">Kode Booking</p>
                                            <p class="font-mono text-xs font-black text-slate-800">{transaction.booking_code}</p>
                                        </div>
                                        <button
                                            type="button"
                                            onclick={() => {
                                                navigator.clipboard.writeText(transaction.booking_code);
                                                showToast('Kode booking disalin!', 'success');
                                            }}
                                            class="px-2 py-1 bg-white hover:bg-blue-50 text-blue-700 border border-blue-200 rounded-lg text-[11px] font-bold transition flex items-center gap-1 cursor-pointer"
                                        >
                                            <i class="ti ti-copy text-xs"></i>
                                            <span>Salin</span>
                                        </button>
                                    </div>
                                {/if}

                                {#if transaction.tracking_number}
                                    <div class="flex items-center justify-between p-2.5 bg-emerald-50/60 rounded-xl border border-emerald-100">
                                        <div>
                                            <p class="text-[10px] font-bold text-emerald-600 uppercase tracking-wider">Nomor Resi Kurir</p>
                                            <p class="font-mono text-xs font-black text-slate-800">{transaction.tracking_number}</p>
                                        </div>
                                        <div class="flex items-center gap-1.5">
                                            <button
                                                type="button"
                                                onclick={() => {
                                                    navigator.clipboard.writeText(transaction.tracking_number);
                                                    showToast('Nomor resi disalin!', 'success');
                                                }}
                                                class="px-2 py-1 bg-white hover:bg-emerald-50 text-emerald-700 border border-emerald-200 rounded-lg text-[11px] font-bold transition flex items-center gap-1 cursor-pointer"
                                            >
                                                <i class="ti ti-copy text-xs"></i>
                                                <span>Salin</span>
                                            </button>
                                            <button
                                                type="button"
                                                onclick={() => { showStoreResiForm = !showStoreResiForm; }}
                                                class="px-2 py-1 bg-white hover:bg-slate-100 text-slate-600 border border-slate-200 rounded-lg text-[11px] font-bold transition flex items-center gap-1 cursor-pointer"
                                                title="Ubah Resi"
                                            >
                                                <i class="ti ti-edit text-xs"></i>
                                            </button>
                                        </div>
                                    </div>
                                {/if}

                                <!-- Form Edit/Generate Resi -->
                                {#if showStoreResiForm}
                                    <div class="p-3 bg-slate-50 rounded-xl border border-slate-200 space-y-2">
                                        <label class="block text-[11px] font-bold text-slate-600 uppercase tracking-wider">Input / Ubah Resi Kurir Toko</label>
                                        <div class="flex items-center gap-2">
                                            <input
                                                type="text"
                                                bind:value={storeTrackingNumber}
                                                placeholder="Contoh: RSI-20260913-..."
                                                class="flex-1 h-8 rounded-lg border border-slate-200 bg-white px-2.5 text-xs text-slate-800 focus:border-slate-400 focus:outline-none font-mono"
                                            />
                                            <button
                                                type="button"
                                                onclick={generateStoreResi}
                                                class="px-2 h-8 bg-slate-200 hover:bg-slate-300 text-slate-700 rounded-lg text-[11px] font-bold transition cursor-pointer shrink-0"
                                                title="Generate Resi Otomatis"
                                            >
                                                Auto
                                            </button>
                                            <button
                                                type="button"
                                                onclick={saveStoreTracking}
                                                disabled={storeActionLoading}
                                                class="px-3 h-8 bg-emerald-600 hover:bg-emerald-700 text-white rounded-lg text-[11px] font-bold transition disabled:opacity-50 cursor-pointer shrink-0"
                                            >
                                                Simpan
                                            </button>
                                        </div>
                                    </div>
                                {/if}

                                <!-- Tombol Buat Kode Booking Jika Belum Ada -->
                                {#if !transaction.booking_code}
                                    <button
                                        type="button"
                                        onclick={generateStoreBooking}
                                        disabled={storeActionLoading}
                                        class="w-full py-2.5 px-3 bg-emerald-600 hover:bg-emerald-700 text-white rounded-xl text-xs font-bold transition flex items-center justify-center gap-2 shadow-2xs cursor-pointer disabled:opacity-50"
                                    >
                                        <i class="ti ti-truck-loading text-base"></i>
                                        <span>{storeActionLoading ? 'Menyiapkan...' : 'Siapkan Pengiriman (Buat Booking & Resi)'}</span>
                                    </button>
                                {/if}
                            </div>

                            <!-- Petugas Kurir Toko Assignment -->
                            <div class="pt-3 border-t border-slate-100 space-y-2">
                                <div class="flex items-center justify-between">
                                    <span class="text-xs font-bold text-slate-700 flex items-center gap-1.5">
                                        <i class="ti ti-user-check text-slate-400"></i>
                                        Petugas Kurir Toko
                                    </span>
                                    {#if transaction.courier_user?.phone_number}
                                        <a
                                            href="https://wa.me/{transaction.courier_user.phone_number.replace(/\D/g, '')}"
                                            target="_blank"
                                            class="text-[11px] text-emerald-600 font-bold flex items-center gap-1 hover:underline"
                                        >
                                            <i class="ti ti-brand-whatsapp text-xs"></i>
                                            WhatsApp
                                        </a>
                                    {/if}
                                </div>
                                <select
                                    bind:value={selectedCourierId}
                                    onchange={() => assignCourier(selectedCourierId)}
                                    disabled={storeActionLoading || transaction.status === 'selesai' || transaction.status === 'batal'}
                                    class="w-full h-9 rounded-xl border border-slate-200 bg-white px-3 text-xs text-slate-700 focus:border-blue-500 focus:outline-none transition"
                                >
                                    <option value="">-- Belum Ditugaskan (Bebas Diambil Kurir) --</option>
                                    {#each storeCouriers as courier}
                                        <option value={courier.id}>
                                            {courier.name} {courier.phone_number ? `(${courier.phone_number})` : ''}
                                        </option>
                                    {/each}
                                </select>
                                {#if transaction.courier_user}
                                    <p class="text-[11px] text-slate-500">
                                        Ditugaskan kepada: <strong class="text-slate-800">{transaction.courier_user.name}</strong>
                                        {#if transaction.courier_user.phone_number}
                                            — {transaction.courier_user.phone_number}
                                        {/if}
                                    </p>
                                {/if}
                            </div>

                            <!-- Bukti Foto Pengiriman Kurir -->
                            <div class="pt-3 border-t border-slate-100 space-y-2">
                                <div class="flex items-center justify-between">
                                    <span class="text-xs font-bold text-slate-700 flex items-center gap-1.5">
                                        <i class="ti ti-photo text-slate-400"></i>
                                        Foto Bukti Penerimaan {transaction.delivery_photos && transaction.delivery_photos.length > 0 ? `(${transaction.delivery_photos.length})` : ''}
                                    </span>
                                    <label class="cursor-pointer inline-flex items-center gap-1 text-[11px] font-bold text-blue-600 hover:text-blue-700 transition">
                                        {#if isUploadingPhotos}
                                            <i class="ti ti-loader animate-spin text-xs"></i>
                                            <span>Mengunggah...</span>
                                        {:else}
                                            <i class="ti ti-plus text-xs"></i>
                                            <span>{transaction.delivery_photos && transaction.delivery_photos.length > 0 ? 'Tambah Foto' : 'Unggah Foto'}</span>
                                        {/if}
                                        <input
                                            type="file"
                                            accept="image/*"
                                            multiple
                                            class="hidden"
                                            bind:this={deliveryFileInput}
                                            onchange={handleDeliveryPhotosUpload}
                                            disabled={isUploadingPhotos}
                                        />
                                    </label>
                                </div>

                                {#if transaction.delivery_photos && transaction.delivery_photos.length > 0}
                                    <div class="grid grid-cols-3 gap-2">
                                        {#each transaction.delivery_photos as photo, idx}
                                            <div class="relative group aspect-square rounded-lg overflow-hidden border border-slate-200 bg-slate-50">
                                                <button
                                                    type="button"
                                                    onclick={() => (previewImageUrl = formatImagePath(photo))}
                                                    class="w-full h-full cursor-pointer"
                                                >
                                                    <img src={formatImagePath(photo)} alt="Bukti Pengiriman" class="w-full h-full object-cover group-hover:scale-105 transition" />
                                                </button>
                                                <button
                                                    type="button"
                                                    onclick={() => deleteDeliveryPhoto(idx)}
                                                    class="absolute top-1 right-1 w-5 h-5 rounded-full bg-rose-600 hover:bg-rose-700 text-white flex items-center justify-center text-[10px] opacity-0 group-hover:opacity-100 transition shadow cursor-pointer"
                                                    title="Hapus foto"
                                                >
                                                    <i class="ti ti-trash"></i>
                                                </button>
                                            </div>
                                        {/each}
                                    </div>
                                    {#if transaction.delivery_arrived_at}
                                        <p class="text-[10px] text-emerald-600 font-semibold flex items-center gap-1">
                                            <i class="ti ti-clock text-xs"></i>
                                            Tiba pada: {new Date(transaction.delivery_arrived_at).toLocaleString('id-ID')}
                                        </p>
                                    {/if}
                                {:else}
                                    <div class="p-2.5 rounded-lg bg-slate-50 border border-dashed border-slate-200 text-center">
                                        <p class="text-[11px] text-slate-400">Belum ada foto bukti penerimaan.</p>
                                    </div>
                                {/if}
                            </div>

                            <!-- Tambah Catatan Riwayat Pengiriman -->
                            {#if transaction.status !== 'selesai' && transaction.status !== 'batal'}
                                <div class="pt-3 border-t border-slate-100 space-y-2">
                                    <label class="block text-[11px] font-bold text-slate-600 uppercase tracking-wider">Tambah Catatan Riwayat</label>
                                    <div class="flex items-center gap-1.5">
                                        <input
                                            type="text"
                                            bind:value={customDeliveryLog}
                                            placeholder="Misal: Paket diserahkan ke satpam..."
                                            class="flex-1 h-8 rounded-lg border border-slate-200 bg-white px-2.5 text-xs text-slate-800 placeholder-slate-400 focus:border-slate-400 focus:outline-none"
                                        />
                                        <button
                                            type="button"
                                            onclick={addCustomLog}
                                            disabled={storeActionLoading}
                                            class="px-2.5 h-8 bg-slate-800 hover:bg-slate-900 text-white rounded-lg text-[11px] font-bold transition disabled:opacity-50 cursor-pointer shrink-0"
                                        >
                                            Kirim
                                        </button>
                                    </div>
                                </div>
                            {/if}

                            <!-- Aksi Cepat / Tautan -->
                            <div class="pt-3 border-t border-slate-100 flex items-center justify-between text-xs gap-2">
                                <a
                                    href="/kurir/transactions/{transaction.id}"
                                    target="_blank"
                                    class="text-blue-600 hover:underline font-bold flex items-center gap-1"
                                >
                                    <i class="ti ti-external-link"></i> Portal Kurir
                                </a>
                                <div class="flex items-center gap-2">
                                    <a
                                        href="/admin/transactions/{transaction.id}/print-shipping-label"
                                        target="_blank"
                                        class="text-slate-600 hover:text-slate-900 font-semibold flex items-center gap-1"
                                    >
                                        <i class="ti ti-printer"></i> Label
                                    </a>
                                    <a
                                        href="/admin/transactions/{transaction.id}/print-surat-jalan"
                                        target="_blank"
                                        class="text-slate-600 hover:text-slate-900 font-semibold flex items-center gap-1"
                                    >
                                        <i class="ti ti-file-text"></i> Surat Jalan
                                    </a>
                                </div>
                            </div>
                        </div>
                    </div>
                {:else if transaction.shipping_courier === 'self_pickup'}
                    <!-- Specialized Self Pickup Card -->
                    <div class="overflow-hidden rounded-xl border border-purple-200 bg-white shadow-2xs">
                        <div class="border-b border-purple-100 bg-purple-50/60 px-5 py-3.5 flex items-center justify-between">
                            <div class="flex items-center gap-2">
                                <i class="ti ti-building-store text-base text-purple-600"></i>
                                <p class="text-sm font-bold text-slate-800">Ambil di Toko (Self Pickup)</p>
                            </div>
                            <span class="px-2.5 py-0.5 rounded-full text-[10px] font-black uppercase tracking-wider bg-purple-100 text-purple-800 border border-purple-200">
                                {getStatusLabel(transaction.status, 'self_pickup')}
                            </span>
                        </div>
                        <div class="p-5 space-y-4">
                            <!-- Prominent Pickup Time Schedule Box -->
                            <div class="p-4 bg-gradient-to-br from-purple-50 to-indigo-50/40 rounded-xl border border-purple-200/80 flex items-start justify-between gap-3">
                                <div class="space-y-1 min-w-0">
                                    <p class="text-[10.5px] font-black uppercase tracking-wider text-purple-700 flex items-center gap-1.5">
                                        <i class="ti ti-calendar-time text-sm"></i> Jadwal Waktu Pengambilan
                                    </p>
                                    <p class="text-base font-extrabold text-slate-900">
                                        {transaction.pickup_at_formatted || 'Waktu belum ditentukan'}
                                    </p>
                                    <p class="text-[11px] text-slate-500 font-medium">
                                        Pelanggan dijadwalkan mengambil pesanan di toko pada waktu di atas.
                                    </p>
                                </div>
                                <button
                                    type="button"
                                    onclick={openEditPickupModal}
                                    class="px-2.5 py-1.5 bg-white hover:bg-purple-50 text-purple-700 border border-purple-200 rounded-lg text-xs font-bold transition flex items-center gap-1 cursor-pointer shadow-2xs shrink-0"
                                    title="Ubah Jadwal Pengambilan"
                                >
                                    <i class="ti ti-edit text-xs"></i>
                                    <span>Ubah</span>
                                </button>
                            </div>

                            <!-- Store Address -->
                            <div class="flex items-start gap-2.5 p-3 bg-slate-50 rounded-xl border border-slate-200/80">
                                <i class="ti ti-map-pin text-sm text-purple-600 mt-0.5 shrink-0"></i>
                                <div>
                                    <p class="text-[11px] font-bold text-slate-500 uppercase tracking-wider mb-0.5">Lokasi Toko Pengambilan</p>
                                    <p class="text-xs font-semibold text-slate-800">{storeName || 'Toko Utama'}</p>
                                    <p class="text-[11px] text-slate-500 mt-0.5">Pesanan diserahkan langsung kepada pelanggan di outlet toko.</p>
                                </div>
                            </div>
                        </div>
                    </div>
                {:else}
                    <!-- Regular / Third-Party Shipping address -->
                    <div class="overflow-hidden rounded-xl border border-slate-200 bg-white">
                        <div class="border-b border-slate-100 px-5 py-3.5">
                            <p class="text-sm font-semibold text-slate-800">Pengiriman</p>
                        </div>
                        <div class="px-5 py-4 space-y-3">
                            {#if transaction.shipping_courier}
                                <div class="flex items-start gap-2">
                                    <i class="ti ti-truck text-sm text-slate-400 mt-0.5 shrink-0"></i>
                                    <div>
                                        <p class="text-xs font-medium text-slate-600">{transaction.shipping_courier_label ?? transaction.shipping_courier}</p>
                                        {#if transaction.shipping_service}
                                            <p class="text-xs text-slate-400">{transaction.shipping_service}</p>
                                        {/if}
                                    </div>
                                </div>
                            {/if}
                            {#if transaction.tracking_number}
                                <div class="flex items-start gap-2">
                                    <i class="ti ti-barcode text-sm text-slate-400 mt-0.5 shrink-0"></i>
                                    <p class="font-mono text-xs font-semibold text-slate-700">{transaction.tracking_number}</p>
                                </div>
                            {/if}
                            {#if formattedAddress}
                                <div class="flex items-start gap-2">
                                    <i class="ti ti-map-pin text-sm text-slate-400 mt-0.5 shrink-0"></i>
                                    <p class="text-xs leading-relaxed text-slate-600">{formattedAddress}</p>
                                </div>
                            {/if}
                        </div>
                    </div>
                {/if}

                <!-- Detailed Payment Information Card (QRIS, VA, Bank Transfer, Gateway) -->
                <div class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-2xs">
                    <div class="border-b border-slate-100 px-5 py-3.5 flex items-center justify-between">
                        <div class="flex items-center gap-2">
                            <i class="ti ti-wallet text-base text-blue-600"></i>
                            <h3 class="text-sm font-extrabold text-slate-800">Detail Rincian Pembayaran</h3>
                        </div>
                        <span class="text-[10px] font-black px-2.5 py-0.5 rounded-full border
                               {isPaymentPaid
                            ? 'bg-emerald-50 text-emerald-700 border-emerald-200'
                            : 'bg-amber-50 text-amber-700 border-amber-200'} uppercase tracking-wider">
                            {isPaymentPaid ? 'LUNAS (PAID)' : 'BELUM BAYAR (UNPAID)'}
                        </span>
                    </div>

                    <div class="p-5 space-y-3">
                        <div class="flex items-center justify-between text-xs pb-2 border-b border-slate-100 gap-2">
                            <span class="text-slate-500 font-medium">Metode Pembayaran:</span>
                            <div class="flex items-center gap-2">
                                <span class="font-extrabold text-slate-900 bg-slate-100 px-2 py-0.5 rounded border border-slate-200">{paymentMethodLabel || 'Kasir Direct'}</span>
                                <button
                                    type="button"
                                    onclick={openChangePaymentModal}
                                    class="px-2.5 py-1 bg-blue-600 hover:bg-blue-700 text-white rounded-lg text-[11px] font-bold transition active:scale-95 flex items-center gap-1 cursor-pointer shadow-2xs"
                                >
                                    <i class="ti ti-edit text-xs"></i>
                                    <span>Ganti</span>
                                </button>
                            </div>
                        </div>

                        {#if extractedChannel}
                            <div class="flex items-center justify-between text-xs bg-slate-50 p-2.5 rounded-xl border border-slate-200/80">
                                <span class="text-slate-600 font-bold">Sub-Channel Dipilih:</span>
                                <span class="font-black text-blue-700 bg-blue-50 px-2 py-0.5 rounded border border-blue-100">{extractedChannel}</span>
                            </div>
                        {/if}

                        <!-- QRIS Box Display (Compact & Live Scanable QR) -->
                        {#if isQRIS}
                            <div class="bg-slate-50 p-3.5 rounded-2xl border border-slate-200 flex flex-col items-center text-center space-y-2">
                                <div class="flex items-center gap-1.5 text-xs font-bold text-emerald-700">
                                    <i class="ti ti-qrcode text-base"></i>
                                    <span>Pembayaran QRIS Instant</span>
                                </div>
                                <div class="p-2.5 bg-white rounded-xl border border-slate-200 shadow-2xs">
                                    <img src={qrCodeDataUrl} alt="QRIS Code" class="w-36 h-36 object-contain" />
                                </div>
                                <p class="text-[10px] text-slate-500 max-w-xs">
                                    Pelanggan dapat melakukan scan menggunakan GoPay, OVO, Dana, ShopeePay, BCA Mobile, Livin', dll.
                                </p>
                            </div>
                        {/if}

                        <!-- Virtual Account (VA) Display -->
                        {#if isVA || vaNumber}
                            <div class="bg-blue-50/50 p-4 rounded-2xl border border-blue-100 space-y-2">
                                <p class="text-[10px] font-extrabold text-blue-900 uppercase tracking-wider">
                                    Nomor Virtual Account ({bankName})
                                </p>
                                <div class="flex items-center justify-between bg-white p-3 rounded-xl border border-blue-200 gap-2">
                                    <span class="font-mono font-black text-base text-slate-900 tracking-wider truncate">
                                        {vaNumber || '88019' + (transaction.transaction_number ? transaction.transaction_number.replace(/\D/g, '').slice(-8) : '12345678')}
                                    </span>
                                    <button
                                        type="button"
                                        onclick={() => {
                                            const val = vaNumber || ('88019' + (transaction.transaction_number ? transaction.transaction_number.replace(/\D/g, '').slice(-8) : '12345678'));
                                            navigator.clipboard.writeText(val);
                                            showToast('Nomor Virtual Account disalin!', 'success');
                                        }}
                                        class="px-3 py-1.5 bg-blue-600 hover:bg-blue-700 text-white rounded-lg font-bold text-xs transition active:scale-95 shrink-0 flex items-center gap-1 cursor-pointer"
                                    >
                                        <i class="ti ti-copy text-xs"></i>
                                        <span>Salin VA</span>
                                    </button>
                                </div>
                            </div>
                        {/if}

                        <!-- Manual Bank Transfer Display -->
                        {#if isBankTransfer && pm}
                            <div class="bg-slate-50 p-4 rounded-2xl border border-slate-200 space-y-2">
                                <div class="flex items-center justify-between text-xs border-b border-slate-200 pb-2">
                                    <span class="text-slate-500">Bank Tujuan:</span>
                                    <span class="font-bold text-slate-900">{pm.bank_name || 'Bank Transfer'}</span>
                                </div>
                                {#if pm.account_number}
                                    <div class="flex items-center justify-between text-xs border-b border-slate-200 pb-2">
                                        <span class="text-slate-500">Nomor Rekening:</span>
                                        <div class="flex items-center gap-2">
                                            <span class="font-mono font-black text-slate-900">{pm.account_number}</span>
                                            <button
                                                type="button"
                                                onclick={() => { navigator.clipboard.writeText(pm.account_number); showToast('Nomor Rekening disalin!', 'success'); }}
                                                class="px-2 py-0.5 bg-slate-200 hover:bg-slate-300 text-slate-700 rounded text-[10px] font-bold cursor-pointer"
                                            >
                                                Salin
                                            </button>
                                        </div>
                                    </div>
                                {/if}
                                {#if pm.account_name}
                                    <div class="flex items-center justify-between text-xs">
                                        <span class="text-slate-500">Atas Nama:</span>
                                        <span class="font-bold text-slate-900">{pm.account_name}</span>
                                    </div>
                                {/if}
                            </div>
                        {/if}

                        <!-- Total Summary -->
                        <div class="flex items-center justify-between text-sm font-black text-slate-900 pt-2 border-t border-slate-100">
                            <span>Total Tagihan</span>
                            <span class="text-base text-blue-700">{transaction.grand_total_formatted ?? '—'}</span>
                        </div>
                    </div>
                </div>

                <!-- Notes -->
                {#if transaction.notes}
                    <div class="overflow-hidden rounded-xl border border-amber-200 bg-amber-50">
                        <div class="border-b border-amber-200 px-5 py-3.5">
                            <p class="text-sm font-semibold text-amber-800">Catatan Pesanan</p>
                        </div>
                        <div class="px-5 py-4">
                            <p class="text-xs leading-relaxed text-amber-700">{transaction.notes}</p>
                        </div>
                    </div>
                {/if}

            </div>
        </div>
    </main>

    <!-- Status modal -->
    {#if showStatusModal}
        <div class="fixed inset-0 z-50 flex items-center justify-center bg-black/50 backdrop-blur-sm p-4"
            onclick={(e) => { if (e.target === e.currentTarget) showStatusModal = false; }}>
            <div class="w-full max-w-sm overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-2xl">
                <div class="flex items-center justify-between border-b border-slate-100 px-5 py-4">
                    <h3 class="text-sm font-semibold text-slate-800">Ubah Status Pesanan</h3>
                    <button type="button" onclick={() => showStatusModal = false}
                        class="flex h-7 w-7 items-center justify-center rounded-md text-slate-400 hover:bg-slate-100 hover:text-slate-700 transition-colors" aria-label="Tutup">
                        <i class="ti ti-x text-sm"></i>
                    </button>
                </div>
                <div class="p-5 space-y-4">
                    <div>
                        <label class="block text-xs font-semibold uppercase tracking-wider text-slate-500 mb-2">Status Baru</label>
                        <select bind:value={newStatus}
                            class="w-full h-9 rounded-lg border border-slate-200 bg-white px-3 text-sm text-slate-700 focus:border-slate-400 focus:outline-none">
                            {#each availableStatusOptions as [key, label]}
                                <option value={key}>{label}</option>
                            {/each}
                        </select>
                    </div>
                    {#if newStatus === 'batal'}
                        <div>
                            <label class="block text-xs font-semibold uppercase tracking-wider text-slate-500 mb-2">Alasan Pembatalan</label>
                            <textarea bind:value={cancelReason} rows={3} placeholder="Masukkan alasan pembatalan..."
                                class="w-full rounded-lg border border-slate-200 bg-white px-3 py-2 text-sm text-slate-700 placeholder-slate-400 focus:border-slate-400 focus:outline-none resize-none"></textarea>
                        </div>
                    {/if}
                </div>
                <div class="flex items-center justify-end gap-2 border-t border-slate-100 px-5 py-3">
                    <button type="button" onclick={() => showStatusModal = false}
                        class="rounded-lg border border-slate-200 px-4 py-1.5 text-sm font-medium text-slate-600 transition-colors hover:bg-slate-50">Batal</button>
                    <button type="button" onclick={updateStatus} disabled={isUpdating}
                        class="rounded-lg px-4 py-1.5 text-sm font-semibold text-white transition-opacity hover:opacity-90 disabled:opacity-50"
                        style="background-color: {primary};">
                        {isUpdating ? 'Menyimpan...' : 'Simpan'}
                    </button>
                </div>
            </div>
        </div>
    {/if}

    <!-- Pickup modal -->
    {#if showPickupModal}
        <div class="fixed inset-0 z-50 flex items-center justify-center bg-black/50 backdrop-blur-sm p-4"
            onclick={(e) => { if (e.target === e.currentTarget) showPickupModal = false; }}>
            <div class="w-full max-w-sm overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-2xl">
                <div class="flex items-center justify-between border-b border-slate-100 px-5 py-4">
                    <h3 class="text-sm font-semibold text-slate-800">Request Pickup</h3>
                    <button type="button" onclick={() => showPickupModal = false}
                        class="flex h-7 w-7 items-center justify-center rounded-md text-slate-400 hover:bg-slate-100 hover:text-slate-700 transition-colors" aria-label="Tutup">
                        <i class="ti ti-x text-sm"></i>
                    </button>
                </div>
                <div class="p-5 space-y-4">
                    <div>
                        <label class="block text-xs font-semibold uppercase tracking-wider text-slate-500 mb-2">Waktu Pickup (Min. 90 menit ke depan)</label>
                        <input type="datetime-local" bind:value={pickupTime}
                            class="w-full h-9 rounded-lg border border-slate-200 bg-white px-3 text-sm text-slate-700 focus:border-slate-400 focus:outline-none" />
                    </div>
                    <div>
                        <label class="block text-xs font-semibold uppercase tracking-wider text-slate-500 mb-2">Jenis Kendaraan</label>
                        <select bind:value={vehicleType}
                            class="w-full h-9 rounded-lg border border-slate-200 bg-white px-3 text-sm text-slate-700 focus:border-slate-400 focus:outline-none">
                            <option value="motorcycle">Motor (Max 5kg)</option>
                            <option value="car">Mobil</option>
                            <option value="truck">Truk (Wajib jika >= 10kg)</option>
                        </select>
                    </div>
                </div>
                <div class="flex items-center justify-end gap-2 border-t border-slate-100 px-5 py-3">
                    <button type="button" onclick={() => showPickupModal = false}
                        class="rounded-lg border border-slate-200 px-4 py-1.5 text-sm font-medium text-slate-600 transition-colors hover:bg-slate-50">Batal</button>
                    <button type="button" onclick={requestPickupKomerce} disabled={bookingLoading}
                        class="rounded-lg px-4 py-1.5 text-sm font-semibold text-white transition-opacity hover:opacity-90 disabled:opacity-50"
                        style="background-color: {primary};">
                        {bookingLoading ? 'Memproses...' : 'Request Pickup'}
                    </button>
                </div>
            </div>
        </div>
    {/if}

    <!-- Resi modal -->
    {#if showResiModal}
        <div class="fixed inset-0 z-50 flex items-center justify-center bg-black/50 backdrop-blur-sm p-4"
            onclick={(e) => { if (e.target === e.currentTarget) showResiModal = false; }}>
            <div class="w-full max-w-sm overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-2xl">
                <div class="flex items-center justify-between border-b border-slate-100 px-5 py-4">
                    <h3 class="text-sm font-semibold text-slate-800">{transaction.tracking_number ? 'Ubah' : 'Input'} Nomor Resi</h3>
                    <button type="button" onclick={() => showResiModal = false}
                        class="flex h-7 w-7 items-center justify-center rounded-md text-slate-400 hover:bg-slate-100 hover:text-slate-700 transition-colors" aria-label="Tutup">
                        <i class="ti ti-x text-sm"></i>
                    </button>
                </div>
                <div class="p-5">
                    <label class="block text-xs font-semibold uppercase tracking-wider text-slate-500 mb-2">Nomor Resi</label>
                    <input type="text" bind:value={resiInput} placeholder="Masukkan nomor resi..."
                        class="w-full h-9 rounded-lg border border-slate-200 bg-white px-3 text-sm text-slate-700 placeholder-slate-400 focus:border-slate-400 focus:outline-none" />
                </div>
                <div class="flex items-center justify-end gap-2 border-t border-slate-100 px-5 py-3">
                    <button type="button" onclick={() => showResiModal = false}
                        class="rounded-lg border border-slate-200 px-4 py-1.5 text-sm font-medium text-slate-600 transition-colors hover:bg-slate-50">Batal</button>
                    <button type="button" onclick={submitResi} disabled={isUpdating}
                        class="rounded-lg px-4 py-1.5 text-sm font-semibold text-white transition-opacity hover:opacity-90 disabled:opacity-50"
                        style="background-color: {secondary};">
                        {isUpdating ? 'Menyimpan...' : 'Simpan Resi'}
                    </button>
                </div>
            </div>
        </div>
    {/if}

    <!-- Image preview modal -->
    {#if previewImageUrl}
        <div class="fixed inset-0 z-50 flex items-center justify-center bg-black/80 p-4 backdrop-blur-sm"
            onclick={() => (previewImageUrl = null)}>
            <button class="absolute right-4 top-4 flex h-9 w-9 items-center justify-center rounded-lg bg-white/10 text-white hover:bg-white/20 transition-colors" aria-label="Tutup">
                <i class="ti ti-x"></i>
            </button>
            <img src={previewImageUrl} alt="Preview" class="max-h-[85vh] max-w-[90vw] rounded-xl object-contain shadow-2xl"
                onclick={(e) => e.stopPropagation()} />
        </div>
    {/if}
    <!-- Change Payment Method Modal -->
    {#if showChangePaymentModal}
        <div class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-900/60 backdrop-blur-xs">
            <div class="bg-white rounded-3xl p-5 max-w-md w-full shadow-2xl space-y-4">
                <div class="flex items-center justify-between border-b border-slate-100 pb-3">
                    <div class="flex items-center gap-2">
                        <i class="ti ti-credit-card text-xl text-blue-600"></i>
                        <h3 class="font-bold text-base text-slate-900">Ganti Metode Pembayaran</h3>
                    </div>
                    <button onclick={() => showChangePaymentModal = false} class="w-8 h-8 rounded-full bg-slate-100 text-slate-500 hover:bg-slate-200 flex items-center justify-center cursor-pointer">
                        <i class="ti ti-x"></i>
                    </button>
                </div>

                <div class="space-y-3">
                    <Select
                        bind:value={selectedNewPaymentId}
                        options={paymentMethodOptions}
                        label="PILIH METODE PEMBAYARAN BARU"
                    />

                    <Select
                        bind:value={selectedMidtransChannelKey}
                        options={[
                            { id: 'qris', name: '📱 QRIS Instant (GoPay / OVO / Dana / LinkAja)' },
                            { id: 'bca_va', name: '🏦 BCA Virtual Account' },
                            { id: 'mandiri_va', name: '🏦 Mandiri Bill / Virtual Account' },
                            { id: 'bni_va', name: '🏦 BNI Virtual Account' },
                            { id: 'bri_va', name: '🏦 BRI Virtual Account' },
                            { id: 'permata_va', name: '🏦 Permata Virtual Account' },
                            { id: 'gopay', name: '🛍️ GoPay Wallet' },
                            { id: 'shopeepay', name: '🛍️ ShopeePay Wallet' },
                            { id: 'indomaret', name: '🏪 Indomaret Cash' },
                            { id: 'alfamart', name: '🏪 Alfamart Cash' },
                        ]}
                        label="SUB-CHANNEL (MIDTRANS / GATEWAY)"
                    />
                </div>

                <div class="pt-3 border-t border-slate-100 flex items-center justify-end gap-2">
                    <button
                        type="button"
                        onclick={() => showChangePaymentModal = false}
                        class="px-4 py-2 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-600 font-bold text-xs transition cursor-pointer"
                    >
                        Batal
                    </button>
                    <button
                        type="button"
                        onclick={submitChangePaymentMethod}
                        disabled={isSubmittingPaymentChange}
                        class="px-5 py-2.5 rounded-xl bg-blue-600 hover:bg-blue-700 disabled:opacity-50 text-white font-bold text-xs transition active:scale-95 shadow-xs flex items-center gap-1.5 cursor-pointer"
                    >
                        {#if isSubmittingPaymentChange}
                            <i class="ti ti-loader animate-spin text-sm"></i>
                            <span>Menyimpan...</span>
                        {:else}
                            <i class="ti ti-check text-sm"></i>
                            <span>Simpan Perubahan</span>
                        {/if}
                    </button>
                </div>
            </div>
        </div>
    {/if}

    <!-- Edit Self Pickup Schedule Modal -->
    {#if showEditPickupModal}
        <div class="fixed inset-0 z-50 flex items-center justify-center bg-black/50 backdrop-blur-sm p-4"
            onclick={(e) => { if (e.target === e.currentTarget) showEditPickupModal = false; }}>
            <div class="w-full max-w-sm overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-2xl">
                <div class="flex items-center justify-between border-b border-slate-100 px-5 py-4">
                    <div class="flex items-center gap-2">
                        <i class="ti ti-calendar-time text-base text-purple-600"></i>
                        <h3 class="text-sm font-bold text-slate-800">Ubah Jadwal Pengambilan</h3>
                    </div>
                    <button type="button" onclick={() => showEditPickupModal = false}
                        class="flex h-7 w-7 items-center justify-center rounded-md text-slate-400 hover:bg-slate-100 hover:text-slate-700 transition-colors cursor-pointer" aria-label="Tutup">
                        <i class="ti ti-x text-sm"></i>
                    </button>
                </div>
                <div class="p-5 space-y-4">
                    <div>
                        <label class="block text-xs font-semibold text-slate-600 mb-1.5">Tanggal & Jam Pengambilan (Pickup)</label>
                        <input
                            type="datetime-local"
                            bind:value={adminPickupDateTime}
                            class="w-full h-10 rounded-xl border border-slate-200 bg-white px-3 text-sm text-slate-800 focus:border-purple-500 focus:outline-none"
                        />
                        <p class="text-[11px] text-slate-400 mt-1">Sesuaikan jadwal estimasi pengambilan pelanggan di toko.</p>
                    </div>
                </div>
                <div class="flex items-center justify-end gap-2 border-t border-slate-100 px-5 py-3 bg-slate-50">
                    <button type="button" onclick={() => showEditPickupModal = false}
                        class="rounded-lg border border-slate-200 px-4 py-1.5 text-xs font-semibold text-slate-600 transition-colors hover:bg-white cursor-pointer">Batal</button>
                    <button type="button" onclick={submitUpdatePickupTime} disabled={updatingPickupTime}
                        class="rounded-lg px-4 py-1.5 text-xs font-bold text-white transition-opacity bg-purple-600 hover:bg-purple-700 disabled:opacity-50 cursor-pointer shadow-xs">
                        {updatingPickupTime ? 'Menyimpan...' : 'Simpan Perubahan'}
                    </button>
                </div>
            </div>
        </div>
    {/if}

</AdminLayout>
