<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class RedirectDeliveryUsers
{
    /**
     * El domiciliario solo trabaja desde su panel: las páginas del directorio lo envían allí.
     *
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        if ($request->user()?->hasRole('delivery')) {
            return redirect()->route('delivery.index');
        }

        return $next($request);
    }
}
