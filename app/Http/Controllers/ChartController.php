<?php

namespace App\Http\Controllers;

use App\Http\Requests\StockChartFilterRequest;
use App\Models\Barang;
use App\Services\RekapService;
use Illuminate\View\View;

class ChartController extends Controller
{
    public function index(StockChartFilterRequest $request, RekapService $rekapService): View
    {
        $filters = $request->validated();

        $months = (int) ($filters['bulan'] ?? 12);
        $barangId = isset($filters['id_barang']) ? (int) $filters['id_barang'] : null;
        $selectedBarang = $barangId ? Barang::find($barangId) : null;

        return view('chart.index', [
            'trend' => $rekapService->getMonthlyTrend($months, $barangId),
            'barangList' => Barang::orderBy('nama_barang')->get(),
            'selectedBarang' => $selectedBarang,
            'months' => $months,
            'yAxisTitle' => $selectedBarang
                ? 'Jumlah ('.$selectedBarang->satuan.')'
                : 'Jumlah unit (semua satuan)',
        ]);
    }
}
