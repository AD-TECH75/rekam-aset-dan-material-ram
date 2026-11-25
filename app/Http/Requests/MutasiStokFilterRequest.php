<?php

namespace App\Http\Requests;

use App\Enums\JenisMutasi;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class MutasiStokFilterRequest extends FormRequest
{
    protected $redirectRoute = 'mutasi.index';

    public function authorize(): bool
    {
        return true;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'id_barang' => [
                'nullable',
                'integer',
                Rule::exists('barang', 'id')->whereNull('deleted_at'),
            ],
            'jenis_mutasi' => ['nullable', Rule::enum(JenisMutasi::class)],
            'tanggal_dari' => ['nullable', 'date_format:Y-m-d'],
            'tanggal_sampai' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:tanggal_dari'],
        ];
    }

    public function messages(): array
    {
        return [
            'id_barang.integer' => 'Barang tidak valid.',
            'id_barang.exists' => 'Barang yang dipilih tidak ditemukan.',
            'jenis_mutasi.enum' => 'Jenis mutasi harus Masuk atau Keluar.',
            'tanggal_dari.date_format' => 'Format tanggal awal tidak valid.',
            'tanggal_sampai.date_format' => 'Format tanggal akhir tidak valid.',
            'tanggal_sampai.after_or_equal' => 'Tanggal akhir tidak boleh lebih awal dari tanggal awal.',
        ];
    }
}
