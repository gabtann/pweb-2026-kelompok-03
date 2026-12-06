<?php

namespace App\Http\Controllers\Panitia;

use App\Http\Controllers\Controller;
use App\Http\Requests\Panitia\UpdateAppSettingRequest;
use App\Models\AppSetting;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Storage;
use Inertia\Inertia;
use Inertia\Response;
use Throwable;

class AppSettingController extends Controller
{
    private const DISK = 'public';

    public function edit(): Response
    {
        $settings = AppSetting::instance();

        return Inertia::render('Panitia/Pengaturan/Edit', [
            'settings' => $this->settingsProps($settings),
        ]);
    }

    public function update(UpdateAppSettingRequest $request): RedirectResponse
    {
        $settings = AppSetting::instance();
        $data = Arr::except($request->validated(), ['logo']);
        $logoLama = $settings->logo_path;
        $logoBaru = null;

        if ($request->hasFile('logo')) {
            $logoBaru = $request->file('logo')->store('settings', self::DISK);
            $data['logo_path'] = $logoBaru;
        }

        try {
            $settings->update($data);
        } catch (Throwable $e) {
            if ($logoBaru) {
                Storage::disk(self::DISK)->delete($logoBaru);
            }

            throw $e;
        }

        if ($logoBaru && $logoLama) {
            Storage::disk(self::DISK)->delete($logoLama);
        }

        return redirect()->route('panitia.pengaturan.edit')
            ->with('success', 'Pengaturan aplikasi berhasil diperbarui.');
    }

    /** @return array<string, mixed> */
    private function settingsProps(AppSetting $settings): array
    {
        return [
            'nama_aplikasi' => $settings->nama_aplikasi,
            'deskripsi_aplikasi' => $settings->deskripsi_aplikasi,
            'logo_url' => $settings->logoUrl(),
            'email_pengelola' => $settings->email_pengelola,
            'nomor_whatsapp' => $settings->nomor_whatsapp,
            'informasi_kontak' => $settings->informasi_kontak,
            'tentang_aplikasi' => $settings->tentang_aplikasi,
            'syarat_ketentuan' => $settings->syarat_ketentuan,
            'kebijakan_privasi' => $settings->kebijakan_privasi,
        ];
    }
}
