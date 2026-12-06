<?php

namespace App\Http\Controllers\Peserta;

use App\Http\Controllers\Controller;
use App\Models\Pengumpulan;
use App\Models\TahapLomba;
use App\Models\Tim;
use App\Services\BerkasPendaftaran;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Throwable;

class PengumpulanController extends Controller
{
    public function store(Request $request, Tim $tim, TahapLomba $tahap): RedirectResponse
    {
        abort_unless($tim->ketua_id === $request->user()->id && $tahap->event_id === $tim->event_id, 404);

        $path = null;
        try {
            DB::transaction(function () use ($request, $tim, $tahap, &$path) {
                $tahap = TahapLomba::whereKey($tahap->id)->lockForUpdate()->firstOrFail();
                $tim = Tim::whereKey($tim->id)->lockForUpdate()->firstOrFail();
                abort_unless($tim->event()->exists(), 404);

                if ($tim->pengumpulan()->where('tahap_lomba_id', $tahap->id)->exists()) {
                    throw ValidationException::withMessages(['file_submission' => 'Berkas tahap ini sudah dikumpulkan.']);
                }

                if ($pesan = $tahap->pesanPengumpulan($tim)) {
                    throw ValidationException::withMessages(['file_submission' => $pesan]);
                }

                $format = strtoupper($tahap->jenis_berkas);
                $request->validate([
                    'file_submission' => [
                        'required', 'file', 'mimes:'.$tahap->jenis_berkas,
                        'extensions:'.$tahap->jenis_berkas, 'max:'.TahapLomba::MAKS_KB_BERKAS,
                    ],
                ], [
                    'file_submission.required' => 'Pilih berkas yang akan diunggah.',
                    'file_submission.mimes' => "Berkas harus berformat {$format}.",
                    'file_submission.extensions' => "Berkas harus berformat {$format}.",
                    'file_submission.max' => 'Ukuran berkas maksimal 2 MB.',
                    'file_submission.uploaded' => 'Berkas gagal diunggah. Pastikan ukurannya maksimal 2 MB.',
                ]);

                $path = $request->file('file_submission')
                    ->store("pengumpulan/{$tim->id}/{$tahap->id}", BerkasPendaftaran::DISK);

                if ($path === false) {
                    throw ValidationException::withMessages(['file_submission' => 'Berkas gagal disimpan. Coba unggah lagi.']);
                }

                $tim->pengumpulan()->create([
                    'tahap_lomba_id' => $tahap->id,
                    'file_submission' => $path,
                    'submitted_at' => now(),
                ]);
            });
        } catch (Throwable $exception) {
            if (is_string($path)) {
                Storage::disk(BerkasPendaftaran::DISK)->delete($path);
            }

            throw $exception;
        }

        return back()->with('success', 'Berkas tahap lomba berhasil dikumpulkan.');
    }

    public function download(Request $request, Tim $tim, Pengumpulan $pengumpulan): StreamedResponse
    {
        abort_unless($tim->ketua_id === $request->user()->id && $pengumpulan->tim_id === $tim->id, 404);

        $path = $pengumpulan->file_submission;
        $disk = BerkasPendaftaran::locate($path);
        abort_if($disk === null, 404);

        $nama = "tahap-{$pengumpulan->tahapLomba->nomor_tahap}-{$tim->kode_tim}.";

        return $disk->download($path, $nama.pathinfo($path, PATHINFO_EXTENSION), ['Content-Type' => 'application/octet-stream']);
    }
}
