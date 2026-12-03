<?php

namespace Tests\Feature;

use App\Models\AuditLog;
use App\Models\FinancialLedger;
use App\Models\Order;
use App\Models\Product;
use App\Models\User;
use App\Services\PasswordResetService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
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

        $product = Product::where('is_active', true)->first();
        $this->getJson("/api/v1/products/{$product->id}")
            ->assertStatus(200)
            ->assertJsonPath('data.product.id', $product->id);

        // Thinnest stock endpoint requires Seller or Admin auth
        $this->getJson('/api/v1/products/thinnest-stock')->assertStatus(401);
    }

    /**
     * Test thinnest-stock endpoint role restriction, stock filter, sorting, and limit validation.
     */
    public function test_thinnest_stock_requires_seller_or_admin_and_filters_low_stock(): void
    {
        $user = User::where('role', 'user')->first();
        $seller = User::where('role', 'seller')->first();
        $admin = User::where('role', 'admin')->first();

        $userToken = $user->createToken('user-thin-test')->plainTextToken;
        $sellerToken = $seller->createToken('seller-thin-test')->plainTextToken;
        $adminToken = $admin->createToken('admin-thin-test')->plainTextToken;

        // 1. User role is forbidden
        $this->withHeader('Authorization', "Bearer {$userToken}")
            ->getJson('/api/v1/products/thinnest-stock')
            ->assertStatus(403);

        // 2. Inactive low-stock product must be excluded
        Product::create([
            'name' => 'Produk Nonaktif Kritis',
            'category' => 'Sembako',
            'description' => 'Produk nonaktif.',
            'price' => 5000,
            'stock' => 1,
            'is_active' => false,
        ]);

        // 3. Seller & Admin only receive active products with stock <= threshold, sorted ascending
        foreach ([$sellerToken, $adminToken] as $token) {
            $this->app['auth']->forgetGuards();

            $resp = $this->withHeader('Authorization', "Bearer {$token}")
                ->getJson('/api/v1/products/thinnest-stock')
                ->assertStatus(200)
                ->assertJsonStructure(['data' => ['products']]);

            $items = $resp->json('data.products');
            $this->assertNotEmpty($items);
            $stocks = array_column($items, 'stock');
            $sortedStocks = $stocks;
            sort($sortedStocks);
            $this->assertSame($sortedStocks, $stocks);

            foreach ($items as $item) {
                $this->assertLessThanOrEqual(Product::LOW_STOCK_THRESHOLD, $item['stock']);
                $this->assertTrue($item['is_out_of_stock'] || $item['is_low_stock']);
                $this->assertNotEquals('Indomie Goreng Spesial', $item['name']);
                $this->assertNotEquals('Produk Nonaktif Kritis', $item['name']);
            }
        }

        // 4. Create 10 more critical-stock products to verify default limit(10) and ?limit= validation (max 50)
        for ($i = 1; $i <= 10; $i++) {
            Product::create([
                'name' => "Barang Kritis {$i}",
                'category' => 'Sembako',
                'description' => 'Stok menipis untuk pengujian limit.',
                'price' => 10000,
                'stock' => 3,
                'is_active' => true,
            ]);
        }

        $this->app['auth']->forgetGuards();
        $defaultResp = $this->withHeader('Authorization', "Bearer {$sellerToken}")
            ->getJson('/api/v1/products/thinnest-stock')
            ->assertStatus(200);
        $this->assertCount(10, $defaultResp->json('data.products'));

        $this->app['auth']->forgetGuards();
        $limitTwoResp = $this->withHeader('Authorization', "Bearer {$adminToken}")
            ->getJson('/api/v1/products/thinnest-stock?limit=2')
            ->assertStatus(200);
        $this->assertSame([0, 2], array_column($limitTwoResp->json('data.products'), 'stock'));

        $this->app['auth']->forgetGuards();
        $limitFifteenResp = $this->withHeader('Authorization', "Bearer {$adminToken}")
            ->getJson('/api/v1/products/thinnest-stock?limit=15')
            ->assertStatus(200);
        $this->assertCount(13, $limitFifteenResp->json('data.products'));

        $this->app['auth']->forgetGuards();
        foreach (['0', '-1', '51', 'abc'] as $invalidLimit) {
            $this->withHeader('Authorization', "Bearer {$sellerToken}")
                ->getJson("/api/v1/products/thinnest-stock?limit={$invalidLimit}")
                ->assertStatus(422);
        }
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
        $order = Order::where('user_id', $user->id)->latest('id')->first();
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

        // 3. User Shop, Cart, and History (as user) including QRIS payment image
        $user = User::where('role', 'user')->first();
        $this->assertFileExists(public_path('images/qris-lsr.jpg'));

        $this->actingAs($user)->get('/user/shop')
            ->assertStatus(200)
            ->assertSee('images/qris-lsr.jpg')
            ->assertSee('NMID: ID2984848200192838');

        $activeProduct = Product::where('stock', '>', 0)->first();
        $this->actingAs($user)->post('/user/cart/add', [
            'product_id' => $activeProduct->id,
            'quantity' => 1,
        ]);
        $this->actingAs($user)->get('/user/cart')
            ->assertStatus(200)
            ->assertSee('images/qris-lsr.jpg')
            ->assertSee('QRIS Laris Selalu Rejeki');

        $this->actingAs($user)->get('/user/history')->assertStatus(200);

        // 4. Seller Shop, Products, and History (as seller) including QRIS payment image on POS
        $seller = User::where('role', 'seller')->first();
        $this->actingAs($seller)->get('/seller/shop')
            ->assertStatus(200)
            ->assertSee('images/qris-lsr.jpg')
            ->assertSee('NMID: ID2984848200192838');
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

        $order = Order::where('user_id', $user->id)->latest('id')->first();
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

    /**
     * Test User can cancel an unpaid order from History and Seller sees it in Cancelled history.
     */
    public function test_user_can_cancel_unpaid_order_and_seller_sees_cancelled_history(): void
    {
        $user = User::where('role', 'user')->first();
        $seller = User::where('role', 'seller')->first();
        $product = Product::where('stock', '>=', 5)->first();
        $initialStock = $product->stock;

        // 1. User places a pending (unpaid) order
        $this->actingAs($user)->post('/user/checkout', [
            'product_id' => $product->id,
            'quantity' => 2,
            'payment_method' => 'qris',
        ])->assertRedirect(route('user.history'));

        $product->refresh();
        $this->assertEquals($initialStock - 2, $product->stock);

        $order = Order::where('user_id', $user->id)->latest('id')->first();
        $this->assertNotNull($order);
        $this->assertEquals('pending', $order->status);

        // User history displays cancel button, QRIS preview button, and printer controls
        $this->actingAs($user)->get('/user/history')
            ->assertStatus(200)
            ->assertSee('Batalkan')
            ->assertSee('Lihat QRIS')
            ->assertSee('images/qris-lsr.jpg')
            ->assertSee('Bluetooth Print')
            ->assertSee('Kabel Print')
            ->assertSee('Download Struk');

        // 2. User cancels the unpaid order from history
        $this->actingAs($user)
            ->post("/user/orders/{$order->id}/cancel")
            ->assertRedirect(route('user.history'));

        $order->refresh();
        $product->refresh();

        $this->assertEquals('cancelled', $order->status);
        $this->assertEquals($initialStock, $product->stock);
        $this->assertDatabaseHas('audit_logs', [
            'action' => 'ORDER_CANCELLED_USER',
            'model_id' => $order->id,
        ]);

        // 3. User history reflects CANCELLED without Batalkan/Download Struk button
        $this->actingAs($user)->get('/user/history')
            ->assertStatus(200)
            ->assertSee('CANCELLED')
            ->assertDontSee("user/orders/{$order->id}/cancel");

        // 4. Seller history displays Cancelled tab & order in cancelled history
        $this->actingAs($seller)->get('/seller/history?status=cancelled')
            ->assertStatus(200)
            ->assertSee($order->order_number)
            ->assertSee('CANCELLED')
            ->assertSee('Dibatalkan oleh pembeli');

        // Seller cannot mark a cancelled order as paid
        $this->actingAs($seller)
            ->post("/seller/orders/{$order->id}/mark-paid")
            ->assertRedirect();

        $this->assertEquals('cancelled', $order->fresh()->status);
    }

    /**
     * Test User cannot cancel paid orders or orders belonging to other users.
     */
    public function test_user_cannot_cancel_paid_or_other_users_order(): void
    {
        $user = User::where('role', 'user')->first();
        $seller = User::where('role', 'seller')->first();
        $otherUser = User::factory()->create(['role' => 'user']);
        $product = Product::where('stock', '>=', 5)->first();
        $initialStock = $product->stock;

        // Create and settle an order for $user
        $this->actingAs($user)->post('/user/checkout', [
            'product_id' => $product->id,
            'quantity' => 1,
            'payment_method' => 'qris',
        ]);
        $paidOrder = Order::where('user_id', $user->id)->latest('id')->first();

        $this->actingAs($seller)->post("/seller/orders/{$paidOrder->id}/mark-paid");
        $this->assertEquals('paid', $paidOrder->fresh()->status);

        // User cannot cancel paid order via Web
        $this->actingAs($user)
            ->post("/user/orders/{$paidOrder->id}/cancel")
            ->assertRedirect();

        $this->assertEquals('paid', $paidOrder->fresh()->status);
        $this->assertEquals($initialStock - 1, $product->fresh()->stock);

        // Create a pending order for $user and test API/ownership guards
        $this->actingAs($user)->post('/user/checkout', [
            'product_id' => $product->id,
            'quantity' => 1,
            'payment_method' => 'cash',
        ]);
        $pendingOrder = Order::where('user_id', $user->id)->latest('id')->first();

        // Other user cannot cancel $user's pending order
        $this->actingAs($otherUser)
            ->post("/user/orders/{$pendingOrder->id}/cancel")
            ->assertStatus(404);

        $this->assertEquals('pending', $pendingOrder->fresh()->status);

        // API: Reset web guard before using Bearer token so Sanctum resolves $user
        $this->app['auth']->forgetGuards();
        $token = $user->createToken('cancel-test')->plainTextToken;
        $this->withHeader('Authorization', "Bearer {$token}")
            ->postJson("/api/v1/orders/{$paidOrder->id}/cancel")
            ->assertStatus(422);

        // API: User can cancel their own pending order (200) and print mode renders thermal HTML
        $this->withHeader('Authorization', "Bearer {$token}")
            ->postJson("/api/v1/orders/{$pendingOrder->id}/cancel")
            ->assertStatus(200)
            ->assertJsonPath('data.order.status', 'cancelled')
            ->assertJsonPath('data.order.status_label', 'DIBATALKAN');

        $this->assertEquals($initialStock - 1, $product->fresh()->stock);

        $this->actingAs($user)
            ->get("/user/orders/{$paidOrder->id}/receipt?mode=print")
            ->assertStatus(200)
            ->assertSee('Mode Cetak Thermal')
            ->assertSee('window.print()');

        $this->actingAs($seller)
            ->get("/seller/orders/{$paidOrder->id}/receipt?mode=print")
            ->assertStatus(200)
            ->assertSee('Mode Cetak Thermal')
            ->assertSee('LUNAS');
    }

    /**
     * Test password reset enforces hashed, expiring, single-use tokens and never leaks tokens in production.
     */
    public function test_password_reset_requires_valid_single_use_token_and_hides_token_in_production(): void
    {
        $target = User::where('email', 'user@tokolily.com')->first();
        $oldHash = $target->password;
        $target->createToken('existing-device')->plainTextToken;

        // 1. Missing or invalid token is rejected on both API and Web
        $this->postJson('/api/v1/auth/reset-password', [
            'email' => $target->email,
            'password' => 'newpass123',
            'password_confirmation' => 'newpass123',
        ])->assertStatus(422);

        $this->postJson('/api/v1/auth/reset-password', [
            'email' => $target->email,
            'token' => 'invalid-token',
            'password' => 'newpass123',
            'password_confirmation' => 'newpass123',
        ])->assertStatus(422);

        $this->post('/reset-password', [
            'email' => $target->email,
            'token' => 'invalid-token',
            'password' => 'newpass123',
            'password_confirmation' => 'newpass123',
        ])->assertSessionHasErrors('token');

        $this->assertEquals($oldHash, $target->fresh()->password);

        // 2. Production mode never returns reset_token in JSON or redirect URL
        $prevEnv = $this->app['env'];
        $this->app['env'] = 'production';
        try {
            $prodApiResp = $this->postJson('/api/v1/auth/forgot-password', [
                'email' => $target->email,
            ]);
            $prodApiResp->assertStatus(200)
                ->assertJsonMissingPath('data.reset_token');

            $prodWebResp = $this->withSession(['_token' => 'prod-csrf'])
                ->post('/forgot-password', [
                    '_token' => 'prod-csrf',
                    'email' => $target->email,
                ]);
            $prodWebResp->assertRedirect();
            $redirectUrl = (string) $prodWebResp->headers->get('Location');
            $this->assertStringNotContainsString('token=', $redirectUrl);

            $this->get($redirectUrl)
                ->assertStatus(200)
                ->assertSee('Token Reset Password');
        } finally {
            $this->app['env'] = $prevEnv;
        }

        // 3. Valid token issued in local/testing resets password once and revokes prior tokens
        $forgotResp = $this->postJson('/api/v1/auth/forgot-password', [
            'email' => $target->email,
        ])->assertStatus(200);

        $plainToken = (string) $forgotResp->json('data.reset_token');
        $this->assertGreaterThanOrEqual(32, strlen($plainToken));

        $row = DB::table('password_reset_tokens')->where('email', $target->email)->first();
        $this->assertNotNull($row);
        $this->assertNotEquals($plainToken, $row->token);
        $this->assertTrue(Hash::check($plainToken, $row->token));

        $this->postJson('/api/v1/auth/reset-password', [
            'email' => $target->email,
            'token' => $plainToken,
            'password' => 'newsecure123',
            'password_confirmation' => 'newsecure123',
        ])->assertStatus(200);

        $target->refresh();
        $this->assertTrue(Hash::check('newsecure123', $target->password));
        $this->assertSame(0, $target->tokens()->count());

        // 4. Reusing the consumed token fails
        $this->postJson('/api/v1/auth/reset-password', [
            'email' => $target->email,
            'token' => $plainToken,
            'password' => 'anotherpass123',
            'password_confirmation' => 'anotherpass123',
        ])->assertStatus(422);

        // 5. Expired token fails and is removed
        $expiredToken = app(PasswordResetService::class)->issueToken($target);
        DB::table('password_reset_tokens')
            ->where('email', $target->email)
            ->update(['created_at' => now()->subMinutes(65)]);

        $this->postJson('/api/v1/auth/reset-password', [
            'email' => $target->email,
            'token' => $expiredToken,
            'password' => 'expiredpass123',
            'password_confirmation' => 'expiredpass123',
        ])->assertStatus(422);

        $this->assertDatabaseMissing('password_reset_tokens', ['email' => $target->email]);
    }

    /**
     * Test checkout and POS enforce atomic stock bounds (no negative stock / duplicate item bypass).
     */
    public function test_checkout_and_pos_prevent_overselling_and_duplicate_product_bypass(): void
    {
        $user = User::where('role', 'user')->first();
        $seller = User::where('role', 'seller')->first();

        $limited = Product::create([
            'name' => 'Barang Stok Terbatas Atomic',
            'category' => 'Sembako',
            'description' => 'Produk uji konkurensi stok.',
            'price' => 10000,
            'stock' => 3,
            'is_active' => true,
        ]);

        $inactive = Product::create([
            'name' => 'Barang Nonaktif',
            'category' => 'Sembako',
            'description' => 'Produk nonaktif.',
            'price' => 10000,
            'stock' => 10,
            'is_active' => false,
        ]);

        // 1. POS with duplicate lines whose combined quantity exceeds stock (2 + 2 > 3) must fail
        $sellerToken = $seller->createToken('pos-atomic')->plainTextToken;
        $this->withHeader('Authorization', "Bearer {$sellerToken}")
            ->postJson('/api/v1/pos/checkout', [
                'items' => [
                    ['product_id' => $limited->id, 'quantity' => 2],
                    ['product_id' => $limited->id, 'quantity' => 2],
                ],
                'payment_method' => 'cash',
                'cash_received' => 50000,
            ])
            ->assertStatus(422);

        $this->assertSame(3, $limited->fresh()->stock);

        // Negative cash_received rejected at validation level
        $this->withHeader('Authorization', "Bearer {$sellerToken}")
            ->postJson('/api/v1/pos/checkout', [
                'items' => [['product_id' => $limited->id, 'quantity' => 1]],
                'payment_method' => 'cash',
                'cash_received' => -5000,
            ])
            ->assertStatus(422);

        // Inactive product cannot be sold on POS or user checkout
        $this->withHeader('Authorization', "Bearer {$sellerToken}")
            ->postJson('/api/v1/pos/checkout', [
                'items' => [['product_id' => $inactive->id, 'quantity' => 1]],
                'payment_method' => 'qris',
            ])
            ->assertStatus(422);

        // 2. User checkout decrements cleanly and rejects subsequent oversell
        $this->app['auth']->forgetGuards();
        $userToken = $user->createToken('user-atomic')->plainTextToken;

        $this->withHeader('Authorization', "Bearer {$userToken}")
            ->postJson('/api/v1/orders/checkout', [
                'product_id' => $inactive->id,
                'quantity' => 1,
                'payment_method' => 'qris',
            ])
            ->assertStatus(422);

        $this->withHeader('Authorization', "Bearer {$userToken}")
            ->postJson('/api/v1/orders/checkout', [
                'product_id' => $limited->id,
                'quantity' => 2,
                'payment_method' => 'qris',
            ])
            ->assertStatus(201);

        $this->assertSame(1, $limited->fresh()->stock);

        $this->withHeader('Authorization', "Bearer {$userToken}")
            ->postJson('/api/v1/orders/checkout', [
                'product_id' => $limited->id,
                'quantity' => 2,
                'payment_method' => 'qris',
            ])
            ->assertStatus(422);

        $this->assertSame(1, $limited->fresh()->stock);
    }
}
