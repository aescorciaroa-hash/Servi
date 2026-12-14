<?php

namespace App\Http\Controllers;

use App\Models\Business;
use App\Models\ContactEvent;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

/**
 * Mide la atención que Comercity le lleva a cada negocio: visitas al perfil y toques en
 * WhatsApp, Llamar y Cómo llegar. Con estas cifras se venden patrocinios y destacados.
 */
class ContactController extends Controller
{
    /**
     * Registra un toque en un botón de contacto (lo envía el navegador al hacer clic).
     * Se cuenta una vez por persona, negocio y tipo cada 30 minutos.
     */
    public function store(Request $request, Business $business): JsonResponse
    {
        $validated = $request->validate([
            'type' => ['required', Rule::in(ContactEvent::CONTACT_TYPES)],
        ]);

        if (! $business->isOwnedBy($request->user())) {
            self::record($request, $business, $validated['type'], now()->subMinutes(30));
        }

        return response()->json(['ok' => true]);
    }

    /**
     * Reserva referida desde la guía turística: se registra con un código único y se abre
     * el WhatsApp del negocio con ese código. El negocio paga una comisión por reserva.
     */
    public function referral(Request $request, Business $business): RedirectResponse
    {
        $number = $business->whatsappNumber();
        abort_unless($business->verification_status === 'approved' && $number, 404);

        $code = 'SG-'.Str::upper(Str::random(6));

        ContactEvent::create([
            'business_id' => $business->id,
            'type' => 'referral',
            'user_id' => $request->user()?->id,
            'session_key' => self::sessionKey($request),
            'referral_code' => $code,
        ]);

        $text = "¡Hola {$business->name}! Quiero hacer una reserva. Los encontré en la guía turística de Comercity (código {$code}).";

        return redirect()->away('https://wa.me/'.$number.'?text='.rawurlencode($text));
    }

    /**
     * Visita al perfil: una por persona y negocio al día.
     */
    public static function recordView(Request $request, Business $business): void
    {
        self::record($request, $business, 'view', today());
    }

    /**
     * Estadísticas de los últimos 30 días para el panel del negocio.
     *
     * @return array{period: string, totals: array<string, int>, contacts: int, views: int, daily: array<int, array{date: string, label: string, contacts: int}>}
     */
    public static function statsFor(Business $business, int $days = 30): array
    {
        $since = today()->subDays($days - 1);

        $totals = $business->contactEvents()
            ->where('created_at', '>=', $since)
            ->select('type', DB::raw('count(*) as total'))
            ->groupBy('type')
            ->pluck('total', 'type')
            ->map(fn ($total) => (int) $total);

        $byDay = $business->contactEvents()
            ->contacts()
            ->where('created_at', '>=', today()->subDays(13))
            ->get(['created_at'])
            ->groupBy(fn (ContactEvent $event) => $event->created_at->toDateString())
            ->map->count();

        $daily = collect(range(13, 0))->map(function (int $ago) use ($byDay) {
            $date = today()->subDays($ago);

            return [
                'date' => $date->toDateString(),
                'label' => $date->format('d/m'),
                'contacts' => (int) ($byDay[$date->toDateString()] ?? 0),
            ];
        })->all();

        $all = collect(array_keys(ContactEvent::LABELS))->mapWithKeys(fn ($type) => [$type => $totals[$type] ?? 0])->all();

        return [
            'period' => "Últimos {$days} días",
            'totals' => $all,
            'views' => $all['view'],
            'contacts' => array_sum($all) - $all['view'],
            'daily' => $daily,
        ];
    }

    /**
     * Visitas y contactos de los 30 días anteriores al periodo actual, para comparar.
     *
     * @return array{views: int, contacts: int}
     */
    public static function previousPeriodFor(Business $business, int $days = 30): array
    {
        $events = $business->contactEvents()
            ->where('created_at', '>=', today()->subDays($days * 2 - 1))
            ->where('created_at', '<', today()->subDays($days - 1))
            ->get(['type']);

        $views = $events->where('type', 'view')->count();

        return ['views' => $views, 'contacts' => $events->count() - $views];
    }

    private static function record(Request $request, Business $business, string $type, $notSince): void
    {
        $sessionKey = self::sessionKey($request);

        $alreadyCounted = ContactEvent::where('business_id', $business->id)
            ->where('type', $type)
            ->where('session_key', $sessionKey)
            ->where('created_at', '>=', $notSince)
            ->exists();

        if (! $alreadyCounted) {
            ContactEvent::create([
                'business_id' => $business->id,
                'type' => $type,
                'user_id' => $request->user()?->id,
                'session_key' => $sessionKey,
            ]);
        }
    }

    /**
     * Identificador anónimo de quien visita (usuario o IP + navegador, cifrado), para no
     * contar dos veces a la misma persona. No guarda datos personales en claro.
     */
    private static function sessionKey(Request $request): string
    {
        $who = $request->user() ? 'user:'.$request->user()->id : 'guest:'.$request->ip().'|'.$request->userAgent();

        return hash('sha256', $who.'|'.config('app.key'));
    }
}
