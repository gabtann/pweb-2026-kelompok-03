<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\Storage;

class AppSetting extends Model
{
    public const SINGLETON_KEY = 'default';

    protected $table = 'app_settings';

    protected $fillable = [
        'nama_aplikasi',
        'deskripsi_aplikasi',
        'logo_path',
        'email_pengelola',
        'nomor_whatsapp',
        'informasi_kontak',
        'tentang_aplikasi',
        'syarat_ketentuan',
        'kebijakan_privasi',
    ];

    public static function instance(): self
    {
        $setting = static::query()->where('singleton_key', self::SINGLETON_KEY)->first();

        if ($setting) {
            return $setting;
        }

        try {
            return static::query()->forceCreate([
                'singleton_key' => self::SINGLETON_KEY,
                'nama_aplikasi' => 'Iterate',
            ]);
        } catch (QueryException) {
            return static::query()->where('singleton_key', self::SINGLETON_KEY)->firstOrFail();
        }
    }

    public function logoUrl(): ?string
    {
        return $this->logo_path
            ? Storage::disk('public')->url($this->logo_path)
            : null;
    }
}
