<?php

namespace App\Http\Controllers;

use App\Models\Classified;
use App\Models\Setting;
use App\Services\Wallet;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/**
 * Clasificados (gratis; destacarlos cuesta) y empleos (publicar una vacante cuesta).
 * Comercity no interviene en la venta: el interesado escribe por WhatsApp al anunciante.
 */
class ClassifiedController extends Controller
{
    public const FEATURE_DAYS = 7;

    public function index(Request $request): View
    {
        return $this->listing($request, Classified::CLASSIFIED);
    }

    public function jobs(Request $request): View
    {
        return $this->listing($request, Classified::JOB);
    }

    private function listing(Request $request, string $kind): View
    {
        $categories = Classified::categoriesFor($kind);
        $category = array_key_exists($request->query('categoria'), $categories) ? $request->query('categoria') : null;
        $search = trim((string) $request->query('q'));

        $items = Classified::visible()
            ->where('kind', $kind)
            ->when($category, fn ($q) => $q->where('category', $category))
            ->when($search !== '', fn ($q) => $q->where(fn ($q) => $q->where('title', 'like', "%{$search}%")->orWhere('description', 'like', "%{$search}%")))
            ->orderByRaw('CASE WHEN featured_until > ? THEN 0 ELSE 1 END', [now()])
            ->latest()
            ->paginate(24)
            ->withQueryString();

        $user = $request->user();

        return view('classifieds.index', [
            'kind' => $kind,
            'isJob' => $kind === Classified::JOB,
            'categories' => $categories,
            'category' => $category,
            'search' => $search,
            'items' => $items,
            'mine' => $user ? $user->classifieds()->where('kind', $kind)->latest()->get() : collect(),
            // Las vacantes solo las publican los negocios (en modo negocio); los clasificados, cualquiera con cuenta
            'canPublish' => $kind === Classified::JOB ? self::canPublishJobs($request) : ($user && $user->hasRole('client', 'provider')),
            'ownerMode' => $user?->hasRole('provider') && ! ClientModeController::active($request),
            'openPublish' => $request->boolean('publicar'),
            'jobPrice' => Setting::price('price_job'),
            'featurePrice' => Setting::price('price_classified_feature'),
            'featureDays' => self::FEATURE_DAYS,
        ]);
    }

    /**
     * Publicar vacantes es cosa de negocios: dueño con negocio y en modo negocio.
     */
    public static function canPublishJobs(Request $request): bool
    {
        $user = $request->user();

        return (bool) $user?->hasRole('provider')
            && ! ClientModeController::active($request)
            && $user->businesses()->exists();
    }

    public function store(Request $request): RedirectResponse
    {
        $kind = $request->input('kind') === Classified::JOB ? Classified::JOB : Classified::CLASSIFIED;
        abort_if($kind === Classified::JOB && ! self::canPublishJobs($request), 403, 'Las vacantes solo las publican los negocios.');

        $validated = $request->validate([
            'kind' => ['required', Rule::in([Classified::CLASSIFIED, Classified::JOB])],
            'category' => ['required', Rule::in(array_keys(Classified::categoriesFor($kind)))],
            'title' => ['required', 'string', 'max:80'],
            'description' => ['required', 'string', 'max:1000'],
            'price' => ['nullable', 'integer', 'min:0', 'max:9999999999'],
            'salary' => ['nullable', 'string', 'max:60'],
            'phone' => ['required', 'string', 'regex:/^[0-9 +()-]{7,20}$/'],
            'image' => ['nullable', 'image', 'max:5120'],
        ], [
            'phone.regex' => 'Escribe un número de WhatsApp válido.',
        ]);

        $user = $request->user();
        $image = null;
        if ($request->hasFile('image')) {
            $image = \App\Support\SafeUpload::publicImage($request->file('image'), 'clasificado');
        }

        DB::transaction(function () use ($validated, $kind, $user, $image) {
            $classified = $user->classifieds()->create([
                'kind' => $kind,
                'category' => $validated['category'],
                'title' => $validated['title'],
                'description' => $validated['description'],
                'price' => $kind === Classified::CLASSIFIED ? ($validated['price'] ?? null) : null,
                'salary' => $kind === Classified::JOB ? ($validated['salary'] ?? null) : null,
                'phone' => $validated['phone'],
                'image' => $image,
                'expires_at' => now()->addDays(Classified::DAYS_ACTIVE),
                'status' => 'active',
            ]);

            if ($kind === Classified::JOB) {
                Wallet::charge($user, Setting::price('price_job'), 'empleo', 'Vacante: '.$classified->title, $classified);
            }
        });

        return back()->with('success', $kind === Classified::JOB
            ? '¡Vacante publicada por '.Classified::DAYS_ACTIVE.' días!'
            : '¡Clasificado publicado gratis por '.Classified::DAYS_ACTIVE.' días!');
    }

    /**
     * Destaca el anuncio: sale primero en su sección durante 7 días.
     */
    public function feature(Request $request, Classified $classified): RedirectResponse
    {
        abort_unless($classified->user_id === $request->user()->id, 403);
        abort_unless($classified->status === 'active' && $classified->expires_at->isFuture(), 422, 'El anuncio ya venció.');

        Wallet::charge($request->user(), Setting::price('price_classified_feature'), 'clasificado', 'Destacar: '.$classified->title, $classified);

        $from = $classified->isFeatured() ? $classified->featured_until : now();
        $classified->update(['featured_until' => $from->copy()->addDays(self::FEATURE_DAYS)]);

        return back()->with('success', '¡Tu anuncio está destacado hasta el '.$classified->featured_until->format('d/m/Y').'!');
    }

    /**
     * El autor lo retira o el administrador lo da de baja.
     */
    public function destroy(Request $request, Classified $classified): RedirectResponse
    {
        $user = $request->user();
        abort_unless($classified->user_id === $user->id || $user->hasRole('admin'), 403);

        $classified->update(['status' => 'removed']);

        return back()->with('success', 'El anuncio se retiró.');
    }
}
