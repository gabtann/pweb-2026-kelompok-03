<?php

namespace App\Http\Controllers\Panitia;

use App\Http\Controllers\Controller;
use App\Models\Pengumpulan;
use App\Models\Tim;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

class TimBerkasController extends Controller
{
    private const DISK = 'public';

    /**
     * Download berkas pendaftaran tim (ktm/pakta/bukti_bayar) secara terotorisasi.
     */
    public function showBerkasPendaftaran(Tim $tim, string $jenis): StreamedResponse
    {
        $kolom = $this->kolomBerkas($jenis);
        abort_unless($kolom !== null, 404);

        $path = $tim->{$kolom};
        abort_unless(is_string($path) && $path !== '' && Storage::disk(self::DISK)->exists($path), 404);

        return Storage::disk(self::DISK)->download($path, $this->namaUnduhan($tim, $jenis, $path));
    }

    /**
     * Download file submission pengumpulan. Pengumpulan harus milik tim (anti-IDOR).
     */
    public function showFileSubmission(Tim $tim, Pengumpulan $pengumpulan): StreamedResponse
    {
        // Pastikan pengumpulan milik tim yang ada di URL.
        abort_unless($pengumpulan->tim_id === $tim->id, 404);

        $path = $pengumpulan->file_submission;
        abort_unless(is_string($path) && $path !== '' && Storage::disk(self::DISK)->exists($path), 404);

        $nama = 'submission-'.$tim->kode_tim.'-'.basename($path);

        return Storage::disk(self::DISK)->download($path, $nama);
    }

    private function kolomBerkas(string $jenis): ?string
    {
        return match ($jenis) {
            'ktm' => 'file_ktm',
            'pakta' => 'file_pakta',
            'bukti_bayar' => 'file_bukti_bayar',
            default => null,
        };
    }

    private function namaUnduhan(Tim $tim, string $jenis, string $path): string
    {
        $ekstensi = pathinfo($path, PATHINFO_EXTENSION);
        $ekstensi = $ekstensi !== '' ? '.'.$ekstensi : '';

        return $jenis.'-'.$tim->kode_tim.$ekstensi;
    }
}
