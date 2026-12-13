<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Business;
use App\Models\ContactEvent;
use App\Models\Setting;
use App\Models\Sponsor;
use App\Models\WalletTransaction;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class ReportController extends Controller
{
    /**
     * Ingresos por fuente, patrocinios vigentes, reservas referidas y los negocios con más contactos.
     */
    public function index(Request $request): View
    {
        $months = (int) $request->query('meses', 1);
        $months = in_array($months, [1, 3, 6, 12], true) ? $months : 1;
        $since = now()->subMonths($months)->startOfDay();

        $byConcept = WalletTransaction::revenue()
            ->where('created_at', '>=', $since)
            ->select('concept', DB::raw('sum(amount) as total'), DB::raw('count(*) as quantity'))
            ->groupBy('concept')
            ->get()
            ->keyBy('concept');

        $referrals = ContactEvent::with('business')
            ->where('type', 'referral')
            ->where('created_at', '>=', $since)
            ->latest()
            ->get();

        $topBusinesses = Business::withCount(['contactEvents as contacts_count' => fn ($q) => $q->contacts()->where('created_at', '>=', $since)])
            ->withCount(['contactEvents as views_count' => fn ($q) => $q->where('type', 'view')->where('created_at', '>=', $since)])
            ->orderByDesc('contacts_count')
            ->limit(10)
            ->get();

        $referralPrice = Setting::price('price_referral');
        $sponsors = Sponsor::current()->with('category')->get();

        return view('admin.reportes', [
            'months' => $months,
            'byConcept' => $byConcept,
            'walletRevenue' => (int) $byConcept->sum('total'),
            'sponsors' => $sponsors,
            'sponsorRevenue' => (int) $sponsors->sum('monthly_amount') * $months,
            'referrals' => $referrals,
            'referralRevenue' => $referrals->count() * $referralPrice,
            'referralPrice' => $referralPrice,
            'topBusinesses' => $topBusinesses,
            'recharges' => (int) WalletTransaction::where('type', WalletTransaction::RECHARGE)->approved()->where('created_at', '>=', $since)->sum('amount'),
        ]);
    }
}
