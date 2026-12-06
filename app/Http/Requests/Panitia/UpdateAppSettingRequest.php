<?php

namespace App\Http\Requests\Panitia;

use Illuminate\Foundation\Http\FormRequest;

class UpdateAppSettingRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->isPanitia() === true;
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'nama_aplikasi' => ['required', 'string', 'max:150'],
            'deskripsi_aplikasi' => ['nullable', 'string'],
            'email_pengelola' => ['nullable', 'email', 'max:255'],
            'nomor_whatsapp' => ['nullable', 'string', 'max:30'],
            'informasi_kontak' => ['nullable', 'string'],
            'tentang_aplikasi' => ['nullable', 'string'],
            'syarat_ketentuan' => ['nullable', 'string'],
            'kebijakan_privasi' => ['nullable', 'string'],
            'logo' => ['nullable', 'file', 'mimes:jpg,jpeg,png,webp', 'max:2048', 'dimensions:max_width=2000,max_height=2000'],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'required' => ':attribute wajib diisi.',
            'string' => ':attribute harus berupa teks.',
            'email' => ':attribute harus berupa alamat email yang valid.',
            'max.string' => ':attribute maksimal :max karakter.',
            'max.file' => ':attribute maksimal :max KB.',
            'mimes' => ':attribute harus berformat :values.',
            'file' => ':attribute harus berupa berkas.',
        ];
    }

    /** @return array<string, string> */
    public function attributes(): array
    {
        return [
            'nama_aplikasi' => 'Nama aplikasi',
            'deskripsi_aplikasi' => 'Deskripsi aplikasi',
            'email_pengelola' => 'Email pengelola',
            'nomor_whatsapp' => 'Nomor WhatsApp',
            'informasi_kontak' => 'Informasi kontak',
            'tentang_aplikasi' => 'Tentang aplikasi',
            'syarat_ketentuan' => 'Syarat dan ketentuan',
            'kebijakan_privasi' => 'Kebijakan privasi',
            'logo' => 'Logo',
        ];
    }
}
