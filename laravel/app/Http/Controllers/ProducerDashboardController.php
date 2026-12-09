<?php

namespace App\Http\Controllers;

use App\Actions\ChangeOrderStatus;
use App\Actions\ConversationInbox;
use App\Actions\CreateProductsFromBulk;
use App\Models\Farm;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\ServiceReview;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

class ProducerDashboardController extends Controller
{
    public function show(Request $request, ConversationInbox $conversationInbox): Response
    {
        $producer = $request->user();
        abort_unless($producer->role === 'producer', 403);

        $farms = $producer->farms()->withCount('products')->latest()->get()->map(fn (Farm $farm): array => [
            'id' => $farm->id,
            'farm_name' => $farm->farm_name,
            'description' => $farm->description,
            'location' => $farm->location,
            'county' => $farm->county,
            'farm_size' => $farm->farm_size,
            'farm_size_unit' => $farm->farm_size_unit,
            'phone' => $farm->phone,
            'email' => $farm->email,
            'status' => $farm->status,
            'products_count' => $farm->products_count,
        ])->values();

        if ($producer->status !== 'active') {
            return Inertia::render('Dashboards/Producer', [
                'farms' => [],
                'products' => [],
                'orders' => [],
                'conversations' => [],
                'reviews' => [],
                'stats' => ['products' => 0, 'inventory' => 0, 'orders' => 0, 'pending_orders' => 0],
            ]);
        }

        $reviewsQuery = ServiceReview::query()->where('producer_id', $producer->id);
        $reviewCount = (clone $reviewsQuery)->count();
        $averageRating = (float) ((clone $reviewsQuery)->avg('rating') ?? 0);
        $reviews = $reviewsQuery
            ->with('customer:id,full_name')
            ->latest()
            ->limit(100)
            ->get()
            ->map(fn (ServiceReview $review): array => [
                'id' => $review->id,
                'order_id' => $review->order_id,
                'customer_name' => $review->customer?->full_name ?? 'Customer',
                'rating' => $review->rating,
                'comment' => $review->comment,
                'created_at' => $review->created_at?->toIso8601String(),
            ])
            ->values();

        $products = Product::query()
            ->with('farm')
            ->whereHas('farm', fn ($farmsQuery) => $farmsQuery->where('producer_id', $producer->id))
            ->latest()
            ->get()
            ->map(fn (Product $product): array => [
                'id' => $product->id,
                'farm_id' => $product->farm_id,
                'farm_name' => $product->farm?->farm_name,
                'name' => $product->name,
                'category' => $product->category,
                'description' => $product->description,
                'price' => (float) $product->price,
                'unit' => $product->unit,
                'quantity_posted' => (float) $product->quantity_posted,
                'quantity_sold' => (float) $product->quantity_sold,
                'quantity_remaining' => (float) $product->quantity_remaining,
                'status' => $product->status,
                'created_at' => $product->created_at?->toIso8601String(),
            ])
            ->values();

        $ordersQuery = fn () => Order::query()
            ->whereHas('items.product.farm', fn ($farmsQuery) => $farmsQuery->where('producer_id', $producer->id));

        $totalOrders = $ordersQuery()->count();
        $pendingOrders = $ordersQuery()->where('status', 'pending')->count();
        $orders = $ordersQuery()
            ->with(['customer:id,full_name,email', 'items.product.farm'])
            ->latest()
            ->get();

        $visibleOrders = $orders->take(100)->values();

        $customerOrders = $orders->reject(fn (Order $order): bool => in_array($order->status, ['cancelled', 'canceled', 'rejected'], true));
        $customers = $customerOrders
            ->groupBy('customer_id')
            ->map(function ($ordersForCustomer) use ($producer): array {
                $customer = $ordersForCustomer->first()->customer;
                $producerItemsTotal = fn (Order $order): float => (float) $order->items
                    ->filter(fn ($item): bool => $item->product?->farm?->producer_id === $producer->id)
                    ->sum(fn ($item): float => (float) $item->subtotal);

                return [
                    'id' => $customer?->id,
                    'name' => $customer?->full_name ?? 'Customer',
                    'email' => $customer?->email,
                    'orders' => $ordersForCustomer->count(),
                    'total_value' => $ordersForCustomer->sum($producerItemsTotal),
                ];
            })
            ->sortByDesc('total_value')
            ->values();

        $monthlyOrders = $customerOrders->filter(fn (Order $order): bool => $order->created_at?->isSameMonth(now()) ?? false);
        $activeProducts = $products->filter(fn (array $product): bool => ! in_array($product['status'], ['inactive', 'disabled', 'deleted'], true));
        $inventoryValue = $activeProducts->sum(fn (array $product): float => $product['price'] * $product['quantity_remaining']);
        $revenueFromItems = fn (Order $order): float => (float) $order->items
            ->filter(fn ($item): bool => $item->product?->farm?->producer_id === $producer->id)
            ->sum(fn ($item): float => (float) $item->subtotal);
        $ordersByDate = $customerOrders->groupBy(fn (Order $order): string => $order->created_at?->toDateString() ?? '');
        $analyticsByDay = collect(range(89, 0))
            ->map(function (int $daysAgo) use ($ordersByDate, $revenueFromItems): array {
                $date = now()->subDays($daysAgo)->toDateString();
                $dailyOrders = $ordersByDate->get($date, collect());

                return [
                    'date' => $date,
                    'orders' => $dailyOrders->count(),
                    'revenue' => $dailyOrders->sum($revenueFromItems),
                ];
            })
            ->values();

        $producerOrders = $visibleOrders->map(function (Order $order) use ($producer): array {
            $items = $order->items->filter(fn ($item): bool => $item->product?->farm?->producer_id === $producer->id);

            return [
                'id' => $order->id,
                'status' => $order->status,
                'payment_status' => $order->payment_status,
                'payment_method' => $order->payment_method,
                'manual_payment_reference' => $order->manual_payment_reference,
                'manual_payment_submitted_at' => $order->manual_payment_submitted_at?->toIso8601String(),
                'manual_payment_confirmed_at' => $order->manual_payment_confirmed_at?->toIso8601String(),
                'delivery_mode' => $order->delivery_mode,
                'total_amount' => (float) $items->sum(fn ($item): float => (float) $item->subtotal),
                'delivery_address' => $order->delivery_address,
                'delivery_fee' => (float) $order->delivery_fee,
                'delivery_fee_quoted_at' => $order->delivery_fee_quoted_at?->toIso8601String(),
                'delivery_fee_accepted_at' => $order->delivery_fee_accepted_at?->toIso8601String(),
                'courier_name' => $order->courier_name,
                'tracking_number' => $order->tracking_number,
                'estimated_delivery_at' => $order->estimated_delivery_at?->format('Y-m-d\TH:i'),
                'customer_name' => $order->customer?->full_name,
                'created_at' => $order->created_at?->toIso8601String(),
                'items' => $items->map(fn ($item): array => [
                    'name' => $item->product?->name ?? 'Product unavailable',
                    'quantity' => (float) $item->quantity,
                    'unit' => $item->product?->unit,
                    'subtotal' => (float) $item->subtotal,
                ])->values(),
            ];
        })->values();

        return Inertia::render('Dashboards/Producer', [
            'farms' => $farms,
            'products' => $products,
            'orders' => $producerOrders,
            'customers' => $customers,
            'conversations' => $conversationInbox->handle($producer),
            'reviews' => $reviews,
            'analyticsByDay' => $analyticsByDay,
            'stats' => [
                'products' => $products->count(),
                'inventory' => $products->sum('quantity_remaining'),
                'orders' => $totalOrders,
                'pending_orders' => $pendingOrders,
                'inventory_value' => $inventoryValue,
                'units_sold' => $activeProducts->sum('quantity_sold'),
                'active_products' => $activeProducts->count(),
                'revenue' => $customerOrders->sum($revenueFromItems),
                'unique_customers' => $customers->count(),
                'average_rating' => round($averageRating, 1),
                'review_count' => $reviewCount,
                'sold_value' => $activeProducts->sum(fn (array $product): float => $product['price'] * $product['quantity_sold']),
                'month_products' => $products->filter(fn (array $product): bool => isset($product['created_at']) && Carbon::parse($product['created_at'])->isSameMonth(now()))->count(),
                'month_orders' => $monthlyOrders->count(),
                'month_revenue' => $monthlyOrders->sum($revenueFromItems),
            ],
        ]);
    }

    public function storeFarm(Request $request): RedirectResponse
    {
        $producer = $this->activeProducer($request->user());
        $data = $request->validate([
            'farm_name' => ['required', 'string', 'max:150'],
            'description' => ['nullable', 'string'],
            'location' => ['nullable', 'string', 'max:200'],
            'county' => ['nullable', 'string', 'max:100'],
            'farm_size' => ['nullable', 'numeric', 'min:0'],
            'farm_size_unit' => ['nullable', 'string', 'max:30'],
            'phone' => ['nullable', 'string', 'max:30'],
            'email' => ['nullable', 'email', 'max:150'],
        ]);

        $producer->farms()->create([
            ...$data,
            'farm_name' => trim($data['farm_name']),
            'status' => 'active',
        ]);

        return to_route('dashboard')->with('status', 'Farm added successfully.');
    }

    public function updateFarm(Request $request, Farm $farm): RedirectResponse
    {
        $producer = $this->activeProducer($request->user());
        abort_unless($farm->producer_id === $producer->id, 404);

        $data = $request->validate([
            'farm_name' => ['required', 'string', 'max:150'],
            'description' => ['nullable', 'string'],
            'location' => ['nullable', 'string', 'max:200'],
            'county' => ['nullable', 'string', 'max:100'],
            'farm_size' => ['nullable', 'numeric', 'min:0'],
            'farm_size_unit' => ['nullable', 'string', 'max:30'],
            'phone' => ['nullable', 'string', 'max:30'],
            'email' => ['nullable', 'email', 'max:150'],
            'status' => ['required', Rule::in(['active', 'inactive'])],
        ]);

        $farm->update([
            ...$data,
            'farm_name' => trim($data['farm_name']),
        ]);

        return to_route('dashboard')->with('status', 'Farm profile updated.');
    }

    public function destroyFarm(Request $request, Farm $farm): RedirectResponse
    {
        $producer = $this->activeProducer($request->user());
        $images = DB::transaction(function () use ($producer, $farm): array {
            $lockedFarm = Farm::query()->lockForUpdate()->findOrFail($farm->getKey());
            abort_unless($lockedFarm->producer_id === $producer->id, 404);

            $products = $lockedFarm->products()->lockForUpdate()->get(['id', 'image']);
            $hasProductOrders = OrderItem::query()->whereIn('product_id', $products->modelKeys())->exists();

            if ($lockedFarm->orders()->exists() || $hasProductOrders) {
                throw ValidationException::withMessages([
                    'farm' => 'This farm has order history and cannot be deleted. Mark it inactive instead to preserve past orders.',
                ]);
            }

            $images = $products->pluck('image')->filter()->all();
            $lockedFarm->delete();

            return $images;
        });

        if ($images !== []) {
            Storage::disk('public')->delete($images);
        }

        return to_route('dashboard')->with('status', 'Farm and its products deleted.');
    }

    public function storeProduct(Request $request): RedirectResponse
    {
        $producer = $this->activeProducer($request->user());
        $data = $request->validate([
            'farm_id' => ['required', 'integer', Rule::exists('farms', 'id')],
            'name' => ['required', 'string', 'max:150'],
            'category' => ['required', 'string', 'max:100'],
            'description' => ['nullable', 'string'],
            'price' => ['required', 'numeric', 'decimal:0,2', 'min:0'],
            'unit' => ['nullable', 'string', 'max:50'],
            'quantity_posted' => ['required', 'numeric', 'decimal:0,2', 'gt:0'],
            'image' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
        ]);
        $farm = $producer->farms()->whereKey($data['farm_id'])->firstOrFail();

        $imagePath = null;
        if ($request->hasFile('image')) {
            $imagePath = $request->file('image')->store('products', 'public');
        }

        $farm->products()->create([
            ...$data,
            'name' => trim($data['name']),
            'category' => trim($data['category']),
            'unit' => $data['unit'] ?: 'kg',
            'image' => $imagePath,
            'quantity_sold' => 0,
            'quantity_remaining' => $data['quantity_posted'],
            'status' => 'available',
        ]);

        return to_route('dashboard')->with('status', 'Product added to your inventory.');
    }

    public function storeProductsInBulk(Request $request, CreateProductsFromBulk $createProductsFromBulk): RedirectResponse
    {
        $producer = $this->activeProducer($request->user());
        $data = $request->validate([
            'products' => ['required', 'array', 'min:1', 'max:1500'],
            'products.*' => ['required', 'array:farm_id,name,category,description,price,unit,quantity_posted,image'],
            'products.*.farm_id' => ['required', 'integer', Rule::exists('farms', 'id')],
            'products.*.name' => ['required', 'string', 'max:150'],
            'products.*.category' => ['required', 'string', 'max:100'],
            'products.*.description' => ['nullable', 'string'],
            'products.*.price' => ['required', 'numeric', 'decimal:0,2', 'min:0'],
            'products.*.unit' => ['nullable', 'string', 'max:50'],
            'products.*.quantity_posted' => ['required', 'numeric', 'decimal:0,2', 'gt:0'],
            'products.*.image' => ['nullable', 'string', 'max:255'],
        ]);

        $created = $createProductsFromBulk->handle($producer, $data['products']);

        return to_route('dashboard')->with('status', $created->count().' products added to your inventory.');
    }

    public function updateProduct(Request $request, Product $product): RedirectResponse
    {
        $producer = $this->activeProducer($request->user());
        $data = $request->validate([
            'price' => ['required', 'numeric', 'decimal:0,2', 'min:0'],
            'quantity_posted' => ['required', 'numeric', 'decimal:0,2', 'min:0'],
            'status' => ['required', Rule::in(['available', 'inactive'])],
        ]);

        DB::transaction(function () use ($producer, $product, $data): void {
            $lockedProduct = Product::query()
                ->whereKey($product->getKey())
                ->lockForUpdate()
                ->firstOrFail();

            abort_unless($lockedProduct->farm()->where('producer_id', $producer->id)->exists(), 404);

            if ((float) $data['quantity_posted'] < (float) $lockedProduct->quantity_sold) {
                throw ValidationException::withMessages([
                    'quantity_posted' => 'Total stock cannot be lower than the quantity already sold.',
                ]);
            }

            $lockedProduct->price = $data['price'];
            $lockedProduct->quantity_posted = $data['quantity_posted'];
            $lockedProduct->updateInventory();

            if ($data['status'] === 'available' && $lockedProduct->quantity_remaining <= 0) {
                throw ValidationException::withMessages([
                    'status' => 'A product needs remaining stock before it can be made available.',
                ]);
            }

            if ($data['status'] === 'inactive' && $lockedProduct->quantity_remaining > 0) {
                $lockedProduct->status = 'inactive';
            }

            $lockedProduct->save();
        });

        return to_route('dashboard')->with('status', 'Product updated.');
    }

    public function destroyProduct(Request $request, Product $product): RedirectResponse
    {
        $producer = $this->activeProducer($request->user());
        $image = DB::transaction(function () use ($producer, $product): ?string {
            $lockedProduct = Product::query()->lockForUpdate()->findOrFail($product->getKey());
            abort_unless($lockedProduct->farm()->where('producer_id', $producer->id)->exists(), 404);

            if ($lockedProduct->orderItems()->exists()) {
                throw ValidationException::withMessages([
                    'product' => 'This product has order history and cannot be deleted. Mark the listing inactive instead to preserve past orders.',
                ]);
            }

            $image = $lockedProduct->image;
            $lockedProduct->delete();

            return $image;
        });

        if ($image !== null) {
            Storage::disk('public')->delete($image);
        }

        return to_route('dashboard')->with('status', 'Product deleted from your inventory.');
    }

    public function updateOrderStatus(Request $request, Order $order, ChangeOrderStatus $changeOrderStatus): RedirectResponse
    {
        $producer = $this->activeProducer($request->user());
        $data = $request->validate([
            'status' => ['sometimes', Rule::in(['confirmed', 'processing', 'ready', 'shipped', 'delivered', 'cancelled'])],
            'delivery_fee' => ['nullable', 'numeric', 'decimal:0,2', 'min:0'],
            'courier_name' => ['nullable', 'string', 'max:150'],
            'tracking_number' => ['nullable', 'string', 'max:150'],
            'estimated_delivery_at' => ['nullable', 'date'],
        ]);

        if (! isset($data['status']) && count(array_intersect(
            array_keys($data),
            ['delivery_fee', 'courier_name', 'tracking_number', 'estimated_delivery_at'],
        )) === 0) {
            throw ValidationException::withMessages([
                'status' => 'Choose an order status or provide delivery information.',
            ]);
        }

        abort_unless(
            $order->items()
                ->whereHas('product.farm', fn ($farmsQuery) => $farmsQuery->where('producer_id', $producer->id))
                ->exists(),
            403,
        );

        $deliveryFields = array_intersect_key($data, array_flip([
            'delivery_fee',
            'courier_name',
            'tracking_number',
            'estimated_delivery_at',
        ]));
        DB::transaction(function () use ($producer, $order, $data, $deliveryFields, $changeOrderStatus): void {
            $lockedOrder = Order::query()->lockForUpdate()->findOrFail($order->id);
            abort_unless(
                $lockedOrder->items()
                    ->whereHas('product.farm', fn ($farmsQuery) => $farmsQuery->where('producer_id', $producer->id))
                    ->exists(),
                403,
            );

            if (($data['status'] ?? null) === 'confirmed'
                && $lockedOrder->delivery_mode !== 'pickup'
                && (! $lockedOrder->delivery_fee_quoted_at || ! $lockedOrder->delivery_fee_accepted_at)) {
                throw ValidationException::withMessages([
                    'status' => 'Quote the delivery fee and wait for the customer to accept it before confirming this order.',
                ]);
            }

            if (array_key_exists('delivery_fee', $deliveryFields)) {
                $newFee = $deliveryFields['delivery_fee'];
                if ($lockedOrder->delivery_mode === 'pickup' && ($newFee === null || (float) $newFee !== 0.0)) {
                    throw ValidationException::withMessages([
                        'delivery_fee' => 'Pickup orders cannot have a delivery fee.',
                    ]);
                }

                $feeChanged = ($lockedOrder->delivery_fee_quoted_at === null) !== ($newFee === null)
                    || ($newFee !== null && (float) $lockedOrder->delivery_fee !== (float) $newFee);
                if ($feeChanged && ($lockedOrder->manual_payment_reference || $lockedOrder->payment_status === 'paid')) {
                    throw ValidationException::withMessages([
                        'delivery_fee' => 'The delivery fee cannot be changed after payment has been submitted or confirmed.',
                    ]);
                }

                $deliveryFields['delivery_fee_quoted_at'] = $newFee === null ? null : now();
                if ($feeChanged) {
                    $deliveryFields['delivery_fee_accepted_at'] = null;
                }
                $deliveryFields['delivery_fee'] = $newFee ?? 0;
            }

            if ($deliveryFields !== []) {
                $lockedOrder->update($deliveryFields);
            }

            if (isset($data['status'])) {
                $changeOrderStatus->handle($producer, $lockedOrder, $data['status']);
            }
        });

        return to_route('dashboard')->with(
            'status',
            isset($data['status']) ? 'Order status updated.' : 'Delivery information updated.',
        );
    }

    public function confirmPayment(Request $request, Order $order): RedirectResponse
    {
        $producer = $this->activeProducer($request->user());

        DB::transaction(function () use ($producer, $order): void {
            $lockedOrder = Order::query()->lockForUpdate()->findOrFail($order->id);
            abort_unless(
                $lockedOrder->items()
                    ->whereHas('product.farm', fn ($farmsQuery) => $farmsQuery->where('producer_id', $producer->id))
                    ->exists(),
                404,
            );
            abort_if($lockedOrder->status === 'cancelled', 409);

            if ($lockedOrder->payment_status === 'paid') {
                throw ValidationException::withMessages([
                    'payment' => 'This order is already marked as paid.',
                ]);
            }

            if ($lockedOrder->payment_method === 'mpesa_direct') {
                if (! $lockedOrder->manual_payment_reference) {
                    throw ValidationException::withMessages([
                        'payment' => 'The customer has not submitted an M-Pesa transaction reference.',
                    ]);
                }
            } elseif ($lockedOrder->payment_method === 'pay_on_delivery') {
                if ($lockedOrder->status !== 'delivered') {
                    throw ValidationException::withMessages([
                        'payment' => 'Confirm pay-on-delivery only after the order has been delivered and payment collected.',
                    ]);
                }
            } else {
                abort(409, 'This payment method cannot be manually confirmed.');
            }

            $lockedOrder->update([
                'payment_status' => 'paid',
                'manual_payment_confirmed_at' => now(),
            ]);
        });

        return back()->with('status', 'Payment marked as received.');
    }

    private function activeProducer(User $producer): User
    {
        abort_unless($producer->role === 'producer' && $producer->status === 'active', 403);

        return $producer;
    }
}
