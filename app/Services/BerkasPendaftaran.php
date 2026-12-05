<?php

namespace App\Services;

use Illuminate\Filesystem\FilesystemAdapter;
use Illuminate\Support\Facades\Storage;

class BerkasPendaftaran
{
    public const DISK = 'local';

    public static function locate(?string $path): ?FilesystemAdapter
    {
        if (! $path) {
            return null;
        }

        $private = Storage::disk(self::DISK);
        if ($private->exists($path)) {
            return $private;
        }

        // Pendaftaran lama bisa memiliki berkas di disk publik.
        $legacy = Storage::disk('public');

        return $legacy->exists($path) ? $legacy : null;
    }
}
