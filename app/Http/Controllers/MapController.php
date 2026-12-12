<?php

namespace App\Http\Controllers;

use App\Http\Resources\BusinessResource;
use App\Models\Business;
use Illuminate\Http\Request;
use Illuminate\View\View;

class MapController extends Controller
{
    /**
     * Mapa interactivo con los negocios del directorio.
     */
    public function index(Request $request): View
    {
        $businesses = Business::approved()->with('category')->orderBy('id')->get();

        return view('map', [
            'businesses' => BusinessResource::collection($businesses)->resolve($request),
        ]);
    }
}
