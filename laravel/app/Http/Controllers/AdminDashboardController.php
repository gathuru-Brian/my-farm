<?php

namespace App\Http\Controllers;

use App\Actions\ChangeOrderStatus;
use App\Models\ContactMessage;
use App\Models\Farm;
use App\Models\Order;
use App\Models\Product;
use App\Models\User;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\Mailer\Exception\TransportExceptionInterface;

class AdminDashboardController extends Controller
{
    public function show(Request $request): Response
    {
        $admin = $request->user();
        $this->authorizeAdmin($admin);
        $access = [
            'producers' => $admin->hasPermission('admin_producers'),
            'customers' => $admin->hasPermission('admin_customers'),
            'products' => $admin->hasPermission('admin_products'),
            'orders' => $admin->hasPermission('admin_orders'),
            'messages' => $admin->hasPermission('admin_messages'),
            'reports' => $admin->hasPermission('admin_reports'),
            'manage_access' => $admin->is_super_admin,
        ];

        $producerPaginator = User::query()
            ->where('role', 'producer')
            ->with(['farms' => fn ($farmsQuery) => $farmsQuery->withCount('products')])
            ->latest('id')
            ->paginate(20, ['*'], 'producers_page')
            ->withQueryString();
        $producers = $producerPaginator->getCollection()
            ->map(fn (User $producer): array => [
                'id' => $producer->id,
                'name' => $producer->full_name ?: $producer->email,
                'email' => $producer->email,
                'phone' => $producer->phone,
                'status' => $producer->status,
                'profile_photo_url' => $producer->profile_photo_path ? Storage::disk('public')->url($producer->profile_photo_path) : null,
                'created_at' => $producer->created_at?->toIso8601String(),
                'farms' => $producer->farms->map(fn (Farm $farm): array => [
                    'id' => $farm->id,
                    'name' => $farm->farm_name,
                    'status' => $farm->status,
                    'products_count' => $farm->products_count,
                ])->values(),
                'product_count' => $producer->farms->sum('products_count'),
            ])
            ->values();

        $pendingProducerQueue = User::query()
            ->where('role', 'producer')
            ->where('status', 'pending')
            ->with(['farms' => fn ($farmsQuery) => $farmsQuery->withCount('products')])
            ->latest('id')
            ->limit(5)
            ->get()
            ->map(fn (User $producer): array => [
                'id' => $producer->id,
                'name' => $producer->full_name ?: $producer->email,
                'email' => $producer->email,
                'status' => $producer->status,
                'farms' => $producer->farms->map(fn (Farm $farm): array => [
                    'id' => $farm->id,
                    'name' => $farm->farm_name,
                    'products_count' => $farm->products_count,
                ])->values(),
                'product_count' => $producer->farms->sum('products_count'),
            ])
            ->values();

        $customerPaginator = User::query()
            ->where('role', 'customer')
            ->withCount(['customerOrders as order_count' => fn ($ordersQuery) => $ordersQuery->where('status', '!=', 'cancelled')])
            ->withSum(['customerOrders as total_spent' => fn ($ordersQuery) => $ordersQuery->where('status', '!=', 'cancelled')], 'total_amount')
            ->latest('id')
            ->paginate(20, ['*'], 'customers_page')
            ->withQueryString();
        $customers = $customerPaginator->getCollection()
            ->map(fn (User $customer): array => [
                'id' => $customer->id,
                'name' => $customer->full_name ?: $customer->email,
                'email' => $customer->email,
                'phone' => $customer->phone,
                'profile_photo_url' => $customer->profile_photo_path ? Storage::disk('public')->url($customer->profile_photo_path) : null,
                'order_count' => $customer->order_count,
                'total_spent' => (float) ($customer->total_spent ?? 0),
                'created_at' => $customer->created_at?->toIso8601String(),
            ])
            ->values();

        $productPaginator = Product::query()
            ->with(['farm:id,farm_name,producer_id', 'farm.producer:id,full_name'])
            ->latest('id')
            ->paginate(25, ['*'], 'products_page')
            ->withQueryString();
        $products = $productPaginator->getCollection()
            ->map(fn (Product $product): array => [
                'id' => $product->id,
                'name' => $product->name,
                'category' => $product->category,
                'price' => (float) $product->price,
                'unit' => $product->unit,
                'quantity_remaining' => (float) $product->quantity_remaining,
                'status' => $product->status,
                'farm_name' => $product->farm?->farm_name,
                'producer_name' => $product->farm?->producer?->full_name,
            ])
            ->values();

        $orderPaginator = Order::query()
            ->with(['customer:id,full_name,email,profile_photo_path', 'items.product.farm'])
            ->latest('id')
            ->paginate(20, ['*'], 'admin_orders_page')
            ->withQueryString();
        $orders = $orderPaginator->getCollection()
            ->map(fn (Order $order): array => [
                'id' => $order->id,
                'status' => $order->status,
                'payment_status' => $order->payment_status,
                'total_amount' => (float) $order->total_amount,
                'delivery_address' => $order->delivery_address,
                'delivery_fee' => (float) $order->delivery_fee,
                'courier_name' => $order->courier_name,
                'tracking_number' => $order->tracking_number,
                'estimated_delivery_at' => $order->estimated_delivery_at?->toIso8601String(),
                'customer_name' => $order->customer?->full_name,
                'customer_photo_url' => $order->customer?->profile_photo_path ? Storage::disk('public')->url($order->customer->profile_photo_path) : null,
                'customer_email' => $order->customer?->email,
                'created_at' => $order->created_at?->toIso8601String(),
                'items' => $order->items->map(fn ($item): array => [
                    'name' => $item->product?->name ?? 'Product unavailable',
                    'farm_name' => $item->product?->farm?->farm_name,
                    'quantity' => (float) $item->quantity,
                    'unit' => $item->product?->unit,
                    'subtotal' => (float) $item->subtotal,
                ])->values(),
            ])->values();

        $contactPaginator = ContactMessage::query()
            ->latest()
            ->paginate(20, ['*'], 'contact_messages_page')
            ->withQueryString();
        $contactMessages = $contactPaginator->getCollection()
            ->map(fn (ContactMessage $message): array => [
                'id' => $message->id,
                'name' => $message->name,
                'email' => $message->email,
                'phone' => $message->phone,
                'topic' => $message->topic,
                'message' => $message->message,
                'email_status' => $message->email_status,
                'reviewed_at' => $message->reviewed_at?->toIso8601String(),
                'created_at' => $message->created_at?->toIso8601String(),
            ])
            ->values();

        $salesByDay = Order::query()
            ->selectRaw('DATE(created_at) as sales_date, SUM(CASE WHEN status != ? THEN total_amount ELSE 0 END) as sales_total, COUNT(*) as order_count', ['cancelled'])
            ->where('created_at', '>=', now()->subDays(89)->startOfDay())
            ->groupByRaw('DATE(created_at)')
            ->orderBy('sales_date')
            ->get()
            ->map(fn (Order $order): array => [
                'date' => $order->sales_date,
                'revenue' => (float) $order->sales_total,
                'orders' => (int) $order->order_count,
            ])
            ->values();

        $ordersByDate = $salesByDay->keyBy('date');
        $visitsByDate = DB::table('landing_page_daily_visits')
            ->where('visit_date', '>=', now()->subDays(89)->toDateString())
            ->get()
            ->keyBy('visit_date');
        $analyticsByDay = collect(range(89, 0))
            ->map(function (int $daysAgo) use ($ordersByDate, $visitsByDate): array {
                $date = now()->subDays($daysAgo)->toDateString();
                $sales = $ordersByDate->get($date);
                $visits = $visitsByDate->get($date);

                return [
                    'date' => $date,
                    'visits' => (int) ($visits->visits ?? 0),
                    'orders' => (int) ($sales['orders'] ?? 0),
                    'revenue' => (float) ($sales['revenue'] ?? 0),
                ];
            })
            ->values();

        $topFarmsThisWeek = DB::table('order_items')
            ->join('orders', 'orders.id', '=', 'order_items.order_id')
            ->join('products', 'products.id', '=', 'order_items.product_id')
            ->join('farms', 'farms.id', '=', 'products.farm_id')
            ->where('orders.status', '!=', 'cancelled')
            ->where('orders.created_at', '>=', now()->subDays(6)->startOfDay())
            ->select('farms.id', 'farms.farm_name')
            ->selectRaw('SUM(order_items.subtotal) as sales')
            ->groupBy('farms.id', 'farms.farm_name')
            ->orderByDesc('sales')
            ->limit(3)
            ->get()
            ->map(fn (object $farm): array => [
                'id' => $farm->id,
                'name' => $farm->farm_name,
                'sales' => (float) $farm->sales,
            ])
            ->values();

        $orderStatusCounts = Order::query()
            ->select('status')
            ->selectRaw('COUNT(*) as count')
            ->groupBy('status')
            ->get()
            ->mapWithKeys(fn (Order $order): array => [$order->status => (int) $order->count]);
        $topCategories = Product::query()
            ->select('category')
            ->selectRaw('COUNT(*) as count')
            ->groupBy('category')
            ->orderByDesc('count')
            ->limit(5)
            ->get()
            ->map(fn (Product $product): array => [
                'category' => $product->category ?: 'Other',
                'count' => (int) $product->count,
            ])
            ->values();

        $stats = [
            'producers_total' => User::query()->where('role', 'producer')->count(),
            'producers_pending' => User::query()->where('role', 'producer')->where('status', 'pending')->count(),
            'producers_approved' => User::query()->where('role', 'producer')->where('status', 'active')->count(),
            'producers_suspended' => User::query()->where('role', 'producer')->where('status', 'suspended')->count(),
            'customers' => User::query()->where('role', 'customer')->count(),
            'products' => Product::query()->count(),
            'products_available' => Product::query()
                ->where('status', 'available')
                ->where('quantity_remaining', '>', 0)
                ->whereHas('farm', fn ($farmsQuery) => $farmsQuery
                    ->where('status', 'active')
                    ->whereHas('producer', fn ($producersQuery) => $producersQuery->where('status', 'active')))
                ->count(),
            'orders' => Order::count(),
            'pending_orders' => (int) ($orderStatusCounts['pending'] ?? 0),
            'cancelled_orders' => (int) ($orderStatusCounts['cancelled'] ?? 0),
            'low_stock' => Product::query()->where('quantity_remaining', '>', 0)->where('quantity_remaining', '<=', 10)->count(),
            'out_of_stock' => Product::query()->where('quantity_remaining', '<=', 0)->count(),
            'unread_contact_messages' => ContactMessage::query()->whereNull('reviewed_at')->count(),
            'contact_messages_total' => ContactMessage::query()->count(),
            'sales_total' => (float) Order::query()
                ->where('status', '!=', 'cancelled')
                ->sum('total_amount'),
            'pending_payments' => Order::query()
                ->where('status', '!=', 'cancelled')
                ->where('payment_status', 'pending')
                ->count(),
            'pending_payments_total' => (float) Order::query()
                ->where('status', '!=', 'cancelled')
                ->where('payment_status', 'pending')
                ->sum('total_amount'),
        ];

        return Inertia::render('Dashboards/Admin', [
            'access' => $access,
            'managedUsers' => $admin->is_super_admin ? User::query()
                ->whereIn('role', ['admin', 'producer', 'customer'])
                ->latest('id')
                ->get(['id', 'full_name', 'email', 'role', 'status', 'permissions', 'is_super_admin'])
                ->map(fn (User $user): array => [
                    'id' => $user->id,
                    'name' => $user->full_name ?: $user->email,
                    'email' => $user->email,
                    'role' => $user->role,
                    'status' => $user->status,
                    'permissions' => collect(match ($user->role) {
                        'producer' => User::DEFAULT_PERMISSIONS['producer'],
                        'customer' => User::DEFAULT_PERMISSIONS['customer'],
                        default => ['admin_producers', 'admin_customers', 'admin_products', 'admin_orders', 'admin_messages', 'admin_reports'],
                    })->mapWithKeys(fn (string $permission): array => [$permission => $user->hasPermission($permission)])->all(),
                    'is_super_admin' => $user->is_super_admin,
                ])->values() : [],
            'stats' => $this->filterDashboardStats($stats, $access),
            'producersPagination' => $access['producers'] ? $this->paginationData($producerPaginator) : $this->emptyPagination(),
            'producers' => $access['producers'] ? $producers : [],
            'pendingProducerQueue' => $access['producers'] ? $pendingProducerQueue : [],
            'customersPagination' => $access['customers'] ? $this->paginationData($customerPaginator) : $this->emptyPagination(),
            'customers' => $access['customers'] ? $customers : [],
            'productsPagination' => $access['products'] ? $this->paginationData($productPaginator) : $this->emptyPagination(),
            'products' => $access['products'] ? $products : [],
            'ordersPagination' => $access['orders'] ? $this->paginationData($orderPaginator) : $this->emptyPagination(),
            'orders' => $access['orders'] ? $orders : [],
            'contactMessagesPagination' => $access['messages'] ? $this->paginationData($contactPaginator) : $this->emptyPagination(),
            'contactMessages' => $access['messages'] ? $contactMessages : [],
            'orderStatusCounts' => $access['orders'] ? $orderStatusCounts : [],
            'topCategories' => $access['products'] ? $topCategories : [],
            'salesByDay' => $access['reports'] ? $salesByDay : [],
            'analyticsByDay' => $access['reports'] ? $analyticsByDay : [],
            'topFarmsThisWeek' => $access['reports'] ? $topFarmsThisWeek : [],
        ]);
    }

    public function updateProducerStatus(Request $request, User $producer): RedirectResponse
    {
        $this->authorizeAdmin($request->user(), 'producers');
        abort_unless($producer->role === 'producer', 404);
        $data = $request->validate([
            'status' => ['required', Rule::in(['pending', 'approved', 'rejected', 'suspended'])],
        ]);

        $producer->status = $data['status'] === 'approved' ? 'active' : $data['status'];
        $producer->save();

        return to_route('dashboard')->with('status', 'Producer status updated.');
    }

    public function inviteProducer(Request $request): RedirectResponse
    {
        $this->authorizeAdmin($request->user(), 'producers');

        $request->merge([
            'email' => strtolower(trim((string) $request->input('email'))),
        ]);

        $data = $request->validate([
            'full_name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'email', 'max:150', 'unique:users,email'],
            'phone' => ['nullable', 'string', 'max:30'],
        ]);

        $producer = User::create([
            'full_name' => trim($data['full_name']),
            'email' => $data['email'],
            'phone' => $data['phone'] ?? null,
            'password_hash' => Hash::make(Str::random(64)),
            'role' => 'producer',
            'status' => 'pending',
        ]);

        if ($message = $this->sendProducerInvitation($producer)) {
            return back()->with('warning', $message);
        }

        return back()->with('status', 'Producer invitation sent. The account will remain pending until approved.');
    }

    public function resendProducerInvitation(Request $request, User $producer): RedirectResponse
    {
        $this->authorizeAdmin($request->user(), 'producers');
        abort_unless($producer->role === 'producer' && $producer->status === 'pending', 404);

        if ($message = $this->sendProducerInvitation($producer)) {
            return back()->with('warning', $message);
        }

        return back()->with('status', 'Producer invitation sent.');
    }

    public function inviteSubAdmin(Request $request): RedirectResponse
    {
        abort_unless($request->user()->is_super_admin, 403);
        $request->merge(['email' => strtolower(trim((string) $request->input('email')))]);
        $data = $request->validate([
            'full_name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'email', 'max:150', 'unique:users,email'],
            'phone' => ['nullable', 'string', 'max:30'],
            'permissions' => ['required', 'array'],
        ]);
        $allowedPermissions = ['admin_producers', 'admin_customers', 'admin_products', 'admin_orders', 'admin_messages', 'admin_reports'];
        abort_if(array_diff(array_keys($data['permissions']), $allowedPermissions), 422, 'One or more permissions are invalid.');
        $permissions = $this->validatedPermissionMap($data['permissions'], $allowedPermissions);

        $subAdmin = User::create([
            'full_name' => trim($data['full_name']),
            'email' => $data['email'],
            'phone' => $data['phone'] ?? null,
            'password_hash' => Hash::make(Str::random(64)),
            'role' => 'admin',
            'status' => 'active',
            'permissions' => $permissions,
            'is_super_admin' => false,
        ]);

        if ($message = $this->sendAccountInvitation($subAdmin)) {
            return back()->with('warning', $message);
        }

        return back()->with('status', 'Sub-admin account created. They can set a password using the invitation email.');
    }

    public function updateUserPermissions(Request $request, User $account): RedirectResponse
    {
        abort_unless($request->user()->is_super_admin, 403);
        abort_unless(in_array($account->role, ['admin', 'producer', 'customer'], true) && ! $account->is_super_admin, 404);
        $data = $request->validate(['permissions' => ['required', 'array']]);
        $allowedPermissions = match ($account->role) {
            'producer' => ['farms', 'inventory', 'orders', 'messages', 'analytics'],
            'customer' => ['ordering', 'reviews', 'favorites', 'messages', 'payments'],
            default => ['admin_producers', 'admin_customers', 'admin_products', 'admin_orders', 'admin_messages', 'admin_reports'],
        };
        abort_if(array_diff(array_keys($data['permissions']), $allowedPermissions), 422, 'One or more permissions are invalid.');
        $account->forceFill([
            'permissions' => $this->validatedPermissionMap($data['permissions'], $allowedPermissions),
        ])->save();

        return back()->with('status', 'Account permissions updated.');
    }

    public function updateUserStatus(Request $request, User $account): RedirectResponse
    {
        abort_unless($request->user()->is_super_admin, 403);
        abort_unless(in_array($account->role, ['admin', 'producer', 'customer'], true) && ! $account->is_super_admin, 404);
        abort_if($account->role === 'producer' && $account->status === 'pending', 403, 'Review a pending producer before changing account access.');
        $data = $request->validate(['status' => ['required', Rule::in(['active', 'suspended'])]]);
        $account->forceFill(['status' => $data['status']])->save();

        return back()->with('status', 'Account access updated.');
    }

    /** @param array<string, mixed> $submitted @param list<string> $allowed @return array<string, bool> */
    private function validatedPermissionMap(array $submitted, array $allowed): array
    {
        $permissions = array_fill_keys($allowed, false);
        foreach ($submitted as $permission => $enabled) {
            abort_unless(is_bool($enabled), 422, 'Permission values must be true or false.');
            $permissions[$permission] = $enabled;
        }

        return $permissions;
    }

    private function sendAccountInvitation(User $account): ?string
    {
        try {
            $status = Password::sendResetLink(['email' => $account->email]);
        } catch (TransportExceptionInterface $exception) {
            report($exception);

            return 'The account was created, but the invitation email could not be sent. Check the mail settings and retry later.';
        }

        return $status === Password::RESET_LINK_SENT
            ? null
            : 'The account was created, but Laravel could not send the invitation. Please wait before retrying.';
    }

    private function sendProducerInvitation(User $producer): ?string
    {
        try {
            $status = Password::sendResetLink(['email' => $producer->email]);
        } catch (TransportExceptionInterface $exception) {
            report($exception);

            return 'The producer account was saved, but the invitation email could not be sent. Check your SMTP settings, clear Laravel’s configuration cache, wait one minute, then use “Resend invitation” from the Farmers tab.';
        }

        if ($status !== Password::RESET_LINK_SENT) {
            return 'The producer account was saved, but Laravel could not send the invitation. Please wait before retrying or contact your administrator.';
        }

        return null;
    }

    public function updateProductStatus(Request $request, Product $product): RedirectResponse
    {
        $this->authorizeAdmin($request->user(), 'products');
        $data = $request->validate([
            'status' => ['required', Rule::in(['available', 'inactive'])],
        ]);

        if ($data['status'] === 'available' && $product->quantity_remaining <= 0) {
            return back()->withErrors([
                'status' => 'A product needs remaining stock before it can be restored.',
            ]);
        }

        $product->status = $data['status'];
        $product->save();

        return to_route('dashboard')->with('status', 'Product status updated.');
    }

    public function markContactMessageReviewed(Request $request, ContactMessage $contactMessage): RedirectResponse
    {
        $this->authorizeAdmin($request->user(), 'messages');
        $contactMessage->update(['reviewed_at' => now()]);

        return to_route('dashboard')->with('status', 'Contact message marked as reviewed.');
    }

    public function updateOrderStatus(Request $request, Order $order, ChangeOrderStatus $changeOrderStatus): RedirectResponse
    {
        $this->authorizeAdmin($request->user(), 'orders');
        $data = $request->validate([
            'status' => ['required', Rule::in([
                'confirmed', 'processing', 'ready', 'shipped', 'delivered', 'cancelled',
            ])],
        ]);

        $changeOrderStatus->handle($request->user(), $order, $data['status']);

        return to_route('dashboard')->with('status', 'Order status updated.');
    }

    private function paginationData(LengthAwarePaginator $paginator): array
    {
        return [
            'currentPage' => $paginator->currentPage(),
            'lastPage' => $paginator->lastPage(),
            'perPage' => $paginator->perPage(),
            'firstItem' => $paginator->firstItem(),
            'lastItem' => $paginator->lastItem(),
            'total' => $paginator->total(),
        ];
    }

    private function emptyPagination(): array
    {
        return ['currentPage' => 1, 'lastPage' => 1, 'perPage' => 0, 'firstItem' => null, 'lastItem' => null, 'total' => 0];
    }

    /** @param array<string, int|float> $stats @param array<string, bool> $access @return array<string, int|float> */
    private function filterDashboardStats(array $stats, array $access): array
    {
        $keysByPermission = [
            'producers' => ['producers_total', 'producers_pending', 'producers_approved', 'producers_suspended'],
            'customers' => ['customers'],
            'products' => ['products', 'products_available', 'low_stock', 'out_of_stock'],
            'orders' => ['orders', 'pending_orders', 'cancelled_orders', 'sales_total', 'pending_payments', 'pending_payments_total'],
            'messages' => ['unread_contact_messages', 'contact_messages_total'],
        ];

        foreach ($keysByPermission as $permission => $keys) {
            if (! $access[$permission]) {
                foreach ($keys as $key) {
                    unset($stats[$key]);
                }
            }
        }

        return $stats;
    }

    private function authorizeAdmin(User $user, ?string $permission = null): void
    {
        abort_unless(in_array($user->role, ['admin', 'administrator'], true), 403);

        if ($permission !== null) {
            abort_unless($user->hasPermission('admin_'.$permission), 403);
        }
    }
}
