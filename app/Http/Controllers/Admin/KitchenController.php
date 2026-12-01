<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Setting;
use App\Models\Transaction;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class KitchenController extends Controller
{
    /**
     * Display Kitchen Display System (KDS) board.
     */
    public function index(Request $request): Response
    {
        $user = $request->user();
        $isSeller = $user && $user->is_seller && ! $user->hasAnyRole(['Super Admin', 'Admin']);

        // Base query - only show orders that have been PAID and are not cancelled/expired
        $query = Transaction::with([
            'items.product.images',
            'items.productVariant',
            'user:id,name,phone_number,email',
            'customerAddress',
            'paymentMethod:id,name,type',
            'restoProfile',
        ])
            ->whereNotIn('status', ['batal', 'kadaluarsa'])
            ->whereIn('payment_status', ['paid', 'lunas']);

        if ($isSeller) {
            $query->where(function ($q) use ($user) {
                $q->where('resto_id', $user->id)
                    ->orWhereHas('items.product', fn ($pq) => $pq->where('user_id', $user->id));
            });
        } elseif ($request->filled('resto_id')) {
            $query->where('resto_id', $request->input('resto_id'));
        }

        $todayStr = Carbon::today()->toDateString();
        $dateFilter = $request->input('date_filter', 'semua');
        $search = $request->input('search');

        // Apply date filter if specified
        if ($dateFilter === 'hari_ini' || $dateFilter === 'terdekat') {
            $query->where(function ($q) use ($todayStr) {
                $q->where('scheduled_date', $todayStr)
                    ->orWhere(function ($sq) use ($todayStr) {
                        $sq->whereNull('scheduled_date')->whereDate('created_at', $todayStr);
                    });
            });
        } elseif ($dateFilter === 'mendatang') {
            $query->where('scheduled_date', '>', $todayStr);
        } else {
            // Default "semua": include today and active uncompleted orders
            $query->where(function ($q) use ($todayStr) {
                $q->whereDate('created_at', '>=', $todayStr)
                    ->orWhere('scheduled_date', '>=', $todayStr)
                    ->orWhereNotIn('kitchen_status', ['selesai']);
            });
        }

        if ($search) {
            $query->where(function ($q) use ($search) {
                $q->where('transaction_number', 'ilike', "%{$search}%")
                    ->orWhereHas('user', function ($uq) use ($search) {
                        $uq->where('name', 'ilike', "%{$search}%")
                            ->orWhere('phone_number', 'ilike', "%{$search}%");
                    })
                    ->orWhereHas('items', function ($iq) use ($search) {
                        $iq->where('product_name', 'ilike', "%{$search}%");
                    });
            });
        }

        // Fetch transactions and sort with strict priority:
        // Priority 0: Orders scheduled for TODAY (sorted by earliest scheduled_time_slot ASC)
        // Priority 1: Orders scheduled for FUTURE (sorted by scheduled_date ASC, scheduled_time_slot ASC)
        // Priority 2: Past / overdue / legacy orders (sorted by created_at DESC)
        $transactions = $query->get()->sortBy(function ($t) use ($todayStr) {
            $date = $t->scheduled_date ?: $t->created_at->toDateString();
            $slot = $t->scheduled_time_slot ?: $t->created_at->format('H:i');

            if ($date === $todayStr) {
                $bucket = 0;
            } elseif ($date > $todayStr) {
                $bucket = 1;
            } else {
                $bucket = 2;
            }

            return sprintf('%d_%s_%s_%s', $bucket, $date, $slot, $t->created_at->toISOString());
        })->values();

        // Categorize into tickets
        $tickets = [
            'pesanan_masuk' => [],
            'dimasak' => [],
            'siap_diambil' => [],
            'selesai' => [],
        ];

        foreach ($transactions as $trx) {
            // Align status: if main transaction is already selesai, kitchen is selesai
            $status = $trx->kitchen_status ?: 'pesanan_masuk';
            if ($trx->status === 'selesai') {
                $status = 'selesai';
            }
            if (! isset($tickets[$status])) {
                $status = 'pesanan_masuk';
            }

            $pickupDate = $trx->scheduled_date ? Carbon::parse($trx->scheduled_date) : $trx->created_at;
            $isToday = $pickupDate->isToday();
            $isTomorrow = $pickupDate->isTomorrow();
            $dateLabel = $isToday ? 'Hari Ini' : ($isTomorrow ? 'Besok' : $pickupDate->isoFormat('D MMM Y'));
            $timeLabel = $trx->scheduled_time_slot ? $trx->scheduled_time_slot.' WIB' : 'Langsung Disiapkan';
            $pickupDisplay = "{$dateLabel}, {$timeLabel}";

            // Calculate urgency (if today and scheduled time is near or passed)
            $isUrgent = false;
            if ($isToday && $trx->scheduled_time_slot) {
                try {
                    $targetDateTime = Carbon::parse($todayStr.' '.$trx->scheduled_time_slot);
                    $diffMinutes = now()->diffInMinutes($targetDateTime, false);
                    $isUrgent = ($diffMinutes <= 30); // within 30 mins or past due
                } catch (\Exception $e) {
                    $isUrgent = false;
                }
            }

            // Clean short code: #30-00001
            $parts = explode('-', $trx->transaction_number);
            $shortCode = count($parts) >= 3 ? end($parts) : substr($trx->transaction_number, -5);

            $customerName = $trx->user?->name ?? ($trx->customerAddress?->recipient_name ?? 'Pelanggan');
            $customerPhone = $trx->user?->phone_number ?? ($trx->customerAddress?->phone_number ?? null);

            $tickets[$status][] = [
                'id' => $trx->id,
                'transaction_number' => $trx->transaction_number,
                'short_code' => $shortCode,
                'customer_name' => $customerName,
                'customer_phone' => $customerPhone,
                'fulfillment_type' => 'self_pickup',
                'pickup_type' => 'takeaway',
                'scheduled_date' => $trx->scheduled_date,
                'scheduled_time_slot' => $trx->scheduled_time_slot,
                'pickup_display' => $pickupDisplay,
                'date_label' => $dateLabel,
                'time_label' => $timeLabel,
                'is_today' => $isToday,
                'is_urgent' => $isUrgent,
                'status' => $trx->status,
                'kitchen_status' => $status,
                'grand_total' => (float) $trx->grand_total,
                'created_at' => $trx->created_at->toISOString(),
                'items' => $trx->items->map(fn ($item) => [
                    'id' => $item->id,
                    'name' => $item->product_name ?? $item->product?->name,
                    'quantity' => $item->quantity,
                    'variant_name' => $item->variant_name,
                    'note' => $item->note,
                    'selected_modifiers' => $item->selected_modifiers,
                ]),
                'notes' => $trx->notes,
                'resto_name' => $trx->restoProfile?->resto_name ?? $trx->resto?->store_name,
            ];
        }

        // Resto filter options for Super Admin
        $restos = [];
        if (! $isSeller) {
            $restos = User::where('is_seller', true)
                ->select('id', 'name', 'store_name')
                ->orderBy('store_name')
                ->get()
                ->map(fn ($u) => [
                    'id' => $u->id,
                    'name' => $u->store_name ?: $u->name,
                ]);
        }

        $storeName = Setting::where('key', 'store_name')->value('value') ?? config('app.name');

        return Inertia::render('Admin/Kitchen/Index', [
            'tickets' => $tickets,
            'counts' => [
                'incoming' => count($tickets['pesanan_masuk']),
                'cooking' => count($tickets['dimasak']),
                'ready' => count($tickets['siap_diambil']),
                'completed' => count($tickets['selesai']),
                'total_active' => count($tickets['pesanan_masuk']) + count($tickets['dimasak']) + count($tickets['siap_diambil']),
            ],
            'isSeller' => $isSeller,
            'selectedRestoId' => $request->input('resto_id'),
            'restos' => $restos,
            'storeName' => $storeName,
            'filters' => [
                'date_filter' => $dateFilter,
                'search' => $search,
            ],
        ]);
    }

    /**
     * Update kitchen status for a transaction ticket.
     */
    public function updateStatus(Request $request, Transaction $transaction): RedirectResponse
    {
        if ($request->isMethod('get') || $request->isMethod('head')) {
            return redirect()->route('admin.kitchen.index');
        }

        $validated = $request->validate([
            'kitchen_status' => 'required|string|in:pesanan_masuk,dimasak,siap_diambil,selesai',
        ]);

        $user = $request->user();
        $isSeller = $user && $user->is_seller && ! $user->hasAnyRole(['Super Admin', 'Admin']);

        if ($isSeller && $transaction->resto_id !== $user->id) {
            $hasItem = $transaction->items()->whereHas('product', fn ($q) => $q->where('user_id', $user->id))->exists();
            if (! $hasItem) {
                return redirect()->route('admin.kitchen.index')->with('error', 'Anda tidak memiliki hak akses untuk pesanan ini.');
            }
        }

        $newStatus = $validated['kitchen_status'];
        $transaction->update(['kitchen_status' => $newStatus]);

        $statusLabels = [
            'pesanan_masuk' => 'Pesanan Masuk',
            'dimasak' => 'Sedang Dimasak',
            'siap_diambil' => 'Siap Diambil / Diantar',
            'selesai' => 'Selesai',
        ];

        // Synchronize with transaction status
        if ($newStatus === 'dimasak' && in_array($transaction->status, ['belum_bayar', 'sudah_bayar', 'menunggu_konfirmasi'])) {
            $transaction->update(['status' => 'diproses']);
            $transaction->statusHistories()->create([
                'status' => 'diproses',
                'description' => 'Dapur resto mulai memasak pesanan makanan.',
                'created_by' => $user->id,
            ]);
        } elseif ($newStatus === 'siap_diambil') {
            $courier = $transaction->shipping_courier;
            $newTrxStatus = ($courier === 'self_pickup') ? 'ready_for_pickup' : 'dikemas';

            $transaction->update(['status' => $newTrxStatus]);
            $transaction->statusHistories()->create([
                'status' => $newTrxStatus,
                'description' => ($courier === 'self_pickup')
                    ? 'Makanan selesai dimasak dan siap diambil di outlet resto.'
                    : 'Makanan selesai dimasak & dikemas, menunggu penjemputan kurir.',
                'created_by' => $user->id,
            ]);
        } elseif ($newStatus === 'selesai' && $transaction->status !== 'selesai') {
            $isCod = str_contains(strtolower($transaction->paymentMethod?->name ?? ''), 'cod')
                || str_contains(strtolower($transaction->paymentMethod?->name ?? ''), 'bayar di tempat');

            $updateData = ['status' => 'selesai'];
            if ($isCod) {
                $updateData['payment_status'] = 'paid';
                if ($transaction->payment) {
                    $transaction->payment->update([
                        'status' => 'confirmed',
                        'confirmed_at' => now(),
                    ]);
                }
            }

            $transaction->update($updateData);
            $transaction->statusHistories()->create([
                'status' => 'selesai',
                'description' => $isCod
                    ? 'Pesanan makanan telah diserahkan di kasir resto & pembayaran tunai (COD) sebesar Rp '.number_format((float) $transaction->grand_total, 0, ',', '.').' telah lunas diterima.'
                    : 'Pesanan makanan telah diserahkan dan selesai.',
                'created_by' => $user->id,
            ]);
        }

        $previousUrl = url()->previous();
        $previousPath = $previousUrl ? (string) parse_url($previousUrl, PHP_URL_PATH) : '';
        if (
            $previousUrl
            && str_starts_with($previousPath, '/admin/kitchen')
            && ! str_contains($previousPath, 'update-status')
            && ! str_contains($previousPath, '/status')
        ) {
            return redirect()->to($previousUrl)->with('success', "Status tiket #{$transaction->transaction_number} berhasil diperbarui: {$statusLabels[$newStatus]}");
        }

        return redirect()->route('admin.kitchen.index')->with('success', "Status tiket #{$transaction->transaction_number} berhasil diperbarui: {$statusLabels[$newStatus]}");
    }

    /**
     * Print thermal kitchen slip or cashier receipt.
     */
    public function printReceipt(Request $request, Transaction $transaction)
    {
        $user = $request->user();
        $isSeller = $user && $user->is_seller && ! $user->hasAnyRole(['Super Admin', 'Admin']);

        if ($isSeller) {
            $isOwner = $transaction->resto_id === $user->id ||
                $transaction->items()->whereHas('product', fn ($q) => $q->where('user_id', $user->id))->exists();
            if (! $isOwner) {
                abort(403, 'Anda tidak memiliki hak akses untuk mencetak struk transaksi ini.');
            }
        }

        $transaction->load([
            'items.product',
            'items.productVariant',
            'user:id,name,phone_number,email',
            'customerAddress',
            'paymentMethod',
            'restoProfile',
            'resto',
        ]);

        $format = $request->query('format', '58mm');
        if (! in_array($format, ['58mm', '80mm'])) {
            $format = '58mm';
        }

        $type = $request->query('type', 'kitchen');
        if (! in_array($type, ['kitchen', 'cashier'])) {
            $type = 'kitchen';
        }

        $autoPrint = $request->boolean('autoprint', true);
        $storeName = Setting::where('key', 'store_name')->value('value') ?? config('app.name');

        return view('print.thermal-receipt', compact('transaction', 'format', 'type', 'autoPrint', 'storeName'));
    }
}
