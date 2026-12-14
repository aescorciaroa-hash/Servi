<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Business;
use App\Models\ContactEvent;
use App\Models\Sponsor;
use App\Models\WalletTransaction;
use Illuminate\View\View;

class DashboardController extends Controller
{
    /**
     * Panel principal: lo pendiente por revisar y los ingresos del mes.
     */
    public function index(): View
    {
        $monthStart = now()->startOfMonth();

        return view('admin.dashboard', [
            'verifications' => Business::with(['category', 'user'])->where('verification_status', 'pending')->latest()->get(),
            'publishedCount' => Business::approved()->count(),
            'newThisWeek' => Business::approved()->where('created_at', '>=', now()->subDays(7))->count(),
            'seals' => Business::with('user')->where('seal_status', 'requested')->latest('updated_at')->get(),
            'pendingRecharges' => WalletTransaction::pendingRecharges()->with('user')->latest()->get(),
            'monthRevenue' => WalletTransaction::revenue()->where('created_at', '>=', $monthStart)->sum('amount'),
            'monthSponsors' => Sponsor::current()->sum('monthly_amount'),
            'monthContacts' => ContactEvent::contacts()->where('created_at', '>=', $monthStart)->count(),
            'monthReferrals' => ContactEvent::where('type', 'referral')->where('created_at', '>=', $monthStart)->count(),
            'latestCharges' => WalletTransaction::revenue()->with('user')->latest()->limit(8)->get(),
        ]);
    }
}
