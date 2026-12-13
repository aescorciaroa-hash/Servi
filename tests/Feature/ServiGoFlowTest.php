<?php

namespace Tests\Feature;

use App\Models\Business;
use App\Models\Deal;
use App\Models\FlaggedChat;
use App\Models\Message;
use App\Models\Order;
use App\Models\Product;
use App\Models\Promotion;
use App\Models\Review;
use App\Models\Setting;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ServiGoFlowTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
        $this->withoutVite();
    }

    private function user(string $email): User
    {
        return User::where('email', $email)->firstOrFail();
    }

    /*
    |--------------------------------------------------------------------------
    | Directorio y autenticación
    |--------------------------------------------------------------------------
    */

    public function test_home_lists_approved_businesses_only(): void
    {
        $this->get('/')
            ->assertOk()
            ->assertViewIs('home')
            ->assertSee('Food Factory')
            ->assertDontSee('Asados El Gordo');
    }

    public function test_business_profile_is_rendered(): void
    {
        $this->get('/provider/1')->assertOk()->assertSee('Food Factory')->assertSee('Hamburguesa Especial');
    }

    public function test_each_role_is_redirected_to_its_panel_after_login(): void
    {
        $this->post('/login', ['email' => 'admin@servigo.com', 'password' => 'password'])->assertRedirect(route('admin.dashboard'));
        $this->post('/logout');

        $this->post('/login', ['email' => 'repartidor@servigo.com', 'password' => 'password'])->assertRedirect(route('delivery.index'));
        $this->post('/logout');

        $this->post('/login', ['email' => 'proveedor@servigo.com', 'password' => 'password'])->assertRedirect(route('provider.show', 1));
    }

    public function test_login_with_wrong_password_returns_to_the_login_page_with_an_error(): void
    {
        $this->from('/login')
            ->post('/login', ['email' => 'cliente@servigo.com', 'password' => 'mala'])
            ->assertRedirect('/login')
            ->assertSessionHasErrors('email');

        $this->assertGuest();
    }

    public function test_login_and_register_pages_are_rendered(): void
    {
        $this->get('/login')->assertOk()->assertViewIs('auth.login')->assertSee('Iniciar Sesión')->assertSee('Recordar mi sesión en este equipo');
        $this->get('/register')->assertOk()->assertViewIs('auth.register')->assertSee('Crear Cuenta')->assertSee('Dirección Yaguará')->assertDontSee('Fecha de Nacimiento');
        $this->get('/forgot-password')->assertOk()->assertViewIs('auth.forgot-password');
    }

    public function test_client_returns_to_the_page_they_were_on_after_login(): void
    {
        $this->get('/login', ['referer' => url('/provider/1')])->assertOk();

        $this->post('/login', ['email' => 'cliente@servigo.com', 'password' => 'password'])
            ->assertRedirect(url('/provider/1'));
    }

    public function test_remember_me_is_optional(): void
    {
        $this->post('/login', ['email' => 'cliente@servigo.com', 'password' => 'password']);
        $this->assertNull($this->user('cliente@servigo.com')->remember_token);
        $this->post('/logout');

        $this->post('/login', ['email' => 'cliente@servigo.com', 'password' => 'password', 'remember' => '1']);
        $this->assertNotNull($this->user('cliente@servigo.com')->remember_token);
    }

    public function test_guest_can_register_as_client(): void
    {
        $this->post('/register', [
            'name' => 'Laura Gutiérrez',
            'email' => 'laura.g@servigo.com',
            'phone' => '312 000 0000',
            'address' => 'Calle 5 # 4-12',
            'password' => 'secreto123',
        ])->assertRedirect(route('home'));

        $this->assertAuthenticated();
        $user = $this->user('laura.g@servigo.com');
        $this->assertSame('client', $user->roleName());
        $this->assertSame('Calle 5 # 4-12', $user->address);
    }

    public function test_register_never_allows_admin_role(): void
    {
        $this->post('/register', [
            'name' => 'Intruso',
            'email' => 'intruso@servigo.com',
            'password' => 'secreto123',
            'role' => 'admin',
        ])->assertSessionHasErrors('role');

        $this->assertGuest();
    }

    public function test_inactivity_logout_shows_the_notice_on_the_login_page(): void
    {
        $this->actingAs($this->user('cliente@servigo.com'))
            ->post('/logout', ['reason' => 'inactivity'])
            ->assertRedirect(route('login'))
            ->assertSessionHas('auth_notice', 'inactivity');
    }

    public function test_user_can_reset_a_forgotten_password(): void
    {
        Notification::fake();

        $this->post('/forgot-password', ['email' => 'cliente@servigo.com'])->assertSessionHas('status');

        $user = $this->user('cliente@servigo.com');
        Notification::assertSentTo($user, ResetPassword::class, function ($notification) use ($user) {
            $this->get('/reset-password/'.$notification->token.'?email='.$user->email)->assertOk();

            $this->post('/reset-password', [
                'token' => $notification->token,
                'email' => $user->email,
                'password' => 'nueva-clave',
                'password_confirmation' => 'nueva-clave',
            ])->assertRedirect(route('login'));

            return true;
        });

        $this->post('/login', ['email' => 'cliente@servigo.com', 'password' => 'nueva-clave']);
        $this->assertAuthenticated();
    }

    public function test_roles_are_protected(): void
    {
        $this->actingAs($this->user('cliente@servigo.com'))->get('/admin')->assertRedirect(route('home'));
        $this->actingAs($this->user('repartidor@servigo.com'))->get('/')->assertRedirect(route('delivery.index'));
        $this->get('/delivery')->assertOk();
    }

    public function test_guests_are_sent_to_login_for_private_pages(): void
    {
        $this->get('/admin')->assertRedirect(route('login'));
        $this->get('/login')->assertOk();
    }

    /*
    |--------------------------------------------------------------------------
    | Carrito, pedidos y comprobante de pedido
    |--------------------------------------------------------------------------
    */

    public function test_cart_lives_in_the_session(): void
    {
        $product = Product::where('business_id', 1)->first();

        $this->postJson('/cart', ['product_id' => $product->id, 'quantity' => 2])
            ->assertOk()
            ->assertJsonPath('0.quantity', 2)
            ->assertJsonPath('0.provider.name', 'Food Factory');

        $this->patchJson("/cart/{$product->id}", ['quantity' => 3])->assertJsonPath('0.quantity', 3);
        $this->deleteJson("/cart/{$product->id}")->assertExactJson([]);
    }

    public function test_client_checkout_creates_order_receipt_and_deal(): void
    {
        Storage::fake('uploads');
        $product = Product::where('business_id', 1)->first();
        $this->actingAs($this->user('cliente@servigo.com'));

        $this->postJson('/cart', ['product_id' => $product->id, 'quantity' => 1]);

        $response = $this->post('/orders', [
            'source' => 'cart',
            'delivery_mode' => 'delivery',
            'payment_method' => 'nequi',
            'address' => 'Carrera 4 # 5-20',
            'voucher' => UploadedFile::fake()->image('comprobante.jpg'),
        ], ['Accept' => 'application/json']);

        $response->assertCreated()
            ->assertJsonPath('invoice.total', 22000)
            ->assertJsonPath('invoice.businessName', 'Food Factory')
            ->assertJsonPath('invoice.paymentStatus', 'verifying')
            ->assertJsonMissingPath('invoice.cufe')
            ->assertJsonMissingPath('invoice.tax');

        $this->assertStringStartsWith('PED-', $response->json('invoice.orderId'));

        // La transferencia no se da por pagada: el negocio debe verificar el comprobante
        $this->assertDatabaseHas('orders', ['business_id' => 1, 'total_amount' => 22000, 'payment_status' => 'verifying', 'status' => 'pending', 'cufe' => null]);
        $this->assertDatabaseHas('deals', ['business_id' => 1, 'amount' => 22000, 'commission_amount' => 1100]);
        $this->getJson('/cart')->assertExactJson([]);
    }

    public function test_transfer_without_voucher_is_rejected(): void
    {
        $product = Product::where('business_id', 1)->first();

        $this->actingAs($this->user('cliente@servigo.com'))
            ->postJson('/orders', [
                'source' => 'chat',
                'business_id' => 1,
                'delivery_mode' => 'pickup',
                'payment_method' => 'nequi',
                'items' => [['product_id' => $product->id, 'quantity' => 1]],
            ])->assertUnprocessable()->assertJsonValidationErrors('voucher');

        $this->assertDatabaseCount('orders', Order::count());
    }

    public function test_chat_checkout_applies_only_active_promotion_discount(): void
    {
        $product = Product::where('business_id', 1)->first();
        $this->actingAs($this->user('cliente@servigo.com'));

        $promotion = Promotion::create([
            'business_id' => 1,
            'display_name' => 'FOOD FACTORY',
            'title' => '10% en todo',
            'description' => 'Hoy',
            'image' => '/images/chopsuey_promo.jpg',
            'promo_type' => 'percentage',
            'discount_percentage' => 10,
            'category_icon' => 'Utensils',
            'color' => 'from-[#ff5500] via-[#ff6a00] to-[#e64700]',
            'amount' => 10000,
            'duration_hours' => 24,
            'status' => 'active',
            'starts_at' => now(),
            'expires_at' => now()->addDay(),
        ]);

        $payload = [
            'source' => 'chat',
            'business_id' => 1,
            'delivery_mode' => 'pickup',
            'payment_method' => 'efectivo',
            'items' => [['product_id' => $product->id, 'quantity' => 2]],
        ];

        // Un porcentaje inventado por el navegador no tiene efecto
        $this->postJson('/orders', $payload + ['discount_percentage' => 100])
            ->assertCreated()->assertJsonPath('invoice.total', 36000);

        // La promoción vigente del negocio aplica su propio porcentaje
        $this->postJson('/orders', $payload + ['discount_promotion_id' => $promotion->id])
            ->assertCreated()->assertJsonPath('invoice.total', 32400)->assertJsonPath('invoice.discountPercentage', 10);

        // Vencida o de otro negocio ya no sirve
        $promotion->update(['expires_at' => now()->subMinute()]);
        $this->postJson('/orders', $payload + ['discount_promotion_id' => $promotion->id])->assertUnprocessable();

        $this->assertDatabaseHas('orders', ['business_id' => 1, 'delivery_mode' => 'pickup', 'payment_status' => 'pending']);
    }

    public function test_owner_confirms_or_rejects_transfer_payment(): void
    {
        Storage::fake('uploads');
        $product = Product::where('business_id', 1)->first();
        $client = $this->user('cliente@servigo.com');

        $order = function () use ($client, $product) {
            $this->actingAs($client)->post('/orders', [
                'source' => 'chat',
                'business_id' => 1,
                'delivery_mode' => 'pickup',
                'payment_method' => 'daviplata',
                'voucher' => UploadedFile::fake()->image('comprobante.jpg'),
                'items' => [['product_id' => $product->id, 'quantity' => 1]],
            ], ['Accept' => 'application/json'])->assertCreated();

            return Order::latest('id')->first();
        };

        // El cliente no puede confirmar su propio pago
        $first = $order();
        $this->patchJson("/provider/1/orders/{$first->id}/payment", ['status' => 'paid'])->assertForbidden();

        // El dueño confirma
        $this->actingAs($this->user('proveedor@servigo.com'))
            ->patchJson("/provider/1/orders/{$first->id}/payment", ['status' => 'paid'])
            ->assertOk()->assertJsonPath('paymentStatus', 'paid');
        $this->assertSame('paid', $first->fresh()->payment_status);

        // Rechaza otro: el pedido se cancela y se anula el trato
        $second = $order();
        $this->assertDatabaseHas('deals', ['order_id' => $second->id]);
        $this->actingAs($this->user('proveedor@servigo.com'))
            ->patchJson("/provider/1/orders/{$second->id}/payment", ['status' => 'rejected'])
            ->assertOk();
        $this->assertSame('cancelled', $second->fresh()->status);
        $this->assertDatabaseMissing('deals', ['order_id' => $second->id]);

        // No puede tocar pedidos de otro negocio
        $this->patchJson("/provider/3/orders/{$first->id}/payment", ['status' => 'paid'])->assertForbidden();
    }

    public function test_closed_business_does_not_receive_orders(): void
    {
        Business::find(1)->update(['is_open' => false]);
        $product = Product::where('business_id', 1)->first();

        $this->actingAs($this->user('cliente@servigo.com'))
            ->postJson('/orders', [
                'source' => 'chat',
                'business_id' => 1,
                'delivery_mode' => 'pickup',
                'payment_method' => 'nequi',
                'items' => [['product_id' => $product->id, 'quantity' => 1]],
            ])->assertUnprocessable();
    }

    /*
    |--------------------------------------------------------------------------
    | Reseñas, chat y promociones
    |--------------------------------------------------------------------------
    */

    public function test_client_publishes_a_review(): void
    {
        $this->actingAs($this->user('cliente@servigo.com'))
            ->post('/provider/2/reviews', ['rating' => 4, 'comment' => 'Muy buen trabajo'])
            ->assertRedirect(route('provider.show', 2).'?tab=reviews')
            ->assertSessionHas('review_published');

        $this->assertDatabaseHas('reviews', ['business_id' => 2, 'rating' => 4, 'comment' => 'Muy buen trabajo']);
    }

    public function test_review_like_toggles(): void
    {
        $review = Review::first();
        $likes = $review->likes;

        $this->postJson("/reviews/{$review->id}/like")->assertJsonPath('likes', $likes + 1)->assertJsonPath('isLiked', true);
        $this->postJson("/reviews/{$review->id}/like")->assertJsonPath('likes', $likes)->assertJsonPath('isLiked', false);
    }

    public function test_provider_quote_paid_by_client_registers_a_deal(): void
    {
        $client = $this->user('cliente@servigo.com');

        // Cliente escribe al prestador (Josetovart, servicio)
        $this->actingAs($client)->postJson('/messages', ['business_id' => 2, 'content' => 'Hola, quiero cotizar un tatuaje'])->assertCreated();

        // El dueño responde con una cotización
        $owner = Business::find(2)->user;
        $quote = $this->actingAs($owner)
            ->postJson('/messages', ['business_id' => 2, 'client_id' => $client->id, 'amount' => 80000])
            ->assertCreated()
            ->assertJsonPath('isDeal', true)
            ->json();

        $this->assertSame("SG-MSG-{$quote['id']}-", $quote['paymentReference']);

        // Sin transacción, o con una que Wompi no aprueba, no se marca pagada
        $this->fakeWompi('tx-declined', 'DECLINED', 8000000, "SG-MSG-{$quote['id']}-1");
        $this->actingAs($client)->postJson("/messages/{$quote['id']}/pay")->assertUnprocessable();
        $this->actingAs($client)->postJson("/messages/{$quote['id']}/pay", ['transaction_id' => 'tx-declined'])->assertUnprocessable();

        // Aprobada pero por otro monto: tampoco
        $this->fakeWompi('tx-cheap', 'APPROVED', 100000, "SG-MSG-{$quote['id']}-1");
        $this->actingAs($client)->postJson("/messages/{$quote['id']}/pay", ['transaction_id' => 'tx-cheap'])->assertUnprocessable();
        $this->assertDatabaseMissing('deals', ['business_id' => 2, 'title' => 'Servicio Acordado en Chat']);

        // Aprobada por el monto exacto y la referencia de esta cotización
        $this->fakeWompi('tx-ok', 'APPROVED', 8000000, "SG-MSG-{$quote['id']}-1700000000");
        $this->actingAs($client)->postJson("/messages/{$quote['id']}/pay", ['transaction_id' => 'tx-ok'])->assertJsonPath('status', 'paid');

        $this->assertDatabaseHas('deals', ['business_id' => 2, 'amount' => 80000, 'title' => 'Servicio Acordado en Chat']);
    }

    public function test_provider_pays_promotion_for_own_business_only(): void
    {
        $this->actingAs($this->user('proveedor@servigo.com'));

        $payload = [
            'display_name' => 'FOOD FACTORY',
            'title' => '¡2x1 en Hamburguesas!',
            'description' => 'Válido hoy',
            'promo_type' => 'fixed',
            'price' => 18000,
            'category_icon' => 'Utensils',
            'color' => 'from-[#ff5500] via-[#ff6a00] to-[#e64700]',
            'payment_method' => 'wompi',
        ];

        // Un ID de transacción inventado no publica nada
        $this->fakeWompi('tx-fake', 'DECLINED', 1000000, 'SG-PROMO-1');
        $this->postJson('/promotions', $payload + ['business_id' => 1, 'transaction_id' => 'tx-fake'])->assertUnprocessable();

        $this->fakeWompi('tx-promo', 'APPROVED', 1000000, 'SG-PROMO-1700000000-123');
        $this->postJson('/promotions', $payload + ['business_id' => 1, 'transaction_id' => 'tx-promo'])->assertCreated();
        $this->postJson('/promotions', $payload + ['business_id' => 3, 'transaction_id' => 'tx-promo'])->assertForbidden();

        // La misma transacción no sirve para pagar dos pautas
        $this->postJson('/promotions', $payload + ['business_id' => 1, 'transaction_id' => 'tx-promo'])->assertUnprocessable();

        $this->assertTrue(Promotion::active()->where('business_id', 1)->where('title', '¡2x1 en Hamburguesas!')->exists());
    }

    public function test_promotion_paid_by_transfer_waits_for_admin_review(): void
    {
        Storage::fake('uploads');
        $this->actingAs($this->user('proveedor@servigo.com'));

        $this->post('/promotions', [
            'business_id' => 1,
            'display_name' => 'FOOD FACTORY',
            'title' => 'Combo Nequi',
            'description' => 'Válido hoy',
            'promo_type' => 'fixed',
            'price' => 15000,
            'category_icon' => 'Utensils',
            'color' => 'from-[#ff5500] via-[#ff6a00] to-[#e64700]',
            'payment_method' => 'nequi',
            'voucher' => UploadedFile::fake()->image('pago.jpg'),
        ], ['Accept' => 'application/json'])->assertCreated()->assertJsonPath('status', 'pending');

        $promotion = Promotion::where('title', 'Combo Nequi')->firstOrFail();
        $this->assertFalse(Promotion::active()->whereKey($promotion->id)->exists());
        $this->assertNotNull($promotion->payment_voucher);

        $admin = $this->user('admin@servigo.com');
        $this->actingAs($admin)->get('/admin/negocios')->assertOk()->assertSee('Combo Nequi');
        $this->actingAs($admin)->put("/admin/pautas/{$promotion->id}", ['status' => 'approved'])->assertSessionHas('success');

        $this->assertTrue(Promotion::active()->whereKey($promotion->id)->exists());
    }

    /*
    |--------------------------------------------------------------------------
    | Panel del proveedor
    |--------------------------------------------------------------------------
    */

    public function test_owner_manages_availability_and_prices(): void
    {
        $product = Product::where('business_id', 1)->first();
        $this->actingAs($this->user('proveedor@servigo.com'));

        $this->patchJson('/provider/1/availability', ['is_open' => false])->assertJsonPath('isOpen', false);
        $this->patchJson("/provider/1/products/{$product->id}", ['price' => 19000, 'is_available' => false])->assertJsonPath('isAvailable', false);

        $this->assertFalse(Business::find(1)->is_open);
        $this->assertSame(19000.0, $product->fresh()->price);

        // No puede tocar un negocio ajeno
        $this->patchJson('/provider/3/availability', ['is_open' => false])->assertForbidden();
    }

    public function test_client_registering_a_business_becomes_provider_and_admin_approves_it(): void
    {
        $client = $this->user('cliente@servigo.com');

        $this->actingAs($client)->post('/register-business', [
            'businessName' => 'Panadería La Espiga',
            'nit' => '901.234.567-8',
            'category' => 'Gastronomía & Restaurantes',
            'phone' => '315 123 4567',
            'address' => 'Carrera 5 # 4-20, Yaguará',
            'accept_nequi' => 1,
            'accept_efectivo' => 1,
        ])->assertRedirect(route('business.register'))->assertSessionHas('business_registered');

        $business = Business::where('name', 'Panadería La Espiga')->firstOrFail();
        $this->assertSame('pending', $business->verification_status);
        $this->assertSame(['nequi', 'efectivo'], $business->payment_methods);
        $this->assertSame('provider', $client->fresh()->roleName());

        $this->get('/')->assertDontSee('Panadería La Espiga');

        $this->actingAs($this->user('admin@servigo.com'))
            ->put("/admin/negocios/{$business->id}", ['status' => 'approved'])
            ->assertSessionHas('success');

        $this->assertTrue($business->fresh()->verified);
        $this->post('/logout');
        $this->get('/')->assertSee('Panadería La Espiga');
    }

    /*
    |--------------------------------------------------------------------------
    | Domiciliario y administración
    |--------------------------------------------------------------------------
    */

    public function test_delivery_takes_and_delivers_an_order(): void
    {
        $order = Order::create([
            'order_number' => 'ORD-TEST-1',
            'user_id' => 3,
            'business_id' => 1,
            'customer_name' => 'Carlos',
            'customer_phone' => '300',
            'customer_address' => 'Centro',
            'delivery_mode' => 'delivery',
            'payment_method' => 'Efectivo Contra Entrega',
            'subtotal' => 18000,
            'total_amount' => 22000,
            'status' => 'pending',
        ]);

        $driver = $this->user('repartidor@servigo.com');
        $this->actingAs($driver)->get('/delivery')->assertOk()->assertSee('Juan Pérez');

        $this->patchJson("/delivery/orders/{$order->id}", ['status' => 'in_transit'])->assertJsonPath('deliveryStatus', 'in_transit');
        $this->patchJson("/delivery/orders/{$order->id}", ['status' => 'delivered'])->assertJsonPath('paymentStatus', 'Pagado');

        $this->assertDatabaseHas('orders', ['id' => $order->id, 'delivery_user_id' => $driver->id, 'status' => 'delivered']);
    }

    public function test_admin_moderates_chats_and_updates_settings(): void
    {
        $this->actingAs($this->user('admin@servigo.com'));

        foreach (['/admin', '/admin/negocios', '/admin/usuarios', '/admin/reportes', '/admin/ajustes'] as $page) {
            $this->get($page)->assertOk();
        }

        $chat = FlaggedChat::first();
        $this->put("/admin/usuarios/{$chat->id}", ['status' => 'warned'])->assertSessionHas('success');
        $this->assertSame('warned', $chat->fresh()->status);

        $this->put('/admin/ajustes', ['commission' => 7, 'notifications' => 0])->assertSessionHas('success');
        $this->assertSame(0.07, Setting::commissionRate());

        // La nueva comisión se aplica a los tratos siguientes
        $deal = Deal::register(['business_id' => 1, 'provider_name' => 'Food Factory', 'consumer_name' => 'Test', 'title' => 'Prueba', 'amount' => 10000]);
        $this->assertSame(700.0, $deal->commission_amount);
    }

    public function test_provider_inbox_shows_messages_and_orders(): void
    {
        $this->actingAs($this->user('proveedor@servigo.com'))
            ->get('/provider/1')
            ->assertOk()
            ->assertSee('Bandeja de Entrada')
            ->assertSee('Laura Morales')
            ->assertSee('Hola, ¿tienen disponibilidad de Quesillo de kilo para hoy?');

        $this->assertSame(2, Message::where('receiver_id', 2)->count());
    }

    /** @var array<string, array<string, mixed>> Transacciones simuladas de Wompi por ID */
    private array $wompiTransactions = [];

    /**
     * Simula la consulta de una transacción en el sandbox de Wompi.
     */
    private function fakeWompi(string $id, string $status, int $amountInCents, string $reference): void
    {
        $this->wompiTransactions[$id] = [
            'id' => $id,
            'status' => $status,
            'currency' => 'COP',
            'amount_in_cents' => $amountInCents,
            'reference' => $reference,
        ];

        Http::fake(function ($request) {
            $id = rawurldecode(basename(parse_url($request->url(), PHP_URL_PATH)));

            return str_starts_with($request->url(), 'https://sandbox.wompi.co/v1/transactions/') && isset($this->wompiTransactions[$id])
                ? Http::response(['data' => $this->wompiTransactions[$id]])
                : Http::response([], 404);
        });
    }
}
