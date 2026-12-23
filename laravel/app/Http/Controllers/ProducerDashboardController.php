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
        $access = [
            'farms' => $producer->hasPermission('farms'),
            'inventory' => $producer->hasPermission('inventory'),
            'orders' => $producer->hasPermission('orders'),
            'messages' => $producer->hasPermission('messages'),
            'analytics' => $producer->hasPermission('analytics'),
        ];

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
            ->with('customer:id,full_name,profile_photo_path')
            ->latest()
            ->limit(100)
            ->get()
            ->map(fn (ServiceReview $review): array => [
                'id' => $review->id,
                'order_id' => $review->order_id,
                'customer_name' => $review->customer?->full_name ?? 'Customer',
                'customer_photo_url' => $review->customer?->profile_photo_path ? Storage::disk('public')->url($review->customer->profile_photo_path) : null,
                'rating' => $review->rating,
                'comment' => $review->comment,
                'created_at' => $review->created_at?->toIso8601String(),
            ])
            ->values();

        $productQuery = fn () => Product::query()
            ->whereHas('farm', fn ($farmsQuery) => $farmsQuery->where('producer_id', $producer->id));
        $productPaginator = $productQuery()
            ->with('farm')
            ->latest()
            ->paginate(25, ['*'], 'products_page')
            ->withQueryString();
        $products = $productPaginator->getCollection()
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
        $orderPaginator = $ordersQuery()
            ->with(['customer:id,full_name,email,profile_photo_path', 'items.product.farm'])
            ->latest()
            ->paginate(20, ['*'], 'orders_page')
            ->withQueryString();
        $visibleOrders = $orderPaginator->getCollection();

        $producerOrderItemsQuery = fn () => DB::table('order_items')
            ->join('orders', 'orders.id', '=', 'order_items.order_id')
            ->join('products', 'products.id', '=', 'order_items.product_id')
            ->join('farms', 'farms.id', '=', 'products.farm_id')
            ->where('farms.producer_id', $producer->id);
        $customerOrderItemsQuery = fn () => $producerOrderItemsQuery()
            ->whereNotIn('orders.status', ['cancelled', 'canceled', 'rejected']);
        $customerTotalsQuery = $customerOrderItemsQuery()
            ->join('users', 'users.id', '=', 'orders.customer_id')
            ->select('users.id', 'users.full_name', 'users.email', 'users.profile_photo_path')
            ->selectRaw('COUNT(DISTINCT orders.id) as orders, COALESCE(SUM(order_items.subtotal), 0) as total_value')
            ->groupBy('users.id', 'users.full_name', 'users.email', 'users.profile_photo_path');
        $customerPaginator = DB::query()
            ->fromSub($customerTotalsQuery, 'customer_totals')
            ->orderByDesc('total_value')
            ->paginate(20, ['*'], 'customers_page')
            ->withQueryString();
        $customers = $customerPaginator->getCollection()
            ->map(fn (object $customer): array => [
                'id' => $customer->id,
                'name' => $customer->full_name ?? 'Customer',
                'email' => $customer->email,
                'profile_photo_url' => $customer->profile_photo_path ? Storage::disk('public')->url($customer->profile_photo_path) : null,
                'orders' => (int) $customer->orders,
                'total_value' => (float) $customer->total_value,
            ])
            ->values();
        $uniqueCustomers = $customerOrderItemsQuery()->distinct()->count('orders.customer_id');
        $totalRevenue = (float) $customerOrderItemsQuery()->sum('order_items.subtotal');

        $productTotals = $productQuery()
            ->selectRaw('COUNT(*) as product_count, COALESCE(SUM(quantity_remaining), 0) as inventory')
            ->first();
        $activeProductTotals = $productQuery()
            ->whereNotIn('status', ['inactive', 'disabled', 'deleted'])
            ->selectRaw('COUNT(*) as active_products, COALESCE(SUM(quantity_sold), 0) as units_sold, COALESCE(SUM(price * quantity_remaining), 0) as inventory_value, COALESCE(SUM(price * quantity_sold), 0) as sold_value')
            ->first();
        $monthProducts = $productQuery()->where('created_at', '>=', now()->startOfMonth())->count();
        $monthlyTotals = $customerOrderItemsQuery()
            ->where('orders.created_at', '>=', now()->startOfMonth())
            ->selectRaw('COUNT(DISTINCT orders.id) as order_count, COALESCE(SUM(order_items.subtotal), 0) as revenue')
            ->first();
        $salesByDate = $customerOrderItemsQuery()
            ->where('orders.created_at', '>=', now()->subDays(89)->startOfDay())
            ->selectRaw('DATE(orders.created_at) as sales_date, COUNT(DISTINCT orders.id) as order_count, COALESCE(SUM(order_items.subtotal), 0) as revenue')
            ->groupByRaw('DATE(orders.created_at)')
            ->get()
            ->keyBy('sales_date');
        $analyticsByDay = collect(range(89, 0))
            ->map(function (int $daysAgo) use ($salesByDate): array {
                $date = now()->subDays($daysAgo)->toDateString();
                $sales = $salesByDate->get($date);

                return [
                    'date' => $date,
                    'orders' => (int) ($sales->order_count ?? 0),
                    'revenue' => (float) ($sales->revenue ?? 0),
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
                'payment_phone' => $order->payment_phone,
                'customer_photo_url' => $order->customer?->profile_photo_path ? Storage::disk('public')->url($order->customer->profile_photo_path) : null,
                'created_at' => $order->created_at?->toIso8601String(),
                'items' => $items->map(fn ($item): array => [
                    'product_id' => $item->product_id,
                    'name' => $item->product?->name ?? 'Product unavailable',
                    'category' => $item->product?->category,
                    'quantity' => (float) $item->quantity,
                    'unit' => $item->product?->unit,
                    'price' => (float) $item->unit_price,
                    'subtotal' => (float) $item->subtotal,
                    'image' => $item->product?->image,
                ])->values(),
            ];
        })->values();

        return Inertia::render('Dashboards/Producer', [
            'access' => $access,
            'farms' => $access['farms'] ? $farms : [],
            'products' => $access['inventory'] ? $products : [],
            'productPagination' => $access['inventory'] ? [
                'currentPage' => $productPaginator->currentPage(),
                'lastPage' => $productPaginator->lastPage(),
                'perPage' => $productPaginator->perPage(),
                'firstItem' => $productPaginator->firstItem(),
                'lastItem' => $productPaginator->lastItem(),
                'total' => $productPaginator->total(),
            ] : [],
            'orders' => $access['orders'] ? $producerOrders : [],
            'orderPagination' => $access['orders'] ? [
                'currentPage' => $orderPaginator->currentPage(),
                'lastPage' => $orderPaginator->lastPage(),
                'perPage' => $orderPaginator->perPage(),
                'firstItem' => $orderPaginator->firstItem(),
                'lastItem' => $orderPaginator->lastItem(),
                'total' => $orderPaginator->total(),
            ] : [],
            'customers' => $access['orders'] ? $customers : [],
            'customerPagination' => $access['orders'] ? [
                'currentPage' => $customerPaginator->currentPage(),
                'lastPage' => $customerPaginator->lastPage(),
                'perPage' => $customerPaginator->perPage(),
                'firstItem' => $customerPaginator->firstItem(),
                'lastItem' => $customerPaginator->lastItem(),
                'total' => $customerPaginator->total(),
            ] : [],
            'conversations' => $access['messages'] ? $conversationInbox->handle($producer) : [],
            'reviews' => $access['analytics'] ? $reviews : [],
            'analyticsByDay' => $access['analytics'] ? $analyticsByDay : [],
            'stats' => array_filter([
                'products' => $access['inventory'] ? (int) $productTotals->product_count : null,
                'inventory' => $access['inventory'] ? (float) $productTotals->inventory : null,
                'orders' => $access['orders'] ? $totalOrders : null,
                'pending_orders' => $access['orders'] ? $pendingOrders : null,
                'low_stock' => $access['inventory'] ? $productQuery()
                    ->where('status', 'available')
                    ->where('quantity_remaining', '>', 0)
                    ->where('quantity_remaining', '<=', 5)
                    ->count() : null,
                'inventory_value' => $access['analytics'] ? (float) $activeProductTotals->inventory_value : null,
                'units_sold' => $access['analytics'] ? (float) $activeProductTotals->units_sold : null,
                'active_products' => $access['inventory'] ? (int) $activeProductTotals->active_products : null,
                'revenue' => $access['analytics'] ? $totalRevenue : null,
                'unique_customers' => $access['analytics'] ? $uniqueCustomers : null,
                'average_rating' => $access['analytics'] ? round($averageRating, 1) : null,
                'review_count' => $access['analytics'] ? $reviewCount : null,
                'sold_value' => $access['analytics'] ? (float) $activeProductTotals->sold_value : null,
                'month_products' => $access['analytics'] ? $monthProducts : null,
                'month_orders' => $access['analytics'] ? (int) $monthlyTotals->order_count : null,
                'month_revenue' => $access['analytics'] ? (float) $monthlyTotals->revenue : null,
            ], fn ($value): bool => $value !== null),
        ]);
    }

    public function storeFarm(Request $request): RedirectResponse
    {
        $producer = $this->activeProducer($request->user(), 'farms');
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
        $producer = $this->activeProducer($request->user(), 'farms');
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
        $producer = $this->activeProducer($request->user(), 'farms');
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
        $producer = $this->activeProducer($request->user(), 'inventory');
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

            if ($imagePath === false) {
                return back()->withErrors([
                    'image' => 'The product photo could not be saved. Check storage availability and try again.',
                ]);
            }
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
        $producer = $this->activeProducer($request->user(), 'inventory');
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
        $producer = $this->activeProducer($request->user(), 'inventory');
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
        $producer = $this->activeProducer($request->user(), 'inventory');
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
        $producer = $this->activeProducer($request->user(), 'orders');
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

                $isQuoted = $lockedOrder->delivery_fee_quoted_at !== null;
                if ($lockedOrder->delivery_mode === 'pickup') {
                    $feeChanged = $isQuoted || (float) $lockedOrder->delivery_fee !== 0.0;
                } elseif ($newFee === null) {
                    $feeChanged = $isQuoted;
                } else {
                    $feeChanged = ! $isQuoted || (float) $lockedOrder->delivery_fee !== (float) $newFee;
                }

                if ($feeChanged && ($lockedOrder->manual_payment_reference || $lockedOrder->payment_status === 'paid')) {
                    throw ValidationException::withMessages([
                        'delivery_fee' => 'The delivery fee cannot be changed after payment has been submitted or confirmed.',
                    ]);
                }

                if ($feeChanged) {
                    $deliveryFields['delivery_fee_quoted_at'] = $lockedOrder->delivery_mode === 'pickup' || $newFee === null
                        ? null
                        : now();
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
        $producer = $this->activeProducer($request->user(), 'orders');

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
                if ($lockedOrder->status !== 'delivered') {
                    throw ValidationException::withMessages([
                        'payment' => 'Direct M-Pesa payments can only be confirmed after the order has been delivered.',
                    ]);
                }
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

    private function activeProducer(User $producer, string $permission): User
    {
        abort_unless($producer->role === 'producer' && $producer->status === 'active' && $producer->hasPermission($permission), 403);

        return $producer;
    }
}
