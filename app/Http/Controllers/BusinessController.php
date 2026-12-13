<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreBusinessRequest;
use App\Http\Resources\BusinessResource;
use App\Models\Business;
use App\Models\Category;
use App\Models\Message;
use App\Models\Order;
use App\Models\Role;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\View\View;

class BusinessController extends Controller
{
    /**
     * Categorías del formulario de registro de negocio.
     */
    public const REGISTER_CATEGORIES = [
        'Gastronomía & Restaurantes',
        'Comercio & Tiendas Locales',
        'Servicios Técnicos & Mantenimiento',
        'Hotelería & Turismo',
        'Salud & Belleza',
        'Agro & Productos del Campo',
        'Transporte & Logística',
        'Artesanías & Emprendimientos',
    ];

    /**
     * Documentos KYC que se piden al registrar un negocio.
     */
    public const REQUIRED_DOCUMENTS = [
        ['id' => 'id_document', 'title' => 'Documento de Identidad (C.C. o C.E.)', 'description' => 'Copia legible por ambas caras del propietario o representante legal.', 'required' => true, 'badge' => 'Obligatorio'],
        ['id' => 'rut', 'title' => 'RUT Actualizado (DIAN)', 'description' => 'Registro Único Tributario con actividad económica (código CIIU) visible.', 'required' => true, 'badge' => 'Obligatorio'],
        ['id' => 'camara_comercio', 'title' => 'Cámara de Comercio / Registro Mercantil', 'description' => 'Certificado de existencia no mayor a 60 días (o acta de personería si aplica).', 'required' => false, 'badge' => 'Recomendado'],
        ['id' => 'cert_bancaria', 'title' => 'Certificación Bancaria o Comprobante Nequi/Daviplata', 'description' => 'Documento para validar la titularidad donde recibirás pagos y liquidaciones.', 'required' => true, 'badge' => 'Obligatorio'],
        ['id' => 'sanidad', 'title' => 'Concepto Sanitario o Manipulación de Alimentos', 'description' => 'Requerido para establecimientos de comida, bares y restaurantes.', 'required' => false, 'badge' => 'Según Categoría'],
    ];

    /**
     * Perfil público del negocio (y panel del dueño cuando él lo visita).
     */
    public function show(Request $request, Business $business): View
    {
        $business->load(['category', 'products', 'reviews' => fn ($q) => $q->with('user')->latest()]);

        $user = $request->user();
        $isOwner = $business->isOwnedBy($user);
        $likedReviews = session('liked_reviews', []);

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
            // Pueden comprar los invitados, clientes y proveedores que no son dueños; nunca el admin
            'canPurchase' => ! $isOwner && ! $user?->hasRole('admin', 'delivery'),
            'dealsClosed' => $business->deals()->count() + $business->orders()->where('status', 'delivered')->count(),
            'inbox' => $isOwner ? $this->inbox($business) : [],
            'dashboard' => $isOwner ? $this->dashboard($business) : null,
        ]);
    }

    /**
     * Formulario de registro de negocio (3 pasos).
     */
    public function create(): View
    {
        return view('business.register', [
            'categories' => self::REGISTER_CATEGORIES,
            'documents' => self::REQUIRED_DOCUMENTS,
        ]);
    }

    /**
     * Guarda la solicitud de registro. Queda pendiente de aprobación por el administrador.
     */
    public function store(StoreBusinessRequest $request): RedirectResponse
    {
        $validated = $request->validated();

        $category = Category::firstOrCreate(
            ['id' => Str::slug($validated['category'], '_')],
            ['label' => $validated['category'], 'icon' => 'store', 'position' => 100],
        );

        $owner = $this->resolveOwner($request, $validated);

        $documents = [];
        foreach ($request->file('documents', []) as $documentId => $file) {
            $documents[$documentId] = $this->storeUpload($file, $documentId);
        }

        $paymentMethods = collect(['nequi', 'daviplata', 'bancos', 'efectivo'])
            ->filter(fn ($method) => $request->boolean('accept_'.$method))
            ->values()
            ->all();

        $business = Business::create([
            'user_id' => $owner->id,
            'category_id' => $category->id,
            'category_label' => $category->label,
            'name' => $validated['businessName'],
            'type' => str_contains($validated['category'], 'Servicios') ? 'service' : 'commerce',
            'description' => $validated['description'] ?? null,
            'address' => $validated['address'],
            'phone' => $validated['phone'],
            'schedule' => $validated['schedule'] ?? null,
            'response_time' => 'Pendiente',
            'verified' => false,
            'verification_status' => 'pending',
            'nit' => $validated['nit'],
            'owner_name' => $owner->name,
            'document_type' => 'Cédula / NIT',
            'document_number' => $validated['nit'],
            'id_front_url' => $documents['id_document'] ?? null,
            'rut_doc_url' => $documents['rut'] ?? null,
            'kyc_documents' => $documents,
            'avatar' => '/uploads/servigo-icon.png',
            'payment_methods' => $paymentMethods ?: ['efectivo'],
        ]);

        return redirect()->route('business.register')->with('business_registered', [
            'name' => $business->name,
            'url' => route('provider.show', $business),
        ]);
    }

    /**
     * El dueño es el usuario con sesión; un cliente que registra su negocio pasa a ser proveedor.
     */
    private function resolveOwner(Request $request, array $validated): User
    {
        $user = $request->user();

        if ($user) {
            if ($user->hasRole('client')) {
                $user->update(['role_id' => Role::PROVIDER]);
            }

            return $user;
        }

        // Invitado: se crea su cuenta de proveedor; las credenciales se envían al aprobarlo
        return User::create([
            'role_id' => Role::PROVIDER,
            'name' => $validated['businessName'],
            'email' => Str::slug($validated['businessName']).'-'.Str::lower(Str::random(4)).'@servi-go.com',
            'password' => Hash::make(Str::random(16)),
            'phone' => $validated['phone'],
            'address' => $validated['address'],
            'estado' => 'activo',
        ]);
    }

    /**
     * Guarda un archivo en public/uploads (disco "uploads") y devuelve su URL.
     */
    private function storeUpload(UploadedFile $file, string $prefix): string
    {
        $fileName = 'media_'.$prefix.'_'.time().'_'.Str::random(6).'.'.$file->getClientOriginalExtension();
        $file->storeAs('', $fileName, 'uploads');

        return '/uploads/'.$fileName;
    }

    /**
     * Bandeja del proveedor: últimos mensajes de clientes y pedidos recibidos.
     */
    private function inbox(Business $business): array
    {
        $chats = Message::with('sender')
            ->where('business_id', $business->id)
            ->where('receiver_id', $business->user_id)
            ->latest()
            ->get()
            ->unique('sender_id')
            ->map(fn (Message $message) => [
                'type' => 'chat',
                'customer' => $message->sender->name,
                'avatar' => $message->sender->avatar ?? 'https://i.pravatar.cc/150?img='.(($message->sender_id % 70) + 1),
                'preview' => $message->type === 'deal' ? 'Cotización enviada' : $message->content,
                'time' => $message->created_at,
                'unread' => ! $message->is_read,
                'amount' => null,
            ]);

        $orders = Order::with(['user', 'items'])
            ->where('business_id', $business->id)
            ->latest()
            ->take(10)
            ->get()
            ->map(fn (Order $order) => [
                'type' => 'order',
                'customer' => $order->customer_name,
                'avatar' => $order->user?->avatar ?? 'https://i.pravatar.cc/150?img='.(($order->id % 70) + 1),
                'preview' => 'Pedido '.$order->invoice_number.': '.$order->items->pluck('product_name')->join(' + ')
                    .($order->delivery_mode === 'delivery' ? ' + Domicilio' : ''),
                'time' => $order->created_at,
                'unread' => $order->payment_status === 'verifying',
                'amount' => '$'.number_format($order->total_amount, 0, ',', '.'),
                // Datos para que el dueño verifique el comprobante de la transferencia
                'payment' => [
                    'url' => route('provider.orders.payment', [$business, $order]),
                    'status' => $order->payment_status,
                    'label' => OrderController::PAYMENT_STATUS_LABELS[$order->payment_status] ?? 'Pendiente',
                    'method' => $order->payment_method,
                    'voucher' => $order->voucher_url,
                ],
            ]);

        return $chats->concat($orders)
            ->sortByDesc('time')
            ->values()
            ->map(fn ($item) => ['time' => self::timeLabel($item['time'])] + $item)
            ->all();
    }

    /**
     * Datos del panel del proveedor (promociones, catálogo y comisiones).
     */
    private function dashboard(Business $business): array
    {
        $deals = $business->deals()->latest()->get();
        $gmv = $deals->sum('amount');

        return [
            'promotions' => $business->promotions()->active()->latest('starts_at')->get(),
            'deals' => $deals,
            'dealsCount' => $deals->count(),
            'gmv' => $gmv,
            'commission' => $deals->sum('commission_amount'),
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
