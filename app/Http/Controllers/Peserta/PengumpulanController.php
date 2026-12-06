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
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use League\Flysystem\UnableToDeleteFile;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Throwable;

class PengumpulanController extends Controller
{
    public function store(Request $request, Tim $tim, TahapLomba $tahap): RedirectResponse
    {
        abort_unless((int) $tim->ketua_id === (int) $request->user()->id, 404);
        abort_unless((int) $tim->event_id === (int) $tahap->event_id, 404);

        $disk = BerkasPendaftaran::DISK;
        $fileBaru = null;
        $fileLama = null;
        $diskLama = null;

        try {
            DB::transaction(function () use (
                $request,
                $tim,
                $tahap,
                $disk,
                &$fileBaru,
                &$fileLama,
                &$diskLama
            ) {
                $tahap = TahapLomba::query()
                    ->whereKey($tahap->id)
                    ->lockForUpdate()
                    ->firstOrFail();
                $tim = Tim::query()
                    ->whereKey($tim->id)
                    ->lockForUpdate()
                    ->firstOrFail();

                abort_unless((int) $tim->ketua_id === (int) $request->user()->id, 404);
                abort_unless((int) $tim->event_id === (int) $tahap->event_id, 404);
                abort_unless($tim->event()->exists(), 404);

                if ($pesan = $tahap->pesanPengumpulan($tim)) {
                    throw ValidationException::withMessages([
                        'file_submission' => $pesan,
                    ]);
                }

                $format = strtoupper($tahap->jenis_berkas);
                $request->validate([
                    'file_submission' => [
                        'required',
                        'file',
                        'mimes:'.$tahap->jenis_berkas,
                        'extensions:'.$tahap->jenis_berkas,
                        'max:'.TahapLomba::MAKS_KB_BERKAS,
                    ],
                ], [
                    'file_submission.required' => 'Pilih berkas yang akan diunggah.',
                    'file_submission.mimes' => "Berkas harus berformat {$format}.",
                    'file_submission.extensions' => "Berkas harus berformat {$format}.",
                    'file_submission.max' => 'Ukuran berkas maksimal 2 MB.',
                    'file_submission.uploaded' => 'Berkas gagal diunggah. Pastikan ukurannya maksimal 2 MB.',
                ]);

                $pengumpulan = Pengumpulan::query()
                    ->where('tim_id', $tim->id)
                    ->where('tahap_lomba_id', $tahap->id)
                    ->lockForUpdate()
                    ->first();

                if (
                    $pengumpulan !== null
                    && (
                        $pengumpulan->skor !== null
                        || $pengumpulan->dinilai_at !== null
                        || $pengumpulan->status_kelulusan !== null
                    )
                ) {
                    throw ValidationException::withMessages([
                        'file_submission' => 'Proposal sudah dinilai dan tidak dapat diganti.',
                    ]);
                }

                $fileLama = $pengumpulan?->file_submission;
                $diskLama = BerkasPendaftaran::locate($fileLama);

                $fileBaru = $request->file('file_submission')->store(
                    "pengumpulan/{$tim->event_id}/{$tim->id}",
                    $disk
                );

                if (! is_string($fileBaru) || trim($fileBaru) === '') {
                    throw ValidationException::withMessages([
                        'file_submission' => 'Berkas gagal disimpan. Coba unggah lagi.',
                    ]);
                }

                if ($pengumpulan !== null) {
                    $pengumpulan->file_submission = $fileBaru;
                    $pengumpulan->submitted_at = now();
                    $pengumpulan->save();
                } else {
                    $tim->pengumpulan()->create([
                        'tahap_lomba_id' => $tahap->id,
                        'file_submission' => $fileBaru,
                        'submitted_at' => now(),
                    ]);
                }
            });
        } catch (Throwable $exception) {
            if (is_string($fileBaru) && trim($fileBaru) !== '') {
                try {
                    if (! Storage::disk($disk)->delete($fileBaru)) {
                        Log::warning('Gagal membersihkan file proposal baru setelah transaksi gagal.', [
                            'path' => $fileBaru,
                        ]);
                    }
                } catch (UnableToDeleteFile $cleanupException) {
                    Log::warning('Gagal membersihkan file proposal baru setelah transaksi gagal.', [
                        'path' => $fileBaru,
                        'exception' => $cleanupException,
                    ]);
                }
            }

            throw $exception;
        }

        if (
            is_string($fileLama)
            && trim($fileLama) !== ''
            && $diskLama !== null
            && $fileLama !== $fileBaru
        ) {
            try {
                if (! $diskLama->delete($fileLama)) {
                    Log::warning('Gagal menghapus proposal lama setelah replacement berhasil.', [
                        'path' => $fileLama,
                    ]);
                }
            } catch (UnableToDeleteFile $cleanupException) {
                Log::warning('Gagal menghapus proposal lama setelah replacement berhasil.', [
                    'path' => $fileLama,
                    'exception' => $cleanupException,
                ]);
            }
        }

        return back()->with('success', 'Berkas tahap lomba berhasil dikumpulkan.');
    }

    public function download(Request $request, Tim $tim, Pengumpulan $pengumpulan): StreamedResponse
    {
        abort_unless((int) $tim->ketua_id === (int) $request->user()->id, 404);
        abort_unless((int) $pengumpulan->tim_id === (int) $tim->id, 404);

        $path = $pengumpulan->file_submission;
        abort_unless(is_string($path) && trim($path) !== '', 404);

        $disk = BerkasPendaftaran::locate($path);
        abort_if($disk === null, 404);

        $nama = 'proposal-'.$tim->kode_tim.'-tahap-'
            .$pengumpulan->tahapLomba->nomor_tahap.'.'
            .pathinfo($path, PATHINFO_EXTENSION);

        return $disk->download($path, $nama, ['Content-Type' => 'application/octet-stream']);
    }
}
