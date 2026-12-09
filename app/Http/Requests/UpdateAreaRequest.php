<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateAreaRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->canManageMasterData() ?? false;
    }

    public function rules(): array
    {
        return [
            'area_name' => ['required', 'string', 'max:150'],
            'patrol_type' => ['required', 'in:indoor,perimeter'],
            'area_code' => [
                'required',
                'string',
                'max:30',
                Rule::unique('areas', 'area_code')->ignore($this->area),
            ],
            'description' => ['nullable', 'string', 'max:255'],
        ];
    }

    public function messages(): array
    {
        return [
            'area_code.unique' => 'Kode area ini sudah digunakan, gunakan kode lain.',
        ];
    }
}
