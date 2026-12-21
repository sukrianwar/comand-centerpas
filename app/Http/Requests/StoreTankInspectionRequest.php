<?php

namespace App\Http\Requests;

use App\Models\InspectionChecklistItem;
use App\Models\TankInspection;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class StoreTankInspectionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    public function rules(): array
    {
        $clientUuid = $this->input('client_uuid');

        if ($clientUuid && TankInspection::where('client_uuid', $clientUuid)
            ->where('user_id', $this->user()?->id)
            ->exists()) {
            return [
                'client_uuid' => ['required', 'uuid'],
            ];
        }

        return [
            'client_uuid' => ['nullable', 'uuid'],
            'inspected_at' => ['nullable', 'date_format:Y-m-d H:i:s'],
            'plate_number' => ['required', 'string', 'max:30'],
            'driver_name' => ['required', 'string', 'max:150'],
            'company' => ['nullable', 'string', 'max:150'],
            'notes' => ['nullable', 'string', 'max:2000'],

            'answers' => ['required', 'array', 'min:1'],
            'answers.*.checklist_item_id' => [
                'required',
                'integer',
                'distinct',
                Rule::exists('inspection_checklist_items', 'id')
                    ->where('is_active', true)
                    ->whereNull('deleted_at'),
            ],
            'answers.*.result' => ['required', 'string', Rule::in(array_keys(TankInspection::RESULTS))],
            'answers.*.notes' => ['nullable', 'string', 'max:500'],
            'answers.*.photos' => ['required', 'array', 'min:1', 'max:6'],
            'answers.*.photos.*' => ['required', 'image', 'mimes:jpeg,jpg,png,webp', 'max:5120'],
        ];
    }

    public function after(): array
    {
        return [
            function (Validator $validator) {
                if ($validator->errors()->isNotEmpty()) {
                    return;
                }

                $clientUuid = $this->input('client_uuid');

                if ($clientUuid && TankInspection::where('client_uuid', $clientUuid)
                    ->where('user_id', $this->user()?->id)
                    ->exists()) {
                    return;
                }

                $activeIds = InspectionChecklistItem::active()->pluck('id')->sort()->values()->all();
                $answeredIds = collect($this->input('answers', []))
                    ->pluck('checklist_item_id')
                    ->map(fn ($id) => (int) $id)
                    ->sort()
                    ->values()
                    ->all();

                if ($activeIds !== $answeredIds) {
                    $validator->errors()->add(
                        'answers',
                        'Semua item checklist aktif wajib diisi.'
                    );
                }
            },
        ];
    }

    public function messages(): array
    {
        return [
            'client_uuid.uuid' => 'ID sinkronisasi tidak valid.',
            'inspected_at.date_format' => 'Format waktu pengecekan tidak valid.',
            'plate_number.required' => 'Plat nomor wajib diisi.',
            'plate_number.max' => 'Plat nomor maksimal 30 karakter.',
            'driver_name.required' => 'Nama sopir wajib diisi.',
            'driver_name.max' => 'Nama sopir maksimal 150 karakter.',
            'company.max' => 'Nama perusahaan maksimal 150 karakter.',
            'notes.max' => 'Catatan maksimal 2.000 karakter.',
            'answers.required' => 'Hasil checklist wajib diisi.',
            'answers.array' => 'Format checklist tidak valid.',
            'answers.min' => 'Minimal satu item checklist harus diisi.',
            'answers.*.checklist_item_id.required' => 'Item checklist tidak valid.',
            'answers.*.checklist_item_id.exists' => 'Item checklist tidak ditemukan atau sudah nonaktif.',
            'answers.*.checklist_item_id.distinct' => 'Item checklist tidak boleh duplikat.',
            'answers.*.result.required' => 'Hasil setiap item checklist wajib dipilih.',
            'answers.*.result.in' => 'Hasil checklist tidak valid.',
            'answers.*.notes.max' => 'Catatan item maksimal 500 karakter.',
            'answers.*.photos.required' => 'Foto dokumentasi wajib diunggah untuk setiap item checklist.',
            'answers.*.photos.array' => 'Foto dokumentasi tidak valid.',
            'answers.*.photos.min' => 'Minimal 1 foto dokumentasi untuk setiap item checklist.',
            'answers.*.photos.max' => 'Maksimal 6 foto dokumentasi untuk setiap item checklist.',
            'answers.*.photos.*.required' => 'Foto dokumentasi wajib diunggah.',
            'answers.*.photos.*.image' => 'Dokumentasi harus berupa gambar.',
            'answers.*.photos.*.mimes' => 'Format foto dokumentasi harus JPEG, PNG, atau WebP.',
            'answers.*.photos.*.max' => 'Ukuran foto dokumentasi maksimal 5 MB.',
        ];
    }
}
