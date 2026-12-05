<?php

namespace App\Http\Middleware;

use App\Models\AppSetting;
use Illuminate\Http\Request;
use Inertia\Middleware;

class HandleInertiaRequests extends Middleware
{
    /**
     * The root template that's loaded on the first page visit.
     *
     * @see https://inertiajs.com/server-side-setup#root-template
     *
     * @var string
     */
    protected $rootView = 'app';

    /**
     * Determines the current asset version.
     *
     * @see https://inertiajs.com/asset-versioning
     */
    public function version(Request $request): ?string
    {
        return parent::version($request);
    }

    /**
     * Define the props that are shared by default.
     *
     * @see https://inertiajs.com/shared-data
     *
     * @return array<string, mixed>
     */
    public function share(Request $request): array
    {
        $user = $request->user();
        $appSettings = AppSetting::query()->where('singleton_key', AppSetting::SINGLETON_KEY)->first();

        return [
            ...parent::share($request),
            'appSettings' => [
                'nama_aplikasi' => $appSettings?->nama_aplikasi ?? 'Iterate',
                'deskripsi_aplikasi' => $appSettings?->deskripsi_aplikasi,
                'logo_url' => $appSettings?->logoUrl(),
                'email_pengelola' => $appSettings?->email_pengelola,
                'nomor_whatsapp' => $appSettings?->nomor_whatsapp,
                'informasi_kontak' => $appSettings?->informasi_kontak,
                'tentang_aplikasi' => $appSettings?->tentang_aplikasi,
                'syarat_ketentuan' => $appSettings?->syarat_ketentuan,
                'kebijakan_privasi' => $appSettings?->kebijakan_privasi,
            ],
            'auth' => [
                // Hanya kolom aman; jangan pernah share password/remember_token.
                'user' => $user?->only(['id', 'nama_lengkap', 'email', 'role']),
            ],
            'flash' => [
                'success' => $request->session()->get('success'),
                'error' => $request->session()->get('error'),
            ],
        ];
    }
}
