<?php

namespace App\Imports;

use App\Models\Barang;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Maatwebsite\Excel\Concerns\SkipsEmptyRows;
use Maatwebsite\Excel\Concerns\ToCollection;
use Maatwebsite\Excel\Concerns\WithHeadingRow;

class BarangImport implements SkipsEmptyRows, ToCollection, WithHeadingRow
{
    private int $importedCount = 0;

    /** @var array<int, string> */
    private array $errors = [];

    /** @var array<int, array{barang: Barang, sisa: int}> */
    private array $crossedItems = [];

    public function collection(Collection $rows): void
    {
        if ($rows->isEmpty()) {
            $this->errors[] = 'File import kosong atau tidak memiliki data barang.';

            return;
        }

        $firstRowKeys = array_keys($rows->first()->toArray());
        $requiredColumns = ['kode_barang', 'nama_barang', 'satuan'];
        $missingColumns = array_diff($requiredColumns, $firstRowKeys);

        if ($missingColumns !== []) {
            $this->errors[] = 'Format kolom tidak sesuai. Kolom wajib: kode_barang, nama_barang, satuan.';

            return;
        }

        $existingCodes = Barang::query()
            ->whereNull('deleted_at')
            ->pluck('kode_barang')
            ->map(fn ($code) => mb_strtolower(trim((string) $code)))
            ->flip()
            ->all();

        $seenInFile = [];
        $validatedRows = [];

        foreach ($rows as $index => $row) {
            $rowNumber = $index + 2; // +1 untuk header, +1 karena index mulai dari 0
            $raw = $row->toArray();

            $kode = isset($raw['kode_barang']) ? trim((string) $raw['kode_barang']) : '';
            $nama = isset($raw['nama_barang']) ? trim((string) $raw['nama_barang']) : '';
            $satuan = isset($raw['satuan']) ? trim((string) $raw['satuan']) : '';
            $stokMinRaw = $raw['stok_minimum'] ?? null;

            $stokMinimum = ($stokMinRaw === null || trim((string) $stokMinRaw) === '')
                ? 0
                : $stokMinRaw;

            $validator = Validator::make(
                [
                    'kode_barang' => $kode,
                    'nama_barang' => $nama,
                    'satuan' => $satuan,
                    'stok_minimum' => $stokMinimum,
                ],
                [
                    'kode_barang' => ['required', 'string', 'max:50'],
                    'nama_barang' => ['required', 'string', 'max:150'],
                    'satuan' => ['required', 'string', 'max:30'],
                    'stok_minimum' => ['integer', 'min:0', 'max:1000000'],
                ],
                [
                    'kode_barang.required' => 'Kode barang wajib diisi.',
                    'kode_barang.max' => 'Kode barang maksimal :max karakter.',
                    'nama_barang.required' => 'Nama barang wajib diisi.',
                    'nama_barang.max' => 'Nama barang maksimal :max karakter.',
                    'satuan.required' => 'Satuan wajib diisi.',
                    'satuan.max' => 'Satuan maksimal :max karakter.',
                    'stok_minimum.integer' => 'Stok minimum harus berupa bilangan bulat.',
                    'stok_minimum.min' => 'Stok minimum tidak boleh kurang dari 0.',
                    'stok_minimum.max' => 'Stok minimum maksimal :max.',
                ]
            );

            if ($validator->fails()) {
                foreach ($validator->errors()->all() as $message) {
                    $this->errors[] = "Baris {$rowNumber}: {$message}";
                }

                continue;
            }

            $normalizedCode = mb_strtolower($kode);

            if (isset($existingCodes[$normalizedCode])) {
                $this->errors[] = "Baris {$rowNumber}: Kode barang '{$kode}' sudah terdaftar.";

                continue;
            }

            if (isset($seenInFile[$normalizedCode])) {
                $firstLine = $seenInFile[$normalizedCode];
                $this->errors[] = "Baris {$rowNumber}: Kode barang '{$kode}' duplikat dengan baris {$firstLine}.";

                continue;
            }

            $seenInFile[$normalizedCode] = $rowNumber;
            $validatedRows[] = [
                'kode_barang' => $kode,
                'nama_barang' => $nama,
                'satuan' => $satuan,
                'stok_minimum' => (int) $stokMinimum,
            ];
        }

        if ($this->errors !== []) {
            return;
        }

        DB::transaction(function () use ($validatedRows): void {
            foreach ($validatedRows as $data) {
                $barang = Barang::create($data);
                $this->importedCount++;

                if ($barang->stok_minimum > 0) {
                    $this->crossedItems[] = [
                        'barang' => $barang,
                        'sisa' => 0,
                    ];
                }
            }
        });
    }

    public function getImportedCount(): int
    {
        return $this->importedCount;
    }

    /**
     * @return array<int, string>
     */
    public function getErrors(): array
    {
        return $this->errors;
    }

    public function hasErrors(): bool
    {
        return $this->errors !== [];
    }

    /**
     * @return array<int, array{barang: Barang, sisa: int}>
     */
    public function getCrossedItems(): array
    {
        return $this->crossedItems;
    }
}
