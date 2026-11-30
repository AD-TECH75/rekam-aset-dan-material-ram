<?php

namespace App\Http\Requests\Settings;

use Closure;
use Illuminate\Foundation\Http\FormRequest;

class UpdateProfileRequest extends FormRequest
{
    protected $errorBag = 'profile';

    protected $redirectRoute = 'settings.index';

    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'avatar_url' => [
                'nullable',
                'string',
                'max:500',
                'url:https',
                function (string $attribute, mixed $value, Closure $fail) {
                    $parts = parse_url((string) $value);

                    if (isset($parts['user']) || isset($parts['pass'])) {
                        $fail('Tautan tidak boleh memuat nama pengguna atau kata sandi.');
                    }
                },
            ],
        ];
    }

    public function messages(): array
    {
        return [
            'name.required' => 'Nama wajib diisi.',
            'name.max' => 'Nama maksimal :max karakter.',
            'avatar_url.max' => 'Tautan foto maksimal :max karakter.',
            'avatar_url.url' => 'Tautan foto harus berupa URL yang diawali https://.',
        ];
    }
}
