<?php

namespace App\Http\Controllers;

use App\Models\Barang;
use App\Models\MutasiStok;
use App\Models\User;
use App\Services\MutasiStokService;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class TrashController extends Controller
{
    public function index(string $type = 'barang'): View
    {
        $items = match ($type) {
            'barang' => Barang::onlyTrashed()->orderByDesc('deleted_at')->paginate(10),
            'mutasi' => MutasiStok::onlyTrashed()
                ->with(['barang' => fn ($query) => $query->withTrashed()])
                ->orderByDesc('deleted_at')
                ->paginate(10),
            'users' => User::onlyTrashed()->orderByDesc('deleted_at')->paginate(10),
        };

        return view('trash.index', [
            'type' => $type,
            'items' => $items,
            'counts' => [
                'barang' => Barang::onlyTrashed()->count(),
                'mutasi' => MutasiStok::onlyTrashed()->count(),
                'users' => User::onlyTrashed()->count(),
            ],
        ]);
    }

    public function restore(string $type, int $id, MutasiStokService $mutasiService): RedirectResponse
    {
        $back = redirect()->route('trash.index', $type);

        try {
            match ($type) {
                'barang' => $this->restoreBarang($id),
                'mutasi' => $mutasiService->restore(MutasiStok::onlyTrashed()->findOrFail($id)),
                'users' => User::onlyTrashed()->findOrFail($id)->restore(),
            };
        } catch (ValidationException $e) {
            return $back->with('error', $e->validator->errors()->first());
        } catch (UniqueConstraintViolationException) {
            return $back->with('error', 'Data tidak dapat dipulihkan karena bentrok dengan data aktif.');
        }

        return $back->with('success', 'Data berhasil dipulihkan.');
    }

    private function restoreBarang(int $id): void
    {
        $barang = Barang::onlyTrashed()->findOrFail($id);

        if (Barang::where('kode_barang', $barang->kode_barang)->exists()) {
            throw ValidationException::withMessages([
                'kode_barang' => "Kode barang {$barang->kode_barang} sudah dipakai barang aktif. Ubah kode barang aktif tersebut terlebih dahulu.",
            ]);
        }

        $barang->restore();
    }
}
