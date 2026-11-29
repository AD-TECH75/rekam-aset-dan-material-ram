<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StockChartFilterRequest extends FormRequest
{
    // Jika filter tidak valid, kembali ke halaman tanpa filter
    protected $redirectRoute = 'chart.index';

    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'id_barang' => [
                'nullable',
                'integer',
                Rule::exists('barang', 'id')->whereNull('deleted_at'),
            ],
            'bulan' => ['nullable', 'integer', 'in:6,12'],
        ];
    }

    public function messages(): array
    {
        return [
            'id_barang.integer' => 'Barang tidak valid.',
            'id_barang.exists' => 'Barang yang dipilih tidak ditemukan.',
            'bulan.integer' => 'Periode tidak valid.',
            'bulan.in' => 'Periode harus 6 atau 12 bulan.',
        ];
    }
}
