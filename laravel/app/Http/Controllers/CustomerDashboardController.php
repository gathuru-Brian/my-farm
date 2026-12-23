<?php

namespace App\Http\Controllers;

use App\Actions\ChangeOrderStatus;
use App\Actions\ConversationInbox;
use App\Actions\PlaceOrder;
use App\Models\Conversation;
use App\Models\Farm;
use App\Models\Order;
use App\Models\Payment;
use App\Models\Product;
use App\Models\ServiceReview;
use App\Models\User;
use App\Services\MpesaService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\Mailer\Exception\TransportExceptionInterface;

class CustomerDashboardController extends Controller
{
    public function show(Request $request, ConversationInbox $conversationInbox): Response
    {
        $customer = $request->user();
        abort_unless($customer->role === 'customer', 403);
        $access = [
            'ordering' => $customer->hasPermission('ordering'),
            'reviews' => $customer->hasPermission('reviews'),
            'favorites' => $customer->hasPermission('favorites'),
            'messages' => $customer->hasPermission('messages'),
            'payments' => $customer->hasPermission('payments'),
        ];

        $productQuery = fn () => Product::query()
            ->with(['farm.producer'])
            ->where('status', 'available')
            ->where('quantity_remaining', '>', 0)
            ->whereHas('farm', fn ($farmsQuery) => $farmsQuery
                ->where('status', 'active')
                ->whereHas('producer', fn ($producerQuery) => $producerQuery->where('status', 'active')));
        $productPaginator = $productQuery()->latest()->paginate(12, ['*'], 'products_page')->withQueryString();
        $products = $productPaginator->getCollection()
            ->map(fn (Product $product): array => [
                'id' => $product->id,
                'farm_id' => $product->farm_id,
                'name' => $product->name,
                'category' => $product->category,
                'description' => $product->description,
                'price' => (float) $product->price,
                'unit' => $product->unit,
                'quantity_sold' => (float) $product->quantity_sold,
                'quantity_remaining' => (float) $product->quantity_remaining,
                'image' => $product->image,
                'farm_name' => $product->farm?->farm_name,
                'farm_location' => $product->farm?->location,
                'farm_county' => $product->farm?->county,
                'producer_id' => $product->farm?->producer?->id,
                'producer_name' => $product->farm?->producer?->full_name,
                'producer_phone' => $product->farm?->producer?->phone,
                'producer_photo_url' => $product->farm?->producer?->profile_photo_path ? Storage::disk('public')->url($product->farm->producer->profile_photo_path) : null,
                'created_at' => $product->created_at?->toIso8601String(),
            ])
            ->values();

        $orderQuery = $request->user()->customerOrders();
        $orderStats = [
            'total' => (clone $orderQuery)->count(),
            'active' => (clone $orderQuery)->whereNotIn('status', ['delivered', 'cancelled'])->count(),
            'total_spent' => (float) (clone $orderQuery)->where('status', '!=', 'cancelled')->sum('total_amount'),
        ];
        $orderPaginator = $orderQuery
            ->with(['items.product.farm', 'farm.producer', 'serviceReview'])
            ->latest()
            ->paginate(10, ['*'], 'orders_page')
            ->withQueryString();
        $orders = $orderPaginator->getCollection()
            ->map(fn (Order $order): array => [
                'id' => $order->id,
                'status' => $order->status,
                'payment_status' => $order->payment_status,
                'total_amount' => (float) $order->total_amount,
                'delivery_address' => $order->delivery_address,
                'delivery_fee' => (float) $order->delivery_fee,
                'delivery_fee_quoted_at' => $order->delivery_fee_quoted_at?->toIso8601String(),
                'delivery_fee_accepted_at' => $order->delivery_fee_accepted_at?->toIso8601String(),
                'delivery_mode' => $order->delivery_mode,
                'payment_method' => $order->payment_method,
                'payment_phone' => $order->payment_phone,
                'manual_payment_reference' => $order->manual_payment_reference,
                'manual_payment_submitted_at' => $order->manual_payment_submitted_at?->toIso8601String(),
                'manual_payment_confirmed_at' => $order->manual_payment_confirmed_at?->toIso8601String(),
                'producer_payment' => [
                    'name' => $order->farm?->producer?->mpesa_account_name,
                    'type' => $order->farm?->producer?->mpesa_account_type,
                    'business_number' => $order->farm?->producer?->mpesa_business_number,
                    'account_number' => $order->farm?->producer?->mpesa_account_number,
                ],
                'courier_name' => $order->courier_name,
                'tracking_number' => $order->tracking_number,
                'estimated_delivery_at' => $order->estimated_delivery_at?->toIso8601String(),
                'created_at' => $order->created_at?->toIso8601String(),
                'service_review' => $order->serviceReview ? [
                    'rating' => $order->serviceReview->rating,
                    'comment' => $order->serviceReview->comment,
                    'updated_at' => $order->serviceReview->updated_at?->toIso8601String(),
                ] : null,
                'items' => $order->items->map(fn ($item): array => [
                    'name' => $item->product?->name ?? 'Product unavailable',
                    'farm_name' => $item->product?->farm?->farm_name,
                    'quantity' => (float) $item->quantity,
                    'unit' => $item->product?->unit,
                    'subtotal' => (float) $item->subtotal,
                ])->values(),
            ])
            ->values();

        $categories = $productQuery()
            ->distinct()
            ->orderBy('category')
            ->pluck('category')
            ->values();
        $farmOptions = Farm::query()
            ->where('status', 'active')
            ->whereHas('producer', fn ($producersQuery) => $producersQuery->where('status', 'active'))
            ->whereHas('products', fn ($productsQuery) => $productsQuery
                ->where('status', 'available')
                ->where('quantity_remaining', '>', 0))
            ->orderBy('farm_name')
            ->get(['id', 'farm_name'])
            ->map(fn (Farm $farm): array => ['id' => $farm->id, 'name' => $farm->farm_name])
            ->values();

        $producers = User::query()
            ->where('role', 'producer')
            ->where('status', 'active')
            ->whereHas('farms', fn ($farmsQuery) => $farmsQuery->where('status', 'active'))
            ->orderBy('full_name')
            ->get(['id', 'full_name', 'profile_photo_path'])
            ->map(fn (User $producer): array => [
                'id' => $producer->id,
                'name' => $producer->full_name,
                'profile_photo_url' => $producer->profile_photo_path ? Storage::disk('public')->url($producer->profile_photo_path) : null,
            ])
            ->values();

        $producerRatings = ServiceReview::query()
            ->selectRaw('producer_id, AVG(rating) as average_rating, COUNT(*) as review_count')
            ->whereIn('producer_id', $producers->pluck('id'))
            ->groupBy('producer_id')
            ->get()
            ->keyBy('producer_id');
        $products = $products->map(function (array $product) use ($producerRatings): array {
            $rating = $producerRatings->get($product['producer_id']);

            return [
                ...$product,
                'producer_rating' => $rating ? round((float) $rating->average_rating, 1) : null,
                'producer_review_count' => $rating ? (int) $rating->review_count : 0,
            ];
        });

        $favoriteProductIds = DB::table('customer_favorites')
            ->where('customer_id', $request->user()->id)
            ->pluck('product_id')
            ->map(fn ($id): int => (int) $id)
            ->values();

        $payments = Payment::query()
            ->where('customer_id', $request->user()->id)
            ->latest()
            ->limit(20)
            ->get()
            ->map(fn (Payment $payment): array => [
                'id' => $payment->id,
                'order_ids' => $payment->order_ids ?? [],
                'amount' => (float) $payment->amount,
                'phone' => $payment->phone,
                'status' => $payment->status,
                'mpesa_receipt' => $payment->mpesa_receipt,
                'result_description' => $payment->result_description,
                'updated_at' => $payment->updated_at?->toIso8601String(),
            ])
            ->values();

        return Inertia::render('Dashboards/Customer', [
            'access' => $access,
            'products' => $products,
            'productPagination' => [
                'currentPage' => $productPaginator->currentPage(),
                'lastPage' => $productPaginator->lastPage(),
                'perPage' => $productPaginator->perPage(),
                'firstItem' => $productPaginator->firstItem(),
                'lastItem' => $productPaginator->lastItem(),
                'total' => $productPaginator->total(),
            ],
            'marketplaceFilters' => ['categories' => $categories, 'farms' => $farmOptions],
            'favoriteProductIds' => $access['favorites'] ? $favoriteProductIds : [],
            'orders' => $orders,
            'orderPagination' => [
                'currentPage' => $orderPaginator->currentPage(),
                'lastPage' => $orderPaginator->lastPage(),
                'perPage' => $orderPaginator->perPage(),
                'firstItem' => $orderPaginator->firstItem(),
                'lastItem' => $orderPaginator->lastItem(),
                'total' => $orderPaginator->total(),
            ],
            'orderStats' => $orderStats,
            'producers' => $producers,
            'conversations' => $access['messages'] ? $conversationInbox->handle($customer) : [],
            'payments' => $access['payments'] ? $payments : [],
        ]);
    }

    public function addFavorite(Request $request, Product $product): RedirectResponse
    {
        abort_unless($request->user()->role === 'customer' && $request->user()->hasPermission('favorites'), 403);
        abort_unless(
            $product->status === 'available'
                && $product->quantity_remaining > 0
                && $product->farm?->status === 'active'
                && $product->farm?->producer?->status === 'active',
            404,
        );

        DB::table('customer_favorites')->insertOrIgnore([
            'customer_id' => $request->user()->id,
            'product_id' => $product->id,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        return back()->with('status', 'Product saved to your favorites.');
    }

    public function removeFavorite(Request $request, Product $product): RedirectResponse
    {
        abort_unless($request->user()->role === 'customer' && $request->user()->hasPermission('favorites'), 403);

        DB::table('customer_favorites')
            ->where('customer_id', $request->user()->id)
            ->where('product_id', $product->id)
            ->delete();

        return back()->with('status', 'Product removed from your favorites.');
    }

    public function placeOrder(Request $request, PlaceOrder $placeOrder): RedirectResponse
    {
        abort_unless($request->user()->role === 'customer' && $request->user()->hasPermission('ordering'), 403);
        $request->merge([
            'payment_method' => $request->input('payment_method', 'pay_on_delivery'),
            'delivery_mode' => $request->input('delivery_mode', 'standard'),
        ]);

        $postalAddresses = json_decode(
            file_get_contents(resource_path('data/kenya-postal-addresses.json')),
            true,
            512,
            JSON_THROW_ON_ERROR,
        )['addresses'];

        $data = $request->validate([
            'items' => ['required', 'array', 'min:1', 'max:50'],
            'items.*.product_id' => ['required', 'integer', 'distinct', Rule::exists('products', 'id')],
            'items.*.quantity' => ['required', 'numeric', 'decimal:0,2', 'gt:0'],
            'delivery_address' => ['required', 'string', 'max:180'],
            'delivery_postal_choice' => ['required', 'string', Rule::in(array_column($postalAddresses, 'id'))],
            'payment_method' => ['required', Rule::in(['mpesa_direct', 'pay_on_delivery'])],
            'payment_phone' => ['required_if:payment_method,mpesa_direct', 'string', 'max:30', 'regex:/^(?:(?:\+?254)|0)?[17]\d{8}$/'],
            'delivery_mode' => ['required', Rule::in(['standard', 'express', 'pickup'])],
        ]);

        $postalAddress = collect($postalAddresses)->firstWhere('id', $data['delivery_postal_choice']);
        $data['delivery_address'] = trim($data['delivery_address']).', '.$postalAddress['office'].' '.$postalAddress['code'].', Kenya';
        unset($data['delivery_postal_choice']);
        if ($data['payment_method'] === 'pay_on_delivery') {
            $data['payment_phone'] = null;
        }

        $orders = $placeOrder->handle($request->user(), $data);

        if ($data['payment_method'] === 'mpesa_direct') {
            return to_route('dashboard')->with(
                'status',
                'Orders placed. Use each producer’s M-Pesa details in My orders, then submit the transaction reference for confirmation.',
            );
        }

        return to_route('dashboard')->with('status', 'Your order has been placed with pay-on-delivery payment.');
    }

    public function submitPaymentReference(Request $request, Order $order): RedirectResponse
    {
        abort_unless($request->user()->role === 'customer' && $request->user()->hasPermission('payments') && $order->customer_id === $request->user()->id, 404);
        abort_unless($order->payment_method === 'mpesa_direct' && $order->status !== 'cancelled', 409);
        $request->merge([
            'reference' => strtoupper(trim((string) $request->input('reference'))),
        ]);

        $data = $request->validate([
            'reference' => [
                'required',
                'string',
                'min:6',
                'max:30',
                'regex:/^[A-Za-z0-9]+$/',
                Rule::unique('orders', 'manual_payment_reference')->ignore($order->id),
            ],
        ]);

        DB::transaction(function () use ($order, $data): void {
            $lockedOrder = Order::query()->lockForUpdate()->findOrFail($order->id);
            abort_unless($lockedOrder->payment_method === 'mpesa_direct' && $lockedOrder->status !== 'cancelled', 409);
            abort_if($lockedOrder->payment_status === 'paid', 409);
            if ($lockedOrder->status !== 'delivered') {
                throw ValidationException::withMessages([
                    'reference' => 'You can submit your M-Pesa receipt code after the order has been shipped and marked delivered.',
                ]);
            }
            if (! $lockedOrder->delivery_fee_quoted_at || ! $lockedOrder->delivery_fee_accepted_at) {
                throw ValidationException::withMessages([
                    'reference' => 'Accept the producer’s delivery quote before submitting payment.',
                ]);
            }

            $lockedOrder->update([
                'manual_payment_reference' => $data['reference'],
                'manual_payment_submitted_at' => now(),
                'payment_status' => 'awaiting_producer_confirmation',
            ]);
        });

        return back()->with('status', 'M-Pesa reference submitted. The producer will verify it.');
    }

    public function acceptDeliveryQuote(Request $request, Order $order): RedirectResponse
    {
        abort_unless($request->user()->role === 'customer' && $request->user()->hasPermission('payments') && $order->customer_id === $request->user()->id, 404);

        DB::transaction(function () use ($order): void {
            $lockedOrder = Order::query()->lockForUpdate()->findOrFail($order->id);
            abort_unless($lockedOrder->status !== 'cancelled', 409);
            abort_unless($lockedOrder->delivery_fee_quoted_at, 409, 'The producer has not quoted a delivery fee yet.');
            abort_if($lockedOrder->payment_status === 'paid', 409, 'This order has already been paid.');

            $lockedOrder->update(['delivery_fee_accepted_at' => now()]);
        });

        return back()->with('status', 'Delivery quote accepted. The total due now includes the quoted fee.');
    }

    public function emailProducerInquiry(Request $request, User $producer): RedirectResponse
    {
        $customer = $request->user();
        abort_unless($customer->role === 'customer' && $customer->status === 'active' && $customer->hasPermission('messages'), 403);
        abort_unless(
            $producer->role === 'producer'
                && $producer->status === 'active'
                && $producer->farms()->where('status', 'active')->exists(),
            404,
        );

        $data = $request->validate([
            'product_id' => ['nullable', 'integer', Rule::exists('products', 'id')],
            'quantity' => ['nullable', 'integer', 'min:1', 'max:10000'],
            'message' => ['required', 'string', 'min:10', 'max:2000'],
        ]);
        $product = null;
        if (! empty($data['product_id'])) {
            $product = Product::query()
                ->whereKey($data['product_id'])
                ->whereHas('farm', fn ($farms) => $farms
                    ->where('producer_id', $producer->id)
                    ->where('status', 'active'))
                ->firstOrFail();
        }

        $body = trim($data['message']);
        if ($product) {
            $body = "Direct order inquiry for {$product->name} (quantity: ".($data['quantity'] ?? 1)."):\n\n".$body;
        } else {
            $body = "Direct farm order inquiry:\n\n".$body;
        }

        $conversation = DB::transaction(function () use ($customer, $producer, $body) {
            $conversation = Conversation::firstOrCreate([
                'customer_id' => $customer->id,
                'producer_id' => $producer->id,
            ]);
            $conversation->messages()->create([
                'sender_id' => $customer->id,
                'body' => $body,
            ]);
            $conversation->touch();

            return $conversation;
        });

        try {
            Mail::raw(
                "Hello {$producer->full_name},\n\n{$customer->full_name} ({$customer->email}) sent a direct farm order inquiry.\n\n{$body}\n\nReply directly to this email to contact the customer.",
                fn ($message) => $message
                    ->to($producer->email)
                    ->replyTo($customer->email, $customer->full_name)
                    ->subject('[Modern Farms] Direct order inquiry from '.$customer->full_name),
            );
        } catch (TransportExceptionInterface $exception) {
            report($exception);

            return to_route('dashboard')->with(
                'status',
                'Your inquiry was saved in Messages, but the producer email notification could not be delivered. Please follow up in Messages.',
            );
        }

        return to_route('dashboard')->with('status', 'Your order inquiry was emailed to the producer and saved in Messages.');
    }

    public function reviewService(Request $request, Order $order): RedirectResponse
    {
        $customer = $request->user();
        abort_unless($customer->role === 'customer' && $customer->hasPermission('reviews') && $order->customer_id === $customer->id, 404);

        $data = $request->validate([
            'rating' => ['required', 'integer', 'between:1,5'],
            'comment' => ['required', 'string', 'min:10', 'max:1500'],
        ]);

        DB::transaction(function () use ($customer, $order, $data): void {
            $lockedOrder = Order::query()
                ->with('farm')
                ->lockForUpdate()
                ->findOrFail($order->id);
            abort_unless($lockedOrder->customer_id === $customer->id, 404);
            abort_unless($lockedOrder->status === 'delivered' && $lockedOrder->farm?->producer_id, 409, 'You can review a producer after your order is delivered.');

            ServiceReview::query()->updateOrCreate(
                ['order_id' => $lockedOrder->id],
                [
                    'customer_id' => $customer->id,
                    'producer_id' => $lockedOrder->farm->producer_id,
                    'rating' => $data['rating'],
                    'comment' => trim($data['comment']),
                ],
            );
        });

        return back()->with('status', 'Thank you. Your service review has been saved.');
    }

    public function mpesaCallback(Request $request, MpesaService $mpesaService): JsonResponse
    {
        $payload = (array) $request->json()->all();
        $callback = (array) ($payload['Body']['stkCallback'] ?? []);
        $checkoutRequestId = (string) ($callback['CheckoutRequestID'] ?? '');
        if ($checkoutRequestId === '') {
            return response()->json(['success' => false, 'message' => 'Invalid callback'], 400);
        }

        $payment = Payment::where('checkout_request_id', $checkoutRequestId)->first();
        if (! $payment) {
            return response()->json(['success' => false, 'message' => 'Payment not found'], 404);
        }

        $merchantRequestId = (string) ($callback['MerchantRequestID'] ?? '');
        if ($payment->merchant_request_id !== null && $payment->merchant_request_id !== $merchantRequestId) {
            return response()->json(['success' => false, 'message' => 'Callback does not match the payment'], 400);
        }

        $resultCode = (int) ($callback['ResultCode'] ?? -1);
        $resultDescription = (string) ($callback['ResultDesc'] ?? 'M-Pesa callback received');
        $receipt = null;

        if ($resultCode === 0) {
            $metadata = collect((array) data_get($callback, 'CallbackMetadata.Item', []))
                ->filter(fn ($item): bool => is_array($item))
                ->mapWithKeys(fn (array $item): array => [(string) ($item['Name'] ?? '') => $item['Value'] ?? null]);
            $amount = $metadata->get('Amount');
            $phone = $metadata->get('PhoneNumber');
            $receipt = trim((string) $metadata->get('MpesaReceiptNumber', ''));

            if (
                ! is_numeric($amount)
                || (int) $amount !== (int) round((float) $payment->amount)
                || ! is_numeric($phone)
                || $mpesaService->normalizePhone((string) $phone) !== $mpesaService->normalizePhone($payment->phone)
                || $receipt === ''
            ) {
                return response()->json(['success' => false, 'message' => 'Callback details do not match the payment'], 400);
            }

            try {
                $mpesaService->query($payment);
            } catch (\Exception $exception) {
                report($exception);

                return response()->json(['success' => false, 'message' => 'Payment confirmation is temporarily unavailable'], 503);
            }

            $payment->refresh();
            if ($payment->status !== 'paid') {
                return response()->json(['success' => false, 'message' => 'M-Pesa has not confirmed this payment'], 503);
            }

            $mpesaService->markPaid($payment, $receipt);
        }

        DB::transaction(function () use ($payment, $resultCode, $resultDescription, $payload, $mpesaService): void {
            $lockedPayment = Payment::query()->lockForUpdate()->findOrFail($payment->id);

            if ($resultCode === 0 && $lockedPayment->status === 'paid') {
                $lockedPayment->update(['callback_payload' => $payload]);
                $mpesaService->updateTransaction($lockedPayment, [
                    'status' => 'paid',
                    'mpesa_receipt' => $lockedPayment->mpesa_receipt,
                    'result_code' => $resultCode,
                    'result_description' => $resultDescription,
                    'callback_payload' => $payload,
                    'completed_at' => now(),
                ]);
            } elseif ($lockedPayment->status !== 'paid') {
                $lockedPayment->update([
                    'status' => 'failed',
                    'result_code' => $resultCode,
                    'result_description' => $resultDescription,
                    'callback_payload' => $payload,
                ]);
                $mpesaService->updateTransaction($lockedPayment, [
                    'status' => 'failed',
                    'result_code' => $resultCode,
                    'result_description' => $resultDescription,
                    'callback_payload' => $payload,
                    'completed_at' => now(),
                ]);
            }
        });

        return response()->json(['success' => true]);
    }

    public function queryMpesaPayment(Request $request, Payment $payment, MpesaService $mpesaService): RedirectResponse
    {
        abort_unless($request->user()->role === 'customer' && $request->user()->hasPermission('payments') && $payment->customer_id === $request->user()->id, 403);

        try {
            $response = $mpesaService->query($payment);
        } catch (\Exception $exception) {
            report($exception);

            return back()->withErrors([
                'payment_status' => 'Payment status could not be checked. Please try again shortly.',
            ]);
        }

        $payment->refresh();

        $statusMessage = match ($payment->status) {
            'paid' => 'M-Pesa confirms this payment.',
            'failed' => 'M-Pesa reports this payment failed. You can retry it from this page.',
            default => 'M-Pesa has not confirmed this payment yet. Check again shortly.',
        };

        return back()->with('status', $statusMessage);
    }

    public function retryMpesaPayment(Request $request, Payment $payment, MpesaService $mpesaService): RedirectResponse
    {
        abort_unless($request->user()->role === 'customer' && $request->user()->hasPermission('payments') && $payment->customer_id === $request->user()->id, 403);
        abort_unless($payment->status === 'failed', 409);

        $data = $request->validate([
            'phone' => ['nullable', 'string', 'max:30', 'regex:/^(?:(?:\\+?254)|0)?[17]\\d{8}$/'],
        ]);
        $orderIds = $payment->order_ids ?? ($payment->order_id ? [$payment->order_id] : []);
        $orders = Order::query()
            ->where('customer_id', $request->user()->id)
            ->whereIn('id', $orderIds)
            ->where('status', '!=', 'cancelled')
            ->where('payment_status', '!=', 'paid')
            ->get();

        if ($orderIds === [] || $orders->count() !== count(array_unique($orderIds))) {
            return back()->withErrors([
                'payment_phone' => 'This order can no longer be paid. Refresh your orders and contact support if needed.',
            ]);
        }

        $retryPayment = Payment::create([
            'customer_id' => $request->user()->id,
            'order_id' => count($orderIds) === 1 ? $orderIds[0] : null,
            'order_ids' => array_values(array_unique($orderIds)),
            'provider' => 'mpesa',
            'amount' => $payment->amount,
            'phone' => trim($data['phone'] ?? $payment->phone),
            'status' => 'pending',
        ]);

        try {
            $mpesaService->initiate($retryPayment);
        } catch (\Exception $exception) {
            $retryPayment->update([
                'status' => 'failed',
                'result_description' => 'M-Pesa initiation failed.',
            ]);
            report($exception);

            return back()->withErrors([
                'payment_phone' => 'M-Pesa is temporarily unavailable. Please try again or choose pay on delivery with a new order.',
            ]);
        }

        return back()->with('status', 'Check your phone and enter your M-Pesa PIN to complete the payment.');
    }

    public function cancelOrder(Request $request, Order $order, ChangeOrderStatus $changeOrderStatus): RedirectResponse
    {
        abort_unless($request->user()->role === 'customer' && $request->user()->status === 'active' && $request->user()->hasPermission('ordering'), 403);

        $changeOrderStatus->handle($request->user(), $order, 'cancelled');

        return to_route('dashboard')->with('status', 'Order cancelled and inventory restored.');
    }
}
