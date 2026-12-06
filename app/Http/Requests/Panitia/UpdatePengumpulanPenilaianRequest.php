<?php

namespace App\Http\Requests\Panitia;

use Illuminate\Foundation\Http\FormRequest;

class UpdatePengumpulanPenilaianRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->isPanitia() === true;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'skor' => ['required', 'numeric', 'decimal:0,2', 'min:0', 'max:100'],
            'catatan_penilaian' => ['present', 'nullable', 'string'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'skor.required' => 'Skor wajib diisi.',
            'skor.numeric' => 'Skor harus berupa angka.',
            'skor.decimal' => 'Skor maksimal memiliki dua angka di belakang koma.',
            'skor.min' => 'Skor minimal adalah 0.',
            'skor.max' => 'Skor maksimal adalah 100.',
            'catatan_penilaian.present' => 'Catatan penilaian wajib disertakan, tetapi boleh dikosongkan.',
            'catatan_penilaian.string' => 'Catatan penilaian harus berupa teks.',
        ];
    }
}
