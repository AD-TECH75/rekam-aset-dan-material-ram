<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class BarangFilterRequest extends FormRequest
{
    protected $redirectRoute = 'barang.index';

    public const SORTABLE_COLUMNS = [
        'kode_barang',
        'nama_barang',
        'satuan',
        'stok_minimum',
    ];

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
            'search' => ['nullable', 'string', 'max:100'],
            'sort' => ['nullable', Rule::in(self::SORTABLE_COLUMNS)],
            'direction' => ['nullable', Rule::in(['asc', 'desc'])],
        ];
    }

    public function messages(): array
    {
        return [
            'search.string' => 'Kata kunci pencarian tidak valid.',
            'search.max' => 'Kata kunci pencarian maksimal :max karakter.',
            'sort.in' => 'Kolom pengurutan barang tidak valid.',
            'direction.in' => 'Arah pengurutan tidak valid.',
        ];
    }
}
