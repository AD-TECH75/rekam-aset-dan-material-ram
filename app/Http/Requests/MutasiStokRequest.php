<?php

namespace App\Http\Requests;

use App\Enums\JenisMutasi;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class MutasiStokRequest extends FormRequest
{
    public function authorize(): bool
    {
        // Hak akses sudah dijaga di route lewat middleware "can"
        return true;
    }

    public function rules(): array
    {
        return [
            'id_barang' => [
                'required',
                'integer',
                Rule::exists('barang', 'id')->whereNull('deleted_at'),
            ],
            'jenis_mutasi' => ['required', Rule::enum(JenisMutasi::class)],
            'jumlah' => ['required', 'integer', 'min:1', 'max:1000000'],
            'tanggal' => ['required', 'date_format:Y-m-d'],
            'keperluan' => ['nullable', 'string', 'max:1000'],
        ];
    }

    public function messages(): array
    {
        return [
            'id_barang.required' => 'Barang wajib dipilih.',
            'id_barang.integer' => 'Barang tidak valid.',
            'id_barang.exists' => 'Barang yang dipilih tidak ditemukan atau sudah dihapus.',
            'jenis_mutasi.required' => 'Jenis mutasi wajib dipilih.',
            'jenis_mutasi.enum' => 'Jenis mutasi harus Masuk atau Keluar.',
            'jumlah.required' => 'Jumlah wajib diisi.',
            'jumlah.integer' => 'Jumlah harus berupa bilangan bulat.',
            'jumlah.min' => 'Jumlah harus lebih dari 0.',
            'jumlah.max' => 'Jumlah maksimal :max.',
            'tanggal.required' => 'Tanggal wajib diisi.',
            'tanggal.date_format' => 'Format tanggal tidak valid.',
            'keperluan.max' => 'Keperluan maksimal :max karakter.',
        ];
    }
}
