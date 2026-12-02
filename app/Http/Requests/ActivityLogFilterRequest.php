<?php

namespace App\Http\Requests;

use App\Enums\ActivityAction;
use App\Models\ActivityLog;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ActivityLogFilterRequest extends FormRequest
{
    protected $redirectRoute = 'activity-logs.index';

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
            'user_id' => ['nullable', 'integer', Rule::exists('users', 'id')],
            'action' => ['nullable', Rule::enum(ActivityAction::class)],
            'subject_type' => ['nullable', Rule::in(array_keys(ActivityLog::SUBJECT_LABELS))],
            'tanggal_dari' => ['nullable', 'date_format:Y-m-d'],
            'tanggal_sampai' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:tanggal_dari'],
        ];
    }

    public function messages(): array
    {
        return [
            'user_id.integer' => 'Pengguna tidak valid.',
            'user_id.exists' => 'Pengguna yang dipilih tidak ditemukan.',
            'action.enum' => 'Aksi yang dipilih tidak valid.',
            'subject_type.in' => 'Jenis objek yang dipilih tidak valid.',
            'tanggal_dari.date_format' => 'Format tanggal awal tidak valid.',
            'tanggal_sampai.date_format' => 'Format tanggal akhir tidak valid.',
            'tanggal_sampai.after_or_equal' => 'Tanggal akhir tidak boleh lebih awal dari tanggal awal.',
        ];
    }
}
