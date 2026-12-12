<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreOrderRequest;
use App\Models\Business;
use App\Models\Deal;
use App\Models\Order;
use App\Models\Product;
use App\Models\Promotion;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class OrderController extends Controller
{
    /**
     * Distancia promedio de entrega en Yaguará y tarifa: $2.000 + $1.000 por km después de 2 km.
     */
    public const DELIVERY_DISTANCE_KM = 3.5;

    public const PAYMENT_METHODS = [
        'nequi' => 'Nequi',
        'daviplata' => 'Daviplata',
        'bancos' => 'Bancos / PSE',
        'efectivo' => 'Efectivo Contra Entrega',
    ];

    public static function deliveryFee(): int
    {
        return 2000 + (max(0, (int) ceil(self::DELIVERY_DISTANCE_KM) - 2) * 1000);
    }

    /**
     * Registra la compra, genera la factura electrónica y el trato con su comisión.
     */
    public function store(StoreOrderRequest $request): JsonResponse
    {
        $validated = $request->validated();
        $user = $request->user();

        $lines = $validated['source'] === 'cart'
            ? $this->linesFromCart()
            : $this->linesFromChat($validated['items']);

        if ($lines === []) {
            return response()->json(['message' => 'No hay productos para comprar.'], 422);
        }

        $business = Business::findOrFail($validated['business_id'] ?? $lines[0]['business_id']);

        if (! $business->is_open) {
            return response()->json(['message' => "En este momento {$business->name} no está recibiendo pedidos por hoy."], 422);
        }

        $isDelivery = $validated['delivery_mode'] === 'delivery';
        $subtotal = collect($lines)->sum(fn ($line) => $line['price'] * $line['quantity']);
        $discountPercentage = $validated['discount_percentage'] ?? null;
        $discountAmount = $discountPercentage ? round($subtotal * $discountPercentage / 100) : 0;
        $deliveryFee = $isDelivery ? self::deliveryFee() : 0;
        $total = $subtotal - $discountAmount + $deliveryFee;
        $address = $isDelivery ? ($validated['address'] ?: $user->address ?: 'Centro, Yaguará') : 'Recoge en tienda';

        $voucherUrl = null;
        if ($request->hasFile('voucher')) {
            $fileName = 'media_voucher_'.time().'_'.Str::random(6).'.'.$request->file('voucher')->getClientOriginalExtension();
            $request->file('voucher')->storeAs('', $fileName, 'uploads');
            $voucherUrl = '/uploads/'.$fileName;
        }

        $order = DB::transaction(function () use ($validated, $user, $business, $lines, $isDelivery, $subtotal, $deliveryFee, $total, $address, $voucherUrl) {
            $orderNumber = random_int(100000, 999999);

            $order = Order::create([
                'order_number' => 'ORD-'.now()->format('Ymd').'-'.$orderNumber,
                'user_id' => $user->id,
                'business_id' => $business->id,
                'customer_name' => $user->name,
                'customer_phone' => $user->phone ?? 'Sin teléfono',
                'customer_address' => $address,
                'delivery_mode' => $validated['delivery_mode'],
                'distance_km' => $isDelivery ? self::DELIVERY_DISTANCE_KM : 0,
                'payment_method' => self::PAYMENT_METHODS[$validated['payment_method']],
                'payment_status' => $validated['payment_method'] === 'efectivo' ? 'pending' : 'paid',
                'voucher_url' => $voucherUrl,
                'invoice_number' => 'FE-'.$orderNumber,
                'cufe' => 'cufe-dian-'.Str::lower(Str::random(20)).'e2026',
                'subtotal' => $subtotal,
                'delivery_fee' => $deliveryFee,
                'total_amount' => $total,
                'status' => 'pending',
            ]);

            foreach ($lines as $line) {
                $order->items()->create([
                    'product_id' => $line['product_id'],
                    'product_name' => $line['name'],
                    'price' => $line['price'],
                    'quantity' => $line['quantity'],
                    'subtotal' => $line['price'] * $line['quantity'],
                ]);
            }

            // Venta cerrada dentro de Servi-Go: se registra el trato y la comisión del 5%
            Deal::register([
                'conversation_id' => $validated['source'] === 'chat' ? 'bot_chat_'.now()->timestamp : 'cart_'.$order->id,
                'business_id' => $business->id,
                'order_id' => $order->id,
                'provider_name' => $business->name,
                'consumer_name' => $user->name,
                'title' => $validated['source'] === 'chat'
                    ? 'Venta por Vendedor IA ('.count($lines).' items)'
                    : 'Compra directa del carrito ('.count($lines).' items)',
                'amount' => $total,
                'municipality' => $business->location ?? 'Yaguará',
            ]);

            return $order;
        });

        CartController::clear();

        return response()->json([
            'message' => '¡Pedido realizado exitosamente!',
            'invoice' => $this->invoice($order, $business, $lines, $discountPercentage, $discountAmount, $validated['payment_method']),
        ], 201);
    }

    /**
     * Líneas del carrito de la sesión con el precio real de la base de datos.
     */
    private function linesFromCart(): array
    {
        return collect(CartController::items())->map(fn ($item) => [
            'product_id' => $item['id'],
            'business_id' => (int) $item['provider']['id'],
            'name' => $item['name'],
            'price' => $item['price'],
            'quantity' => $item['quantity'],
        ])->all();
    }

    /**
     * Líneas enviadas desde el chat: productos del catálogo o promociones de precio fijo.
     */
    private function linesFromChat(array $items): array
    {
        return collect($items)->map(function ($item) {
            if (! empty($item['promotion_id'])) {
                $promotion = Promotion::findOrFail($item['promotion_id']);

                return [
                    'product_id' => null,
                    'business_id' => $promotion->business_id,
                    'name' => '🏷️ PROMO: '.$promotion->title,
                    'price' => (float) $promotion->price,
                    'quantity' => $item['quantity'],
                ];
            }

            $product = Product::findOrFail($item['product_id']);

            return [
                'product_id' => $product->id,
                'business_id' => $product->business_id,
                'name' => $product->name,
                'price' => (float) $product->price,
                'quantity' => $item['quantity'],
            ];
        })->all();
    }

    /**
     * Datos de la factura electrónica (tirilla térmica) que se muestra al cliente.
     */
    private function invoice(Order $order, Business $business, array $lines, ?int $discountPercentage, float $discountAmount, string $paymentKey): array
    {
        $total = (float) $order->total_amount;
        $isDelivery = $order->delivery_mode === 'delivery';

        return [
            'orderId' => $order->invoice_number,
            'orderNumber' => (string) substr($order->invoice_number, 3),
            'cufe' => $order->cufe,
            'items' => collect($lines)->map(fn ($line) => [
                'name' => $line['name'],
                'price' => $line['price'],
                'quantity' => $line['quantity'],
            ])->all(),
            'subtotal' => (float) $order->subtotal,
            'discountPercentage' => $discountPercentage,
            'discountAmount' => $discountAmount,
            'tax' => $total - round($total / 1.08),
            'deliveryFee' => (float) $order->delivery_fee,
            'deliveryMode' => $order->delivery_mode,
            'total' => $total,
            'paymentMethod' => self::PAYMENT_METHODS[$paymentKey],
            'paymentId' => $paymentKey,
            'voucher' => $order->voucher_url,
            'customerName' => $order->customer_name,
            'customerPhone' => $order->customer_phone,
            'customerAddress' => $order->customer_address,
            'businessName' => $business->name,
            'businessNit' => $business->nit ?? '901.482.910-4',
            'businessPhone' => $business->phone ?? '314 406 6458',
            'provider' => ['id' => (string) $business->id, 'name' => $business->name],
            'deliveryPerson' => $isDelivery ? 'Asignando domiciliario' : null,
            'date' => $order->created_at->format('d/m/Y'),
            'time' => $order->created_at->format('h:i:s a'),
        ];
    }
}
