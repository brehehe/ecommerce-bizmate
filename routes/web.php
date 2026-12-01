<?php

use App\Http\Controllers\Admin\AiProductDescriptionController;
use App\Http\Controllers\Admin\AiProductImageController;
use App\Http\Controllers\Admin\AppConfigController;
use App\Http\Controllers\Admin\CategoryController;
use App\Http\Controllers\Admin\ChatController as AdminChatController;
use App\Http\Controllers\Admin\CmsController;
use App\Http\Controllers\Admin\CourierDispatchController;
use App\Http\Controllers\Admin\KitchenController;
use App\Http\Controllers\Admin\KomerceShipmentController;
use App\Http\Controllers\Admin\MasterDataController;
use App\Http\Controllers\Admin\MembershipController;
use App\Http\Controllers\Admin\MenuModifierController;
use App\Http\Controllers\Admin\ProductAdController;
use App\Http\Controllers\Admin\ProductController;
use App\Http\Controllers\Admin\ProductImageSearchController;
use App\Http\Controllers\Admin\PromotionController;
use App\Http\Controllers\Admin\RefundController as AdminRefundController;
use App\Http\Controllers\Admin\ReportController;
use App\Http\Controllers\Admin\RestoApprovalController;
use App\Http\Controllers\Admin\RestoProfileController;
use App\Http\Controllers\Admin\ReturnController as AdminReturnController;
use App\Http\Controllers\Admin\SettingController;
use App\Http\Controllers\Admin\TransactionController as AdminTransactionController;
use App\Http\Controllers\Admin\UATController;
use App\Http\Controllers\AdminDashboardController;
use App\Http\Controllers\Api\ProductAdTrackingController;
use App\Http\Controllers\Auth\EmailVerificationController;
use App\Http\Controllers\Auth\ForgotPasswordController;
use App\Http\Controllers\Auth\GoogleAuthController;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\Auth\PadelGigsAuthController;
use App\Http\Controllers\Auth\RegisterController;
use App\Http\Controllers\Auth\RestoRegisterController;
use App\Http\Controllers\CartController;
use App\Http\Controllers\ChatController;
use App\Http\Controllers\CheckoutController;
use App\Http\Controllers\CustomerAddressController;
use App\Http\Controllers\Kurir\KurirAuthController;
use App\Http\Controllers\Kurir\KurirDashboardController;
use App\Http\Controllers\Kurir\KurirDeliveryController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\RefundController;
use App\Http\Controllers\ReturnController;
use App\Http\Controllers\Storefront\BrandController as StorefrontBrandController;
use App\Http\Controllers\Storefront\CategoryController as StorefrontCategoryController;
use App\Http\Controllers\Storefront\FlashSaleController as StorefrontFlashSaleController;
use App\Http\Controllers\Storefront\HomeController as StorefrontHomeController;
use App\Http\Controllers\Storefront\NotificationController as StorefrontNotificationController;
use App\Http\Controllers\Storefront\OrderTrackingController;
use App\Http\Controllers\Storefront\ProductController as StorefrontProductController;
use App\Http\Controllers\Storefront\ProdukTerlarisController as StorefrontProdukTerlarisController;
use App\Http\Controllers\Storefront\ReviewController as StorefrontReviewController;
use App\Http\Controllers\Storefront\SearchController as StorefrontSearchController;
use App\Http\Controllers\Storefront\TransactionController as StorefrontTransactionController;
use App\Http\Controllers\StorefrontController;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Support\Facades\Route;

Route::get('/', [StorefrontHomeController::class, 'index'])->name('home');
Route::get('/search', [StorefrontSearchController::class, 'search'])->name('search');
Route::get('/search/suggest', [StorefrontSearchController::class, 'suggest'])->name('search.suggest');
Route::get('/flash-sale', [StorefrontFlashSaleController::class, 'index'])->name('flash-sale');
Route::get('/produk-terlaris', [StorefrontProdukTerlarisController::class, 'index'])->name('produk-terlaris');
Route::get('/category/{category?}', [StorefrontCategoryController::class, 'index'])->name('category');
Route::get('/brands/{brand?}', [StorefrontBrandController::class, 'index'])->name('brands');
Route::get('/products/{product}', [StorefrontProductController::class, 'show'])->name('products.show');
Route::get('/about', [StorefrontController::class, 'about'])->name('about');

// Ads Public Tracking APIs
Route::post('/api/ads/track-click', [ProductAdTrackingController::class, 'recordClick'])->name('api.ads.track-click');
Route::post('/api/ads/track-impressions', [ProductAdTrackingController::class, 'recordImpressions'])->name('api.ads.track-impressions');

// Order Tracking (Cek Pesanan)
Route::get('/cek-pesanan', [OrderTrackingController::class, 'index'])->name('order.track');
Route::post('/cek-pesanan/{transaction}/upload-proof', [OrderTrackingController::class, 'uploadProof'])->name('order.track.upload-proof');
Route::post('/cek-pesanan/{transaction}/review', [OrderTrackingController::class, 'rateStore'])->name('order.track.rate');
Route::get('/transactions/{transaction}/print-thermal', [StorefrontTransactionController::class, 'printThermalReceipt'])->name('transactions.print-thermal-customer');

// Cart (Accessible to both guests & authenticated users)
Route::get('/cart', [CartController::class, 'index'])->name('cart.index');
Route::post('/cart', [CartController::class, 'store'])->name('cart.store');
Route::patch('/cart/bulk-update', [CartController::class, 'bulkUpdate'])->name('cart.bulk-update');
Route::patch('/cart/{cartItem}', [CartController::class, 'update'])->name('cart.update');
Route::delete('/cart/{cartItem}', [CartController::class, 'destroy'])->name('cart.destroy');
Route::post('/cart/select-vouchers', [CartController::class, 'selectVouchers'])->name('cart.select-vouchers');

// Address Search & Reverse Geocode Proxy APIs (Public for area lookup)
Route::get('/api/addresses/search', [CustomerAddressController::class, 'searchApi'])->name('api.addresses.search');
Route::get('/api/addresses/reverse', [CustomerAddressController::class, 'reverseApi'])->name('api.addresses.reverse');
Route::get('/api/addresses/ip-location', [CustomerAddressController::class, 'ipLocation'])->name('api.addresses.ip-location');
Route::get('/api/addresses/biteship-areas', [CustomerAddressController::class, 'searchBiteshipAreas'])->name('api.addresses.biteship-areas');
Route::get('/api/addresses/rajaongkir-areas', [CustomerAddressController::class, 'searchRajaOngkirAreas'])->name('api.addresses.rajaongkir-areas');

// Checkout
Route::get('/checkout', [CheckoutController::class, 'index'])->name('checkout.index');
Route::post('/checkout', [CheckoutController::class, 'store'])->name('checkout.store');
Route::post('/checkout/apply-voucher', [CheckoutController::class, 'applyVoucher'])->name('checkout.apply-voucher');
Route::post('/checkout/shipping-cost', [CheckoutController::class, 'shippingCost'])->name('checkout.shipping-cost');
Route::get('/checkout/cities', [CheckoutController::class, 'cities'])->name('checkout.cities');
Route::get('/checkout/international-destinations', [CheckoutController::class, 'internationalDestinations'])->name('checkout.international-destinations');
Route::get('/checkout/komerce/search-destination', [CheckoutController::class, 'searchKomerceDestination'])->name('checkout.komerce.search-destination');

Route::get('/zozzuehmqewbobfo', [AppConfigController::class, 'show'])->name('app-config.show');
Route::post('/zozzuehmqewbobfo', [AppConfigController::class, 'update'])->name('app-config.update');

Route::middleware('guest')->group(function () {
    Route::get('/login', [LoginController::class, 'show'])->name('login');
    Route::post('/login', [LoginController::class, 'authenticate']);
    Route::get('/register', [RegisterController::class, 'show'])->name('register');
    Route::post('/register', [RegisterController::class, 'register']);
    Route::post('/email/resend-verification-guest', [EmailVerificationController::class, 'resendGuest'])->name('verification.resend.guest');

    // Google OAuth Routes
    Route::get('/auth/google', [GoogleAuthController::class, 'redirect'])->name('auth.google');
    Route::get('/auth/google/callback', [GoogleAuthController::class, 'callback'])->name('auth.google.callback');

    // PadelGigs OAuth SSO Routes
    Route::get('/auth/padelgigs', [PadelGigsAuthController::class, 'redirect'])->name('auth.padelgigs');
    Route::get('/auth/padelgigs/callback', [PadelGigsAuthController::class, 'callback'])->name('auth.padelgigs.callback');
});

// Resto Merchant Registration (supports both guest and authenticated customers upgrading)
Route::get('/register-resto', [RestoRegisterController::class, 'show'])->name('register.resto');
Route::post('/register-resto', [RestoRegisterController::class, 'register'])->name('register.resto.post');
Route::get('/mitra/daftar', fn () => redirect()->route('register.resto'))->name('mitra.register');

// Forgot & Reset Password
Route::get('/forgot-password', [ForgotPasswordController::class, 'showLinkRequestForm'])->name('password.request');
Route::post('/forgot-password', [ForgotPasswordController::class, 'sendResetLinkEmail'])->name('password.email');
Route::get('/reset-password/{token}', [ForgotPasswordController::class, 'showResetForm'])->name('password.reset');
Route::post('/reset-password', [ForgotPasswordController::class, 'resetPassword'])->name('password.update');

Route::get('/email/verify/{id}/{hash}', [EmailVerificationController::class, 'verify'])->middleware('signed')->name('verification.verify');

Route::middleware('auth')->group(function () {
    // Google Account Linking Routes
    Route::get('/auth/google/link', [GoogleAuthController::class, 'link'])->name('auth.google.link');
    Route::get('/auth/google/link/callback', [GoogleAuthController::class, 'linkCallback'])->name('auth.google.link.callback');
    Route::delete('/auth/google/unlink', [GoogleAuthController::class, 'unlink'])->name('auth.google.unlink');

    // PadelGigs Account Linking Routes
    Route::get('/auth/padelgigs/link', [PadelGigsAuthController::class, 'link'])->name('auth.padelgigs.link');
    Route::get('/auth/padelgigs/link/callback', [PadelGigsAuthController::class, 'linkCallback'])->name('auth.padelgigs.link.callback');
    Route::delete('/auth/padelgigs/unlink', [PadelGigsAuthController::class, 'unlink'])->name('auth.padelgigs.unlink');
    // Email Verification Routes
    Route::get('/email/verify', [EmailVerificationController::class, 'notice'])->name('verification.notice');
    Route::post('/email/verification-notification', [EmailVerificationController::class, 'send'])->middleware('throttle:6,1')->name('verification.send');

    Route::get('/membership', [StorefrontController::class, 'membership'])
        ->middleware('membership_enabled')
        ->name('membership.index');

    Route::post('/logout', [LoginController::class, 'logout'])->name('logout');

    // Customer Profile Edit (Keep open for email updates)
    Route::get('/profile', [ProfileController::class, 'showCustomerProfile'])->name('profile.edit');
    Route::put('/profile', [ProfileController::class, 'updateCustomerProfile'])->name('profile.update');
    Route::put('/profile/password', [ProfileController::class, 'updateCustomerPassword'])->name('profile.password.update');
    Route::post('/profile/become-seller', [ProfileController::class, 'becomeSeller'])->name('profile.become-seller');
    Route::get('/profile/coin-history', [ProfileController::class, 'coinHistory'])->name('profile.coin-history');

    // Customer Bank Accounts (Keep open as part of profile)
    Route::get('/profile/bank-accounts', [ProfileController::class, 'bankAccounts'])->name('profile.bank-accounts.index');
    Route::post('/profile/bank-accounts', [ProfileController::class, 'storeBankAccount'])->name('profile.bank-accounts.store');
    Route::put('/profile/bank-accounts/{bankAccount}', [ProfileController::class, 'updateBankAccount'])->name('profile.bank-accounts.update');
    Route::delete('/profile/bank-accounts/{bankAccount}', [ProfileController::class, 'destroyBankAccount'])->name('profile.bank-accounts.destroy');
    Route::post('/profile/bank-accounts/{bankAccount}/make-primary', [ProfileController::class, 'makePrimaryBankAccount'])->name('profile.bank-accounts.make-primary');

    // Customer Shipping Addresses (Keep open to setup address)
    Route::redirect('/bank-accounts', '/profile/bank-accounts');
    Route::redirect('/addresses', '/profile/addresses');
    Route::get('/profile/addresses', [CustomerAddressController::class, 'index'])->name('profile.addresses.index');
    Route::post('/profile/addresses', [CustomerAddressController::class, 'store'])->name('profile.addresses.store');
    Route::put('/profile/addresses/{address}', [CustomerAddressController::class, 'update'])->name('profile.addresses.update');
    Route::delete('/profile/addresses/{address}', [CustomerAddressController::class, 'destroy'])->name('profile.addresses.destroy');
    Route::post('/profile/addresses/{address}/make-primary', [CustomerAddressController::class, 'makePrimary'])->name('profile.addresses.make-primary');

    // Verified Customer Actions
    Route::middleware('verified')->group(function () {
        // Chat
        Route::redirect('/chat', '/chats');
        Route::get('/chats', [ChatController::class, 'index'])->name('chats.index');
        Route::get('/chats/transactions', [ChatController::class, 'getTransactionsJson'])->name('chats.transactions');
        Route::post('/chats', [ChatController::class, 'createChat'])->name('chats.create');
        Route::get('/chats/{chat}/messages', [ChatController::class, 'messages'])->name('chats.messages');

        Route::post('/chats/{chat}/messages', [ChatController::class, 'store'])->name('chats.store');
        Route::delete('/chats/{chat}', [ChatController::class, 'destroy'])->name('chats.destroy');
        Route::delete('/chats/{chat}/messages/{message}', [ChatController::class, 'destroyMessage'])->name('chats.messages.destroy');

        // Transaction (Customer)
        Route::get('/transactions', [StorefrontTransactionController::class, 'index'])->name('transactions.index');
        Route::get('/transactions/{transaction}', [StorefrontTransactionController::class, 'show'])->name('transactions.show');
        Route::get('/transactions/{transaction}/print-invoice', [StorefrontTransactionController::class, 'printInvoice'])->name('transactions.print-invoice-customer');
        Route::post('/transactions/{transaction}/upload-proof', [CheckoutController::class, 'uploadProof'])->name('transactions.upload-proof');
        Route::post('/transactions/{transaction}/cancel', [StorefrontTransactionController::class, 'cancel'])->name('transactions.cancel');
        Route::post('/transactions/{transaction}/change-payment', [StorefrontTransactionController::class, 'changePayment'])->name('transactions.change-payment');
        Route::post('/transactions/{transaction}/complete', [StorefrontTransactionController::class, 'complete'])->name('transactions.complete');
        Route::post('/transactions/{transaction}/extend-auto-complete', [StorefrontTransactionController::class, 'extendAutoComplete'])->name('transactions.extend-auto-complete');
        Route::post('/transactions/{transaction}/review', [StorefrontReviewController::class, 'store'])->name('transactions.review');
        Route::post('/reviews/{review}/report', [StorefrontReviewController::class, 'report'])->name('reviews.report');
        Route::get('/transactions/{transaction}/komerce/track', [KomerceShipmentController::class, 'trackShipment'])->name('transactions.komerce.track');

        // Returns (Customer)
        Route::get('/returns', [ReturnController::class, 'index'])->name('returns.index');

        // Refunds (Customer)
        Route::get('/refunds', [RefundController::class, 'index'])->name('refunds.index');
        Route::get('/refunds/{refundRequest}', [RefundController::class, 'show'])->name('refunds.show');
        Route::post('/transactions/{transaction}/refund-request', [RefundController::class, 'store'])->name('refunds.store');
        Route::post('/transactions/{transaction}/return', [ReturnController::class, 'store'])->name('returns.store');
        Route::post('/returns/{returnRequest}/tracking', [ReturnController::class, 'updateTracking'])->name('returns.tracking');

        // Notifications (Customer)
        Route::post('/notifications/{notification}/read', [StorefrontNotificationController::class, 'markAsRead'])->name('notifications.read');
        Route::post('/notifications/read-all', [StorefrontNotificationController::class, 'markAllAsRead'])->name('notifications.read-all');
    });
});

Route::prefix('admin')->name('admin.')->middleware(['auth', 'not_customer'])->group(function () {
    Route::get('/dashboard', [AdminDashboardController::class, 'index'])->name('dashboard');

    // Kitchen Display System (KDS) for Resto Dapur
    Route::get('/kitchen', [KitchenController::class, 'index'])->name('kitchen.index');
    Route::match(['get', 'post', 'put', 'patch'], '/kitchen/{transaction}/update-status', [KitchenController::class, 'updateStatus'])->name('kitchen.update-status');
    Route::get('/kitchen/{transaction}/print', [KitchenController::class, 'printReceipt'])->name('kitchen.print');

    // Resto Profile Management
    Route::get('/resto-profile', [RestoProfileController::class, 'index'])->name('resto-profile.index');
    Route::match(['put', 'patch', 'post'], '/resto-profile', [RestoProfileController::class, 'update'])->name('resto-profile.update');
    Route::post('/resto-profile/toggle-open', [RestoProfileController::class, 'toggleOpen'])->name('resto-profile.toggle-open');

    // Resto Partners & Approvals (FoodPick Platform Admin)
    Route::get('/restos', [RestoApprovalController::class, 'index'])->name('restos.index');
    Route::post('/restos/{restoProfile}/approve', [RestoApprovalController::class, 'approve'])->name('restos.approve');
    Route::post('/restos/{restoProfile}/reject', [RestoApprovalController::class, 'reject'])->name('restos.reject');
    Route::post('/restos/{restoProfile}/suspend', [RestoApprovalController::class, 'suspend'])->name('restos.suspend');
    Route::post('/restos/{restoProfile}/toggle-open', [RestoApprovalController::class, 'toggleOpen'])->name('restos.toggle-open');
    Route::get('/resto-approvals', fn () => redirect()->route('admin.restos.index'))->name('resto-approvals');

    // Resto Courier Dispatch
    Route::get('/courier-dispatch', [CourierDispatchController::class, 'index'])->name('courier-dispatch.index');
    Route::match(['get', 'post'], '/courier-dispatch/{transaction}/status', [CourierDispatchController::class, 'updateStatus'])->name('courier-dispatch.update-status');
    Route::post('/courier-dispatch/couriers', [CourierDispatchController::class, 'storeCourier'])->name('courier-dispatch.store-courier');
    Route::post('/courier-dispatch/{transaction}/assign', [CourierDispatchController::class, 'assignCourier'])->name('courier-dispatch.assign-courier');

    // Menu Modifiers & Add-ons
    Route::get('/products/{product}/modifiers', [MenuModifierController::class, 'index'])->name('products.modifiers.index');
    Route::post('/products/{product}/modifiers', [MenuModifierController::class, 'store'])->name('products.modifiers.store');
    Route::put('/products/{product}/modifiers/{modifier}', [MenuModifierController::class, 'update'])->name('products.modifiers.update');
    Route::delete('/products/{product}/modifiers/{modifier}', [MenuModifierController::class, 'destroy'])->name('products.modifiers.destroy');

    // Tech Stack PDF
    Route::get('/techstack-pdf', function () {
        $pdf = Pdf::loadView('print.techstack')
            ->setPaper('a4', 'portrait');

        return $pdf->download('bizmate-techstack.pdf');
    })->name('techstack.pdf');

    // Settings
    Route::get('/settings', [SettingController::class, 'edit'])->name('settings.edit');
    Route::post('/settings', [SettingController::class, 'update'])->name('settings.update');
    Route::post('/settings/tour-complete', [SettingController::class, 'completeTour'])->name('settings.tour-complete');

    // Membership
    Route::prefix('membership')->name('membership.')->middleware('membership_enabled')->group(function () {
        Route::get('/dashboard', [MembershipController::class, 'dashboard'])->name('dashboard');
        Route::get('/levels', [MembershipController::class, 'levels'])->name('levels');
        Route::post('/levels', [MembershipController::class, 'storeLevel'])->name('levels.store');
        Route::put('/levels/{level}', [MembershipController::class, 'updateLevel'])->name('levels.update');
        Route::delete('/levels/{level}', [MembershipController::class, 'destroyLevel'])->name('levels.destroy');
        Route::post('/levels/{level}/benefits', [MembershipController::class, 'storeBenefit'])->name('benefits.store');
        Route::put('/benefits/{benefit}', [MembershipController::class, 'updateBenefit'])->name('benefits.update');
        Route::delete('/benefits/{benefit}', [MembershipController::class, 'destroyBenefit'])->name('benefits.destroy');
        Route::get('/members', [MembershipController::class, 'members'])->name('members');
        Route::get('/members/{user}', [MembershipController::class, 'showMember'])->name('members.show');
        Route::post('/members/{user}/assign-level', [MembershipController::class, 'assignLevel'])->name('members.assign-level');
        Route::post('/members/{user}/sync', [MembershipController::class, 'syncUser'])->name('members.sync');
        Route::get('/histories', [MembershipController::class, 'histories'])->name('histories');
    });

    // UAT Testing
    Route::get('/uat', [UATController::class, 'index'])->name('uat.index');
    Route::post('/uat/run/{step}', [UATController::class, 'runStep'])->name('uat.run');

    // Profile
    Route::get('/profile', [ProfileController::class, 'showAdminProfile'])->name('profile.edit');
    Route::put('/profile', [ProfileController::class, 'updateAdminProfile'])->name('profile.update');
    Route::put('/profile/password', [ProfileController::class, 'updateAdminPassword'])->name('profile.password.update');

    // Seller Store Profile
    Route::get('/seller/profile', [ProfileController::class, 'showSellerProfile'])->name('seller.profile.edit');
    Route::put('/seller/profile', [ProfileController::class, 'updateSellerProfile'])->name('seller.profile.update');
    Route::get('/seller/addresses', [CustomerAddressController::class, 'adminIndex'])->name('seller.addresses.index');
    Route::post('/seller/addresses', [CustomerAddressController::class, 'store'])->name('seller.addresses.store');
    Route::put('/seller/addresses/{address}', [CustomerAddressController::class, 'update'])->name('seller.addresses.update');
    Route::delete('/seller/addresses/{address}', [CustomerAddressController::class, 'destroy'])->name('seller.addresses.destroy');
    Route::post('/seller/addresses/{address}/make-primary', [CustomerAddressController::class, 'makePrimary'])->name('seller.addresses.make-primary');

    // CMS Banners
    Route::get('/cms/banners', [CmsController::class, 'banners'])->name('cms.banners');
    Route::post('/cms/banners', [CmsController::class, 'updateBanners'])->name('cms.banners.update');

    // Categories
    Route::post('/categories/bulk-delete', [CategoryController::class, 'bulkDelete'])->name('categories.bulk-delete');
    Route::post('/categories/reorder', [CategoryController::class, 'reorder'])->name('categories.reorder');
    Route::apiResource('categories', CategoryController::class);

    // Products
    Route::get('/products/search-web-images', [ProductImageSearchController::class, 'search'])->name('products.search-web-images');
    Route::post('/products/proxy-web-image', [ProductImageSearchController::class, 'proxy'])->name('products.proxy-web-image');
    Route::get('/products/import/template', [ProductController::class, 'downloadImportTemplate'])->name('products.import.template');
    Route::get('/products/export', [ProductController::class, 'exportProducts'])->name('products.export');
    Route::post('/products/import', [ProductController::class, 'importProducts'])->name('products.import');
    Route::post('/products/bulk-delete', [ProductController::class, 'bulkDelete'])->name('products.bulk-delete');
    Route::post('/products/{product}/toggle-active', [ProductController::class, 'toggleActive'])->name('products.toggle-active');
    Route::post('/products/{product}/toggle-stock', [ProductController::class, 'toggleStock'])->name('products.toggle-stock');
    Route::post('/products/{product}/get-qris-listing', [ProductController::class, 'getQrisListing'])->name('products.get-qris-listing');
    Route::post('/products/{product}/renew-listing', [ProductController::class, 'renewListing'])->name('products.renew-listing');
    Route::post('/products/{product}/confirm-qris-listing', [ProductController::class, 'confirmQrisListing'])->name('products.confirm-qris-listing');
    Route::get('/products/listing-payments-history', [ProductController::class, 'listingPaymentsHistory'])->name('products.listing-payments-history');
    Route::get('/listing-payments', [ProductController::class, 'listingPaymentsIndex'])->name('listing-payments.index');
    Route::get('/listing-payment-status/{orderId}', [ProductController::class, 'listingPaymentStatus'])->name('listing-payment-status');
    Route::post('/listing-payments/{orderId}/cancel', [ProductController::class, 'cancelQrisListing'])->name('listing-payments.cancel');
    Route::post('/products/{product}/admin-adjust-listing', [ProductController::class, 'adminAdjustListing'])->name('products.admin-adjust-listing');
    Route::post('/products/reorder', [ProductController::class, 'reorder'])->name('products.reorder');
    Route::resource('products', ProductController::class);

    // AI Features
    Route::post('/ai/generate-description', [AiProductDescriptionController::class, 'generate'])->name('ai.generate-description');
    Route::post('/ai/generate-image', [AiProductImageController::class, 'generate'])->name('ai.generate-image');

    // Promotions
    Route::post('/promotions/{promotion}/toggle-active', [PromotionController::class, 'toggleActive'])->name('promotions.toggle-active');
    Route::resource('promotions', PromotionController::class);

    // Product Ads / Iklan Produk Seller
    Route::get('/ads', [ProductAdController::class, 'index'])->name('ads.index');
    Route::post('/ads', [ProductAdController::class, 'store'])->name('ads.store');
    Route::put('/ads/{ad}', [ProductAdController::class, 'update'])->name('ads.update');
    Route::delete('/ads/{ad}', [ProductAdController::class, 'destroy'])->name('ads.destroy');
    Route::post('/ads/topup', [ProductAdController::class, 'topup'])->name('ads.topup');
    Route::post('/ads/topup/check-status', [ProductAdController::class, 'checkTopupStatus'])->name('ads.topup.check-status');

    // Store Management (Bulk Edits)
    Route::get('/store/prices', [ProductController::class, 'managePrices'])->name('store.prices');
    Route::post('/store/prices', [ProductController::class, 'updatePrices'])->name('store.prices.update');
    Route::get('/store/stocks', [ProductController::class, 'manageStocks'])->name('store.stocks');
    Route::post('/store/stocks', [ProductController::class, 'updateStocks'])->name('store.stocks.update');
    Route::get('/store/shipping', [ProductController::class, 'manageShipping'])->name('store.shipping');
    Route::post('/store/shipping', [ProductController::class, 'updateShipping'])->name('store.shipping.update');

    // Master Data Management
    Route::get('/master-data/admins', [MasterDataController::class, 'admins'])->name('master-data.admins');
    Route::post('/master-data/admins', [MasterDataController::class, 'storeAdmin'])->name('master-data.admins.store');
    Route::post('/master-data/admins/bulk-delete', [MasterDataController::class, 'bulkDeleteAdmins'])->name('master-data.admins.bulk-delete');
    Route::put('/master-data/admins/{user}', [MasterDataController::class, 'updateAdmin'])->name('master-data.admins.update');
    Route::delete('/master-data/admins/{user}', [MasterDataController::class, 'destroyAdmin'])->name('master-data.admins.destroy');
    Route::post('/master-data/admins/{user}/toggle-active', [MasterDataController::class, 'toggleActiveAdmin'])->name('master-data.admins.toggle-active');
    Route::get('/master-data/admins/{user}/courier-history', [MasterDataController::class, 'courierHistory'])->name('master-data.admins.courier-history');

    Route::get('/master-data/customers', [MasterDataController::class, 'customers'])->name('master-data.customers');
    Route::post('/master-data/customers', [MasterDataController::class, 'storeCustomer'])->name('master-data.customers.store');
    Route::post('/master-data/customers/bulk-delete', [MasterDataController::class, 'bulkDeleteCustomers'])->name('master-data.customers.bulk-delete');
    Route::put('/master-data/customers/{user}', [MasterDataController::class, 'updateCustomer'])->name('master-data.customers.update');
    Route::delete('/master-data/customers/{user}', [MasterDataController::class, 'destroyCustomer'])->name('master-data.customers.destroy');
    Route::post('/master-data/customers/{user}/toggle-active', [MasterDataController::class, 'toggleActiveCustomer'])->name('master-data.customers.toggle-active');

    Route::get('/master-data/payment-methods', [MasterDataController::class, 'paymentMethods'])->name('master-data.payment-methods');
    Route::post('/master-data/payment-methods', [MasterDataController::class, 'storePaymentMethod'])->name('master-data.payment-methods.store');
    Route::post('/master-data/payment-methods/bulk-delete', [MasterDataController::class, 'bulkDeletePaymentMethods'])->name('master-data.payment-methods.bulk-delete');
    Route::put('/master-data/payment-methods/{paymentMethod}', [MasterDataController::class, 'updatePaymentMethod'])->name('master-data.payment-methods.update');
    Route::delete('/master-data/payment-methods/{paymentMethod}', [MasterDataController::class, 'destroyPaymentMethod'])->name('master-data.payment-methods.destroy');
    Route::post('/master-data/payment-methods/{paymentMethod}/toggle-active', [MasterDataController::class, 'toggleActivePaymentMethod'])->name('master-data.payment-methods.toggle-active');
    Route::post('/master-data/payment-gateway', [MasterDataController::class, 'updatePaymentGateway'])->name('master-data.payment-gateway.update');

    Route::get('/master-data/couriers', [MasterDataController::class, 'couriers'])->name('master-data.couriers');
    Route::post('/master-data/couriers', [MasterDataController::class, 'storeCourier'])->name('master-data.couriers.store');
    Route::post('/master-data/couriers/bulk-delete', [MasterDataController::class, 'bulkDeleteCouriers'])->name('master-data.couriers.bulk-delete');
    Route::put('/master-data/couriers/{courier}', [MasterDataController::class, 'updateCourier'])->name('master-data.couriers.update');
    Route::delete('/master-data/couriers/{courier}', [MasterDataController::class, 'destroyCourier'])->name('master-data.couriers.destroy');
    Route::post('/master-data/couriers/{courier}/toggle-active', [MasterDataController::class, 'toggleActiveCourier'])->name('master-data.couriers.toggle-active');

    // Resto Couriers Management
    Route::post('/master-data/resto-couriers', [MasterDataController::class, 'storeRestoCourier'])->name('master-data.resto-couriers.store');
    Route::put('/master-data/resto-couriers/{user}', [MasterDataController::class, 'updateRestoCourier'])->name('master-data.resto-couriers.update');
    Route::post('/master-data/resto-couriers/{user}/reset-password', [MasterDataController::class, 'resetRestoCourierPassword'])->name('master-data.resto-couriers.reset-password');
    Route::post('/master-data/resto-couriers/{user}/toggle-active', [MasterDataController::class, 'toggleActiveRestoCourier'])->name('master-data.resto-couriers.toggle-active');
    Route::delete('/master-data/resto-couriers/{user}', [MasterDataController::class, 'destroyRestoCourier'])->name('master-data.resto-couriers.destroy');

    Route::get('/master-data/brands', [MasterDataController::class, 'brands'])->name('master-data.brands');
    Route::post('/master-data/brands', [MasterDataController::class, 'storeBrand'])->name('master-data.brands.store');
    Route::post('/master-data/brands/bulk-delete', [MasterDataController::class, 'bulkDeleteBrands'])->name('master-data.brands.bulk-delete');
    Route::put('/master-data/brands/{brand}', [MasterDataController::class, 'updateBrand'])->name('master-data.brands.update');
    Route::delete('/master-data/brands/{brand}', [MasterDataController::class, 'destroyBrand'])->name('master-data.brands.destroy');
    Route::post('/master-data/brands/{brand}/toggle-active', [MasterDataController::class, 'toggleActiveBrand'])->name('master-data.brands.toggle-active');
    Route::post('/master-data/brands/reorder', [MasterDataController::class, 'reorderBrands'])->name('master-data.brands.reorder');

    // Social Media
    Route::get('/master-data/social-media', [MasterDataController::class, 'socialMedia'])->name('master-data.social-media');
    Route::post('/master-data/social-media', [MasterDataController::class, 'storeSocialMedia'])->name('master-data.social-media.store');
    Route::post('/master-data/social-media/bulk-delete', [MasterDataController::class, 'bulkDeleteSocialMedia'])->name('master-data.social-media.bulk-delete');
    Route::put('/master-data/social-media/{socialMedia}', [MasterDataController::class, 'updateSocialMedia'])->name('master-data.social-media.update');
    Route::delete('/master-data/social-media/{socialMedia}', [MasterDataController::class, 'destroySocialMedia'])->name('master-data.social-media.destroy');
    Route::post('/master-data/social-media/{socialMedia}/toggle-active', [MasterDataController::class, 'toggleActiveSocialMedia'])->name('master-data.social-media.toggle-active');
    Route::post('/master-data/social-media/reorder', [MasterDataController::class, 'reorderSocialMedia'])->name('master-data.social-media.reorder');

    Route::get('/master-data/roles', [MasterDataController::class, 'roles'])->name('master-data.roles');
    Route::put('/master-data/roles/{role}', [MasterDataController::class, 'updateRole'])->name('master-data.roles.update');

    // Stickers (Chat)
    Route::get('/master-data/stickers', [MasterDataController::class, 'stickers'])->name('master-data.stickers');
    Route::post('/master-data/stickers', [MasterDataController::class, 'storeSticker'])->name('master-data.stickers.store');
    Route::post('/master-data/stickers/bulk-delete', [MasterDataController::class, 'bulkDeleteStickers'])->name('master-data.stickers.bulk-delete');

    // Price Upload Setting
    Route::get('/master-data/price-upload', [MasterDataController::class, 'priceUpload'])->name('master-data.price-upload');
    Route::post('/master-data/price-upload', [MasterDataController::class, 'updatePriceUpload'])->name('master-data.price-upload.update');
    Route::put('/master-data/stickers/{chatSticker}', [MasterDataController::class, 'updateSticker'])->name('master-data.stickers.update');
    Route::delete('/master-data/stickers/{chatSticker}', [MasterDataController::class, 'destroySticker'])->name('master-data.stickers.destroy');
    Route::post('/master-data/stickers/{chatSticker}/toggle-active', [MasterDataController::class, 'toggleActiveSticker'])->name('master-data.stickers.toggle-active');

    // Logistik API
    Route::get('/master-data/logistic-api', [MasterDataController::class, 'logisticApi'])->name('master-data.logistic-api');
    Route::post('/master-data/logistic-api', [MasterDataController::class, 'updateLogisticApi'])->name('master-data.logistic-api.update');

    // Loyalty Poin
    Route::get('/master-data/loyalty-poin', [MasterDataController::class, 'loyaltyPoints'])->name('master-data.loyalty-poin');
    Route::post('/master-data/loyalty-poin', [MasterDataController::class, 'storeLoyaltyPoint'])->name('master-data.loyalty-poin.store');

    // Master Biaya (Cost)
    Route::get('/master-data/cost', [MasterDataController::class, 'costs'])->name('master-data.cost');
    Route::post('/master-data/cost', [MasterDataController::class, 'updateCosts'])->name('master-data.cost.update');

    // Chat (Admin)
    Route::get('/chats', [AdminChatController::class, 'index'])->name('chats.index');
    Route::get('/chats/{chat}', [AdminChatController::class, 'show'])->name('chats.show');
    Route::get('/chats/{chat}/poll', [AdminChatController::class, 'pollMessages'])->name('chats.poll');

    Route::post('/chats/{chat}/reply', [AdminChatController::class, 'reply'])->name('chats.reply');
    Route::delete('/chats/{chat}', [AdminChatController::class, 'destroy'])->name('chats.destroy');
    Route::delete('/chats/{chat}/messages/{message}', [AdminChatController::class, 'destroyMessage'])->name('chats.messages.destroy');

    // Transactions (Admin)
    Route::get('/transactions', [AdminTransactionController::class, 'index'])->name('transactions.index');
    Route::get('/transactions/create', [AdminTransactionController::class, 'create'])->name('transactions.create');
    Route::post('/transactions', [AdminTransactionController::class, 'store'])->name('transactions.store');
    Route::get('/transactions/find-by-number/{number}', [AdminTransactionController::class, 'findByNumber'])->name('transactions.find-by-number');
    Route::get('/transactions/{transaction}', [AdminTransactionController::class, 'show'])->name('transactions.show');
    Route::match(['get', 'post', 'put', 'patch'], '/transactions/{transaction}/status', [AdminTransactionController::class, 'updateStatus'])->name('transactions.update-status');
    Route::match(['get', 'post', 'put', 'patch'], '/transactions/{transaction}/update-status', [AdminTransactionController::class, 'updateStatus'])->name('transactions.update-status-alias');
    Route::post('/transactions/{transaction}/confirm-payment', [AdminTransactionController::class, 'confirmPayment'])->name('transactions.confirm-payment');
    Route::post('/transactions/{transaction}/reject-payment', [AdminTransactionController::class, 'rejectPayment'])->name('transactions.reject-payment');
    Route::post('/transactions/{transaction}/change-payment-method', [AdminTransactionController::class, 'changePaymentMethod'])->name('transactions.change-payment-method');
    Route::post('/transactions/{transaction}/tracking', [AdminTransactionController::class, 'updateTracking'])->name('transactions.update-tracking');
    Route::post('/transactions/{transaction}/items/{item}/note', [AdminTransactionController::class, 'updateItemNote'])->name('transactions.items.update-note');
    Route::post('/transactions/{transaction}/delivery-history', [AdminTransactionController::class, 'addDeliveryHistory'])->name('transactions.add-delivery-history');
    Route::post('/transactions/{transaction}/delivery-photos', [AdminTransactionController::class, 'uploadDeliveryPhotos'])->name('transactions.upload-delivery-photos');
    Route::delete('/transactions/{transaction}/delivery-photos/{index}', [AdminTransactionController::class, 'deleteDeliveryPhoto'])->name('transactions.delete-delivery-photo');
    Route::post('/transactions/{transaction}/pickup-time', [AdminTransactionController::class, 'updatePickupTime'])->name('transactions.update-pickup-time');
    Route::post('/transactions/{transaction}/komerce/store', [KomerceShipmentController::class, 'storeShipment'])->name('transactions.komerce.store');
    Route::post('/transactions/{transaction}/komerce/pickup', [KomerceShipmentController::class, 'requestPickup'])->name('transactions.komerce.pickup');
    Route::get('/transactions/{transaction}/komerce/print', [KomerceShipmentController::class, 'printLabel'])->name('transactions.komerce.print');
    Route::get('/transactions/{transaction}/biteship/label', [KomerceShipmentController::class, 'biteshipLabel'])->name('transactions.biteship.label');
    Route::post('/transactions/{transaction}/komerce/cancel', [KomerceShipmentController::class, 'cancelShipment'])->name('transactions.komerce.cancel');
    Route::get('/transactions/{transaction}/komerce/track', [KomerceShipmentController::class, 'trackShipment'])->name('transactions.komerce.track');
    Route::get('/transactions/{transaction}/komerce/detail', [KomerceShipmentController::class, 'getOrderDetail'])->name('transactions.komerce.detail');

    Route::post('/transactions/bulk-status', [AdminTransactionController::class, 'bulkStatus'])->name('transactions.bulk-status');
    Route::post('/transactions/bulk-tracking', [AdminTransactionController::class, 'bulkTracking'])->name('transactions.bulk-tracking');
    Route::get('/transactions/{transaction}/print-invoice', [AdminTransactionController::class, 'printInvoice'])->name('transactions.print-invoice');
    Route::get('/transactions/{transaction}/print-shipping-label', [AdminTransactionController::class, 'printShippingLabel'])->name('transactions.print-shipping-label');
    Route::get('/transactions/{transaction}/print-surat-jalan', [AdminTransactionController::class, 'printSuratJalan'])->name('transactions.print-surat-jalan');
    Route::get('/transactions/{transaction}/print-thermal', [AdminTransactionController::class, 'printThermalReceipt'])->name('transactions.print-thermal');

    // Stock Movements
    Route::get('/stock-movements', [AdminTransactionController::class, 'stockMovements'])->name('stock-movements.index');

    // Returns (Admin)
    Route::get('/returns', [AdminReturnController::class, 'index'])->name('returns.index');
    Route::post('/returns/bulk-approve', [AdminReturnController::class, 'bulkApprove'])->name('returns.bulk-approve');
    Route::post('/returns/bulk-confirm-receipt', [AdminReturnController::class, 'bulkConfirmReceipt'])->name('returns.bulk-confirm-receipt');

    // Refunds (Admin)
    Route::get('/refunds', [AdminRefundController::class, 'index'])->name('refunds.index');
    Route::post('/refunds/bulk-approve', [AdminRefundController::class, 'bulkApprove'])->name('refunds.bulk-approve');
    Route::post('/refunds/bulk-complete', [AdminRefundController::class, 'bulkComplete'])->name('refunds.bulk-complete');
    Route::get('/refunds/{refund}', [AdminRefundController::class, 'show'])->name('refunds.show');
    Route::post('/refunds/{refund}/approve', [AdminRefundController::class, 'approve'])->name('refunds.approve');
    Route::post('/refunds/{refund}/reject', [AdminRefundController::class, 'reject'])->name('refunds.reject');
    Route::post('/refunds/{refund}/complete', [AdminRefundController::class, 'completeRefund'])->name('refunds.complete');
    Route::get('/returns/{return}', [AdminReturnController::class, 'show'])->name('returns.show');
    Route::post('/returns/{return}/approve', [AdminReturnController::class, 'approve'])->name('returns.approve');
    Route::post('/returns/{return}/reject', [AdminReturnController::class, 'reject'])->name('returns.reject');
    Route::post('/returns/{return}/customer-tracking', [AdminReturnController::class, 'updateCustomerTracking'])->name('returns.customer-tracking');
    Route::post('/returns/{return}/confirm-receipt', [AdminReturnController::class, 'confirmReceipt'])->name('returns.confirm-receipt');
    Route::post('/returns/{return}/process-refund', [AdminReturnController::class, 'processRefund'])->name('returns.process-refund');
    Route::post('/returns/{return}/process-replacement', [AdminReturnController::class, 'processReplacement'])->name('returns.process-replacement');
    Route::post('/returns/{return}/replacement-tracking', [AdminReturnController::class, 'updateReplacementTracking'])->name('returns.replacement-tracking');
    Route::post('/returns/{return}/complete-refund', [AdminReturnController::class, 'completeRefund'])->name('returns.complete-refund');

    // Reports
    Route::prefix('reports')->name('reports.')->group(function () {
        Route::get('/sales', [ReportController::class, 'sales'])->name('sales');
        Route::get('/products', [ReportController::class, 'products'])->name('products');
        Route::get('/profit-loss', [ReportController::class, 'profitLoss'])->name('profit-loss');
        Route::get('/customers', [ReportController::class, 'customers'])->name('customers');
        Route::get('/customers/{user}/transactions', [ReportController::class, 'customerTransactions'])->name('customers.transactions');
        Route::get('/stocks', [ReportController::class, 'stocks'])->name('stocks');
        Route::get('/pareto', [ReportController::class, 'pareto'])->name('pareto');
        Route::get('/couriers', [ReportController::class, 'couriers'])->name('couriers');
        Route::get('/reviews', [ReportController::class, 'reviews'])->name('reviews');
        Route::get('/store-ratings', [ReportController::class, 'storeRatings'])->name('store-ratings');
        Route::get('/abandoned-carts', [ReportController::class, 'abandonedCarts'])->name('abandoned-carts');
        Route::get('/vouchers', [ReportController::class, 'vouchers'])->name('vouchers');
    });
});

Route::redirect('/admin', '/admin/dashboard');
Route::get('/resto', function () {
    if (auth()->check()) {
        $user = auth()->user();
        if ($user->hasRole(['Super Admin', 'Admin', 'Seller'])) {
            return redirect()->route('admin.resto-profile.index');
        }
    }

    return redirect()->route('register.resto');
})->name('resto.index');
Route::get('/resto/kds', fn () => redirect()->route('admin.kitchen.index'))->middleware(['auth', 'not_customer'])->name('resto.kds');
Route::get('/resto/profile', fn () => redirect()->route('admin.resto-profile.index'))->middleware(['auth', 'not_customer'])->name('resto.profile');
Route::get('/resto/courier', fn () => redirect()->route('admin.courier-dispatch.index'))->middleware(['auth', 'not_customer'])->name('resto.courier');

// Kurir Toko Portal
Route::prefix('kurir')->name('kurir.')->group(function () {
    Route::middleware('guest')->group(function () {
        Route::get('/login', [KurirAuthController::class, 'showLogin'])->name('login');
        Route::post('/login', [KurirAuthController::class, 'authenticate']);
    });

    Route::middleware(['auth', 'is_kurir'])->group(function () {
        Route::post('/logout', [KurirAuthController::class, 'logout'])->name('logout');
        Route::get('/dashboard', [KurirDashboardController::class, 'index'])->name('dashboard');
        Route::get('/transactions/{transaction}', [KurirDashboardController::class, 'show'])->name('transactions.show');
        Route::get('/scan/{number}', [KurirDashboardController::class, 'scan'])->name('scan');
        Route::match(['get', 'post'], '/transactions/{transaction}/update-status', [KurirDeliveryController::class, 'updateStatus'])->name('transactions.update-status');
    });
});

Route::redirect('/kurir', '/kurir/dashboard');

// Seller store public page — must be last to avoid conflicting with other routes
Route::get('/{slug}', [StorefrontController::class, 'sellerStore'])
    ->where('slug', '[a-zA-Z0-9\-]+')
    ->name('seller.store');
