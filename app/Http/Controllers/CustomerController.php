<?php

namespace App\Http\Controllers;

use App\Models\AppNotification;
use App\Models\Category;
use App\Models\DailyMenu;
use App\Models\FoodItem;
use App\Models\Order;
use App\Models\SpecialOrder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class CustomerController extends Controller
{
    /**
     * Halaman Utama Menu Harian Pemesanan Makanan
     */
    public function index(Request $request): View
    {
        $todayEnglish = strtolower(now()->format('l'));
        $allowedDays = ['monday', 'tuesday', 'wednesday', 'thursday', 'friday'];
        $defaultDay = in_array($todayEnglish, $allowedDays) ? $todayEnglish : 'monday';
        $selectedDay = $request->query('day', $defaultDay);

        if (! in_array($selectedDay, $allowedDays)) {
            $selectedDay = $defaultDay;
        }

        // Public catalog data only: short TTL keeps the homepage responsive
        // without caching customer accounts, carts, orders, or live checkout quotas.
        $dailyMenus = Cache::remember(
            "home.daily-menus.{$selectedDay}",
            now()->addSeconds(config('menu-cache.daily_menu_ttl_seconds', 180)),
            fn () => DailyMenu::with('foodItem.category')
                ->where('day_of_week', $selectedDay)
                ->where('is_available', true)
                ->get(),
        );

        $categories = Cache::remember(
            'home.categories',
            now()->addSeconds(config('menu-cache.categories_ttl_seconds', 600)),
            fn () => Category::withCount(['foodItems'])->get(),
        );

        return view('customer.home', compact(
            'dailyMenus',
            'categories',
            'selectedDay',
            'todayEnglish'
        ));
    }

    /**
     * Halaman Tersendiri untuk Pesanan Khusus (Custom Catering / Acara)
     */
    public function specialOrderForm(): View
    {
        return view('customer.special-order');
    }

    /**
     * Simpan Permintaan Pesanan Khusus
     */
    public function storeSpecialOrder(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'customer_name' => 'required|string|max:150',
            'customer_phone' => 'required|string|max:25',
            'customer_email' => 'nullable|email|max:150',
            'delivery_address' => 'required|string',
            'event_type' => 'required|string',
            'event_date' => 'required|date|after_or_equal:today',
            'event_time' => 'required|string',
            'portion_count' => 'required|integer|min:5',
            'budget_estimate' => 'nullable|numeric|min:0',
            'menu_request' => 'required|string',
            'dietary_notes' => 'nullable|string',
            'additional_notes' => 'nullable|string',
        ]);

        $specialOrder = DB::transaction(function () use ($validated): SpecialOrder {
            $specialOrder = SpecialOrder::create([
                'special_order_number' => $this->generateUniqueSpecialOrderNumber(),
                'user_id' => auth()->id(),
                'customer_name' => $validated['customer_name'],
                'customer_phone' => $validated['customer_phone'],
                'customer_email' => $validated['customer_email'] ?? null,
                'delivery_address' => $validated['delivery_address'],
                'event_type' => $validated['event_type'],
                'event_date' => $validated['event_date'],
                'event_time' => $validated['event_time'],
                'portion_count' => $validated['portion_count'],
                'budget_estimate' => $validated['budget_estimate'] ?? null,
                'menu_request' => $validated['menu_request'],
                'dietary_notes' => $validated['dietary_notes'] ?? null,
                'additional_notes' => $validated['additional_notes'] ?? null,
                'status' => 'pending',
            ]);

            // Kirim Notifikasi ke Admin
            AppNotification::create([
                'user_id' => null, // null = target Admin
                'type' => 'special_order_new',
                'title' => 'Permintaan Pesanan Khusus Baru Masuk!',
                'message' => 'Pesanan Khusus #'.$specialOrder->special_order_number.' ('.$specialOrder->event_type.', '.$specialOrder->portion_count.' Porsi) dari '.$specialOrder->customer_name.'.',
                'action_url' => "/admin/special-orders/{$specialOrder->id}/edit",
                'special_order_id' => $specialOrder->id,
                'is_read' => false,
            ]);

            return $specialOrder;
        });

        return redirect()->route('tracking', ['number' => $specialOrder->special_order_number])
            ->with('success', 'Permintaan pesanan khusus Anda berhasil dikirim! Tim kami akan segera meninjau dan menghubungi Anda.');
    }

    /**
     * Simpan Pemesanan Reguler / Harian
     */
    public function storeOrder(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'customer_name' => ['required', 'string', 'max:150'],
            'customer_phone' => ['required', 'string', 'max:25'],
            'customer_email' => ['nullable', 'email', 'max:150'],
            'delivery_address' => ['required', 'string'],
            'delivery_date' => ['required', 'date', 'after_or_equal:today'],
            'delivery_time_slot' => ['required', Rule::in(Order::DELIVERY_TIME_SLOTS)],
            'payment_method' => ['required', 'in:cod,transfer_bank,qris'],
            'customer_notes' => ['nullable', 'string'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.food_item_id' => ['required', 'integer', 'exists:food_items,id'],
            'items.*.quantity' => ['required', 'integer', 'min:1', 'max:50'],
        ]);

        $deliveryDay = strtolower(date('l', strtotime($validated['delivery_date'])));

        $order = DB::transaction(function () use ($validated, $deliveryDay): Order {

            /** @var array<int, array{food: FoodItem, quantity: int}> $lines */
            $lines = [];

            foreach ($validated['items'] as $index => $item) {
                $food = FoodItem::where('is_active', true)->find($item['food_item_id']);

                if (! $food) {
                    throw ValidationException::withMessages([
                        "items.$index.food_item_id" => 'Menu yang dipilih sudah tidak tersedia.',
                    ]);
                }

                $lines[$food->id] ??= ['food' => $food, 'quantity' => 0];
                $lines[$food->id]['quantity'] += (int) $item['quantity'];
            }

            $subtotal = 0;
            $orderItemsData = [];

            foreach ($lines as $line) {
                $food = $line['food'];
                $quantity = $line['quantity'];

                // Kunci baris kuota agar dua pesanan bersamaan tidak melebihi kuota hari itu.
                $dailyMenu = DailyMenu::where('food_item_id', $food->id)
                    ->where('day_of_week', $deliveryDay)
                    ->lockForUpdate()
                    ->first();

                // Menu tanpa jadwal pada hari pengantaran tetap dilayani seperti sebelumnya;
                // menu yang terjadwal wajib tersedia dan kuotanya mencukupi.
                if ($dailyMenu) {
                    if (! $dailyMenu->is_available) {
                        throw ValidationException::withMessages([
                            'items' => "Menu {$food->name} sedang tidak tersedia untuk tanggal pengantaran yang dipilih.",
                        ]);
                    }

                    if ($dailyMenu->remaining_quota < $quantity) {
                        throw ValidationException::withMessages([
                            'items' => "Sisa kuota {$food->name} tinggal {$dailyMenu->remaining_quota} porsi.",
                        ]);
                    }
                }

                $itemSubtotal = (float) $food->price * $quantity;
                $subtotal += $itemSubtotal;

                $orderItemsData[] = [
                    'food_item_id' => $food->id,
                    'food_name' => $food->name,
                    'unit_price' => $food->price,
                    'quantity' => $quantity,
                    'subtotal' => $itemSubtotal,
                ];
            }

            $deliveryFee = 10000; // Flat delivery fee
            $totalAmount = $subtotal + $deliveryFee;

            $order = Order::create([
                'order_number' => $this->generateUniqueOrderNumber(),
                'user_id' => auth()->id(),
                'customer_name' => $validated['customer_name'],
                'customer_phone' => $validated['customer_phone'],
                'customer_email' => $validated['customer_email'] ?? null,
                'delivery_address' => $validated['delivery_address'],
                'delivery_date' => $validated['delivery_date'],
                'delivery_time_slot' => $validated['delivery_time_slot'],
                'payment_method' => $validated['payment_method'],
                'subtotal' => $subtotal,
                'delivery_fee' => $deliveryFee,
                'total_amount' => $totalAmount,
                'customer_notes' => $validated['customer_notes'] ?? null,
                'status' => 'pending',
            ]);

            foreach ($orderItemsData as $itemData) {
                $order->items()->create($itemData);

                // Tambahkan ordered_count pada daily_menu hari terkait
                DailyMenu::where('food_item_id', $itemData['food_item_id'])
                    ->where('day_of_week', $deliveryDay)
                    ->increment('ordered_count', $itemData['quantity']);
            }

            // Kirim Notifikasi ke Admin
            AppNotification::create([
                'user_id' => null, // null = target Admin
                'type' => 'order_new',
                'title' => 'Pesanan Baru Masuk!',
                'message' => 'Pesanan #'.$order->order_number.' senilai Rp '.number_format($totalAmount, 0, ',', '.').' dari '.$order->customer_name.'.',
                'action_url' => "/admin/orders/{$order->id}/edit",
                'order_id' => $order->id,
                'is_read' => false,
            ]);

            return $order;
        });

        // ordered_count is updated with a query-builder increment, so explicitly
        // evict this day's catalog cache after the transaction commits.
        Cache::forget("home.daily-menus.{$deliveryDay}");

        return redirect()->route('tracking', ['number' => $order->order_number])
            ->with('success', 'Pesanan Anda berhasil dibuat! Nomor pesanan Anda adalah '.$order->order_number);
    }

    /**
     * Nomor pesanan unik dengan retry jika terjadi tabrakan acak.
     */
    private function generateUniqueOrderNumber(): string
    {
        do {
            $number = 'ORD-'.strtoupper(Str::random(6));
        } while (Order::where('order_number', $number)->exists());

        return $number;
    }

    /**
     * Nomor pesanan khusus unik dengan retry jika terjadi tabrakan acak.
     */
    private function generateUniqueSpecialOrderNumber(): string
    {
        do {
            $number = 'SPO-'.strtoupper(Str::random(6));
        } while (SpecialOrder::where('special_order_number', $number)->exists());

        return $number;
    }

    /**
     * Halaman Cek Status / Tracking Pesanan
     */
    public function tracking(Request $request): View
    {
        $number = trim($request->query('number', ''));
        $order = null;
        $specialOrder = null;

        if ($number) {
            if (str_starts_with($number, 'SPO-')) {
                $specialOrder = SpecialOrder::where('special_order_number', $number)->first();
            } else {
                $order = Order::with('items')->where('order_number', $number)->first();
                if (! $order) {
                    $specialOrder = SpecialOrder::where('special_order_number', $number)->first();
                }
            }
        }

        return view('customer.tracking', compact('number', 'order', 'specialOrder'));
    }
}
