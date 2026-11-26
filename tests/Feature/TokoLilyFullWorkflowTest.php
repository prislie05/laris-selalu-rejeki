<?php

namespace Tests\Feature;

use App\Models\AuditLog;
use App\Models\FinancialLedger;
use App\Models\Order;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class TokoLilyFullWorkflowTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
    }

    /**
     * Test User Registration and Auto Login.
     */
    public function test_user_can_register_and_get_token(): void
    {
        $response = $this->postJson('/api/v1/auth/register', [
            'name' => 'Budi Santoso',
            'email' => 'budi@example.com',
            'password' => 'password123',
            'password_confirmation' => 'password123',
            'phone' => '081234567899',
        ]);

        $response->assertStatus(201)
            ->assertJson([
                'status' => 'success',
                'message' => 'Registrasi berhasil.',
            ])
            ->assertJsonStructure([
                'data' => [
                    'user' => ['id', 'name', 'email', 'role'],
                    'token',
                ],
            ]);

        $this->assertDatabaseHas('users', [
            'email' => 'budi@example.com',
            'role' => 'user',
        ]);

        // Audit log should be recorded
        $this->assertDatabaseHas('audit_logs', [
            'action' => 'LOGIN',
        ]);
    }

    /**
     * Test Login for Seeded Admin, Seller, and User.
     */
    public function test_seeded_accounts_can_login(): void
    {
        $response = $this->postJson('/api/v1/auth/login', [
            'email' => 'admin@tokolily.com',
            'password' => 'password',
        ]);

        $response->assertStatus(200)
            ->assertJson([
                'status' => 'success',
            ])
            ->assertJsonPath('data.user.role', 'admin');
    }

    /**
     * Test Products Catalog and Out-of-Stock Flag.
     */
    public function test_product_catalog_listing(): void
    {
        $response = $this->getJson('/api/v1/products');

        $response->assertStatus(200)
            ->assertJsonStructure([
                'data' => [
                    'products',
                    'pagination',
                ],
            ]);

        // Thinnest stock endpoint
        $thinResponse = $this->getJson('/api/v1/products/thinnest-stock');
        $thinResponse->assertStatus(200)
            ->assertJsonStructure([
                'data' => ['products'],
            ]);
    }

    /**
     * Test User Cart and Out-of-Stock Validation.
     */
    public function test_cart_operations_and_out_of_stock_validation(): void
    {
        $user = User::where('email', 'user@tokolily.com')->first();
        $token = $user->createToken('test-token')->plainTextToken;

        $inStockProduct = Product::where('stock', '>', 5)->first();
        $outOfStockProduct = Product::where('stock', 0)->first();

        // 1. Add valid product to cart
        $addResponse = $this->withHeader('Authorization', "Bearer {$token}")
            ->postJson('/api/v1/cart/items', [
                'product_id' => $inStockProduct->id,
                'quantity' => 2,
            ]);

        $addResponse->assertStatus(201);

        // 2. Add out-of-stock product should fail
        $failResponse = $this->withHeader('Authorization', "Bearer {$token}")
            ->postJson('/api/v1/cart/items', [
                'product_id' => $outOfStockProduct->id,
                'quantity' => 1,
            ]);

        $failResponse->assertStatus(422);
    }

    /**
     * Test User Checkout with DB Transaction and Financial Ledger.
     */
    public function test_user_checkout_transaction(): void
    {
        $user = User::where('email', 'user@tokolily.com')->first();
        $token = $user->createToken('test-token')->plainTextToken;

        $product = Product::where('stock', '>=', 5)->first();
        $initialStock = $product->stock;

        // Add to cart
        $this->withHeader('Authorization', "Bearer {$token}")
            ->postJson('/api/v1/cart/items', [
                'product_id' => $product->id,
                'quantity' => 2,
            ]);

        // Checkout
        $checkoutResponse = $this->withHeader('Authorization', "Bearer {$token}")
            ->postJson('/api/v1/orders/checkout', [
                'payment_method' => 'qris',
            ]);

        $checkoutResponse->assertStatus(201)
            ->assertJson([
                'status' => 'success',
            ]);

        // Verify stock decremented
        $product->refresh();
        $this->assertEquals($initialStock - 2, $product->stock);

        // Verify order created and defaults to unpaid (pending / belum lunas)
        $order = Order::where('user_id', $user->id)->latest()->first();
        $this->assertNotNull($order);
        $this->assertEquals('pending', $order->status);
        $this->assertNull($order->paid_at);

        // Financial ledger income MUST NOT be recorded until seller settles the order
        $this->assertDatabaseMissing('financial_ledgers', [
            'order_id' => $order->id,
        ]);

        // Non-seller (user/admin) cannot mark order as paid
        $this->withHeader('Authorization', "Bearer {$token}")
            ->postJson("/api/v1/orders/{$order->id}/mark-paid")
            ->assertStatus(403);

        // Reset resolved Sanctum guard before switching Bearer token in the same test
        $this->app['auth']->forgetGuards();

        // Seller settles (melunaskan) the order
        $seller = User::where('email', 'seller@tokolily.com')->first();
        $sellerToken = $seller->createToken('seller-token')->plainTextToken;

        $markPaidResponse = $this->withHeader('Authorization', "Bearer {$sellerToken}")
            ->postJson("/api/v1/orders/{$order->id}/mark-paid");

        $markPaidResponse->assertStatus(200)
            ->assertJsonPath('data.order.status', 'paid')
            ->assertJsonPath('data.order.status_label', 'LUNAS');

        $order->refresh();
        $this->assertEquals('paid', $order->status);
        $this->assertNotNull($order->paid_at);
        $this->assertEquals($seller->id, $order->seller_id);

        // Now verify financial ledger income is recorded
        $this->assertDatabaseHas('financial_ledgers', [
            'order_id' => $order->id,
            'type' => 'income',
            'category' => 'Penjualan Etalase',
        ]);
    }

    /**
     * Test Seller POS Cashier with Cash Change Calculation.
     */
    public function test_seller_pos_cashier_transaction(): void
    {
        $seller = User::where('email', 'seller@tokolily.com')->first();
        $token = $seller->createToken('test-token')->plainTextToken;

        $product = Product::where('stock', '>=', 5)->first();
        $initialStock = $product->stock;
        $qty = 2;
        $totalCost = (float) $product->price * $qty;
        $cashGiven = $totalCost + 10000;

        $response = $this->withHeader('Authorization', "Bearer {$token}")
            ->postJson('/api/v1/pos/checkout', [
                'customer_name' => 'Ibu Siti',
                'items' => [
                    [
                        'product_id' => $product->id,
                        'quantity' => $qty,
                    ],
                ],
                'payment_method' => 'cash',
                'cash_received' => $cashGiven,
            ]);

        $response->assertStatus(201)
            ->assertJson([
                'status' => 'success',
            ]);

        // Check stock decremented
        $product->refresh();
        $this->assertEquals($initialStock - $qty, $product->stock);

        // Check change calculation
        $order = Order::where('source', 'pos_cashier')->latest()->first();
        $this->assertEquals(10000, $order->cash_change);
        $this->assertEquals('Ibu Siti', $order->customer_name);

        // Verify Financial Ledger
        $this->assertDatabaseHas('financial_ledgers', [
            'order_id' => $order->id,
            'type' => 'income',
            'category' => 'Penjualan Kasir POS',
        ]);
    }

    /**
     * Test Admin Financial Ledger CRUD and Summary.
     */
    public function test_admin_financial_ledger_crud(): void
    {
        $admin = User::where('email', 'admin@tokolily.com')->first();
        $token = $admin->createToken('test-token')->plainTextToken;

        // 1. Create Expense (Belanja Stok)
        $storeResponse = $this->withHeader('Authorization', "Bearer {$token}")
            ->postJson('/api/v1/admin/financial-ledgers', [
                'type' => 'expense',
                'category' => 'Belanja Stok Barang',
                'amount' => 500000,
                'description' => 'Beli kardus mi instan dan beras',
                'transaction_date' => now()->toDateString(),
            ]);

        $storeResponse->assertStatus(201);
        $ledgerId = $storeResponse->json('data.ledger.id');

        // 2. Summary
        $summaryResponse = $this->withHeader('Authorization', "Bearer {$token}")
            ->getJson('/api/v1/admin/financial-ledgers/summary?period=1_month');

        $summaryResponse->assertStatus(200)
            ->assertJsonStructure([
                'data' => [
                    'total_income',
                    'total_expense',
                    'net_profit',
                ],
            ]);

        // 3. Delete
        $deleteResponse = $this->withHeader('Authorization', "Bearer {$token}")
            ->deleteJson("/api/v1/admin/financial-ledgers/{$ledgerId}");

        $deleteResponse->assertStatus(200);
    }

    /**
     * Test Admin User Management: Ban, Unban, Role Change.
     */
    public function test_admin_user_management(): void
    {
        $admin = User::where('email', 'admin@tokolily.com')->first();
        $token = $admin->createToken('test-token')->plainTextToken;

        $targetUser = User::where('email', 'user@tokolily.com')->first();

        // 1. Ban user
        $banResponse = $this->withHeader('Authorization', "Bearer {$token}")
            ->patchJson("/api/v1/admin/users/{$targetUser->id}/ban");

        $banResponse->assertStatus(200);
        $targetUser->refresh();
        $this->assertTrue($targetUser->is_banned);

        // Banned user should not be able to login
        $bannedLoginResponse = $this->postJson('/api/v1/auth/login', [
            'email' => $targetUser->email,
            'password' => 'password',
        ]);
        $bannedLoginResponse->assertStatus(403);

        // 2. Unban user
        $this->withHeader('Authorization', "Bearer {$token}")
            ->patchJson("/api/v1/admin/users/{$targetUser->id}/ban");
        $targetUser->refresh();
        $this->assertFalse($targetUser->is_banned);

        // 3. Change role
        $roleResponse = $this->withHeader('Authorization', "Bearer {$token}")
            ->patchJson("/api/v1/admin/users/{$targetUser->id}/role", [
                'role' => 'seller',
            ]);
        $roleResponse->assertStatus(200);
        $targetUser->refresh();
        $this->assertEquals('seller', $targetUser->role);
    }

    /**
     * Test Web Blade Views HTTP responses.
     */
    public function test_web_routes_render_successfully(): void
    {
        // 1. Login page includes Google CTA
        $this->get('/login')
            ->assertStatus(200)
            ->assertSee('Masuk dengan Google')
            ->assertSee('/auth/google');

        // 2. Register page includes Google CTA for existing user e-commerce access
        $this->get('/register')
            ->assertStatus(200)
            ->assertSee('Masuk / Daftar dengan Google')
            ->assertSee('intent=register');

        // 3. User Shop (as user)
        $user = User::where('role', 'user')->first();
        $this->actingAs($user)->get('/user/shop')->assertStatus(200);
        $this->actingAs($user)->get('/user/cart')->assertStatus(200);
        $this->actingAs($user)->get('/user/history')->assertStatus(200);

        // 4. Seller Shop (as seller)
        $seller = User::where('role', 'seller')->first();
        $this->actingAs($seller)->get('/seller/shop')->assertStatus(200);
        $this->actingAs($seller)->get('/seller/products')->assertStatus(200);
        $this->actingAs($seller)->get('/seller/history')->assertStatus(200);

        // 5. Admin Revenue & Management (without Restock link)
        $admin = User::where('role', 'admin')->first();
        $this->actingAs($admin)->get('/admin/revenue')->assertStatus(200);
        $this->actingAs($admin)->get('/admin/ledger')->assertStatus(200);
        $this->actingAs($admin)->get('/admin/management')
            ->assertStatus(200)
            ->assertDontSee('Restock')
            ->assertDontSee('seller/products');
    }

    /**
     * Test Web user checkout starts as Belum Lunas and Seller marks it Lunas.
     */
    public function test_web_user_purchase_starts_unpaid_until_seller_marks_paid(): void
    {
        $user = User::where('role', 'user')->first();
        $seller = User::where('role', 'seller')->first();
        $product = Product::where('stock', '>=', 5)->first();

        // User buys directly from shop with cash payment
        $this->actingAs($user)->post('/user/checkout', [
            'product_id' => $product->id,
            'quantity' => 1,
            'payment_method' => 'cash',
        ])->assertRedirect(route('user.history'));

        $order = Order::where('user_id', $user->id)->latest()->first();
        $this->assertNotNull($order);
        $this->assertEquals('pending', $order->status);
        $this->assertNull($order->paid_at);

        // User history displays BELUM LUNAS and Seller history shows BELUM LUNAS + Lunaskan action
        $this->actingAs($user)->get('/user/history')
            ->assertStatus(200)
            ->assertSee('BELUM LUNAS')
            ->assertDontSee('>LUNAS<', false);

        $this->actingAs($seller)->get('/seller/history')
            ->assertStatus(200)
            ->assertSee('BELUM LUNAS')
            ->assertSee('Lunaskan');

        // User cannot invoke seller mark-paid web route (redirected back to user shop)
        $this->actingAs($user)
            ->post("/seller/orders/{$order->id}/mark-paid")
            ->assertRedirect(route('user.shop'));

        $this->assertEquals('pending', $order->fresh()->status);

        // Seller settles the cash order with cash_received
        $cashReceived = (float) $product->price + 5000;
        $this->actingAs($seller)
            ->post("/seller/orders/{$order->id}/mark-paid", [
                'cash_received' => $cashReceived,
            ])
            ->assertRedirect(route('seller.history'));

        $order->refresh();
        $this->assertEquals('paid', $order->status);
        $this->assertEquals($seller->id, $order->seller_id);
        $this->assertEquals(5000, (float) $order->cash_change);

        // Both User and Seller history now show LUNAS, and receipt endpoint works
        $this->actingAs($user)->get('/user/history')
            ->assertStatus(200)
            ->assertSee('>LUNAS<', false);

        $this->actingAs($seller)->get("/seller/orders/{$order->id}/receipt")
            ->assertStatus(200);

        $this->assertDatabaseHas('financial_ledgers', [
            'order_id' => $order->id,
            'type' => 'income',
            'category' => 'Penjualan Etalase',
        ]);
    }

    /**
     * Test Google OAuth redirect & existing customer login from Register page.
     */
    public function test_google_oauth_flow_on_login_and_register(): void
    {
        config([
            'services.google.client_id' => 'test-client-id',
            'services.google.client_secret' => 'test-client-secret',
            'services.google.redirect' => 'http://localhost/auth/google/callback',
        ]);

        // Redirect from Register intent
        $redirectResp = $this->get('/auth/google?intent=register');
        $redirectResp->assertRedirect();
        $this->assertStringContainsString('accounts.google.com/o/oauth2/v2/auth', (string) $redirectResp->headers->get('Location'));
        $this->assertEquals('register', session('google_oauth_intent'));

        // Callback when user already has an account (clicked Google on Register page)
        $existingUser = User::where('email', 'user@tokolily.com')->first();

        Http::fake([
            'https://oauth2.googleapis.com/token' => Http::response(['access_token' => 'mock-access-token']),
            'https://www.googleapis.com/oauth2/v3/userinfo' => Http::response([
                'email' => $existingUser->email,
                'name' => $existingUser->name,
            ]),
        ]);

        $state = 'test-oauth-state-existing';
        session(['google_oauth_state' => $state, 'google_oauth_intent' => 'register']);

        $callbackResp = $this->get("/auth/google/callback?state={$state}&code=mock-code");
        $callbackResp->assertRedirect(route('user.shop'));
        $this->assertAuthenticatedAs($existingUser);
    }

    /**
     * Test Google OAuth callback creates a new User account for e-commerce.
     */
    public function test_google_oauth_creates_new_user_account(): void
    {
        config([
            'services.google.client_id' => 'test-client-id',
            'services.google.client_secret' => 'test-client-secret',
            'services.google.redirect' => 'http://localhost/auth/google/callback',
        ]);

        Http::fake([
            'https://oauth2.googleapis.com/token' => Http::response(['access_token' => 'mock-new-token']),
            'https://www.googleapis.com/oauth2/v3/userinfo' => Http::response([
                'email' => 'pembelibaru@gmail.com',
                'name' => 'Pembeli Baru',
            ]),
        ]);

        $newState = 'test-oauth-state-new';
        session(['google_oauth_state' => $newState, 'google_oauth_intent' => 'login']);

        $newCallbackResp = $this->get("/auth/google/callback?state={$newState}&code=mock-code");
        $newCallbackResp->assertRedirect(route('user.shop'));
        $this->assertAuthenticated();

        $this->assertDatabaseHas('users', [
            'email' => 'pembelibaru@gmail.com',
            'role' => 'user',
        ]);
    }
}
