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

        // Contactos por día (últimos 14 días) para la gráfica
        $since = now()->subDays(13)->startOfDay();
        $perDay = ContactEvent::contacts()->where('created_at', '>=', $since)->pluck('created_at')
            ->countBy(fn ($date) => $date->format('Y-m-d'));
        $daily = collect(range(13, 0))->map(function ($ago) use ($perDay) {
            $day = now()->subDays($ago);

            return ['label' => $day->translatedFormat('D j'), 'value' => (int) ($perDay[$day->format('Y-m-d')] ?? 0)];
        });

        // Ingresos por visibilidad de los últimos 6 meses
        $perMonth = WalletTransaction::revenue()->where('created_at', '>=', now()->subMonths(5)->startOfMonth())
            ->get(['amount', 'created_at'])
            ->groupBy(fn ($t) => $t->created_at->format('Y-m'))
            ->map->sum('amount');
        $monthly = collect(range(5, 0))->map(function ($ago) use ($perMonth) {
            $month = now()->subMonths($ago);

            return ['label' => $month->translatedFormat('M'), 'value' => (int) ($perMonth[$month->format('Y-m')] ?? 0)];
        });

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
            'daily' => $daily,
            'monthly' => $monthly,
            'usersCount' => \App\Models\User::count(),
            'newUsersWeek' => \App\Models\User::where('created_at', '>=', now()->subDays(7))->count(),
            'upcomingEvents' => \App\Models\CommunityEvent::where('starts_at', '>=', now())->orderBy('starts_at')->limit(3)->get(),
            'latestCharges' => WalletTransaction::revenue()->with('user')->latest()->limit(8)->get(),
        ]);
    }
}
