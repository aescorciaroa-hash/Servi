<?php

namespace Tests\Feature;

use App\Models\Business;
use App\Models\Category;
use App\Models\Classified;
use App\Models\ContactEvent;
use App\Models\Message;
use App\Models\Product;
use App\Models\Promotion;
use App\Models\Review;
use App\Models\Role;
use App\Models\Setting;
use App\Models\Sponsor;
use App\Models\User;
use App\Models\WalletTransaction;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Schema;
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
        $this->get('/login')->assertOk()->assertViewIs('auth.login')->assertSee('Iniciar sesión')->assertSee('la sesión se cierra al cerrar el navegador')->assertSee('Registrar mi negocio');
        $this->get('/register')->assertOk()->assertViewIs('auth.register')->assertSee('Crear cuenta')->assertSee('¿Tienes un negocio?')->assertDontSee('Dirección Yaguará')->assertDontSee('para pedir');
        $this->get('/forgot-password')->assertOk()->assertViewIs('auth.forgot-password');
    }

    public function test_client_returns_to_the_page_they_were_on_after_login(): void
    {
        $this->get('/login', ['referer' => url('/provider/1')])->assertOk();

        $this->post('/login', ['email' => 'cliente@servigo.com', 'password' => 'password'])
            ->assertRedirect(url('/provider/1'));
    }

    public function test_login_is_never_remembered_and_expires_with_the_browser(): void
    {
        // Aunque alguien mande "remember", la sesión no queda recordada en el navegador
        $response = $this->post('/login', ['email' => 'cliente@servigo.com', 'password' => 'password', 'remember' => '1']);
        $this->assertAuthenticated();
        $this->assertNull($this->user('cliente@servigo.com')->remember_token);
        $this->assertEmpty(array_filter($response->headers->getCookies(), fn ($c) => str_starts_with($c->getName(), 'remember_')));

        $this->assertTrue(config('session.expire_on_close'));
        $this->assertSame(30, config('session.lifetime'));
        $this->get('/login')->assertDontSee('Recordar mi sesión');
    }

    public function test_private_documents_are_only_for_the_admin(): void
    {
        Storage::fake('local');
        Storage::disk('local')->put('documentos/cedula_1_abc.pdf', 'pdf');

        $this->get('/admin/archivos/cedula_1_abc.pdf')->assertRedirect(route('login'));
        $this->actingAs($this->user('cliente@servigo.com'))->get('/admin/archivos/cedula_1_abc.pdf')->assertRedirect();
        $this->actingAs($this->user('admin@servigo.com'))->get('/admin/archivos/cedula_1_abc.pdf')->assertOk();
        $this->get('/admin/archivos/..%2F..%2F.env')->assertNotFound();
    }

    public function test_responses_carry_security_headers(): void
    {
        $this->get('/')->assertHeader('X-Frame-Options', 'SAMEORIGIN')->assertHeader('X-Content-Type-Options', 'nosniff');
        $this->actingAs($this->user('cliente@servigo.com'))->get('/')->assertHeader('Cache-Control', 'max-age=0, no-store, private');
    }

    public function test_guest_can_register_as_client(): void
    {
        $this->post('/register', [
            'name' => 'Laura Gutiérrez',
            'email' => 'laura.g@servigo.com',
            'phone' => '312 000 0000',
            'password' => 'secreto123',
        ])->assertRedirect(route('home'));

        $this->assertAuthenticated();
        $user = $this->user('laura.g@servigo.com');
        $this->assertSame('client', $user->roleName());
        $this->assertSame('312 000 0000', $user->phone);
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
        $this->actingAs($this->user('cliente@servigo.com'))->postJson('/promotions', [])->assertForbidden();
        $this->post('/provider/1/destacar', ['plan' => 'day'])->assertRedirect(route('home'));
    }

    public function test_guests_are_sent_to_login_for_private_pages(): void
    {
        $this->get('/admin')->assertRedirect(route('login'));
        $this->get('/login')->assertOk();
    }

    public function test_sales_are_gone_from_the_platform(): void
    {
        foreach (['/cart', '/orders', '/delivery'] as $url) {
            $this->get($url)->assertNotFound();
        }

        $this->get('/provider/1')
            ->assertOk()
            ->assertDontSee('$store.cart', false)
            ->assertDontSee('Comprar con Asistente')
            ->assertSee('WhatsApp')
            ->assertSee('Cómo llegar');

        $this->assertFalse(Schema::hasTable('orders'));
        $this->assertFalse(Schema::hasTable('deals'));
    }

    public function test_chat_only_sends_text_messages(): void
    {
        $this->actingAs($this->user('cliente@servigo.com'))
            ->postJson('/messages', ['business_id' => 2, 'content' => '¿Hacen visitas a domicilio?', 'amount' => 80000])
            ->assertCreated()
            ->assertJsonPath('text', '¿Hacen visitas a domicilio?')
            ->assertJsonMissingPath('amount');

        $this->assertDatabaseHas('messages', ['business_id' => 2, 'type' => 'text', 'content' => '¿Hacen visitas a domicilio?']);
        $this->postJson('/messages', ['business_id' => 2])->assertUnprocessable();
    }

    public function test_business_owner_can_write_to_another_business_as_a_client(): void
    {
        // El dueño del negocio 1 usa su misma cuenta para escribirle al negocio 2
        $this->actingAs($this->user('proveedor@servigo.com'))
            ->postJson('/messages', ['business_id' => 2, 'content' => '¿Tienen disponibilidad mañana?'])
            ->assertCreated();

        $this->get('/chat?business=2')->assertOk()
            ->assertViewHas('isProvider', false)
            ->assertViewHas('messages', fn ($messages) => $messages->count() === 1 && $messages->first()['sender'] === 'client');

        // En su propio negocio sigue siendo el dueño
        $this->get('/chat?business=1')->assertOk()->assertViewHas('isProvider', true);
    }

    /*
    |--------------------------------------------------------------------------
    | Contactos medidos y guía turística
    |--------------------------------------------------------------------------
    */

    public function test_profile_visits_and_contacts_are_measured(): void
    {
        ContactEvent::query()->delete();

        // Una visita por persona al día
        $this->get('/provider/1');
        $this->get('/provider/1');
        $this->assertSame(1, ContactEvent::where('business_id', 1)->where('type', 'view')->count());

        // Toques en WhatsApp, Llamar y Cómo llegar (sin duplicar en 30 minutos)
        $this->postJson('/contact/1', ['type' => 'whatsapp'])->assertOk();
        $this->postJson('/contact/1', ['type' => 'whatsapp'])->assertOk();
        $this->postJson('/contact/1', ['type' => 'call'])->assertOk();
        $this->postJson('/contact/1', ['type' => 'directions'])->assertOk();
        $this->postJson('/contact/1', ['type' => 'hackeo'])->assertUnprocessable();
        $this->assertSame(3, ContactEvent::where('business_id', 1)->contacts()->count());

        // Los clics del propio dueño no cuentan
        $this->actingAs($this->user('proveedor@servigo.com'))->postJson('/contact/1', ['type' => 'call']);
        $this->get('/provider/1')->assertOk()->assertSee('Contactos de los últimos 14 días');
        $this->assertSame(3, ContactEvent::where('business_id', 1)->contacts()->count());
    }

    public function test_tourism_referral_opens_whatsapp_with_a_code(): void
    {
        $hotel = Business::where('category_id', 'hoteles')->approved()->firstOrFail();
        $hotel->update(['phone' => '311 234 5678']);

        $this->get('/turismo')->assertOk()->assertSee($hotel->name)->assertSee('Torneo de pesca en la represa');

        $response = $this->get("/turismo/{$hotel->id}/reservar");
        $event = ContactEvent::where('type', 'referral')->latest('id')->firstOrFail();

        $this->assertMatchesRegularExpression('/^SG-[A-Z0-9]{6}$/', $event->referral_code);
        $this->assertStringStartsWith('https://wa.me/573112345678?text=', $response->headers->get('Location'));
        $this->assertStringContainsString($event->referral_code, urldecode($response->headers->get('Location')));
    }

    /*
    |--------------------------------------------------------------------------
    | Saldo prepago: recargas, destacados, sello y pautas
    |--------------------------------------------------------------------------
    */

    public function test_wompi_recharge_is_verified_by_the_server(): void
    {
        $client = $this->user('cliente@servigo.com');
        $prefix = "SG-REC-{$client->id}-";
        $this->actingAs($client);

        $this->get('/saldo')->assertOk()->assertSee('Recargar saldo');

        // Inventada, rechazada, por otro monto o con la referencia de otro usuario: no abona
        $this->fakeWompi('tx-bad', 'DECLINED', 2000000, $prefix.'1');
        $this->post('/saldo/recargas', ['amount' => 20000, 'payment_method' => 'wompi', 'transaction_id' => 'tx-bad'])->assertSessionHasErrors('payment');
        $this->fakeWompi('tx-cheap', 'APPROVED', 1000000, $prefix.'1');
        $this->post('/saldo/recargas', ['amount' => 20000, 'payment_method' => 'wompi', 'transaction_id' => 'tx-cheap'])->assertSessionHasErrors('payment');
        $this->fakeWompi('tx-other', 'APPROVED', 2000000, 'SG-REC-999-1');
        $this->post('/saldo/recargas', ['amount' => 20000, 'payment_method' => 'wompi', 'transaction_id' => 'tx-other'])->assertSessionHasErrors('payment');
        $this->assertSame(0, $client->fresh()->balance);

        $this->fakeWompi('tx-ok', 'APPROVED', 2000000, $prefix.'1700000000');
        $this->post('/saldo/recargas', ['amount' => 20000, 'payment_method' => 'wompi', 'transaction_id' => 'tx-ok'])->assertSessionHas('success');
        $this->assertSame(20000, $client->fresh()->balance);

        // La misma transacción no se abona dos veces
        $this->post('/saldo/recargas', ['amount' => 20000, 'payment_method' => 'wompi', 'transaction_id' => 'tx-ok'])->assertSessionHasErrors('payment');
        $this->assertSame(20000, $client->fresh()->balance);
    }

    public function test_simulated_gateway_payments_only_work_in_test_mode(): void
    {
        $client = $this->user('cliente@servigo.com');
        $this->actingAs($client);

        $this->get('/saldo')->assertOk()->assertSee('PSE')->assertSee('Efecty')->assertSee('Bancolombia')->assertDontSee('prueba');

        // Rechazado: queda en el historial pero no abona
        $this->postJson('/saldo/recargas/simulada', ['amount' => 20000, 'method' => 'card', 'outcome' => 'declined', 'detail' => 'Mastercard •••• 1111'])
            ->assertOk()->assertJson(['status' => 'DECLINED']);
        $this->assertSame(0, $client->fresh()->balance);
        $this->assertDatabaseHas('wallet_transactions', ['user_id' => $client->id, 'status' => 'rejected', 'payment_method' => 'sim_card']);

        // Aprobado: abona el saldo
        $this->postJson('/saldo/recargas/simulada', ['amount' => 50000, 'method' => 'pse', 'outcome' => 'approved', 'detail' => 'Davivienda'])
            ->assertOk()->assertJson(['status' => 'APPROVED', 'balance' => 50000]);
        $this->assertSame(50000, $client->fresh()->balance);

        // Efecty: queda pendiente hasta que el admin confirme el pago en el punto
        $this->postJson('/saldo/recargas/simulada', ['amount' => 20000, 'method' => 'efecty', 'outcome' => 'pending', 'detail' => 'Código 12345678'])
            ->assertOk()->assertJson(['status' => 'PENDING']);
        $this->assertSame(50000, $client->fresh()->balance);
        $this->assertDatabaseHas('wallet_transactions', ['user_id' => $client->id, 'status' => 'pending', 'payment_method' => 'sim_efecty']);
        $this->postJson('/saldo/recargas/simulada', ['amount' => 20000, 'method' => 'pse', 'outcome' => 'pending'])->assertStatus(422);

        // Pago directo de una compra (destacado de $3.000): se permite un monto menor al de las recargas
        $this->postJson('/saldo/recargas/simulada', ['amount' => 3000, 'method' => 'nequi_push', 'outcome' => 'approved', 'concept' => 'Destacado por 1 día'])
            ->assertOk()->assertJson(['balance' => 53000]);
        $this->assertDatabaseHas('wallet_transactions', ['user_id' => $client->id, 'description' => 'Recarga para destacado por 1 día con Nequi']);
        $this->postJson('/saldo/recargas/simulada', ['amount' => 3000, 'method' => 'pse', 'outcome' => 'approved'])->assertStatus(422);

        // Validación: método inventado
        $this->postJson('/saldo/recargas/simulada', ['amount' => 50000, 'method' => 'bitcoin', 'outcome' => 'approved'])->assertStatus(422);

        // Con llave de producción la simulación no existe
        config(['services.wompi.public_key' => 'pub_prod_xyz']);
        $this->postJson('/saldo/recargas/simulada', ['amount' => 50000, 'method' => 'pse', 'outcome' => 'approved'])->assertNotFound();
        $this->assertSame(53000, $client->fresh()->balance);
    }

    public function test_transfer_recharge_waits_for_the_admin(): void
    {
        Storage::fake('uploads');
        $client = $this->user('cliente@servigo.com');

        $this->actingAs($client)->post('/saldo/recargas', ['amount' => 5000, 'payment_method' => 'nequi', 'voucher' => UploadedFile::fake()->image('pago.jpg')])
            ->assertSessionHasErrors('amount');
        $this->post('/saldo/recargas', ['amount' => 30000, 'payment_method' => 'nequi'])->assertSessionHasErrors('voucher');
        $this->post('/saldo/recargas', ['amount' => 30000, 'payment_method' => 'nequi', 'voucher' => UploadedFile::fake()->image('pago.jpg')])
            ->assertSessionHas('success');

        $recharge = WalletTransaction::pendingRecharges()->where('amount', 30000)->firstOrFail();
        $this->assertSame(0, $client->fresh()->balance);

        $admin = $this->user('admin@servigo.com');
        $this->actingAs($admin)->get('/admin/recargas')->assertOk()->assertSee('$30.000');
        $this->put("/admin/recargas/{$recharge->id}", ['status' => 'approved'])->assertSessionHas('success');
        $this->assertSame(30000, $client->fresh()->balance);

        // No se puede aprobar dos veces
        $this->put("/admin/recargas/{$recharge->id}", ['status' => 'approved'])->assertStatus(422);
        $this->assertSame(30000, $client->fresh()->balance);
    }

    public function test_business_is_featured_with_balance(): void
    {
        $owner = $this->user('proveedor@servigo.com');
        $owner->update(['balance' => 12000]);
        $this->actingAs($owner);

        $this->post('/provider/1/destacar', ['plan' => 'week'])->assertSessionHas('success');
        $business = Business::find(1);
        $this->assertTrue($business->isFeatured());
        $this->assertSame(2000, $owner->fresh()->balance);
        $this->assertDatabaseHas('wallet_transactions', ['user_id' => $owner->id, 'type' => 'charge', 'concept' => 'destacado', 'amount' => 10000]);

        // Sin saldo suficiente no se cobra nada
        $until = $business->featured_until;
        $this->post('/provider/1/destacar', ['plan' => 'day'])->assertSessionHasErrors('balance');
        $this->assertSame(2000, $owner->fresh()->balance);
        $this->assertTrue($until->equalTo(Business::find(1)->featured_until));

        // Ni destacar un negocio ajeno
        $this->post('/provider/3/destacar', ['plan' => 'day'])->assertForbidden();

        // Los destacados salen primero en el directorio (visto por un visitante)
        auth()->logout();
        $this->assertSame('1', $this->get('/')->viewData('businesses')[0]['id']);
        $this->assertTrue($this->get('/')->viewData('businesses')[0]['featured']);
    }

    public function test_owner_lands_on_the_business_panel(): void
    {
        $owner = $this->user('proveedor@servigo.com');
        $this->actingAs($owner);

        // El dueño ve su panel: resumen, perfil completo y visibilidad opcional
        $page = $this->get('/provider/1')->assertOk()->assertViewHas('showPanel', true);
        $page->assertSee('Completa tu perfil')->assertSee('Catálogo y precios')->assertSee('Aparecer en el directorio es gratis, siempre.')
            ->assertDontSee('Ver como cliente')->assertSee('Vista del cliente')->assertSee('temporada (30 días)');

        // Siempre entra al panel (ya no existe la vista de perfil con botones de dueño)
        $this->get('/provider/1?vista=cliente')->assertOk()->assertViewHas('showPanel', true)->assertDontSee('Inbox Clientes');

        // La vista previa muestra el perfil como lo ven los clientes, sin contarse como visita
        $this->get('/provider/1?vista_previa=1')->assertOk()->assertViewHas('isOwner', false)->assertViewHas('showPanel', false)
            ->assertDontSee('Añadir Producto');
        $this->assertSame(0, ContactEvent::where('business_id', 1)->where('user_id', $owner->id)->count());

        // Las pestañas de antes siguen funcionando
        $this->get('/provider/1?panel=settings')->assertOk()->assertSee("initialTab: 'profile'", false);
    }

    public function test_owner_can_browse_as_a_client_with_the_same_account(): void
    {
        $owner = $this->user('proveedor@servigo.com');
        $this->actingAs($owner);

        $this->get('/provider/1')->assertViewHas('showPanel', true)->assertSee('Entrar como cliente')->assertDontSee('Explorar');

        // Entra como cliente: ve la página completa y su negocio como lo ve cualquiera
        $this->post('/modo-cliente')->assertRedirect(route('home'));
        $this->get('/')->assertOk()->assertSee('Estás navegando como cliente')->assertSee('Volver a mi negocio')
            ->assertSee('¿Qué servicio o negocio estás buscando')->assertDontSee('Vista del cliente')
            ->assertDontSee('Registrar mi negocio');
        $this->get('/provider/1')->assertOk()->assertViewHas('showPanel', false)->assertDontSee('Añadir Producto');

        // Vuelve a su negocio con un botón
        $this->post('/modo-negocio')->assertRedirect(route('provider.show', 1));
        $this->get('/provider/1')->assertViewHas('showPanel', true);
        $this->get('/')->assertDontSee('Estás navegando como cliente');

        // Un cliente normal no puede usar el cambio de modo
        $this->actingAs($this->user('cliente@servigo.com'))->post('/modo-cliente')->assertSessionMissing('client_mode');
    }

    public function test_owner_always_stays_in_the_panel_unless_in_client_mode(): void
    {
        $this->actingAs($this->user('proveedor@servigo.com'));

        // Al abrir o recargar páginas de cliente, vuelve a su panel
        foreach (['/', '/map', '/turismo', '/clasificados', '/anunciate', '/provider/3'] as $url) {
            $this->get($url)->assertRedirect(route('provider.show', 1));
        }
        $this->get('/provider/1')->assertOk()->assertViewHas('showPanel', true);
        $this->get('/saldo')->assertOk();

        // La Vista del cliente (solo mirar) sí puede mostrar el inicio
        $this->get('/?vista_previa=1')->assertOk();

        // En modo cliente navega libremente
        $this->post('/modo-cliente');
        $this->get('/')->assertOk();
        $this->get('/provider/3')->assertOk();
    }

    public function test_client_has_an_account_with_favorites_and_data(): void
    {
        $client = $this->user('cliente@servigo.com');
        $this->actingAs($client);

        // El corazón guarda y quita el favorito en su cuenta
        $this->postJson('/favoritos/1')->assertOk()->assertJson(['favorite' => true, 'count' => 1]);
        $this->assertTrue($client->favorites()->whereKey(1)->exists());

        $page = $this->get('/mi-cuenta')->assertOk()->assertSee('Hola,')->assertSee('Mis datos');
        $this->assertSame('1', $page->viewData('favorites')[0]['id']);
        $this->get('/')->assertSee('Mi cuenta');

        $this->postJson('/favoritos/1')->assertOk()->assertJson(['favorite' => false, 'count' => 0]);

        // Cambia sus datos y su contraseña (pidiendo la actual)
        $this->put('/mi-cuenta/datos', ['name' => 'Cliente Nuevo', 'phone' => '3001234567'])->assertRedirect(route('account', ['tab' => 'datos']));
        $this->assertSame('Cliente Nuevo', $client->fresh()->name);
        $this->put('/mi-cuenta/clave', ['current_password' => 'mala', 'password' => 'nuevaclave1', 'password_confirmation' => 'nuevaclave1'])->assertSessionHasErrors('current_password');
        $this->put('/mi-cuenta/clave', ['current_password' => 'password', 'password' => 'nuevaclave1', 'password_confirmation' => 'nuevaclave1'])->assertSessionHasNoErrors();
        $this->assertTrue(Hash::check('nuevaclave1', $client->fresh()->password));

        // Sin sesión, el corazón pide iniciar sesión
        auth()->logout();
        $this->postJson('/favoritos/1')->assertUnauthorized();

        // El dueño en modo negocio no entra a "Mi cuenta" (vuelve a su panel); en modo cliente sí
        $this->actingAs($this->user('proveedor@servigo.com'));
        $this->get('/mi-cuenta')->assertRedirect(route('provider.show', 1));
        $this->post('/modo-cliente');
        $this->get('/mi-cuenta')->assertOk();
    }

    public function test_only_businesses_publish_job_vacancies(): void
    {
        $job = ['kind' => 'job', 'category' => array_key_first(\App\Models\Classified::categoriesFor('job')), 'title' => 'Mesero', 'description' => 'Fines de semana', 'phone' => '3001234567'];

        // El cliente ve las vacantes y se postula, pero no publica
        $this->actingAs($this->user('cliente@servigo.com'));
        $this->get('/empleos')->assertOk()->assertViewHas('canPublish', false)->assertDontSee('Publicar vacante');
        $this->post('/clasificados', $job)->assertForbidden();
        $this->get('/')->assertDontSee('Que más gente te encuentre');

        // El negocio publica desde su panel (Empleos sí abre en modo negocio)
        $owner = $this->user('proveedor@servigo.com');
        $owner->update(['balance' => 50000]);
        $this->actingAs($owner);
        $this->get('/provider/1')->assertSee('Vacantes');
        $this->get('/empleos?publicar=1')->assertOk()->assertViewHas('canPublish', true)->assertSee('Publicar vacante');
        $this->post('/clasificados', $job)->assertSessionHasNoErrors();
        $this->assertTrue(\App\Models\Classified::where('title', 'Mesero')->where('user_id', $owner->id)->exists());

        // En modo cliente es un cliente más
        $this->post('/modo-cliente');
        $this->post('/clasificados', $job)->assertForbidden();
    }

    public function test_business_is_featured_for_a_season(): void
    {
        $owner = $this->user('proveedor@servigo.com');
        $owner->update(['balance' => 30000]);

        $this->actingAs($owner)->post('/provider/1/destacar', ['plan' => 'season'])
            ->assertRedirect(route('provider.show', ['business' => 1, 'panel' => 'visibility']));

        $this->assertSame(5000, $owner->fresh()->balance);
        $this->assertTrue(Business::find(1)->featured_until->greaterThan(now()->addDays(29)));
    }

    public function test_paid_seal_is_reviewed_by_the_admin(): void
    {
        $owner = $this->user('proveedor@servigo.com');
        $owner->update(['balance' => 40000]);
        Business::find(1)->update(['verified' => false, 'seal_status' => null]);

        Storage::fake('uploads');
        $documents = fn () => ['document_number' => '1.075.234.567', 'id_document' => UploadedFile::fake()->create('cedula.pdf', 100, 'application/pdf')];

        // Sin la cédula no se puede pedir ni se cobra
        $this->actingAs($owner)->post('/provider/1/sello', ['document_number' => '1.075.234.567'])->assertSessionHasErrors('id_document');
        $this->assertSame(40000, $owner->fresh()->balance);

        $this->actingAs($owner)->post('/provider/1/sello', $documents())->assertSessionHas('success');
        $this->assertSame('requested', Business::find(1)->seal_status);
        $this->assertNotNull(Business::find(1)->id_front_url);
        $this->assertSame(25000, $owner->fresh()->balance);

        // Rechazado: se devuelve el valor al saldo
        $admin = $this->user('admin@servigo.com');
        $this->actingAs($admin)->get('/admin/negocios')->assertOk()->assertSee('Sello pagado');
        $this->put('/admin/sellos/1', ['status' => 'rejected', 'notes' => 'RUT ilegible'])->assertSessionHas('success');
        $this->assertSame(40000, $owner->fresh()->balance);
        $this->assertFalse(Business::find(1)->verified);

        // Otra vez, y esta vez se otorga
        $this->actingAs($owner)->post('/provider/1/sello', $documents());
        $this->actingAs($admin)->put('/admin/sellos/1', ['status' => 'granted'])->assertSessionHas('success');
        $this->assertTrue(Business::find(1)->verified);
        $this->assertSame(25000, $owner->fresh()->balance);
    }

    public function test_promotion_is_paid_with_balance_for_own_business_only(): void
    {
        $owner = $this->user('proveedor@servigo.com');
        $owner->update(['balance' => 15000]);
        $this->actingAs($owner);

        $payload = [
            'display_name' => 'FOOD FACTORY',
            'title' => '¡2x1 en Hamburguesas!',
            'description' => 'Solo hoy',
            'promo_type' => 'fixed',
            'price' => 15000,
            'category_icon' => 'Utensils',
            'color' => 'from-[#ff5500] via-[#ff6a00] to-[#e64700]',
        ];

        $this->postJson('/promotions', $payload + ['business_id' => 3])->assertForbidden();
        $this->postJson('/promotions', $payload + ['business_id' => 1])->assertCreated()->assertJsonPath('balance', 5000);
        $this->assertTrue(Promotion::active()->where('business_id', 1)->where('title', '¡2x1 en Hamburguesas!')->exists());

        // Ya no alcanza el saldo
        $this->postJson('/promotions', $payload + ['business_id' => 1])->assertUnprocessable()->assertJsonPath('needsRecharge', true);
        $this->assertSame(1, Promotion::where('title', '¡2x1 en Hamburguesas!')->count());
        $this->assertSame(5000, $owner->fresh()->balance);
    }

    /*
    |--------------------------------------------------------------------------
    | Clasificados, empleos, patrocinios y administración
    |--------------------------------------------------------------------------
    */

    public function test_classifieds_are_free_and_jobs_are_paid(): void
    {
        $client = $this->user('cliente@servigo.com');
        $this->actingAs($client);

        $this->get('/clasificados')->assertOk()->assertSee('Vendo moto Boxer 2019');
        $this->get('/empleos')->assertOk()->assertSee('Se necesita auxiliar de cocina');

        $this->post('/clasificados', [
            'kind' => 'classified', 'category' => 'lotes', 'title' => 'Lote en la vereda', 'description' => 'Con agua y luz', 'price' => 30000000, 'phone' => '318 765 4321',
        ])->assertSessionHas('success');
        $this->assertDatabaseHas('classifieds', ['title' => 'Lote en la vereda', 'kind' => 'classified', 'status' => 'active']);

        // Empleo (lo publica un negocio) sin saldo: no se publica
        $owner = $this->user('proveedor@servigo.com');
        $owner->update(['balance' => 0]);
        $this->actingAs($owner);
        $this->post('/clasificados', [
            'kind' => 'job', 'category' => 'campo', 'title' => 'Recolector de café', 'description' => 'Temporada', 'phone' => '318 765 4321',
        ])->assertSessionHasErrors('balance');
        $this->assertDatabaseMissing('classifieds', ['title' => 'Recolector de café']);

        $owner->update(['balance' => 10000]);
        $this->post('/clasificados', [
            'kind' => 'job', 'category' => 'campo', 'title' => 'Recolector de café', 'description' => 'Temporada', 'phone' => '318 765 4321',
        ])->assertSessionHas('success');
        $this->assertSame(5000, $owner->fresh()->balance);

        $this->actingAs($client);
        $client->update(['balance' => 5000]);

        // Destacar el clasificado propio
        $lote = Classified::where('title', 'Lote en la vereda')->firstOrFail();
        $this->post("/clasificados/{$lote->id}/destacar")->assertSessionHas('success');
        $this->assertTrue($lote->fresh()->isFeatured());
        $this->assertSame(2000, $client->fresh()->balance);

        // Uno ajeno no
        $other = Classified::where('title', 'Se necesita auxiliar de cocina')->firstOrFail();
        $this->post("/clasificados/{$other->id}/destacar")->assertForbidden();
        $this->delete("/clasificados/{$other->id}")->assertForbidden();

        $this->delete("/clasificados/{$lote->id}")->assertSessionHas('success');
        $this->assertFalse($this->get('/clasificados')->viewData('items')->contains('id', $lote->id));
    }

    public function test_sponsors_events_and_advertise_page_are_shown(): void
    {
        $this->get('/')->assertOk()
            ->assertSee('Cooperativa del Huila (demo)')
            ->assertSee('Alcaldía Municipal (demo)')
            ->assertSee('Festival del Bambuco Yaguareño');

        Sponsor::where('name', 'Cooperativa del Huila (demo)')->update(['ends_on' => today()->subDay()]);
        $this->assertTrue($this->get('/')->viewData('homeSponsors')->isEmpty());

        $this->get('/anunciate')->assertOk()->assertSee('Planes de visibilidad')->assertSee('$3.000 / día');
    }

    public function test_admin_pages_and_settings(): void
    {
        Storage::fake('uploads');
        $this->actingAs($this->user('admin@servigo.com'));

        foreach (['/admin', '/admin/negocios', '/admin/recargas', '/admin/patrocinios', '/admin/eventos', '/admin/usuarios', '/admin/reportes', '/admin/ajustes'] as $page) {
            $this->get($page)->assertOk();
        }
        $this->get('/admin/reportes?meses=3')->assertOk()->assertSee('Negocio destacado');

        $prices = Setting::prices();
        $prices['price_featured_day'] = 4000;
        $this->put('/admin/ajustes', ['prices' => $prices, 'whatsapp' => '300 123 4567', 'account_number' => '3001234567', 'account_holder' => 'Comercity'])
            ->assertSessionHas('success');
        $this->assertSame(4000, Setting::price('price_featured_day'));
        $this->assertSame('https://wa.me/573001234567?text=Hola', Setting::servigoWhatsappUrl('Hola'));

        $this->post('/admin/patrocinios', [
            'name' => 'Ferretería Aliada', 'placement' => 'category', 'category_id' => 'ferreteria',
            'starts_on' => today()->toDateString(), 'ends_on' => today()->addMonth()->toDateString(), 'monthly_amount' => 80000,
        ])->assertSessionHas('success');
        $this->assertDatabaseHas('sponsors', ['name' => 'Ferretería Aliada', 'category_id' => 'ferreteria']);

        $this->post('/admin/eventos', ['title' => 'Feria ganadera', 'starts_at' => now()->addWeek()->format('Y-m-d\TH:i')])->assertSessionHas('success');
        $this->get('/turismo')->assertSee('Feria ganadera');
    }

    /*
    |--------------------------------------------------------------------------
    | Reseñas y panel del negocio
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
            'type' => 'commerce',
            'category' => 'panaderias',
            'phone' => '315 123 4567',
            'address' => 'Carrera 5 # 4-20, Yaguará',
            'payment_methods' => ['nequi', 'efectivo'],
        ])->assertRedirect(route('business.register'))->assertSessionHas('business_registered');

        $business = Business::where('name', 'Panadería La Espiga')->firstOrFail();
        // Aparece al instante y gratis en el directorio
        $this->assertSame('approved', $business->verification_status);
        $this->assertSame('panaderias', $business->category_id);
        $this->assertSame(['nequi', 'efectivo'], $business->payment_methods);
        $this->assertSame('provider', $client->fresh()->roleName());
        // Estar en el directorio no da el sello verificado: ese se paga aparte
        $this->assertFalse($business->verified);

        $this->post('/logout');
        $this->get('/')->assertSee('Panadería La Espiga');

        // El admin puede ocultarlo y volver a publicarlo
        $admin = $this->user('admin@servigo.com');
        $this->actingAs($admin)->get('/admin/negocios')->assertOk()->assertSee('Panadería La Espiga')->assertSee('Ocultar');
        $this->put("/admin/negocios/{$business->id}", ['status' => 'rejected', 'notes' => 'Oculto por el administrador'])
            ->assertSessionHas('success');
        $this->assertSame('rejected', $business->fresh()->verification_status);
        $this->get('/admin/negocios')->assertSee('Volver a publicar');
        $this->post('/logout');
        $this->get('/')->assertDontSee('Panadería La Espiga');

        $this->actingAs($admin)->put("/admin/negocios/{$business->id}", ['status' => 'approved']);
        $this->post('/logout');
        $this->get('/')->assertSee('Panadería La Espiga');
    }

    public function test_business_registration_is_free_and_simple(): void
    {
        $page = $this->get('/register-business')->assertOk();
        $page->assertSee('Registrar mi negocio gratis')->assertSee('WhatsApp del negocio')->assertSee('Tu cuenta');
        // Ya no se piden documentos, NIT ni datos bancarios para aparecer en el directorio
        $page->assertDontSee('RUT')->assertDontSee('Certificación Bancaria')->assertDontSee('NIT o Cédula');
    }

    public function test_guest_registers_a_business_with_a_real_account(): void
    {
        $this->post('/register-business', [
            'businessName' => 'Papelería El Lápiz',
            'type' => 'commerce',
            'category' => 'otra',
            'category_other' => 'papelería',
            'phone' => '310 555 1234',
            'address' => 'Calle 4 # 3-10, Yaguará',
            'owner_name' => 'Marta Rojas',
            'email' => 'marta@ejemplo.com',
            'password' => 'secreto123',
        ])->assertRedirect(route('business.register'))->assertSessionHas('business_registered');

        // Queda con su cuenta creada y la sesión iniciada
        $this->assertAuthenticated();
        $owner = $this->user('marta@ejemplo.com');
        $this->assertSame('provider', $owner->roleName());
        $this->assertTrue(Hash::check('secreto123', $owner->password));

        $business = Business::where('name', 'Papelería El Lápiz')->firstOrFail();
        $this->assertSame($owner->id, $business->user_id);
        $this->assertSame('Papelería', $business->category_label);
        $this->assertSame('approved', $business->verification_status);
        $this->assertSame(['efectivo'], $business->payment_methods);

        // Con esa cuenta entra después a su panel
        $this->post('/logout');
        $this->post('/login', ['email' => 'marta@ejemplo.com', 'password' => 'secreto123'])
            ->assertRedirect(route('provider.show', $business));
    }

    public function test_guest_business_registration_requires_account_fields(): void
    {
        $this->post('/register-business', [
            'businessName' => 'Sin Cuenta',
            'type' => 'service',
            'category' => 'electricistas',
            'phone' => '310 000 0000',
            'address' => 'Calle 1',
        ])->assertSessionHasErrors(['owner_name', 'email', 'password']);

        $this->assertGuest();
        $this->assertFalse(Business::where('name', 'Sin Cuenta')->exists());
    }

    public function test_provider_inbox_shows_client_messages(): void
    {
        $this->actingAs($this->user('proveedor@servigo.com'))
            ->get('/provider/1')
            ->assertOk()
            ->assertSee('Bandeja de Entrada')
            ->assertSee('Laura Morales')
            ->assertSee('Hola, ¿tienen disponibilidad de Quesillo de kilo para hoy?')
            ->assertSee(route('chat', ['business' => 1, 'client' => 19]));

        $this->assertSame(2, Message::where('receiver_id', 2)->count());
    }

    /*
    |--------------------------------------------------------------------------
    | Arranque con datos reales y super admins
    |--------------------------------------------------------------------------
    */

    public function test_purge_migration_removes_demo_data_but_keeps_system_data(): void
    {
        $migration = require database_path('migrations/2026_12_15_000000_purge_demo_data.php');
        $migration->up();

        $this->assertSame(0, User::count());
        $this->assertSame(0, Business::count());
        $this->assertSame(0, Review::count());
        $this->assertSame(0, Promotion::count());
        $this->assertSame(0, Sponsor::count());
        $this->assertSame(0, Classified::count());
        $this->assertSame(0, WalletTransaction::count());
        $this->assertSame(3, Role::count());
        $this->assertGreaterThan(10, Category::count());

        $this->get('/')->assertOk()->assertSee('establecimientos');
    }

    public function test_production_seeder_only_loads_system_data(): void
    {
        $migration = require database_path('migrations/2026_12_15_000000_purge_demo_data.php');
        $migration->up();

        $this->app['env'] = 'production';
        $this->app->make(DatabaseSeeder::class)->setContainer($this->app)->__invoke();
        $this->app['env'] = 'testing';

        $this->assertSame(0, User::count());
        $this->assertSame(0, Business::count());
        $this->assertSame(3, Role::count());
    }

    public function test_super_admin_command_creates_owner_with_env_password(): void
    {
        putenv('SUPERADMIN_PASSWORD=ClaveSegura2026');

        $this->artisan('servigo:super-admin', ['--name' => 'Dueña Uno', '--email' => 'Duena@Ejemplo.com', '--no-interaction' => true])
            ->assertSuccessful();

        putenv('SUPERADMIN_PASSWORD');

        $owner = $this->user('duena@ejemplo.com');
        $this->assertTrue($owner->hasRole('admin'));
        $this->assertTrue(Hash::check('ClaveSegura2026', $owner->password));

        $this->post('/login', ['email' => 'duena@ejemplo.com', 'password' => 'ClaveSegura2026']);
        $this->assertAuthenticatedAs($owner);
        $this->get('/admin')->assertOk();
    }

    public function test_super_admin_command_rejects_weak_password(): void
    {
        putenv('SUPERADMIN_PASSWORD=corta');

        $this->artisan('servigo:super-admin', ['--name' => 'X', '--email' => 'x@ejemplo.com', '--no-interaction' => true])
            ->assertFailed();

        putenv('SUPERADMIN_PASSWORD');
        $this->assertNull(User::where('email', 'x@ejemplo.com')->first());
    }

    public function test_super_admin_can_add_another_owner_but_others_cannot(): void
    {
        $payload = ['name' => 'Socio Dos', 'email' => 'socio@ejemplo.com', 'password' => 'OtraClave2026', 'password_confirmation' => 'OtraClave2026'];

        $this->actingAs($this->user('proveedor@servigo.com'))
            ->post(route('admin.usuarios.store'), $payload)->assertRedirect();
        $this->assertNull(User::where('email', 'socio@ejemplo.com')->first());

        $this->actingAs($this->user('admin@servigo.com'))
            ->post(route('admin.usuarios.store'), $payload)->assertSessionHasNoErrors();

        $this->assertTrue($this->user('socio@ejemplo.com')->hasRole('admin'));
        $this->get(route('admin.usuarios'))->assertOk()->assertSee('Socio Dos')->assertSee('Super admins');
    }

    /*
    |--------------------------------------------------------------------------
    | Panel del negocio: catálogo, fotos, galería y datos
    |--------------------------------------------------------------------------
    */

    public function test_owner_manages_products_with_photos(): void
    {
        Storage::fake('uploads');
        $owner = $this->user('proveedor@servigo.com');
        $business = Business::findOrFail(1);
        $before = $business->products()->count();

        $this->actingAs($owner)->post(route('provider.products.store', $business), [
            'name' => 'Mojarra frita',
            'price' => 25000,
            'unit' => 'plato',
            'category' => 'Almuerzos',
            'description' => 'Con patacón y arroz',
            'is_available' => '1',
            'image' => UploadedFile::fake()->image('mojarra.jpg', 2400, 1600),
        ])->assertRedirect(route('provider.show', ['business' => $business, 'panel' => 'menu']));

        $product = $business->products()->latest('id')->first();
        $this->assertSame($before + 1, $business->products()->count());
        $this->assertSame('Mojarra frita', $product->name);
        $this->assertStringStartsWith('/uploads/media_producto_', $product->image);
        Storage::disk('uploads')->assertExists(basename($product->image));

        $oldImage = basename($product->image);
        $this->post(route('provider.products.save', [$business, $product]), [
            'name' => 'Mojarra frita grande',
            'price' => 30000,
            'is_available' => '0',
            'remove_image' => '1',
        ])->assertSessionHasNoErrors();

        $product->refresh();
        $this->assertSame('Mojarra frita grande', $product->name);
        $this->assertSame(30000.0, $product->price);
        $this->assertFalse($product->is_available);
        $this->assertNull($product->image);
        Storage::disk('uploads')->assertMissing($oldImage);

        $this->get(route('provider.show', ['business' => $business, 'panel' => 'menu']))
            ->assertOk()->assertSee('Mojarra frita grande')->assertSee('Producto actualizado.');

        $this->delete(route('provider.products.destroy', [$business, $product]))->assertRedirect();
        $this->assertModelMissing($product);
    }

    public function test_only_the_owner_can_manage_the_catalog(): void
    {
        $business = Business::findOrFail(1);
        $product = $business->products()->firstOrFail();

        $this->actingAs($this->user('cliente@servigo.com'))
            ->post(route('provider.products.store', $business), ['name' => 'X', 'price' => 1])
            ->assertRedirect();

        $otherProvider = User::factory()->create(['role_id' => Role::PROVIDER]);
        $this->actingAs($otherProvider)
            ->delete(route('provider.products.destroy', [$business, $product]))->assertForbidden();
        $this->actingAs($otherProvider)
            ->put(route('provider.profile.update', $business), ['name' => 'Hack', 'address' => 'x', 'phone' => '3120000000'])->assertForbidden();

        $this->assertModelExists($product);
        $this->assertNotSame('Hack', $business->fresh()->name);
    }

    public function test_owner_updates_photos_gallery_and_business_data(): void
    {
        Storage::fake('uploads');
        $owner = $this->user('proveedor@servigo.com');
        $business = Business::findOrFail(1);
        $business->update(['gallery' => []]);

        $this->actingAs($owner)->post(route('provider.photos.update', $business), [
            'avatar' => UploadedFile::fake()->image('logo.png', 800, 800),
            'cover' => UploadedFile::fake()->image('portada.jpg', 1920, 1080),
        ])->assertSessionHasNoErrors();

        $business->refresh();
        $this->assertStringStartsWith('/uploads/media_logo_', $business->avatar);
        $this->assertStringStartsWith('/uploads/media_portada_', $business->cover_image);
        $this->assertSame($business->cover_image, $business->image_banner);

        $this->post(route('provider.gallery.store', $business), [
            'photos' => [UploadedFile::fake()->image('a.jpg'), UploadedFile::fake()->image('b.jpg')],
        ])->assertSessionHasNoErrors();
        $this->assertCount(2, $business->fresh()->gallery);

        $first = $business->fresh()->gallery[0];
        $this->delete(route('provider.gallery.destroy', $business), ['photo' => $first])->assertSessionHasNoErrors();
        $this->assertSame([$business->fresh()->gallery[0]], array_values(array_diff($business->fresh()->gallery, [$first])));
        $this->assertCount(1, $business->fresh()->gallery);
        Storage::disk('uploads')->assertMissing(basename($first));

        $this->post(route('provider.gallery.store', $business), [
            'photos' => array_map(fn ($i) => UploadedFile::fake()->image("f{$i}.jpg"), range(1, 12)),
        ])->assertSessionHasErrors('photos');

        $this->put(route('provider.profile.update', $business), [
            'name' => 'Food Factory Yaguará',
            'phone' => '312 555 0000',
            'address' => 'Calle 3 # 4-10, Centro',
            'schedule' => 'Lun a Sáb 11 a.m. – 9 p.m.',
            'description' => 'Comidas rápidas',
            'payment_methods' => ['nequi', 'efectivo'],
        ])->assertRedirect(route('provider.show', ['business' => $business, 'panel' => 'profile']));

        $business->refresh();
        $this->assertSame('Food Factory Yaguará', $business->name);
        $this->assertSame('312 555 0000', $business->phone);
        $this->assertSame(['nequi', 'efectivo'], $business->payment_methods);

        $this->put(route('provider.profile.update', $business), ['name' => 'X', 'address' => 'Y', 'phone' => 'llámame'])
            ->assertSessionHasErrors('phone');
    }

    public function test_rating_is_the_real_average_and_new_businesses_show_nuevo(): void
    {
        $business = Business::findOrFail(1);
        $business->reviews()->delete();
        $business->update(['rating' => 0, 'reviews_count' => 0]);
        $this->assertSame('Nuevo', $business->fresh()->ratingLabel());

        foreach ([5, 2] as $stars) {
            $client = User::factory()->create(['role_id' => Role::CLIENT]);
            $this->actingAs($client)->post(route('reviews.store', $business), [
                'rating' => $stars,
                'comment' => 'Opinión real del cliente número '.$stars,
            ])->assertSessionHasNoErrors();
        }

        $business->refresh();
        $this->assertSame(2, $business->reviews_count);
        $this->assertSame('3.5', $business->ratingLabel());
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

    public function test_admin_sees_business_accounts_without_a_business(): void
    {
        User::create([
            'role_id' => \App\Models\Role::PROVIDER,
            'name' => 'Dueño Sin Negocio',
            'email' => 'sinnegocio@ejemplo.com',
            'password' => Hash::make('secreto123'),
            'estado' => 'activo',
        ]);

        $this->actingAs($this->user('admin@servigo.com'))
            ->get('/admin/negocios')
            ->assertOk()
            ->assertSee('Total guardados')
            ->assertSee('Cuentas de negocio sin negocio guardado')
            ->assertSee('sinnegocio@ejemplo.com');
    }
}
