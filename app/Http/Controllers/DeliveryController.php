<?php

namespace App\Http\Controllers;

use App\Models\Order;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DeliveryController extends Controller
{
    /**
     * Panel del domiciliario: pedidos libres en su zona y los que tiene asignados.
     */
    public function index(Request $request): View
    {
        $user = $request->user();

        $orders = Order::with('business')
            ->where('delivery_mode', 'delivery')
            ->where(function ($query) use ($user) {
                $query->where('delivery_user_id', $user->id)
                    ->orWhere(fn ($free) => $free->whereNull('delivery_user_id')->whereIn('status', ['pending', 'accepted']));
            })
            ->where('status', '!=', 'cancelled')
            ->latest()
            ->get()
            ->map(fn (Order $order) => self::format($order));

        return view('delivery.index', [
            'driver' => $user,
            'deliveries' => $orders->values(),
        ]);
    }

    /**
     * El domiciliario recoge el pedido (en camino) o confirma la entrega.
     */
    public function update(Request $request, Order $order): JsonResponse
    {
        $user = $request->user();

        $validated = $request->validate([
            'status' => ['required', 'in:in_transit,delivered'],
        ]);

        if ($order->delivery_user_id && (int) $order->delivery_user_id !== $user->id) {
            return response()->json(['message' => 'Este pedido ya fue tomado por otro domiciliario.'], 403);
        }

        $order->delivery_user_id = $user->id;
        $order->status = $validated['status'];

        // Al entregar, el pago contra entrega queda cobrado. Las transferencias
        // solo las confirma el negocio al revisar el comprobante.
        if ($validated['status'] === 'delivered' && $order->payment_status === 'pending') {
            $order->payment_status = 'paid';
        }

        $order->save();

        return response()->json(self::format($order->load('business')));
    }

    /**
     * Formato que usa la vista del panel (pending_pickup → in_transit → delivered).
     */
    public static function format(Order $order): array
    {
        $isCash = str_contains(strtolower($order->payment_method), 'efectivo');

        return [
            'id' => (string) $order->id,
            'customerName' => $order->customer_name,
            'address' => $order->customer_address,
            'phone' => $order->customer_phone,
            'businessName' => $order->business?->name ?? 'Negocio Local',
            'businessAddress' => $order->business?->address ?? 'Yaguará, Centro',
            'total' => (float) $order->total_amount,
            'paymentMethod' => $isCash ? 'Efectivo' : $order->payment_method,
            'paymentStatus' => match ($order->payment_status) {
                'paid' => 'Pagado',
                'verifying' => 'Por verificar',
                default => 'Pendiente',
            },
            'deliveryStatus' => match ($order->status) {
                'in_transit' => 'in_transit',
                'delivered' => 'delivered',
                default => 'pending_pickup',
            },
            'time' => BusinessController::timeLabel($order->created_at),
            'distance' => $order->distance_km > 0 ? number_format($order->distance_km, 1).' km' : '1.5 km',
        ];
    }
}
