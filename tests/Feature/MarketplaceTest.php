<?php

namespace Tests\Feature;

use App\Models\Artisan;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\PendingOrderPayment;
use App\Models\Payout;
use App\Models\Product;
use App\Models\User;
use App\Services\MarketplaceService;
use App\Services\Payments\FedaPayGateway;
use App\Services\Payments\PaymentGateway;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MarketplaceTest extends TestCase
{
    use RefreshDatabase;

    private function makeProduct(array $overrides = []): Product
    {
        $owner = User::factory()->create(['role' => 'artisan']);
        $artisan = Artisan::factory()->create([
            'user_id' => $owner->id,
            'status' => 'published',
        ]);

        return Product::create(array_merge([
            'artisan_id' => $artisan->id,
            'name' => 'Canari décoratif',
            'description' => 'Canari modelé main.',
            'category' => 'Poterie',
            'price' => 15000,
            'stock' => 5,
            'is_available' => true,
            'is_featured' => false,
        ], $overrides));
    }

    private function makeOrder(Product $product, int $quantity = 2): Order
    {
        return app(MarketplaceService::class)->createOrder($product, [
            'customer_name' => 'Awa Soglo',
            'customer_email' => 'awa@example.test',
            'customer_phone' => '+22997000000',
            'shipping_address' => 'Cotonou, Bénin',
            'quantity' => $quantity,
        ]);
    }

    private function fakeGateway(string $status = 'approved', string $url = 'https://pay.fedapay.test/checkout'): object
    {
        $gateway = new class($status, $url) implements PaymentGateway {
            public function __construct(public string $status, public string $url)
            {
            }

            public function name(): string
            {
                return 'fedapay';
            }

            public function createPayment(array $data): array
            {
                return [
                    'transaction_id' => 'tx_mkt_123',
                    'payment_url' => $this->url,
                ];
            }

            public function retrievePayment(string $transactionId): array
            {
                return ['status' => $this->status];
            }
        };

        $this->app->instance(FedaPayGateway::class, $gateway);

        return $gateway;
    }

    private function signedHeaders(string $payload, string $secret = 'whsec_test'): array
    {
        $timestamp = time();
        $signature = hash_hmac('sha256', "{$timestamp}.{$payload}", $secret);

        return [
            'CONTENT_TYPE' => 'application/json',
            'HTTP_X_FEDAPAY_SIGNATURE' => "t={$timestamp},s={$signature}",
        ];
    }

    public function test_marketplace_lists_and_shows_available_products(): void
    {
        $product = $this->makeProduct();
        $hidden = $this->makeProduct(['name' => 'Produit caché', 'is_available' => false]);

        $this->get(route('marketplace.index'))
            ->assertOk()
            ->assertSee($product->name)
            ->assertDontSee($hidden->name);

        $this->get(route('marketplace.show', $product))
            ->assertOk()
            ->assertSee($product->name)
            ->assertSee('15 000');

        $this->get(route('marketplace.show', $hidden))->assertNotFound();
    }

    public function test_checkout_creates_order_with_commission(): void
    {
        $product = $this->makeProduct(['price' => 15000, 'stock' => 5]);

        $response = $this->post(route('marketplace.store', $product), [
            'customer_name' => 'Awa Soglo',
            'customer_email' => 'awa@example.test',
            'customer_phone' => '+22997000000',
            'shipping_address' => 'Cotonou, Bénin',
            'quantity' => 2,
            'notes' => 'Livraison le matin',
        ]);

        $order = Order::firstOrFail();

        $response->assertRedirect(route('marketplace.order', $order->public_token));

        $this->assertSame('pending', $order->status);
        $this->assertSame('pending', $order->payment_status);
        $this->assertSame('30000.00', $order->subtotal);
        $this->assertSame('1500.00', $order->commission_amount);
        $this->assertSame('28500.00', $order->artisan_total);
        $this->assertSame('30000.00', $order->total_amount);

        $item = OrderItem::firstOrFail();
        $this->assertSame(2, $item->quantity);
        $this->assertSame('30000.00', $item->line_total);
        $this->assertSame('1500.00', $item->commission_amount);
        $this->assertSame('28500.00', $item->artisan_amount);

        $this->get(route('marketplace.order', $order->public_token))
            ->assertOk()
            ->assertSee($order->reference);
    }

    public function test_pay_then_callback_settles_order_once(): void
    {
        $product = $this->makeProduct(['stock' => 5]);
        $order = $this->makeOrder($product, 2);
        $gateway = $this->fakeGateway('pending');

        $this->post(route('marketplace.pay', $order->public_token))
            ->assertRedirect('https://pay.fedapay.test/checkout');

        $order->refresh();
        $this->assertSame('tx_mkt_123', $order->fedapay_transaction_id);
        $this->assertDatabaseHas('pending_order_payments', [
            'order_id' => $order->id,
            'fedapay_transaction_id' => 'tx_mkt_123',
            'status' => 'pending',
        ]);

        $gateway->status = 'approved';

        $this->get(route('marketplace.payment.callback', ['id' => 'tx_mkt_123']))
            ->assertRedirect(route('marketplace.order', $order->public_token));

        $order->refresh();
        $this->assertSame('paid', $order->payment_status);
        $this->assertSame('paid', $order->status);
        $this->assertSame(3, $product->fresh()->stock);
        $this->assertDatabaseHas('payouts', [
            'order_id' => $order->id,
            'artisan_id' => $product->artisan_id,
            'amount' => 28500.00,
            'commission_amount' => 1500.00,
            'status' => 'pending',
        ]);
        $this->assertDatabaseHas('pending_order_payments', [
            'order_id' => $order->id,
            'status' => 'completed',
        ]);

        // Rejeu du callback : aucun double reversement ni double décrément.
        $this->get(route('marketplace.payment.callback', ['id' => 'tx_mkt_123']))
            ->assertRedirect(route('marketplace.order', $order->public_token));

        $this->assertSame(1, Payout::where('order_id', $order->id)->count());
        $this->assertSame(3, $product->fresh()->stock);
    }

    public function test_approved_webhook_settles_marketplace_order_idempotently(): void
    {
        config(['services.fedapay.webhook_secret' => 'whsec_test']);

        $product = $this->makeProduct(['stock' => 5]);
        $order = $this->makeOrder($product, 1);
        $order->update(['fedapay_transaction_id' => 'tx_mkt_wh']);
        PendingOrderPayment::create([
            'order_id' => $order->id,
            'fedapay_transaction_id' => 'tx_mkt_wh',
            'status' => 'pending',
        ]);

        $payload = json_encode([
            'name' => 'transaction.approved',
            'object' => ['id' => 'tx_mkt_wh'],
        ]);
        $headers = $this->signedHeaders($payload);

        $this->call('POST', route('fedapay.webhook'), [], [], [], $headers, $payload)->assertOk();

        $order->refresh();
        $this->assertSame('paid', $order->payment_status);
        $this->assertSame(4, $product->fresh()->stock);
        $this->assertSame(1, Payout::where('order_id', $order->id)->count());
        $this->assertDatabaseMissing('reservation_requests', ['fedapay_transaction_id' => 'tx_mkt_wh']);

        $this->call('POST', route('fedapay.webhook'), [], [], [], $headers, $payload)->assertOk();

        $this->assertSame(1, Payout::where('order_id', $order->id)->count());
        $this->assertSame(4, $product->fresh()->stock);
    }

    public function test_declined_webhook_cancels_order(): void
    {
        config(['services.fedapay.webhook_secret' => 'whsec_test']);

        $product = $this->makeProduct();
        $order = $this->makeOrder($product, 1);
        $order->update(['fedapay_transaction_id' => 'tx_mkt_dec']);
        PendingOrderPayment::create([
            'order_id' => $order->id,
            'fedapay_transaction_id' => 'tx_mkt_dec',
            'status' => 'pending',
        ]);

        $payload = json_encode([
            'name' => 'transaction.declined',
            'object' => ['id' => 'tx_mkt_dec'],
        ]);

        $this->call('POST', route('fedapay.webhook'), [], [], [], $this->signedHeaders($payload), $payload)->assertOk();

        $order->refresh();
        $this->assertSame('canceled', $order->status);
        $this->assertSame('failed', $order->payment_status);
        $this->assertSame(0, Payout::where('order_id', $order->id)->count());
        $this->assertDatabaseHas('pending_order_payments', [
            'order_id' => $order->id,
            'status' => 'failed',
        ]);
    }

    public function test_artisan_can_manage_own_products_but_not_others(): void
    {
        $owner = User::factory()->create(['role' => 'artisan']);
        $artisan = Artisan::factory()->create(['user_id' => $owner->id, 'status' => 'published']);
        $other = $this->makeProduct(['name' => 'Produit d\'un autre']);

        $this->actingAs($owner)->get(route('artisan-space.products.index'))->assertOk();

        $this->actingAs($owner)->post(route('artisan-space.products.store'), [
            'name' => 'Bol en céramique',
            'description' => 'Bol tourné main.',
            'category' => 'Poterie',
            'price' => 7000,
            'stock' => 4,
            'is_available' => 1,
        ])->assertRedirect(route('artisan-space.products.index'));

        $product = Product::where('artisan_id', $artisan->id)->firstOrFail();
        $this->assertSame('Bol en céramique', $product->name);
        $this->assertNotEmpty($product->slug);

        $this->actingAs($owner)->patch(route('artisan-space.products.toggle', $product))->assertRedirect();
        $this->assertFalse($product->fresh()->is_available);

        $this->actingAs($owner)->get(route('artisan-space.products.edit', $other))->assertForbidden();
        $this->actingAs($owner)->delete(route('artisan-space.products.destroy', $other))->assertForbidden();
        $this->assertDatabaseHas('products', ['id' => $other->id]);
    }

    public function test_admin_can_access_marketplace_management_pages(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $product = $this->makeProduct();
        $this->makeOrder($product, 1);

        $this->actingAs($admin)->get(route('admin.products.index'))->assertOk()->assertSee($product->name);
        $this->actingAs($admin)->get(route('admin.orders.index'))->assertOk()->assertSee(Order::firstOrFail()->reference);
        $this->actingAs($admin)->get(route('admin.payouts.index'))->assertOk();
        $this->actingAs($admin)->get(route('admin.orders.show', Order::firstOrFail()))->assertOk();
    }
}
