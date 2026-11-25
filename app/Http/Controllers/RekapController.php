<?php

namespace App\Http\Controllers;

use App\Services\RekapService;
use Illuminate\View\View;

class RekapController extends Controller
{
    public function index(RekapService $rekapService): View
    {
        $rekap = $rekapService->getRekap();

        return view('rekap.index', [
            'rekap' => $rekap,
            'totals' => $rekapService->getTotals($rekap),
        ]);
    }
}
