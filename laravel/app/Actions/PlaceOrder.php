<?php

namespace App\Actions;

use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class PlaceOrder
{
    /**
     * @param  array{items: array<int, array{product_id: int, quantity: int|float|string}>, delivery_address: string, payment_method?: string, delivery_mode?: string}  $data
     * @return array<int, Order>
     */
    public function handle(User $customer, array $data): array
    {
        return DB::transaction(function () use ($customer, $data): array {
            $lineItems = [];

            foreach ($data['items'] as $item) {
                $product = Product::whereKey($item['product_id'])->lockForUpdate()->firstOrFail();
                $quantity = (float) $item['quantity'];
                $remaining = (float) $product->quantity_remaining;

                if ($product->status !== 'available') {
                    throw ValidationException::withMessages([
                        'items' => "{$product->name} is not available.",
                    ]);
                }

                if ($product->farm?->status !== 'active' || $product->farm?->producer?->status !== 'active') {
                    throw ValidationException::withMessages([
                        'items' => "{$product->name} is no longer available from an active farm.",
                    ]);
                }

                if (($data['payment_method'] ?? 'pay_on_delivery') === 'mpesa_direct') {
                    $producer = $product->farm->producer;
                    $missingMpesaDetails = ! $producer?->mpesa_account_type
                        || ! $producer?->mpesa_business_number
                        || ! $producer?->mpesa_account_name
                        || ($producer?->mpesa_account_type === 'paybill' && ! $producer?->mpesa_account_number);

                    if ($missingMpesaDetails) {
                        throw ValidationException::withMessages([
                            'payment_method' => "{$product->farm->farm_name} has not set up its M-Pesa payment details. Choose pay on delivery or contact the producer.",
                        ]);
                    }
                }

                if ($quantity > $remaining) {
                    throw ValidationException::withMessages([
                        'items' => "Insufficient stock for {$product->name}. Available: {$remaining} {$product->unit}.",
                    ]);
                }

                $price = (float) $product->price;
                $subtotal = round($price * $quantity, 2);
                $lineItems[] = compact('product', 'quantity', 'price', 'subtotal');
            }

            $orders = [];

            foreach (collect($lineItems)->groupBy(fn (array $line): int => $line['product']->farm_id) as $farmId => $farmItems) {
                $order = Order::create([
                    'customer_id' => $customer->id,
                    'farm_id' => $farmId,
                    'total_amount' => $farmItems->sum('subtotal'),
                    'delivery_address' => trim($data['delivery_address']),
                    'status' => 'pending',
                    'payment_status' => ($data['payment_method'] ?? 'pay_on_delivery') === 'mpesa_direct'
                        ? 'awaiting_producer_confirmation'
                        : 'pay_on_delivery',
                    'payment_method' => $data['payment_method'] ?? 'pay_on_delivery',
                    'payment_phone' => $data['payment_phone'] ?? null,
                    'delivery_mode' => $data['delivery_mode'] ?? 'standard',
                    'delivery_fee' => 0,
                    'delivery_fee_quoted_at' => ($data['delivery_mode'] ?? 'standard') === 'pickup' ? now() : null,
                    'delivery_fee_accepted_at' => ($data['delivery_mode'] ?? 'standard') === 'pickup' ? now() : null,
                ]);

                foreach ($farmItems as $line) {
                    OrderItem::create([
                        'order_id' => $order->id,
                        'product_id' => $line['product']->id,
                        'quantity' => $line['quantity'],
                        'unit_price' => $line['price'],
                        'subtotal' => $line['subtotal'],
                    ]);

                    $product = $line['product'];
                    $product->quantity_sold = (float) $product->quantity_sold + $line['quantity'];
                    $product->quantity_remaining = max(0, (float) $product->quantity_remaining - $line['quantity']);

                    if ($product->quantity_remaining <= 0) {
                        $product->status = 'sold_out';
                    }

                    $product->save();
                }

                $orders[] = $order->load('items.product.farm.producer');
            }

            return $orders;
        });
    }
}
