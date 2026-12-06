<?php

namespace App\Http\Requests\Panitia;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateTimVerifikasiRequest extends FormRequest
{
    public function authorize(): bool
    {
        // Lapis kedua; route sudah dijaga middleware role:panitia.
        return $this->user()?->isPanitia() === true;
    }

    /**
     * Hanya field verifikasi. verifikator_id/diverifikasi_at diisi lewat Tim::verifikasi().
     *
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'status_verifikasi' => ['required', Rule::in(['disetujui', 'ditolak'])],
            'catatan_verifikasi' => ['nullable', 'string', 'max:1000', 'required_if:status_verifikasi,ditolak'],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'required' => ':attribute wajib diisi.',
            'string' => ':attribute harus berupa teks.',
            'in' => ':attribute tidak valid.',
            'max.string' => ':attribute maksimal :max karakter.',
            'required_if' => ':attribute wajib diisi jika tim ditolak.',
        ];
    }

    /** @return array<string, string> */
    public function attributes(): array
    {
        return [
            'status_verifikasi' => 'Status verifikasi',
            'catatan_verifikasi' => 'Catatan verifikasi',
        ];
    }
}
