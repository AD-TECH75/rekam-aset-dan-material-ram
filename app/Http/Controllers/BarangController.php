<?php

namespace App\Http\Controllers;

use App\Enums\JenisMutasi;
use App\Http\Requests\BarangFilterRequest;
use App\Http\Requests\BarangRequest;
use App\Models\Barang;
use App\Services\LowStockNotifier;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class BarangController extends Controller
{
    public function __construct(private ?LowStockNotifier $lowStockNotifier = null) {}
    public function index(BarangFilterRequest $request): View
    {
        $filters = $request->validated();

        $barang = Barang::query()
            ->withSum(['mutasiStok as total_masuk' => fn ($q) => $q->where('jenis_mutasi', JenisMutasi::Masuk->value)], 'jumlah')
            ->withSum(['mutasiStok as total_keluar' => fn ($q) => $q->where('jenis_mutasi', JenisMutasi::Keluar->value)], 'jumlah')
            ->filter($filters)
            ->sort($filters)
            ->paginate(10)
            ->withQueryString();

        return view('barang.index', compact('barang', 'filters'));
    }

    public function create(): View
    {
        return view('barang.create', ['barang' => new Barang]);
    }

    public function store(BarangRequest $request): RedirectResponse
    {
        $data = $request->validated();
        $data['stok_minimum'] ??= 0;

        $barang = Barang::create($data);

        if ($barang->stok_minimum > 0) {
            ($this->lowStockNotifier ??= app(LowStockNotifier::class))->notify([
                ['barang' => $barang, 'sisa' => 0],
            ]);
        }

        return redirect()->route('barang.index')
            ->with('success', 'Barang berhasil ditambahkan.');
    }

    public function edit(Barang $barang): View
    {
        return view('barang.edit', compact('barang'));
    }

    public function update(BarangRequest $request, Barang $barang): RedirectResponse
    {
        $data = $request->validated();
        $data['stok_minimum'] ??= 0;

        $oldMinimum = (int) $barang->stok_minimum;
        $barang->update($data);

        $newMinimum = (int) $barang->stok_minimum;
        $sisa = $barang->getSisaStok();
        $wasNotLow = $oldMinimum <= 0 || $sisa >= $oldMinimum;

        if ($wasNotLow && $newMinimum > 0 && $sisa < $newMinimum) {
            ($this->lowStockNotifier ??= app(LowStockNotifier::class))->notify([
                ['barang' => $barang, 'sisa' => $sisa],
            ]);
        }

        return redirect()->route('barang.index')
            ->with('success', 'Barang berhasil diperbarui.');
    }

    public function destroy(Barang $barang): RedirectResponse
    {
        // Query ini otomatis mengabaikan transaksi yang sudah di-soft delete
        if ($barang->mutasiStok()->exists()) {
            return redirect()->route('barang.index')
                ->with('error', 'Barang tidak dapat dihapus karena masih memiliki transaksi aktif.');
        }

        $barang->delete(); // soft delete

        return redirect()->route('barang.index')
            ->with('success', 'Barang berhasil dihapus.');
    }
}
