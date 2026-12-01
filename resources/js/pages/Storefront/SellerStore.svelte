<script lang="ts">
    import StorefrontLayout from '@/components/layouts/StorefrontLayout.svelte';
    import { Link, page, router } from '@inertiajs/svelte';
    import VariantSelectorModal from '@/components/Storefront/VariantSelectorModal.svelte';
    import FoodModifierModal from '@/components/Storefront/FoodModifierModal.svelte';
    import { index as cartIndex, store as addCartItem } from '@/routes/cart';
    import { store as sellerStore } from '@/routes/seller';
    import { showToast } from '@/utils/toast';

    let {
        seller,
        products = undefined,
        filters = { q: '', sort: 'latest' },
        storeName = '',
        isFoodPick: propIsFoodPick = false,
    } = $props();

    const primary = $derived(page.props.theme?.primary_color || '#0c4cb4');
    const secondary = $derived(page.props.theme?.secondary_color || '#fa7315');
    const auth = $derived((page.props.auth as any)?.user);
    const cartButtonStyle = $derived(
        (page.props.settings as any)?.storefront_cart_button_style || 'button',
    );
    const isSellerEnabled = $derived(
        (page.props as any).app_config?.is_seller_enabled ??
            (page.props as any).settings?.is_seller_enabled ??
            false,
    );
    const resto = $derived(seller?.resto_profile || seller?.restoProfile);
    const isFoodPick = $derived(
        propIsFoodPick ||
            Boolean((page.props as any).isFoodPick) ||
            Boolean((page.props as any).is_foodpick) ||
            Boolean((page.props as any).app_config?.is_foodpick) ||
            Boolean((page.props as any).settings?.is_foodpick) ||
            Boolean(resto) ||
            false,
    );
    const isCheckoutWithoutLogin = $derived(
        (page.props as any).is_checkout_without_login ??
            (page.props as any).app_config?.is_checkout_without_login ??
            true,
    );
    const actionColor = $derived(primary);

    const isAdmin = $derived.by(() => {
        return (
            auth?.roles?.some(
                (r: any) => r.name === 'Super Admin' || r.name === 'Admin',
            ) ?? false
        );
    });

    const canManageStore = $derived.by(() => {
        if (!auth) return false;
        if (isAdmin) return true;
        if (auth.is_seller && seller) {
            return auth.id === seller.id;
        }
        return false;
    });

    let searchQ = $state('');
    let selectedSort = $state('latest');

    $effect(() => {
        searchQ = filters?.q || '';
        selectedSort = filters?.sort || 'latest';
    });

    let selectedVariantProduct = $state<any>(null);
    let showVariantModal = $state(false);
    let selectedFoodProduct = $state<any>(null);
    let showFoodModifierModal = $state(false);

    function formatPrice(price: any) {
        const n = Number(price);
        if (!n) return 'Rp 0';
        return 'Rp ' + n.toLocaleString('id-ID');
    }

    function getProductImage(product: any) {
        let path: string | null = null;
        if (product?.images?.length > 0) {
            path = product.images[0].url || product.images[0].path;
        } else if (product?.image) {
            path = product.image;
        }
        if (!path || typeof path !== 'string') {
            return null;
        }
        if (
            path.startsWith('http://') ||
            path.startsWith('https://') ||
            path.startsWith('/')
        ) {
            return path;
        }
        return '/' + path;
    }

    function applyFilters() {
        const storeSlug = resto?.slug || seller?.store_slug;

        if (!storeSlug) return;

        router.get(
            sellerStore.url(storeSlug),
            { q: searchQ, sort: selectedSort },
            { preserveState: true, replace: true },
        );
    }

    function isProductOutOfStock(product: any): boolean {
        const master = product?.product_stock;
        const variants = product?.variants || [];
        if (variants.length > 0) {
            return variants.every((v: any) => {
                const eff = v.product_stock ?? master;
                return eff && !eff.is_unlimited && Number(eff.stock ?? 0) <= 0;
            });
        }
        return Boolean(
            master && !master.is_unlimited && Number(master.stock ?? 0) <= 0,
        );
    }

    function handleAddToCart(product: any, e: MouseEvent) {
        e.preventDefault();
        e.stopPropagation();

        if (!auth && !isCheckoutWithoutLogin) {
            window.dispatchEvent(new CustomEvent('open-login-modal'));
            return;
        }

        if (resto && resto.is_open_now === false) {
            showToast(
                'Resto sedang tutup sementara dan tidak dapat menerima pesanan saat ini.',
                'error',
            );
            return;
        }

        if (isProductOutOfStock(product)) {
            showToast('Stok menu ini sedang habis.', 'error');
            return;
        }

        if (isFoodPick) {
            selectedFoodProduct = product;
            showFoodModifierModal = true;
            return;
        }

        if (product.variants && product.variants.length > 0) {
            selectedVariantProduct = product;
            showVariantModal = true;
            return;
        }

        router.post(
            addCartItem.url(),
            {
                product_id: product.id,
                product_variant_id: null,
                quantity: 1,
                redirect_to_cart: true,
            },
            {
                onSuccess: (pageResp: any) => {
                    const flashSuccess = pageResp.props?.flash?.success;
                    showToast(
                        flashSuccess ||
                            'Produk berhasil ditambahkan ke keranjang!',
                        'success',
                    );
                    if (
                        typeof window !== 'undefined' &&
                        window.location.pathname !== '/cart'
                    ) {
                        router.visit(cartIndex.url());
                    }
                },
                onError: () =>
                    showToast('Gagal menambahkan ke keranjang.', 'error'),
            },
        );
    }

    const sellerLogoUrl = $derived.by(() => {
        if (seller?.store_logo) return `/storage/${seller.store_logo}`;
        if (resto?.logo_path) {
            return resto.logo_path.startsWith('http')
                ? resto.logo_path
                : `/storage/${resto.logo_path.replace(/^\/+/, '')}`;
        }
        if (resto?.logo_url) return resto.logo_url;
        return null;
    });

    const restoBannerUrl = $derived.by(() => {
        if (resto?.banner_url) return resto.banner_url;
        if (resto?.banner_path) {
            return resto.banner_path.startsWith('http')
                ? resto.banner_path
                : `/storage/${resto.banner_path.replace(/^\/+/, '')}`;
        }
        return null;
    });

    const productList = $derived(
        Array.isArray(products) ? products : (products?.data ?? []),
    );
    const totalProducts = $derived(productList.length);

    let selectedMenuCategory = $state<string | null>(null);

    const menuCategories = $derived.by(() => {
        if (!productList || productList.length === 0) return [];
        const cats = new Set<string>();
        for (const p of productList) {
            if (p.category?.name) {
                cats.add(p.category.name);
            }
        }
        return Array.from(cats);
    });

    const displayProducts = $derived.by(() => {
        if (!isFoodPick || !selectedMenuCategory) return productList;
        return productList.filter(
            (p: any) => p.category?.name === selectedMenuCategory,
        );
    });

    function stripHtml(html: string | null | undefined): string {
        if (!html) return '';
        return html.replace(/<[^>]*>?/gm, '').trim();
    }

    const sortOptions = [
        { id: 'latest', label: 'Terbaru' },
        { id: 'popular', label: 'Terlaris' },
        { id: 'price_asc', label: 'Harga Terendah' },
        { id: 'price_desc', label: 'Harga Tertinggi' },
    ];
</script>

<svelte:head>
    <title>{seller?.store_name || seller?.name} | {storeName || 'Toko'}</title>
    <meta
        name="description"
        content={seller?.store_description ||
            `Belanja di toko ${seller?.store_name || seller?.name}`}
    />
</svelte:head>

<StorefrontLayout>
    <!-- ── Store Hero Header ─────────────────────────────── -->
    <div class="bg-white border-b border-slate-200/80">
        <!-- Cover Banner (panjang ke bawah agar foto menu/banner resto tampak menggugah & proporsional) -->
        <div
            class="relative h-52 sm:h-68 md:h-80 lg:h-96 overflow-hidden bg-slate-900"
        >
            {#if restoBannerUrl}
                <img
                    src={restoBannerUrl}
                    alt={resto?.resto_name || seller?.store_name}
                    width="1600"
                    height="900"
                    fetchpriority="high"
                    decoding="async"
                    class="h-full w-full object-cover object-center"
                />
            {:else if isFoodPick}
                <img
                    src="/images/food-hero.jpg"
                    alt="Foto Dapur Resto"
                    width="1600"
                    height="900"
                    fetchpriority="high"
                    decoding="async"
                    class="h-full w-full object-cover object-center opacity-90"
                />
            {:else}
                <div class="absolute inset-0 bg-slate-900"></div>
            {/if}
            <div
                class="absolute inset-0 bg-gradient-to-t from-black/50 via-transparent to-transparent pointer-events-none"
            ></div>
        </div>

        <!-- Store Info Container (Elevated, comfortable spacing, anti-slop) -->
        <div class="max-w-6xl mx-auto px-4 sm:px-6 relative z-10">
            <div
                class="flex flex-col gap-3 pb-5 sm:flex-row sm:items-start sm:gap-6 sm:pb-6"
            >
                <!-- Store Logo -->
                <div
                    class="relative z-20 -mt-12 flex h-20 w-20 shrink-0 items-center justify-center overflow-hidden rounded-2xl border-4 border-white bg-white text-slate-800 shadow-md sm:-mt-16 sm:h-28 sm:w-28 sm:rounded-3xl"
                >
                    {#if sellerLogoUrl}
                        <img
                            src={sellerLogoUrl}
                            alt={resto?.resto_name || seller?.store_name}
                            width="112"
                            height="112"
                            class="h-full w-full object-cover"
                            onerror={(e) => {
                                (
                                    e.currentTarget as HTMLImageElement
                                ).style.display = 'none';
                            }}
                        />
                    {:else}
                        <div
                            class="flex flex-col items-center justify-center gap-0.5"
                        >
                            <i
                                class="ti ti-tools-kitchen-2 text-2xl sm:text-3xl text-amber-500"
                            ></i>
                            <span
                                class="text-slate-800 text-xs font-black uppercase tracking-wider"
                            >
                                {(
                                    resto?.resto_name ||
                                    seller?.store_name ||
                                    seller?.name ||
                                    '?'
                                ).substring(0, 2)}
                            </span>
                        </div>
                    {/if}
                </div>

                <!-- Store Info & Metadata: Clean typographic hierarchy -->
                <div class="min-w-0 flex-1 pt-1.5 sm:pt-2.5">
                    <div
                        class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2"
                    >
                        <div>
                            <div
                                class="flex flex-wrap items-center gap-x-2.5 gap-y-1"
                            >
                                <h1
                                    class="font-outfit text-2xl font-black tracking-tight text-slate-950 sm:text-3xl lg:text-4xl leading-tight"
                                >
                                    {resto?.resto_name ||
                                        seller?.store_name ||
                                        seller?.name ||
                                        'Resto'}
                                </h1>
                            </div>
                            {#if seller?.store_slug && !isFoodPick}
                                <p
                                    class="text-xs text-slate-400 mt-1 font-mono flex items-center gap-1"
                                >
                                    <i class="ti ti-at text-slate-300"></i>
                                    <span>{seller.store_slug}</span>
                                </p>
                            {/if}
                        </div>
                    </div>

                    {#if seller?.store_description}
                        <p
                            class="mt-1.5 max-w-2xl text-xs sm:text-sm leading-relaxed text-slate-600"
                        >
                            {seller.store_description}
                        </p>
                    {/if}

                    <div
                        class="mt-3 flex flex-wrap items-center gap-2 text-xs sm:text-sm text-slate-600"
                    >
                        {#if resto}
                            <!-- Kategori Kuliner (Uses DB primary color) -->
                            <span
                                class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-bold text-white shadow-2xs"
                                style="background-color: {primary};"
                            >
                                <i
                                    class="ti ti-tools-kitchen text-xs"
                                    aria-hidden="true"
                                ></i>
                                <span
                                    >{resto.culinary_category ||
                                        'Resto Mitra'}</span
                                >
                            </span>

                            <!-- Status Buka / Tutup -->
                            <span
                                class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-bold {resto.is_open_now !==
                                false
                                    ? 'text-emerald-700 bg-emerald-50 border border-emerald-200'
                                    : 'text-slate-600 bg-slate-100 border border-slate-200'}"
                            >
                                <span
                                    class="h-2 w-2 rounded-full {resto.is_open_now !==
                                    false
                                        ? 'bg-emerald-500 animate-pulse'
                                        : 'bg-slate-400'}"
                                    aria-hidden="true"
                                ></span>
                                <span
                                    >{resto.is_open_now !== false
                                        ? 'Buka Sekarang'
                                        : 'Tutup Sementara'}</span
                                >
                            </span>

                            <!-- Jumlah Menu -->
                            <span
                                class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full bg-slate-100 text-slate-700 text-xs font-semibold"
                            >
                                <i
                                    class="ti ti-tools-kitchen-2 text-xs text-slate-500"
                                    aria-hidden="true"
                                ></i>
                                <span>{totalProducts} menu</span>
                            </span>
                        {:else}
                            <span class="font-medium text-slate-800"
                                >Toko Resmi</span
                            >
                            <span class="text-slate-300">•</span>
                            <span class="text-slate-500 font-medium">
                                {totalProducts} produk
                            </span>
                        {/if}

                        {#if resto?.address}
                            <span
                                class="flex min-w-0 basis-full items-start gap-1.5 pt-1 text-xs sm:text-sm text-slate-500"
                                title={resto.address}
                            >
                                <i
                                    class="ti ti-map-pin mt-0.5 shrink-0 text-slate-400 text-sm"
                                    aria-hidden="true"
                                ></i>
                                <span class="line-clamp-2 max-w-3xl"
                                    >{resto.address}</span
                                >
                            </span>
                        {/if}
                    </div>

                    <!-- Owner Utilities Bar (Clearly Separated) -->
                    {#if canManageStore}
                        <div
                            class="mt-4 pt-3 border-t border-slate-100 flex items-center gap-2 flex-wrap"
                        >
                            <span
                                class="text-[11px] font-semibold text-slate-400 mr-1 flex items-center gap-1"
                            >
                                <i class="ti ti-user-cog text-xs"></i> Mode Pemilik:
                            </span>
                            <Link
                                href="/admin/products/create"
                                class="inline-flex items-center gap-1.5 px-3.5 py-1.5 text-xs font-bold rounded-lg text-white shadow-xs transition hover:opacity-90 cursor-pointer"
                                style="background-color: {primary};"
                            >
                                <i class="ti ti-plus text-xs"></i>
                                <span
                                    >{isFoodPick
                                        ? 'Tambah Menu'
                                        : 'Tambah Produk'}</span
                                >
                            </Link>
                            <Link
                                href="/admin/products"
                                class="inline-flex items-center gap-1.5 px-3 py-1.5 text-xs font-semibold rounded-lg bg-white text-slate-700 hover:bg-slate-50 border border-slate-200 transition cursor-pointer shadow-2xs"
                            >
                                <i class="ti ti-packages text-xs text-slate-500"
                                ></i>
                                <span>Kelola Produk</span>
                            </Link>
                            {#if isFoodPick}
                                <Link
                                    href="/admin/kitchen"
                                    class="inline-flex items-center gap-1.5 px-3 py-1.5 text-xs font-semibold rounded-lg bg-white hover:bg-slate-50 border border-slate-200 transition cursor-pointer shadow-2xs"
                                    style="color: {secondary};"
                                >
                                    <i class="ti ti-tools-kitchen text-xs"></i>
                                    <span>Layar Dapur (KDS)</span>
                                </Link>
                            {/if}
                        </div>
                    {/if}
                </div>
            </div>
        </div>
    </div>
    <!-- ── Search & Filter Bar ────────────────────────────── -->
    <div
        class="sticky top-0 z-30 bg-white/95 backdrop-blur-md border-b border-slate-200/80 shadow-xs"
    >
        <div class="max-w-6xl mx-auto px-4 sm:px-6 py-3">
            <div
                class="flex flex-col sm:flex-row sm:items-center justify-between gap-3"
            >
                <!-- Category Tabs (if categories exist) -->
                {#if isFoodPick && menuCategories.length > 0}
                    <div
                        class="flex items-center gap-1.5 overflow-x-auto no-scrollbar py-0.5"
                    >
                        <button
                            type="button"
                            onclick={() => (selectedMenuCategory = null)}
                            class="min-h-11 shrink-0 cursor-pointer whitespace-nowrap rounded-lg px-4 py-2 text-sm font-bold transition-colors {selectedMenuCategory ===
                            null
                                ? 'text-white shadow-xs'
                                : 'border border-slate-200 bg-slate-50 text-slate-700 hover:bg-slate-100'}"
                            style={selectedMenuCategory === null
                                ? `background-color: ${actionColor};`
                                : ''}
                        >
                            Semua Menu
                        </button>
                        {#each menuCategories as cat}
                            <button
                                type="button"
                                onclick={() =>
                                    (selectedMenuCategory =
                                        selectedMenuCategory === cat
                                            ? null
                                            : cat)}
                                class="min-h-11 shrink-0 cursor-pointer whitespace-nowrap rounded-lg px-4 py-2 text-sm font-bold transition-colors {selectedMenuCategory ===
                                cat
                                    ? 'text-white shadow-xs'
                                    : 'border border-slate-200 bg-slate-50 text-slate-700 hover:bg-slate-100'}"
                                style={selectedMenuCategory === cat
                                    ? `background-color: ${actionColor};`
                                    : ''}
                            >
                                {cat}
                            </button>
                        {/each}
                    </div>
                {:else if isFoodPick}
                    <div class="flex items-center gap-2">
                        <h2
                            class="font-outfit font-black text-sm sm:text-base text-slate-800 flex items-center gap-2"
                        >
                            <i class="ti ti-tools-kitchen text-amber-500"></i>
                            <span>Daftar Menu Hidangan</span>
                        </h2>
                        <span
                            class="text-[11px] font-bold text-slate-500 bg-slate-100 px-2 py-0.5 rounded-full"
                        >
                            {totalProducts} menu
                        </span>
                    </div>
                {/if}

                <div class="flex flex-1 items-end gap-2.5 sm:justify-end">
                    <form
                        onsubmit={(e) => {
                            e.preventDefault();
                            applyFilters();
                        }}
                        class="flex-1 sm:max-w-xs"
                    >
                        <label
                            for="store-menu-search"
                            class="mb-1 block text-[13px] font-semibold text-slate-600"
                        >
                            {isFoodPick ? 'Cari menu' : 'Cari produk'}
                        </label>
                        <div class="relative">
                            <i
                                class="ti ti-search pointer-events-none absolute left-3 top-1/2 -translate-y-1/2 text-sm text-slate-400"
                                aria-hidden="true"
                            ></i>
                            <input
                                id="store-menu-search"
                                type="search"
                                bind:value={searchQ}
                                placeholder={isFoodPick
                                    ? 'Nama menu makanan'
                                    : 'Nama produk'}
                                class="min-h-11 w-full rounded-lg border border-slate-200 bg-slate-50 py-2 pl-9 pr-11 text-sm transition-[background-color,border-color] focus:border-slate-500 focus:bg-white focus:outline-none focus:ring-2 focus:ring-orange-500/30"
                            />
                            {#if searchQ}
                                <button
                                    type="button"
                                    aria-label="Hapus pencarian"
                                    onclick={() => {
                                        searchQ = '';
                                        applyFilters();
                                    }}
                                    class="absolute right-0 top-0 flex h-11 w-11 cursor-pointer items-center justify-center rounded-lg text-slate-500 transition-colors hover:bg-slate-100 hover:text-slate-800 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-orange-600"
                                >
                                    <i class="ti ti-x" aria-hidden="true"></i>
                                </button>
                            {/if}
                        </div>
                    </form>

                    <label class="shrink-0">
                        <span
                            class="mb-1 block text-[13px] font-semibold text-slate-600"
                            >Urutkan</span
                        >
                        <select
                            bind:value={selectedSort}
                            onchange={applyFilters}
                            class="min-h-11 cursor-pointer appearance-none rounded-lg border border-slate-200 bg-slate-50 py-2 pl-3 pr-8 text-sm transition-[background-color,border-color] focus:border-slate-500 focus:bg-white focus:outline-none focus:ring-2 focus:ring-orange-500/30"
                        >
                            {#each sortOptions as opt}
                                <option value={opt.id}>{opt.label}</option>
                            {/each}
                        </select>
                    </label>
                </div>
            </div>
        </div>
    </div>

    <!-- ── Menu / Product List ────────────────────────────── -->
    <div class="mx-auto max-w-6xl px-4 py-6 sm:px-6 sm:py-9">
        {#if displayProducts.length === 0}
            <div class="py-20 text-center">
                <div
                    class="w-16 h-16 rounded-2xl flex items-center justify-center mx-auto mb-4"
                    style="background-color: {actionColor}15;"
                >
                    <i
                        class="ti ti-tools-kitchen-off text-3xl"
                        style="color: {actionColor};"
                        aria-hidden="true"
                    ></i>
                </div>
                <p class="font-outfit font-black text-xl text-slate-700 mb-1">
                    {filters.q
                        ? isFoodPick
                            ? 'Menu Tidak Ditemukan'
                            : 'Produk Tidak Ditemukan'
                        : isFoodPick
                          ? 'Belum Ada Menu Makanan'
                          : 'Belum Ada Produk'}
                </p>
                <p class="text-sm text-slate-400">
                    {#if filters.q}
                        Coba kata kunci lain atau hapus pencarian.
                    {:else}
                        {isFoodPick
                            ? 'Resto ini belum memiliki menu makanan yang siap dipesan.'
                            : 'Toko ini belum memiliki produk aktif.'}
                    {/if}
                </p>
                {#if filters.q}
                    <button
                        type="button"
                        onclick={() => {
                            searchQ = '';
                            applyFilters();
                        }}
                        class="mt-4 min-h-11 cursor-pointer rounded-lg px-5 py-2.5 text-sm font-bold text-white transition-opacity hover:opacity-90 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-orange-600"
                        style="background-color: {actionColor};"
                    >
                        Hapus Pencarian
                    </button>
                {:else if canManageStore}
                    <div class="mt-5 flex items-center justify-center gap-3">
                        <Link
                            href="/admin/products/create"
                            class="px-5 py-2.5 text-sm font-bold rounded-xl text-white shadow-xs hover:opacity-90 active:scale-95 inline-flex items-center gap-2 cursor-pointer transition"
                            style="background-color: {primary};"
                        >
                            <i class="ti ti-plus text-base font-bold"></i>
                            <span
                                >{isFoodPick
                                    ? 'Tambah Menu Sekarang'
                                    : 'Tambah Produk Sekarang'}</span
                            >
                        </Link>
                    </div>
                {/if}
            </div>
        {:else if isFoodPick}
            <!-- ═══════════════════════════════════════════════════
             FOODPICK CULINARY MENU CARDS (SPECIFICATION UI/UX)
            ═══════════════════════════════════════════════════ -->
            {#if resto && resto.is_open_now === false}
                <div
                    class="mb-4 p-4 rounded-2xl bg-amber-50 border border-amber-200 flex items-start gap-3"
                >
                    <span
                        class="p-2 rounded-xl bg-amber-100 text-amber-800 shrink-0"
                    >
                        <i class="ti ti-door-exit text-lg"></i>
                    </span>
                    <div>
                        <h3 class="text-sm font-bold text-amber-900">
                            Resto Sedang Tutup Sementara
                        </h3>
                        <p
                            class="text-xs text-amber-700 mt-0.5 leading-relaxed"
                        >
                            Resto ini sedang tidak dapat menerima pesanan baru
                            saat ini. Anda tetap dapat menjelajahi daftar menu
                            yang tersedia.
                        </p>
                    </div>
                </div>
            {/if}
            <div
                class="-mx-4 grid grid-cols-1 gap-0 md:mx-0 md:grid-cols-2 md:gap-5"
            >
                {#each displayProducts as product (product.id)}
                    {@const img = getProductImage(product)}
                    {@const isPromo = product.is_promo}
                    {@const price = isPromo
                        ? product.promo_price
                        : (product.product_price?.price ?? product.price ?? 0)}
                    {@const originalPrice = isPromo
                        ? product.original_price
                        : 0}
                    {@const discountPct = isPromo
                        ? product.discount_percentage
                        : 0}
                    {@const cleanDesc = stripHtml(
                        product.description || product.summary,
                    )}
                    {@const outOfStock = isProductOutOfStock(product)}
                    {@const isCardDisabled =
                        resto?.is_open_now === false || outOfStock}

                    <article
                        class="group relative flex flex-col justify-between gap-4 border-b border-slate-200 bg-white px-4 py-5 transition-colors md:rounded-2xl md:border md:p-5 {outOfStock
                            ? 'opacity-80'
                            : 'hover:bg-orange-50/30'}"
                    >
                        <div class="flex items-start justify-between gap-4">
                            <!-- Left: Details -->
                            <div class="flex-1 min-w-0">
                                <div
                                    class="flex items-center gap-1.5 flex-wrap"
                                >
                                    <h3
                                        class="font-outfit line-clamp-2 text-base font-black leading-snug transition-opacity sm:text-lg {outOfStock
                                            ? 'text-slate-500'
                                            : 'text-slate-950 group-hover:opacity-85'}"
                                    >
                                        {product.name}
                                    </h3>
                                    {#if outOfStock}
                                        <span
                                            class="inline-flex items-center rounded-md bg-rose-100 px-2 py-0.5 text-[10px] font-bold text-rose-700"
                                        >
                                            Stok Habis
                                        </span>
                                    {/if}
                                    {#if isPromo && discountPct > 0 && !outOfStock}
                                        <span
                                            class="text-white text-[10px] font-bold px-1.5 py-0.5 rounded-md shadow-2xs"
                                            style="background-color: {secondary};"
                                        >
                                            -{discountPct}%
                                        </span>
                                    {/if}
                                </div>

                                {#if cleanDesc}
                                    <p
                                        class="mt-1.5 line-clamp-2 text-sm leading-5 text-slate-500"
                                    >
                                        {cleanDesc}
                                    </p>
                                {/if}

                                <!-- Price -->
                                <div class="mt-3 flex items-baseline gap-2">
                                    <span
                                        class="text-base font-black tracking-tight sm:text-lg"
                                        style="color: {actionColor};"
                                    >
                                        {formatPrice(price)}
                                    </span>
                                    {#if isPromo && originalPrice > 0}
                                        <span
                                            class="text-xs text-slate-400 line-through font-semibold"
                                        >
                                            {formatPrice(originalPrice)}
                                        </span>
                                    {/if}
                                </div>
                            </div>

                            <!-- Right: Food Photo with optional Edit link -->
                            <div class="relative shrink-0">
                                {#if img}
                                    <img
                                        src={img}
                                        alt={product.name}
                                        width="128"
                                        height="128"
                                        loading="lazy"
                                        decoding="async"
                                        class="h-28 w-28 rounded-xl border border-slate-100 object-cover transition-transform duration-200 sm:h-32 sm:w-32 {outOfStock
                                            ? 'grayscale opacity-60'
                                            : 'group-hover:scale-[1.02]'}"
                                        onerror={(e) => {
                                            (
                                                e.currentTarget as HTMLImageElement
                                            ).src =
                                                '/images/default-resto-dish.jpg';
                                        }}
                                    />
                                {:else}
                                    <div
                                        class="flex h-28 w-28 items-center justify-center rounded-xl border border-slate-200 bg-slate-100 text-slate-400 sm:h-32 sm:w-32"
                                    >
                                        <i
                                            class="ti ti-tools-kitchen-2 text-2xl"
                                        ></i>
                                    </div>
                                {/if}

                                {#if canManageStore}
                                    <Link
                                        href={`/admin/products/${product.id}/edit`}
                                        class="absolute top-1 right-1 p-1 rounded-md bg-white/95 hover:bg-white text-slate-600 hover:text-amber-700 text-xs shadow-xs border border-slate-200 transition cursor-pointer"
                                        title="Edit Menu Ini"
                                    >
                                        <i class="ti ti-pencil"></i>
                                    </Link>
                                {/if}
                            </div>
                        </div>

                        <div
                            class="flex min-h-11 items-center justify-between gap-3 border-t border-slate-100 pt-3"
                        >
                            {#if product.menu_modifiers?.length > 0 || product.menuModifiers?.length > 0}
                                <span
                                    class="flex items-center gap-1.5 text-sm text-slate-500"
                                >
                                    <i
                                        class="ti ti-adjustments-horizontal text-base"
                                        aria-hidden="true"
                                    ></i>
                                    <span>Pilihan tersedia</span>
                                </span>
                            {:else}
                                <span></span>
                            {/if}

                            <button
                                type="button"
                                disabled={isCardDisabled}
                                onclick={(e) => handleAddToCart(product, e)}
                                class="inline-flex min-h-11 items-center gap-2 rounded-lg px-5 py-2.5 text-sm font-bold transition-[background-color,opacity,transform] {isCardDisabled
                                    ? 'cursor-not-allowed border border-slate-200 bg-slate-200 text-slate-500'
                                    : 'cursor-pointer text-white shadow-sm hover:opacity-90 active:scale-[0.98]'}"
                                style={!isCardDisabled
                                    ? `background-color: ${actionColor};`
                                    : ''}
                            >
                                <i
                                    class="ti {resto?.is_open_now === false
                                        ? 'ti-lock'
                                        : outOfStock
                                          ? 'ti-package-off'
                                          : 'ti-shopping-bag-plus'} text-base"
                                    aria-hidden="true"
                                ></i>
                                <span
                                    >{resto?.is_open_now === false
                                        ? 'Resto Tutup'
                                        : outOfStock
                                          ? 'Stok Habis'
                                          : 'Pilih Menu'}</span
                                >
                            </button>
                        </div>
                    </article>
                {/each}
            </div>
        {:else}
            <!-- ═══════════════════════════════════════════════════
             STANDARD E-COMMERCE 4-COLUMN PRODUCT GRID
            ═══════════════════════════════════════════════════ -->
            <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-4 gap-4">
                {#each displayProducts as product (product.id)}
                    {@const img = getProductImage(product)}
                    {@const isPromo = product.is_promo}
                    {@const price = isPromo
                        ? product.promo_price
                        : (product.product_price?.price ?? product.price ?? 0)}
                    {@const originalPrice = isPromo
                        ? product.original_price
                        : 0}
                    {@const discountPct = isPromo
                        ? product.discount_percentage
                        : 0}
                    {@const outOfStock = isProductOutOfStock(product)}

                    <div
                        class="relative group bg-white border border-slate-100 hover:border-slate-200 hover:shadow-lg rounded-xl overflow-hidden transition flex flex-col h-full {outOfStock
                            ? 'opacity-80'
                            : ''}"
                    >
                        <a
                            href={`/products/${product.id}`}
                            class="flex flex-col flex-1 cursor-pointer"
                        >
                            <!-- Product Image -->
                            <div
                                class="relative aspect-square overflow-hidden border-b border-slate-50"
                            >
                                {#if img}
                                    <img
                                        src={img}
                                        alt={product.name}
                                        class="w-full h-full object-cover group-hover:scale-105 transition duration-300"
                                        onerror={(e) => {
                                            (
                                                e.currentTarget as HTMLImageElement
                                            ).src = '/noimage/image.png';
                                        }}
                                    />
                                {:else}
                                    <img
                                        src="/noimage/image.png"
                                        alt="Produk tanpa gambar"
                                        class="w-full h-full object-cover"
                                    />
                                {/if}

                                <div
                                    class="absolute top-1.5 left-1.5 z-10 flex flex-col gap-1 items-start pointer-events-none"
                                >
                                    {#if isSellerEnabled && !isFoodPick}
                                        <span
                                            class="text-white text-[9px] font-black px-1.5 py-0.5 rounded-md shadow-xs {product.condition ===
                                            'rent'
                                                ? 'bg-purple-600'
                                                : product.condition ===
                                                        'used' ||
                                                    product.condition ===
                                                        'second'
                                                  ? 'bg-amber-600'
                                                  : 'bg-emerald-600'}"
                                        >
                                            {product.condition === 'rent'
                                                ? 'Rent'
                                                : product.condition ===
                                                        'used' ||
                                                    product.condition ===
                                                        'second'
                                                  ? 'Second'
                                                  : 'New'}
                                        </span>
                                    {/if}
                                    {#if isPromo && discountPct > 0}
                                        <span
                                            class="text-white text-[9px] font-black px-1.5 py-0.5 rounded-md shadow-sm"
                                            style="background-color: {secondary};"
                                        >
                                            -{discountPct}%
                                        </span>
                                    {/if}
                                </div>

                                {#if canManageStore}
                                    <div
                                        class="absolute top-1.5 right-1.5 z-20"
                                    >
                                        <Link
                                            href={`/admin/products/${product.id}/edit`}
                                            class="inline-flex items-center gap-1 px-2 py-0.5 rounded-md bg-white/95 hover:bg-white text-amber-700 hover:text-amber-800 text-[10px] font-bold shadow-xs border border-amber-200/80 transition active:scale-95"
                                            title="Edit Produk Ini"
                                        >
                                            <i class="ti ti-pencil text-[10px]"
                                            ></i>
                                            Edit
                                        </Link>
                                    </div>
                                {/if}
                            </div>

                            <!-- Product Info -->
                            <div
                                class="p-2.5 sm:p-3 flex-1 flex flex-col justify-between"
                            >
                                <div>
                                    <p
                                        class="text-xs sm:text-sm font-medium text-slate-800 line-clamp-2 leading-snug mb-1"
                                    >
                                        {product.name}
                                    </p>
                                    {#if product.avg_rating}
                                        <div
                                            class="flex items-center gap-1 mb-1"
                                        >
                                            <i
                                                class="ti ti-star-filled text-[10px] text-amber-400"
                                            ></i>
                                            <span
                                                class="text-[10px] text-slate-500"
                                            >
                                                {Number(
                                                    product.avg_rating,
                                                ).toFixed(1)}
                                                {#if product.review_count}
                                                    ({product.review_count})
                                                {/if}
                                            </span>
                                        </div>
                                    {/if}
                                </div>
                                <div class="mt-0.5">
                                    <p
                                        class="text-base sm:text-lg font-black leading-tight tracking-tight"
                                        style="color: {primary};"
                                    >
                                        {formatPrice(price)}
                                    </p>
                                    {#if isPromo && originalPrice > 0}
                                        <p
                                            class="text-sm text-red-600 line-through font-bold"
                                        >
                                            {formatPrice(originalPrice)}
                                        </p>
                                    {/if}
                                </div>
                            </div>
                        </a>

                        <!-- Add to Cart Button -->
                        {#if cartButtonStyle !== 'none'}
                            <div class="px-2.5 pb-2.5">
                                <button
                                    type="button"
                                    disabled={outOfStock ||
                                        resto?.is_open_now === false}
                                    onclick={(e) => handleAddToCart(product, e)}
                                    class="w-full py-1.5 text-xs font-bold rounded-lg border transition {outOfStock ||
                                    resto?.is_open_now === false
                                        ? 'cursor-not-allowed border-slate-200 bg-slate-100 text-slate-400'
                                        : 'cursor-pointer hover:text-white'}"
                                    style={!outOfStock &&
                                    resto?.is_open_now !== false
                                        ? `border-color: ${primary}; color: ${primary};`
                                        : ''}
                                >
                                    {outOfStock
                                        ? 'Stok Habis'
                                        : resto?.is_open_now === false
                                          ? 'Resto Tutup'
                                          : '+ Keranjang'}
                                </button>
                            </div>
                        {/if}
                    </div>
                {/each}
            </div>
        {/if}
    </div>

    <!-- ── FLOATING ACTION BUTTON: Tambah Produk (Super Admin, Admin, & Store Owner) ── -->
    {#if canManageStore}
        <aside
            aria-label="Aksi Cepat Kelola Toko"
            class="fixed z-40 flex items-center gap-2 bottom-20 right-4 sm:bottom-24 sm:right-6 transition-[opacity,transform] duration-300 pointer-events-auto"
        >
            <Link
                href="/admin/products/create"
                class="flex items-center gap-2.5 px-4 py-2.5 rounded-full text-white shadow-lg hover:opacity-95 active:scale-95 transition-[opacity,transform] duration-200 cursor-pointer group"
                style="background-color: {primary};"
                title="Bypass Tambah Produk Baru"
            >
                <div
                    class="w-7 h-7 rounded-full bg-white/20 flex items-center justify-center shrink-0 group-hover:rotate-90 transition-transform duration-300"
                >
                    <i class="ti ti-plus text-sm text-white font-bold"></i>
                </div>
                <div class="flex flex-col text-left pr-1">
                    <span
                        class="text-xs font-black leading-tight tracking-tight"
                        >Tambah Produk</span
                    >
                    <span
                        class="text-[9px] text-white/80 font-semibold leading-none"
                    >
                        {isAdmin ? 'Akses Admin' : 'Seller Toko'}
                    </span>
                </div>
            </Link>
        </aside>
    {/if}
</StorefrontLayout>

{#if showVariantModal && selectedVariantProduct}
    <VariantSelectorModal
        product={selectedVariantProduct}
        onClose={() => {
            showVariantModal = false;
            selectedVariantProduct = null;
        }}
    />
{/if}

{#if showFoodModifierModal && selectedFoodProduct}
    <FoodModifierModal
        product={selectedFoodProduct}
        show={showFoodModifierModal}
        {primary}
        {secondary}
        onClose={() => {
            showFoodModifierModal = false;
            selectedFoodProduct = null;
        }}
    />
{/if}
