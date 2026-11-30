<?php

namespace App\View\Composers;

use App\Enums\UserRole;
use App\Models\MutasiStok;
use App\Services\RekapService;
use Illuminate\View\View;

class NavbarComposer
{
    public function __construct(private RekapService $rekapService) {}

    public function compose(View $view): void
    {
        $user = auth()->user();

        if (! $user) {
            return;
        }

        $latest = MutasiStok::query() // otomatis hanya transaksi yang belum soft delete
            ->with(['barang' => fn ($query) => $query->withTrashed()])
            ->orderByDesc('id')
            ->limit(8)
            ->get();

        // Peringatan stok minimum hanya untuk Teknisi
        $lowStock = $user->hasRole(UserRole::Technician)
            ? $this->rekapService->getLowStock($this->rekapService->getRekap())
            : collect();

        $view->with([
            'navLatest' => $latest,
            'navLowStock' => $lowStock,
        ]);
    }
}
