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
        'stok_saat_ini',
    ];

    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        if (is_string($this->input('search'))) {
            $trimmed = trim($this->input('search'));
            $this->merge(['search' => $trimmed === '' ? null : $trimmed]);
        }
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
            'sort' => ['nullable', 'string', Rule::in(self::SORTABLE_COLUMNS)],
            'direction' => ['nullable', 'string', Rule::in(['asc', 'desc'])],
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
