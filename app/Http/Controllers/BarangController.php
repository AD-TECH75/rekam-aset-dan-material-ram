<?php

namespace App\Http\Controllers;

use App\Http\Requests\BarangRequest;
use App\Models\Barang;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class BarangController extends Controller
{
    public function index(): View
    {
        $barang = Barang::query()
            ->orderBy('kode_barang')
            ->paginate(10);

        return view('barang.index', compact('barang'));
    }

    public function create(): View
    {
        return view('barang.create', ['barang' => new Barang]);
    }

    public function store(BarangRequest $request): RedirectResponse
    {
        $data = $request->validated();
        $data['stok_minimum'] ??= 0;

        Barang::create($data);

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

        $barang->update($data);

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
