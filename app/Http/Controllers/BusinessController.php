<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreBusinessRequest;
use App\Http\Resources\BusinessResource;
use App\Models\Business;
use App\Models\Category;
use App\Models\Message;
use App\Models\Role;
use App\Models\Setting;
use App\Models\User;
use Illuminate\Auth\Events\Registered;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\View\View;

class BusinessController extends Controller
{
    /**
     * Perfil público del negocio (y panel del dueño cuando él lo visita).
     * Cada visita de otra persona se cuenta una vez al día para las estadísticas.
     */
    public function show(Request $request, Business $business): View
    {
        $business->load(['category', 'products', 'reviews' => fn ($q) => $q->with('user')->latest()]);

        $user = $request->user();
        // ?vista_previa=1: el dueño ve su perfil exactamente como un cliente (desde "Vista del cliente")
        // En modo cliente también ve su perfil como lo ve cualquier cliente
        $previewing = ($request->boolean('vista_previa') || ClientModeController::active($request)) && $business->isOwnedBy($user);
        $isOwner = $business->isOwnedBy($user) && ! $previewing;
        $likedReviews = session('liked_reviews', []);

        if (! $isOwner && ! $previewing) {
            ContactController::recordView($request, $business);
        }

        $reviews = $business->reviews->map(fn ($review) => [
            'id' => $review->id,
            'author' => $review->authorName(),
            'avatar' => $review->authorAvatar(),
            'rating' => $review->rating,
            'date' => $review->dateLabel(),
            'verifiedPurchase' => $review->verified_purchase,
            'comment' => $review->comment,
            'likes' => $review->likes,
            'isLiked' => in_array($review->id, $likedReviews, true),
        ])->values();

        return view('provider.show', [
            'business' => $business,
            'businessData' => (new BusinessResource($business))->resolve($request),
            'reviews' => $reviews,
            'promotions' => $business->promotions()->active()->latest('starts_at')->get(),
            'isOwner' => $isOwner,
            // El dueño siempre entra a su panel
            'showPanel' => $isOwner,
            'contactsCount' => $business->contactEvents()->contacts()->where('created_at', '>=', now()->subDays(30))->count(),
            'inbox' => $isOwner ? $this->inbox($business) : [],
            'dashboard' => $isOwner ? $this->dashboard($business, $user) : null,
        ]);
    }

    /**
     * Formulario de registro gratuito del negocio.
     */
    public function create(): View
    {
        return view('business.register', [
            'categories' => Category::orderBy('position')->get(['id', 'label']),
        ]);
    }

    /**
     * Guarda el negocio. Aparecer en el directorio es gratis y al instante; el admin puede
     * ocultar los perfiles falsos. Quien no tenía cuenta queda con su cuenta creada y con sesión iniciada.
     */
    public function store(StoreBusinessRequest $request): RedirectResponse
    {
        $validated = $request->validated();

        $avatar = $request->hasFile('photo')
            ? \App\Services\ImageUploader::store($request->file('photo'), 'logo', 600)
            : '/images/servigo-logo-2026.webp';

        // Todo o nada: si el negocio no se guarda, tampoco queda la cuenta a medias
        // (si quedara, al intentarlo otra vez saldría "el correo ya está registrado").
        [$owner, $business] = DB::transaction(function () use ($request, $validated, $avatar) {
            $category = $this->resolveCategory($validated);
            $owner = $this->resolveOwner($request, $validated);

            $business = Business::create([
                'user_id' => $owner->id,
                'category_id' => $category->id,
                'category_label' => $category->label,
                'name' => $validated['businessName'],
                'type' => $validated['type'],
                'description' => $validated['description'] ?? null,
                'address' => $validated['address'],
                'phone' => $validated['phone'],
                'schedule' => $validated['schedule'] ?? null,
                'response_time' => 'Por WhatsApp',
                'rating' => 0,
                'reviews_count' => 0,
                'verified' => false,
                // Aparecer en el directorio es gratis y al instante; el admin puede ocultarlo después.
                'verification_status' => 'approved',
                'owner_name' => $owner->name,
                'avatar' => $avatar,
                'payment_methods' => $validated['payment_methods'] ?? ['efectivo'],
            ]);

            return [$owner, $business];
        });

        if (! $request->user()) {
            event(new Registered($owner));
            Auth::login($owner);
            $request->session()->regenerate();
        }

        return redirect()->route('business.register')->with('business_registered', [
            'name' => $business->name,
            'url' => route('provider.show', $business),
        ]);
    }

    /**
     * Categoría elegida de la lista, o una nueva si el negocio escribió "Otra".
     */
    private function resolveCategory(array $validated): Category
    {
        if ($validated['category'] !== 'otra') {
            return Category::findOrFail($validated['category']);
        }

        $label = Str::ucfirst(trim($validated['category_other']));

        return Category::firstOrCreate(
            ['id' => Str::limit(Str::slug($label, '_'), 50, '')],
            ['label' => $label, 'icon' => 'store', 'position' => 100],
        );
    }

    /**
     * El dueño es el usuario con sesión; un cliente que registra su negocio pasa a ser proveedor.
     * Quien no tenía cuenta la crea con su nombre, correo y contraseña, y entra de una vez.
     */
    private function resolveOwner(StoreBusinessRequest $request, array $validated): User
    {
        $user = $request->user();

        if ($user) {
            if ($user->hasRole('client')) {
                $user->update(['role_id' => Role::PROVIDER]);
            }

            return $user;
        }

        $user = User::create([
            'role_id' => Role::PROVIDER,
            'name' => $validated['owner_name'],
            'email' => $validated['email'],
            'password' => Hash::make($validated['password']),
            'phone' => $validated['phone'],
            'estado' => 'activo',
        ]);

        return $user;
    }

    /**
     * Guarda un archivo en public/uploads (disco "uploads") y devuelve su URL.
     */
    public static function storeUpload(UploadedFile $file, string $prefix): string
    {
        $fileName = 'media_'.$prefix.'_'.time().'_'.Str::random(6).'.'.$file->getClientOriginalExtension();
        $file->storeAs('', $fileName, 'uploads');

        return '/uploads/'.$fileName;
    }

    /**
     * Bandeja del proveedor: últimos mensajes que le escribieron los clientes.
     */
    private function inbox(Business $business): array
    {
        return Message::with('sender')
            ->where('business_id', $business->id)
            ->where('receiver_id', $business->user_id)
            ->latest()
            ->get()
            ->unique('sender_id')
            ->map(fn (Message $message) => [
                'customer' => $message->sender->name,
                'avatar' => $message->sender->avatar ?? '/images/avatar.svg',
                'preview' => $message->content,
                'time' => self::timeLabel($message->created_at),
                'unread' => ! $message->is_read,
                'chatUrl' => route('chat', ['business' => $business->id, 'client' => $message->sender_id]),
            ])
            ->values()
            ->all();
    }

    /**
     * Datos del panel del proveedor: estadísticas de contactos, visibilidad pagada y promociones.
     */
    private function dashboard(Business $business, User $owner): array
    {
        return [
            'promotions' => $business->promotions()->active()->latest('starts_at')->get(),
            'stats' => ContactController::statsFor($business),
            'previous' => ContactController::previousPeriodFor($business),
            'checklist' => self::profileChecklist($business),
            'balance' => $owner->balance,
            'prices' => Setting::prices(),
        ];
    }

    /**
     * Qué tan completo está el perfil. Un perfil completo recibe más contactos.
     * Cada paso indica en qué pestaña del panel se completa.
     *
     * @return array<int, array{label: string, done: bool, tab: string}>
     */
    public static function profileChecklist(Business $business): array
    {
        $hasLogo = $business->avatar && ! str_contains($business->avatar, 'servigo-logo');

        return [
            ['label' => 'WhatsApp y dirección', 'done' => filled($business->phone) && filled($business->address), 'tab' => 'profile'],
            ['label' => 'Logo o foto del negocio', 'done' => (bool) $hasLogo, 'tab' => 'profile'],
            ['label' => 'Foto de portada', 'done' => filled($business->image_banner ?: $business->cover_image), 'tab' => 'profile'],
            ['label' => 'Descripción de lo que ofreces', 'done' => mb_strlen((string) $business->description) >= 30, 'tab' => 'profile'],
            ['label' => 'Horario de atención', 'done' => filled($business->schedule), 'tab' => 'profile'],
            ['label' => 'Al menos 3 productos o servicios con precio', 'done' => $business->products->count() >= 3, 'tab' => 'menu'],
            ['label' => 'Al menos 3 fotos en la galería', 'done' => count($business->gallery ?? []) >= 3, 'tab' => 'gallery'],
        ];
    }

    public static function timeLabel($date): string
    {
        $minutes = (int) $date->diffInMinutes(now());

        return match (true) {
            $minutes < 1 => 'Justo ahora',
            $minutes < 60 => "Hace {$minutes} min",
            $minutes < 120 => 'Hace 1 hora',
            $minutes < 1440 => 'Hace '.intdiv($minutes, 60).' horas',
            $minutes < 2880 => 'Ayer',
            default => $date->format('d/m/Y'),
        };
    }
}
