<?php

namespace Tests\Feature;

use App\Models\Farm;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Mail\Message;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;
use Symfony\Component\Mailer\Exception\TransportException;
use Symfony\Component\Mime\Email;
use Tests\TestCase;

class ProfileAndOrderExportsTest extends TestCase
{
    use RefreshDatabase;

    public function test_customers_can_save_favorites_and_cannot_remove_another_customers_favorite(): void
    {
        $customer = User::factory()->create(['role' => 'customer', 'status' => 'active']);
        $anotherCustomer = User::factory()->create(['role' => 'customer', 'status' => 'active']);
        $producer = User::factory()->create(['role' => 'producer', 'status' => 'active']);
        $farm = Farm::create([
            'producer_id' => $producer->id,
            'farm_name' => 'Favorite Farm',
            'status' => 'active',
        ]);
        $product = Product::create([
            'farm_id' => $farm->id,
            'name' => 'Sweet Corn',
            'category' => 'Vegetables',
            'price' => 80,
            'quantity_posted' => 10,
            'quantity_remaining' => 10,
            'status' => 'available',
        ]);

        $this->actingAs($customer)
            ->post("/dashboard/favorites/{$product->id}")
            ->assertRedirect();
        $this->post("/dashboard/favorites/{$product->id}")
            ->assertRedirect();
        $this->assertDatabaseCount('customer_favorites', 1);

        $this->actingAs($anotherCustomer)
            ->delete("/dashboard/favorites/{$product->id}")
            ->assertRedirect();
        $this->assertDatabaseCount('customer_favorites', 1);

        $this->actingAs($customer)
            ->get('/dashboard')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Dashboards/Customer')
                ->where('favoriteProductIds.0', $product->id)
            );
    }

    public function test_customer_can_email_a_producer_about_a_direct_product_order(): void
    {
        $customer = User::factory()->create(['role' => 'customer', 'status' => 'active']);
        $producer = User::factory()->create(['role' => 'producer', 'status' => 'active']);
        $farm = Farm::create([
            'producer_id' => $producer->id,
            'farm_name' => 'Direct Order Farm',
            'status' => 'active',
        ]);
        $product = Product::create([
            'farm_id' => $farm->id,
            'name' => 'Fresh Avocados',
            'category' => 'Fruit',
            'price' => 100,
            'quantity_posted' => 20,
            'quantity_remaining' => 20,
            'status' => 'available',
        ]);

        Mail::shouldReceive('raw')
            ->once()
            ->withArgs(function (string $body, callable $configure) use ($customer, $producer): bool {
                $email = new Email;
                $configure(new Message($email));

                $this->assertStringContainsString('quantity: 4', $body);
                $this->assertStringContainsString('I would like to order four crates.', $body);
                $this->assertSame([$producer->email], array_map(fn ($address) => $address->getAddress(), $email->getTo()));
                $this->assertSame($customer->email, $email->getReplyTo()[0]->getAddress());

                return true;
            });

        $this->actingAs($customer)
            ->post("/dashboard/producers/{$producer->id}/inquiries", [
                'product_id' => $product->id,
                'quantity' => 4,
                'message' => 'I would like to order four crates.',
            ])
            ->assertRedirect('/dashboard')
            ->assertSessionHas('status', 'Your order inquiry was emailed to the producer and saved in Messages.');

        $this->assertDatabaseHas('direct_messages', [
            'sender_id' => $customer->id,
            'body' => "Direct order inquiry for Fresh Avocados (quantity: 4):\n\nI would like to order four crates.",
        ]);
        $this->assertDatabaseHas('conversations', [
            'customer_id' => $customer->id,
            'producer_id' => $producer->id,
        ]);
    }

    public function test_direct_order_inquiry_remains_in_messages_when_email_delivery_fails(): void
    {
        $customer = User::factory()->create(['role' => 'customer', 'status' => 'active']);
        $producer = User::factory()->create(['role' => 'producer', 'status' => 'active']);
        Farm::create([
            'producer_id' => $producer->id,
            'farm_name' => 'Email Fallback Farm',
            'status' => 'active',
        ]);

        Mail::shouldReceive('raw')
            ->once()
            ->andThrow(new TransportException('Mail transport unavailable.'));

        $this->actingAs($customer)
            ->post("/dashboard/producers/{$producer->id}/inquiries", [
                'message' => 'Please contact me about ordering directly.',
            ])
            ->assertRedirect('/dashboard')
            ->assertSessionHas('status', 'Your inquiry was saved in Messages, but the producer email notification could not be delivered. Please follow up in Messages.');

        $this->assertDatabaseHas('direct_messages', [
            'sender_id' => $customer->id,
            'body' => "Direct farm order inquiry:\n\nPlease contact me about ordering directly.",
        ]);
    }

    public function test_customer_can_review_a_producer_after_delivery_and_update_the_review(): void
    {
        $customer = User::factory()->create(['role' => 'customer', 'status' => 'active']);
        $otherCustomer = User::factory()->create(['role' => 'customer', 'status' => 'active']);
        $producer = User::factory()->create(['role' => 'producer', 'status' => 'active']);
        $farm = Farm::create([
            'producer_id' => $producer->id,
            'farm_name' => 'Review Farm',
            'status' => 'active',
        ]);
        $product = Product::create([
            'farm_id' => $farm->id,
            'name' => 'Fresh Beans',
            'category' => 'Vegetables',
            'price' => 40,
            'quantity_posted' => 10,
            'quantity_remaining' => 9,
            'status' => 'available',
        ]);
        $order = Order::create([
            'customer_id' => $customer->id,
            'farm_id' => $farm->id,
            'total_amount' => 40,
            'status' => 'pending',
        ]);
        OrderItem::create([
            'order_id' => $order->id,
            'product_id' => $product->id,
            'quantity' => 1,
            'unit_price' => 40,
            'subtotal' => 40,
        ]);

        $this->actingAs($customer)
            ->post("/dashboard/orders/{$order->id}/review", ['rating' => 5, 'comment' => 'Excellent service and fresh produce.'])
            ->assertStatus(409);

        $order->update(['status' => 'delivered']);
        $this->actingAs($customer)
            ->post("/dashboard/orders/{$order->id}/review", ['rating' => 5, 'comment' => 'Excellent service and fresh produce.'])
            ->assertRedirect();
        $this->assertDatabaseHas('service_reviews', [
            'order_id' => $order->id,
            'customer_id' => $customer->id,
            'producer_id' => $producer->id,
            'rating' => 5,
        ]);

        $this->actingAs($otherCustomer)
            ->post("/dashboard/orders/{$order->id}/review", ['rating' => 1, 'comment' => 'This is not my order.'])
            ->assertNotFound();

        $this->actingAs($customer)
            ->post("/dashboard/orders/{$order->id}/review", ['rating' => 4, 'comment' => 'Good service and quality produce.'])
            ->assertRedirect();
        $this->assertDatabaseCount('service_reviews', 1);
        $this->assertDatabaseHas('service_reviews', [
            'order_id' => $order->id,
            'rating' => 4,
            'comment' => 'Good service and quality produce.',
        ]);

        $this->actingAs($producer)
            ->get('/dashboard')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('stats.average_rating', 4)
                ->where('stats.review_count', 1)
                ->where('reviews.0.order_id', $order->id)
            );

        $this->actingAs($customer)
            ->get('/dashboard')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('orders.0.service_review.rating', 4)
                ->where('products.0.producer_rating', 4)
                ->where('products.0.producer_review_count', 1)
            );
    }

    public function test_producer_dashboard_supplies_sales_and_inventory_analytics(): void
    {
        $customer = User::factory()->create(['role' => 'customer', 'status' => 'active']);
        $producer = User::factory()->create(['role' => 'producer', 'status' => 'active']);
        $farm = Farm::create([
            'producer_id' => $producer->id,
            'farm_name' => 'Analytics Farm',
            'status' => 'active',
        ]);
        $product = Product::create([
            'farm_id' => $farm->id,
            'name' => 'Spinach',
            'category' => 'Vegetables',
            'price' => 25,
            'quantity_posted' => 10,
            'quantity_remaining' => 10,
            'status' => 'available',
        ]);
        $order = Order::create([
            'customer_id' => $customer->id,
            'farm_id' => $farm->id,
            'total_amount' => 50,
            'status' => 'confirmed',
        ]);
        OrderItem::create([
            'order_id' => $order->id,
            'product_id' => $product->id,
            'quantity' => 2,
            'unit_price' => 25,
            'subtotal' => 50,
        ]);

        $this->actingAs($producer)
            ->get('/dashboard')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Dashboards/Producer')
                ->has('analyticsByDay', 90)
                ->where('analyticsByDay.89.orders', 1)
                ->where('analyticsByDay.89.revenue', 50)
            );
    }

    public function test_user_can_update_profile_and_upload_a_photo(): void
    {
        Storage::fake('public');
        $user = User::factory()->create(['role' => 'producer', 'status' => 'active']);
        $photo = base64_decode(
            'iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8/x8AAwMCAO+/rN8AAAAASUVORK5CYII=',
            true,
        );
        $this->assertNotFalse($photo);

        $this->actingAs($user)->put('/dashboard/profile', [
            'full_name' => 'Amina Farm',
            'username' => 'GreenValley',
            'phone' => '0712345678',
            'profile_photo' => UploadedFile::fake()->createWithContent('profile.png', $photo),
            'mpesa_account_type' => 'paybill',
            'mpesa_business_number' => '123456',
            'mpesa_account_number' => 'FARM-001',
            'mpesa_account_name' => 'Amina Farm',
        ])->assertRedirect();

        $user->refresh();
        $this->assertSame('greenvalley', $user->username);
        $this->assertSame('Amina Farm', $user->full_name);
        $this->assertSame('paybill', $user->mpesa_account_type);
        $this->assertSame('FARM-001', $user->mpesa_account_number);
        $this->assertNotNull($user->profile_photo_path);
        Storage::disk('public')->assertExists($user->profile_photo_path);
    }

    public function test_profile_photo_storage_failure_is_reported_without_updating_the_profile(): void
    {
        $user = User::factory()->create(['role' => 'producer', 'status' => 'active']);
        $originalName = $user->full_name;
        $photo = base64_decode(
            'iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8/x8AAwMCAO+/rN8AAAAASUVORK5CYII=',
            true,
        );
        $filesystem = \Mockery::mock();
        $filesystem->shouldReceive('putFileAs')->once()->andReturn(false);
        Storage::shouldReceive('disk')->once()->with('public')->andReturn($filesystem);

        $this->actingAs($user)->put('/dashboard/profile', [
            'full_name' => 'Updated Name',
            'profile_photo' => UploadedFile::fake()->createWithContent('profile.png', $photo),
        ])->assertSessionHasErrors([
            'profile_photo' => 'The photo could not be saved. Check storage availability and try again.',
        ]);

        $this->assertSame($originalName, $user->fresh()->full_name);
        $this->assertNull($user->fresh()->profile_photo_path);
    }

    public function test_product_photo_storage_failure_is_reported_without_creating_a_listing(): void
    {
        $producer = User::factory()->create(['role' => 'producer', 'status' => 'active']);
        $farm = $producer->farms()->create(['farm_name' => 'Upload Farm', 'status' => 'active']);
        $photo = base64_decode(
            'iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8/x8AAwMCAO+/rN8AAAAASUVORK5CYII=',
            true,
        );
        $filesystem = \Mockery::mock();
        $filesystem->shouldReceive('putFileAs')->once()->andReturn(false);
        Storage::shouldReceive('disk')->once()->with('public')->andReturn($filesystem);

        $this->actingAs($producer)->post('/dashboard/products', [
            'farm_id' => $farm->id,
            'name' => 'Tomatoes',
            'category' => 'Vegetables',
            'price' => 80,
            'quantity_posted' => 5,
            'image' => UploadedFile::fake()->createWithContent('tomatoes.png', $photo),
        ])->assertSessionHasErrors([
            'image' => 'The product photo could not be saved. Check storage availability and try again.',
        ]);

        $this->assertDatabaseMissing('products', ['farm_id' => $farm->id, 'name' => 'Tomatoes']);
    }

    public function test_username_uniqueness_is_case_insensitive_after_normalization(): void
    {
        $owner = User::factory()->create(['username' => 'greengrower']);
        $user = User::factory()->create(['role' => 'customer', 'status' => 'active']);

        $this->actingAs($user)->put('/dashboard/profile', [
            'full_name' => $user->full_name,
            'username' => 'GreenGrower',
        ])->assertSessionHasErrors('username');

        $this->assertDatabaseHas('users', ['id' => $owner->id, 'username' => 'greengrower']);
    }

    public function test_customer_profile_update_does_not_send_producer_payment_fields(): void
    {
        $customer = User::factory()->create(['role' => 'customer', 'status' => 'active']);

        $this->actingAs($customer)->put('/dashboard/profile', [
            'full_name' => 'Customer Name',
            'username' => 'freshbuyer',
            'phone' => '0712345678',
        ])->assertRedirect();

        $this->assertDatabaseHas('users', [
            'id' => $customer->id,
            'full_name' => 'Customer Name',
            'username' => 'freshbuyer',
            'mpesa_account_type' => null,
        ]);
    }

    public function test_mpesa_orders_require_complete_producer_details_and_can_be_confirmed(): void
    {
        $customer = User::factory()->create(['role' => 'customer', 'status' => 'active']);
        $producer = User::factory()->create([
            'role' => 'producer',
            'status' => 'active',
            'mpesa_account_type' => 'paybill',
            'mpesa_business_number' => '123456',
            'mpesa_account_number' => 'FARM-001',
        ]);
        $farm = Farm::create([
            'producer_id' => $producer->id,
            'farm_name' => 'Test Farm',
            'status' => 'active',
        ]);
        $product = Product::create([
            'farm_id' => $farm->id,
            'name' => 'Tomatoes',
            'category' => 'Vegetables',
            'price' => 80,
            'quantity_posted' => 20,
            'quantity_remaining' => 20,
            'status' => 'available',
        ]);

        $checkout = [
            'items' => [['product_id' => $product->id, 'quantity' => 2]],
            'delivery_address' => 'Nairobi',
            'payment_method' => 'mpesa_direct',
            'delivery_mode' => 'express',
        ];
        $this->actingAs($customer)
            ->post('/dashboard/orders', $checkout)
            ->assertSessionHasErrors('payment_method');
        $this->assertDatabaseCount('orders', 0);

        $producer->update(['mpesa_account_name' => 'Test Farm']);
        $this->post('/dashboard/orders', $checkout)->assertRedirect();

        $order = Order::query()->latest('id')->firstOrFail();
        $this->assertSame('awaiting_producer_confirmation', $order->payment_status);
        $this->assertSame('express', $order->delivery_mode);
        $this->actingAs($producer)
            ->post("/dashboard/orders/{$order->id}/status", ['status' => 'confirmed'])
            ->assertSessionHasErrors('status');
        $this->post("/dashboard/orders/{$order->id}/status", ['delivery_fee' => '65'])
            ->assertRedirect();

        $this->actingAs($customer)
            ->post("/dashboard/orders/{$order->id}/payment-reference", ['reference' => 'ab123cd9'])
            ->assertSessionHasErrors('reference');
        $this->post("/dashboard/orders/{$order->id}/delivery-quote/accept")
            ->assertRedirect();
        $this->assertNotNull($order->fresh()->delivery_fee_accepted_at);

        $this->actingAs($producer)
            ->post("/dashboard/orders/{$order->id}/status", ['delivery_fee' => '75'])
            ->assertRedirect();
        $this->assertNull($order->fresh()->delivery_fee_accepted_at);

        $this->actingAs($customer)
            ->post("/dashboard/orders/{$order->id}/payment-reference", ['reference' => 'ab123cd9'])
            ->assertSessionHasErrors('reference');
        $this->post("/dashboard/orders/{$order->id}/delivery-quote/accept")
            ->assertRedirect();
        $this->post("/dashboard/orders/{$order->id}/payment-reference", ['reference' => 'ab123cd9'])
            ->assertRedirect();
        $this->assertDatabaseHas('orders', [
            'id' => $order->id,
            'manual_payment_reference' => 'AB123CD9',
            'payment_status' => 'awaiting_producer_confirmation',
        ]);

        $this->actingAs($producer)
            ->post("/dashboard/orders/{$order->id}/status", ['status' => 'confirmed'])
            ->assertRedirect();
        $this->assertDatabaseHas('orders', [
            'id' => $order->id,
            'status' => 'confirmed',
        ]);

        $this->actingAs($producer)
            ->post("/dashboard/orders/{$order->id}/status", ['delivery_fee' => '80'])
            ->assertSessionHasErrors('delivery_fee');
        $this->assertSame(75.0, (float) $order->fresh()->delivery_fee);

        $acceptedAt = $order->fresh()->delivery_fee_accepted_at;
        $quotedAt = $order->fresh()->delivery_fee_quoted_at;
        $this->actingAs($producer)
            ->post("/dashboard/orders/{$order->id}/status", [
                'delivery_fee' => '75',
                'courier_name' => 'Swift Courier',
                'tracking_number' => 'TRACK-123',
            ])
            ->assertRedirect();
        $this->assertEquals($quotedAt, $order->fresh()->delivery_fee_quoted_at);
        $this->assertEquals($acceptedAt, $order->fresh()->delivery_fee_accepted_at);
        $this->assertSame('Swift Courier', $order->fresh()->courier_name);
        $this->assertSame('TRACK-123', $order->fresh()->tracking_number);

        $this->actingAs($producer)->post("/dashboard/orders/{$order->id}/payment-confirmation")
            ->assertRedirect();
        $this->assertDatabaseHas('orders', [
            'id' => $order->id,
            'payment_status' => 'paid',
        ]);
    }

    public function test_pickup_checkout_has_an_accepted_zero_delivery_fee(): void
    {
        $customer = User::factory()->create(['role' => 'customer', 'status' => 'active']);
        $producer = User::factory()->create([
            'role' => 'producer',
            'status' => 'active',
            'mpesa_account_type' => 'till',
            'mpesa_business_number' => '123456',
            'mpesa_account_name' => 'Pickup Farm',
        ]);
        $farm = Farm::create([
            'producer_id' => $producer->id,
            'farm_name' => 'Pickup Farm',
            'status' => 'active',
        ]);
        $product = Product::create([
            'farm_id' => $farm->id,
            'name' => 'Pumpkin',
            'category' => 'Vegetables',
            'price' => 80,
            'quantity_posted' => 5,
            'quantity_remaining' => 5,
            'status' => 'available',
        ]);

        $this->actingAs($customer)
            ->post('/dashboard/orders', [
                'items' => [['product_id' => $product->id, 'quantity' => 1]],
                'delivery_address' => 'Farm pickup',
                'payment_method' => 'mpesa_direct',
                'delivery_mode' => 'pickup',
            ])
            ->assertRedirect();

        $order = Order::query()->latest('id')->firstOrFail();
        $this->assertSame(0.0, (float) $order->delivery_fee);
        $this->assertNotNull($order->delivery_fee_quoted_at);
        $this->assertNotNull($order->delivery_fee_accepted_at);
    }

    public function test_mpesa_payment_references_are_unique_after_case_normalization(): void
    {
        $customer = User::factory()->create(['role' => 'customer', 'status' => 'active']);
        $producer = User::factory()->create(['role' => 'producer', 'status' => 'active']);
        $farm = Farm::create(['producer_id' => $producer->id, 'farm_name' => 'Reference Farm']);
        $firstOrder = Order::create([
            'customer_id' => $customer->id,
            'farm_id' => $farm->id,
            'total_amount' => 10,
            'payment_method' => 'mpesa_direct',
            'manual_payment_reference' => 'AB123CD9',
        ]);
        $secondOrder = Order::create([
            'customer_id' => $customer->id,
            'farm_id' => $farm->id,
            'total_amount' => 10,
            'payment_method' => 'mpesa_direct',
        ]);

        $this->actingAs($customer)
            ->post("/dashboard/orders/{$secondOrder->id}/payment-reference", ['reference' => 'ab123cd9'])
            ->assertSessionHasErrors('reference');

        $this->assertDatabaseHas('orders', [
            'id' => $firstOrder->id,
            'manual_payment_reference' => 'AB123CD9',
        ]);
    }

    public function test_producer_delivery_quote_can_be_zero_and_is_distinguished_from_pending(): void
    {
        $customer = User::factory()->create(['role' => 'customer', 'status' => 'active']);
        $producer = User::factory()->create(['role' => 'producer', 'status' => 'active']);
        $farm = Farm::create(['producer_id' => $producer->id, 'farm_name' => 'Delivery Farm']);
        $product = Product::create([
            'farm_id' => $farm->id,
            'name' => 'Kale',
            'category' => 'Vegetables',
            'price' => 20,
            'quantity_posted' => 5,
            'quantity_remaining' => 5,
        ]);
        $order = Order::create([
            'customer_id' => $customer->id,
            'farm_id' => $farm->id,
            'total_amount' => 20,
            'payment_method' => 'pay_on_delivery',
        ]);
        OrderItem::create([
            'order_id' => $order->id,
            'product_id' => $product->id,
            'quantity' => 1,
            'unit_price' => 20,
            'subtotal' => 20,
        ]);

        $this->actingAs($producer)
            ->post("/dashboard/orders/{$order->id}/status", ['delivery_fee' => '0'])
            ->assertRedirect();

        $this->assertDatabaseHas('orders', [
            'id' => $order->id,
            'delivery_fee' => 0,
        ]);
        $this->assertNotNull($order->fresh()->delivery_fee_quoted_at);
    }

    public function test_receipts_and_reports_are_available_only_to_order_participants(): void
    {
        $customer = User::factory()->create(['role' => 'customer', 'status' => 'active']);
        $otherCustomer = User::factory()->create(['role' => 'customer', 'status' => 'active']);
        $producer = User::factory()->create(['role' => 'producer', 'status' => 'active']);
        $farm = Farm::create(['producer_id' => $producer->id, 'farm_name' => 'Report Farm']);
        $product = Product::create([
            'farm_id' => $farm->id,
            'name' => 'Carrots',
            'category' => 'Vegetables',
            'price' => 30,
            'quantity_posted' => 10,
            'quantity_remaining' => 10,
        ]);
        $order = Order::create([
            'customer_id' => $customer->id,
            'farm_id' => $farm->id,
            'total_amount' => 30,
            'payment_method' => 'mpesa_direct',
        ]);
        OrderItem::create([
            'order_id' => $order->id,
            'product_id' => $product->id,
            'quantity' => 1,
            'unit_price' => 30,
            'subtotal' => 30,
        ]);

        $this->actingAs($customer)
            ->get("/dashboard/orders/{$order->id}/receipt")
            ->assertOk()
            ->assertHeader('content-type', 'application/pdf')
            ->assertSee('%PDF', false);

        $this->actingAs($otherCustomer)
            ->get("/dashboard/orders/{$order->id}/receipt")
            ->assertNotFound();

        $today = now()->toDateString();
        $this->actingAs($customer)
            ->get("/dashboard/reports/pdf?from={$today}&to={$today}")
            ->assertOk()
            ->assertHeader('content-type', 'application/pdf');

        $this->actingAs($producer)
            ->get("/dashboard/reports/xlsx?from={$today}&to={$today}")
            ->assertOk()
            ->assertHeader('content-type', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet')
            ->assertHeader('content-disposition');
    }
}
