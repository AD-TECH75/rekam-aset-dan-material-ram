<?php

namespace App\Http\Controllers;

use App\Http\Requests\MutasiStokFilterRequest;
use App\Http\Requests\MutasiStokRequest;
use App\Models\Barang;
use App\Models\MutasiStok;
use App\Services\MutasiStokService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class MutasiStokController extends Controller
{
    public function __construct(private MutasiStokService $service) {}

    public function index(MutasiStokFilterRequest $request): View
    {
        $filters = $request->validated();

        $mutasi = MutasiStok::query()
            ->filter($filters)
            ->with(['barang' => fn ($query) => $query->withTrashed()])
            ->orderByDesc('tanggal')
            ->orderByDesc('id')
            ->paginate(15)
            ->withQueryString();

        return view('mutasi.index', [
            'mutasi' => $mutasi,
            'barangList' => Barang::orderBy('nama_barang')->get(),
            'filters' => $filters,
        ]);
    }

    public function create(): View
    {
        return view('mutasi.create', [
            'mutasi' => new MutasiStok,
            'barangList' => Barang::orderBy('nama_barang')->get(),
        ]);
    }

    public function store(MutasiStokRequest $request): RedirectResponse
    {
        $this->service->create($request->validated());

        return redirect()->route('mutasi.index')
            ->with('success', 'Transaksi berhasil dicatat.');
    }

    public function edit(MutasiStok $mutasi): View
    {
        return view('mutasi.edit', [
            'mutasi' => $mutasi,
            'barangList' => Barang::orderBy('nama_barang')->get(),
        ]);
    }

    public function update(MutasiStokRequest $request, MutasiStok $mutasi): RedirectResponse
    {
        $this->service->update($mutasi, $request->validated());

        return redirect()->route('mutasi.index')
            ->with('success', 'Transaksi berhasil diperbarui.');
    }

    public function destroy(MutasiStok $mutasi): RedirectResponse
    {
        try {
            $this->service->delete($mutasi);
        } catch (ValidationException $e) {
            return redirect()->route('mutasi.index')
                ->with('error', $e->validator->errors()->first());
        }

        return redirect()->route('mutasi.index')
            ->with('success', 'Transaksi berhasil dihapus.');
    }
}
