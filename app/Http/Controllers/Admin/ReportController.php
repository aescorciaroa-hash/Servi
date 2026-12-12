<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Deal;
use Illuminate\View\View;

class ReportController extends Controller
{
    /**
     * Reportes y finanzas: tratos cerrados, GMV y comisiones.
     */
    public function index(): View
    {
        $deals = Deal::latest()->get();

        return view('admin.reportes', [
            'deals' => $deals,
            'totalGMV' => $deals->sum('amount'),
            'totalCommissions' => $deals->sum('commission_amount'),
        ]);
    }
}
