<?php

namespace App\Http\Controllers;

use App\Models\MutasiStok;
use App\Services\RekapService;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __invoke(RekapService $rekapService): View
    {
        $rekap = $rekapService->getRekap();

        return view('home', [
            'jumlahBarang' => $rekap->count(),
            'lowStock' => $rekapService->getLowStock($rekap),
            'summary' => $rekapService->getMonthlyTransactionCounts(),
            'latest' => MutasiStok::query()
                ->with(['barang' => fn ($query) => $query->withTrashed()])
                ->orderByDesc('tanggal')
                ->orderByDesc('id')
                ->limit(5)
                ->get(),
        ]);
    }
}
