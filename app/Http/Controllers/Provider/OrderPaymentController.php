<?php

namespace App\Http\Controllers\Provider;

use App\Http\Controllers\Controller;
use App\Http\Controllers\OrderController;
use App\Models\Business;
use App\Models\Order;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class OrderPaymentController extends Controller
{
    /**
     * El dueño revisa el comprobante de transferencia: lo confirma (pagado) o lo rechaza
     * (el pedido se cancela y se anula el trato con su comisión).
     */
    public function update(Request $request, Business $business, Order $order): JsonResponse
    {
        abort_unless($business->isOwnedBy($request->user()) && $order->business_id === $business->id, 403);

        $validated = $request->validate([
            'status' => ['required', 'in:paid,rejected'],
        ]);

        if ($order->payment_status !== 'verifying') {
            return response()->json(['message' => 'Este pedido no tiene un pago por verificar.'], 422);
        }

        DB::transaction(function () use ($order, $validated) {
            $order->payment_status = $validated['status'];

            if ($validated['status'] === 'rejected') {
                $order->status = 'cancelled';
                $order->deals()->delete();
            }

            $order->save();
        });

        return response()->json([
            'message' => $validated['status'] === 'paid'
                ? 'Pago confirmado. Ya puedes preparar el pedido.'
                : 'Pago rechazado. El pedido fue cancelado.',
            'paymentStatus' => $order->payment_status,
            'paymentStatusLabel' => OrderController::PAYMENT_STATUS_LABELS[$order->payment_status],
        ]);
    }
}
