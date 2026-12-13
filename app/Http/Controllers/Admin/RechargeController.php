<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\WalletTransaction;
use App\Services\Wallet;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class RechargeController extends Controller
{
    /**
     * Recargas por Nequi / Daviplata con comprobante, y el historial de recargas.
     */
    public function index(): View
    {
        return view('admin.recargas', [
            'pending' => WalletTransaction::pendingRecharges()->with('user')->oldest()->get(),
            'recent' => WalletTransaction::where('type', WalletTransaction::RECHARGE)->where('status', '!=', 'pending')->with('user')->latest()->limit(30)->get(),
        ]);
    }

    public function update(Request $request, WalletTransaction $transaction): RedirectResponse
    {
        abort_unless($transaction->type === WalletTransaction::RECHARGE && $transaction->status === 'pending', 422, 'Esta recarga ya fue revisada.');

        $validated = $request->validate(['status' => ['required', Rule::in(['approved', 'rejected'])]]);

        if ($validated['status'] === 'approved') {
            Wallet::credit($transaction);

            return back()->with('success', 'Recarga aprobada: se abonaron $'.number_format($transaction->amount, 0, ',', '.').' a '.$transaction->user->name.'.');
        }

        $transaction->update(['status' => 'rejected', 'reviewed_at' => now()]);

        return back()->with('success', 'Recarga rechazada.');
    }
}
