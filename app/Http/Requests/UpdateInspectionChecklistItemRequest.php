<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateInspectionChecklistItemRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->canManageMasterData() ?? false;
    }

    public function rules(): array
    {
        $item = $this->route('checklistItem');

        return [
            'name' => [
                'required',
                'string',
                'max:150',
                Rule::unique('inspection_checklist_items', 'name')
                    ->ignore($item?->id)
                    ->whereNull('deleted_at'),
            ],
            'description' => ['nullable', 'string', 'max:1000'],
            'sort_order' => ['nullable', 'integer', 'min:0', 'max:9999'],
            'is_active' => ['sometimes', 'boolean'],
        ];
    }

    public function messages(): array
    {
        return [
            'name.required' => 'Nama item checklist wajib diisi.',
            'name.max' => 'Nama item checklist maksimal 150 karakter.',
            'name.unique' => 'Nama item checklist sudah ada.',
            'description.max' => 'Deskripsi maksimal 1.000 karakter.',
            'sort_order.integer' => 'Urutan harus berupa angka.',
            'sort_order.min' => 'Urutan minimal 0.',
            'sort_order.max' => 'Urutan maksimal 9999.',
        ];
    }
}
