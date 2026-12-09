<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class UpdateCheckpointRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->canManageMasterData() ?? false;
    }

    public function rules(): array
    {
        return [
            'checkpoint_name' => ['required', 'string', 'max:150'],
            'status' => ['required', 'in:active,inactive'],
            'description' => ['nullable', 'string', 'max:255'],
        ];
    }
}
