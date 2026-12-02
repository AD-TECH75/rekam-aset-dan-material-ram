<?php

namespace App\Http\Controllers;

use App\Enums\ActivityAction;
use App\Exports\MutasiStokExport;
use App\Exports\RekapExport;
use App\Http\Requests\MutasiStokFilterRequest;
use App\Models\Barang;
use App\Observers\BarangObserver;
use App\Services\ActivityLogger;
use App\Services\RekapService;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Support\Carbon;
use Maatwebsite\Excel\Excel as ExcelFormat;
use Maatwebsite\Excel\Facades\Excel;
use Symfony\Component\HttpFoundation\Response;

class ExportController extends Controller
{
    public function __construct(private ActivityLogger $activityLogger) {}

    public function rekapCsv(RekapService $rekapService): Response
    {
        $response = Excel::download(
            new RekapExport($rekapService),
            $this->filename('rekap-stok', 'csv'),
            ExcelFormat::CSV
        );

        $this->activityLogger->logSafely(
            action: ActivityAction::Exported,
            subjectType: 'export',
            subjectId: null,
            subjectLabel: 'Rekap stok (CSV)',
        );

        return $response;
    }

    public function rekapPdf(RekapService $rekapService): Response
    {
        $rekap = $rekapService->getRekap();

        $response = Pdf::loadView('pdf.rekap', [
            'rekap' => $rekap,
            'totals' => $rekapService->getTotals($rekap),
        ])
            ->setPaper('a4', 'portrait')
            ->download($this->filename('rekap-stok', 'pdf'));

        $this->activityLogger->logSafely(
            action: ActivityAction::Exported,
            subjectType: 'export',
            subjectId: null,
            subjectLabel: 'Rekap stok (PDF)',
        );

        return $response;
    }

    public function riwayatCsv(MutasiStokFilterRequest $request): Response
    {
        $filters = $request->validated();

        $response = Excel::download(
            new MutasiStokExport($filters),
            $this->filename('riwayat-transaksi', 'csv'),
            ExcelFormat::CSV
        );

        $this->activityLogger->logSafely(
            action: ActivityAction::Exported,
            subjectType: 'export',
            subjectId: null,
            subjectLabel: 'Riwayat transaksi (CSV)',
            changes: $this->exportFilterChanges($filters),
        );

        return $response;
    }

    public function riwayatPdf(MutasiStokFilterRequest $request): Response
    {
        $filters = $request->validated();

        $response = Pdf::loadView('pdf.mutasi', [
            'mutasi' => (new MutasiStokExport($filters))->collection(),
            'filterLines' => $this->describeFilters($filters),
        ])
            ->setPaper('a4', 'landscape')
            ->download($this->filename('riwayat-transaksi', 'pdf'));

        $this->activityLogger->logSafely(
            action: ActivityAction::Exported,
            subjectType: 'export',
            subjectId: null,
            subjectLabel: 'Riwayat transaksi (PDF)',
            changes: $this->exportFilterChanges($filters),
        );

        return $response;
    }

    /**
     * @return array<string, array{old: null, new: mixed}>|null
     */
    private function exportFilterChanges(array $filters): ?array
    {
        $changes = [];

        if (! empty($filters['id_barang'])) {
            $barang = Barang::withTrashed()->find($filters['id_barang']);
            $changes['id_barang'] = [
                'old' => null,
                'new' => $barang ? BarangObserver::labelFor($barang) : '#'.$filters['id_barang'],
            ];
        }

        foreach (['jenis_mutasi', 'tanggal_dari', 'tanggal_sampai', 'search', 'sort', 'direction'] as $key) {
            $value = $filters[$key] ?? null;
            if ($value === null || $value === '') {
                continue;
            }

            $changes[$key] = [
                'old' => null,
                'new' => $value,
            ];
        }

        return $changes ?: null;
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
