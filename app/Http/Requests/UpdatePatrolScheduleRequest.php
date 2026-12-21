<?php

namespace App\Http\Requests;

use App\Models\Area;
use App\Models\Shift;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdatePatrolScheduleRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'schedule_name' => ['required', 'string', 'max:150'],
            'area_ids' => ['required', 'array', 'min:1'],
            'area_ids.*' => ['integer', 'distinct', Rule::exists('areas', 'id')->whereNull('deleted_at')],

            'shift_id' => ['required', Rule::exists('shifts', 'id')->whereNull('deleted_at')],
            'round_number' => ['required', 'integer', 'min:1', 'max:3'],

            'repeat_type' => ['required', 'in:daily,custom'],
            'days' => ['nullable', 'array', 'required_if:repeat_type,custom', 'min:1'],
            'days.*' => ['integer', 'in:1,2,3,4,5,6,7', 'distinct'],

            'start_time' => ['required', 'date_format:H:i'],
            'end_time' => [
                'required',
                'date_format:H:i',
                function ($attribute, $value, $fail) {
                    $start = $this->input('start_time');

                    if ($start === null || $start === '') {
                        return; // ditangani oleh rule start_time
                    }

                    if ($start === $value) {
                        $fail('Jam selesai tidak boleh sama dengan jam mulai.');

                        return;
                    }

                    // Shift yang melewati tengah malam boleh memakai end_time < start_time.
                    $shift = Shift::find($this->input('shift_id'));
                    if ($shift && $shift->start_time > $shift->end_time) {
                        return;
                    }

                    if ($value < $start) {
                        $fail('Jam selesai harus lebih lambat dari jam mulai.');
                    }
                },
            ],

            'status' => ['required', Rule::in(['scheduled', 'ongoing', 'completed', 'missed'])],

            'checkpoints' => ['required', 'array', 'min:1'],
            'checkpoints.*' => [
                'integer',
                Rule::exists('checkpoints', 'id')
                    ->whereNull('deleted_at')
                    ->where('status', 'active')
                    ->whereIn('area_id', (array) $this->input('area_ids', [])),
            ],
        ];
    }

    public function messages(): array
    {
        return [
            'schedule_name.required' => 'Nama jadwal / rute wajib diisi.',
            'schedule_name.max' => 'Nama jadwal / rute maksimal 150 karakter.',
            'round_number.required' => 'Urutan putaran patroli (ke-1, ke-2, atau ke-3) wajib diisi.',
            'round_number.integer' => 'Urutan putaran harus berupa angka.',
            'round_number.min' => 'Urutan putaran minimal adalah 1.',
            'round_number.max' => 'Urutan putaran maksimal adalah 3.',
            'repeat_type.required' => 'Tipe pengulangan jadwal wajib dipilih.',
            'repeat_type.in' => 'Tipe pengulangan jadwal tidak valid.',
            'days.required_if' => 'Pilih minimal satu hari patroli.',
            'days.min' => 'Pilih minimal satu hari patroli.',
            'days.*.in' => 'Hari patroli tidak valid.',
            'days.*.distinct' => 'Hari patroli tidak boleh duplikat.',

            'checkpoints.required' => 'Minimal satu checkpoint harus dipilih untuk rute patroli ini.',
            'checkpoints.min' => 'Minimal satu checkpoint harus dipilih untuk rute patroli ini.',
            'checkpoints.*.exists' => 'Salah satu checkpoint yang dipilih tidak valid, tidak aktif, atau bukan bagian dari area yang dipilih.',

            'area_ids.required' => 'Pilih minimal satu area patroli.',
            'area_ids.array' => 'Area patroli tidak valid.',
            'area_ids.min' => 'Pilih minimal satu area patroli.',
            'area_ids.*.exists' => 'Area yang dipilih tidak valid.',
            'shift_id.required' => 'Shift wajib dipilih.',
            'shift_id.exists' => 'Shift yang dipilih tidak valid.',
            'status.in' => 'Status jadwal tidak valid.',
        ];
    }

    protected function prepareForValidation(): void
    {
        foreach (['start_time', 'end_time'] as $field) {
            $value = $this->input($field);

            if (is_string($value) && preg_match('/^(\d{2}:\d{2}):\d{2}/', $value, $matches)) {
                $this->merge([$field => $matches[1]]);
            }
        }

        if ($this->input('repeat_type') === 'daily') {
            $this->merge(['days' => null]);
        } elseif ($this->has('days')) {
            $this->merge([
                'days' => array_values(array_unique(array_map('intval', (array) $this->input('days', [])))),
            ]);
        }

        if ($this->has('area_ids')) {
            $this->merge([
                'area_ids' => array_values(array_unique(array_map('intval', (array) $this->input('area_ids', [])))),
            ]);
        }

        if ($this->has('checkpoints')) {
            $this->merge([
                'checkpoints' => array_unique(array_values($this->checkpoints ?? [])),
            ]);
        }
    }

    /**
     * Semua area dalam satu jadwal harus memiliki tipe patroli yang sama.
     */
    public function withValidator($validator): void
    {
        $validator->after(function ($validator) {
            if ($validator->errors()->has('area_ids')) {
                return;
            }

            $areaIds = (array) $this->input('area_ids', []);

            if ($areaIds === []) {
                return;
            }

            $types = Area::whereIn('id', $areaIds)->pluck('patrol_type')->unique();

            if ($types->count() > 1) {
                $validator->errors()->add(
                    'area_ids',
                    'Semua area dalam satu jadwal harus memiliki tipe patroli yang sama (indoor/perimeter).'
                );
            }
        });
    }
}
