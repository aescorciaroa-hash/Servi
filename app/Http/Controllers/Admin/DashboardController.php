<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Business;
use App\Models\Deal;
use App\Models\FlaggedChat;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    /**
     * Panel principal: verificaciones KYC, moderación de chats y métricas de comisiones.
     */
    public function index(Request $request): View
    {
        $deals = Deal::latest()->get();

        return view('admin.dashboard', [
            'activeTab' => in_array($request->query('tab'), ['kyc', 'audit', 'finance'], true) ? $request->query('tab') : 'kyc',
            'verifications' => Business::with(['category', 'user'])->where('verification_status', 'pending')->latest()->get(),
            'flaggedChats' => FlaggedChat::unresolved()->orderBy('id')->get(),
            'deals' => $deals,
            'totalGMV' => $deals->sum('amount'),
            'totalCommissions' => $deals->sum('commission_amount'),
        ]);
    }
}
