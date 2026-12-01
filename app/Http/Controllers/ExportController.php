<?php

namespace App\Http\Controllers;

use App\Exports\MutasiStokExport;
use App\Exports\RekapExport;
use App\Http\Requests\MutasiStokFilterRequest;
use App\Models\Barang;
use App\Services\RekapService;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Support\Carbon;
use Maatwebsite\Excel\Excel as ExcelFormat;
use Maatwebsite\Excel\Facades\Excel;
use Symfony\Component\HttpFoundation\Response;

class ExportController extends Controller
{
    public function rekapCsv(RekapService $rekapService): Response
    {
        return Excel::download(
            new RekapExport($rekapService),
            $this->filename('rekap-stok', 'csv'),
            ExcelFormat::CSV
        );
    }

    public function rekapPdf(RekapService $rekapService): Response
    {
        $rekap = $rekapService->getRekap();

        return Pdf::loadView('pdf.rekap', [
            'rekap' => $rekap,
            'totals' => $rekapService->getTotals($rekap),
        ])
            ->setPaper('a4', 'portrait')
            ->download($this->filename('rekap-stok', 'pdf'));
    }

    public function riwayatCsv(MutasiStokFilterRequest $request): Response
    {
        return Excel::download(
            new MutasiStokExport($request->validated()),
            $this->filename('riwayat-transaksi', 'csv'),
            ExcelFormat::CSV
        );
    }

    public function riwayatPdf(MutasiStokFilterRequest $request): Response
    {
        $filters = $request->validated();

        return Pdf::loadView('pdf.mutasi', [
            'mutasi' => (new MutasiStokExport($filters))->collection(),
            'filterLines' => $this->describeFilters($filters),
        ])
            ->setPaper('a4', 'landscape')
            ->download($this->filename('riwayat-transaksi', 'pdf'));
    }

    private function filename(string $base, string $extension): string
    {
        return $base.'-'.now()->format('Y-m-d').'.'.$extension;
    }

    /**
     * Ringkasan filter yang dicetak di kepala PDF.
     *
     * @return list<string>
     */
    private function describeFilters(array $filters): array
    {
        $lines = [];

        if (! empty($filters['search'])) {
            $lines[] = 'Pencarian: '.$filters['search'];
        }

        if (! empty($filters['id_barang'])) {
            $barang = Barang::find($filters['id_barang']);
            $lines[] = 'Barang: '.$barang->kode_barang.' - '.$barang->nama_barang;
        }

        if (! empty($filters['jenis_mutasi'])) {
            $lines[] = 'Jenis: '.$filters['jenis_mutasi'];
        }

        if (! empty($filters['tanggal_dari']) || ! empty($filters['tanggal_sampai'])) {
            $dari = ! empty($filters['tanggal_dari'])
                ? Carbon::parse($filters['tanggal_dari'])->format('d/m/Y')
                : 'awal';
            $sampai = ! empty($filters['tanggal_sampai'])
                ? Carbon::parse($filters['tanggal_sampai'])->format('d/m/Y')
                : 'sekarang';

            $lines[] = 'Periode: '.$dari.' s.d. '.$sampai;
        }

        return $lines ?: ['Semua transaksi'];
    }
}
