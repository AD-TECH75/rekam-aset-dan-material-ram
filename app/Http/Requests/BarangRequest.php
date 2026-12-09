<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class BarangRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        // Hak akses sudah dijaga di route lewat middleware "can"
        return true;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $barang = $this->route('barang'); // null saat tambah, model saat ubah

        return [
            'kode_barang' => [
                'required',
                'string',
                'max:50',
                Rule::unique('barang', 'kode_barang')
                    ->ignore($barang?->id)
                    ->whereNull('deleted_at'),
            ],
            'nama_barang' => ['required', 'string', 'max:150'],
            'satuan' => ['required', 'string', 'max:30'],
            'stok_minimum' => ['nullable', 'integer', 'min:0', 'max:1000000'],
            'stok_awal' => $barang === null ? ['nullable', 'integer', 'min:0', 'max:1000000'] : ['prohibited'],
        ];
    }

    public function messages(): array
    {
        return [
            'kode_barang.required' => 'Kode barang wajib diisi.',
            'kode_barang.max' => 'Kode barang maksimal :max karakter.',
            'kode_barang.unique' => 'Kode barang sudah dipakai barang lain yang masih aktif.',
            'nama_barang.required' => 'Nama barang wajib diisi.',
            'nama_barang.max' => 'Nama barang maksimal :max karakter.',
            'satuan.required' => 'Satuan wajib diisi.',
            'satuan.max' => 'Satuan maksimal :max karakter.',
            'stok_minimum.integer' => 'Stok minimum harus berupa bilangan bulat.',
            'stok_minimum.min' => 'Stok minimum tidak boleh kurang dari 0.',
            'stok_minimum.max' => 'Stok minimum maksimal :max.',
            'stok_awal.integer' => 'Jumlah barang saat ini harus berupa bilangan bulat.',
            'stok_awal.min' => 'Jumlah barang saat ini tidak boleh kurang dari 0.',
            'stok_awal.max' => 'Jumlah barang saat ini maksimal :max.',
        ];
    }
}
