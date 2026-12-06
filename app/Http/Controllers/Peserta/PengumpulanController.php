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
    public function store(
        Request $request,
        Tim $tim,
        TahapLomba $tahapLomba
    ): RedirectResponse {
        // Pastikan tim milik peserta yang sedang login.
        abort_unless(
            (int) $tim->ketua_id === (int) $request->user()->id,
            403
        );

        // Pastikan tahap berasal dari event tim.
        abort_unless(
            (int) $tim->event_id === (int) $tahapLomba->event_id,
            404
        );

        // Pastikan tim memenuhi persyaratan tahap.
        if (! $tim->bolehMengumpulkan($tahapLomba)) {
            throw ValidationException::withMessages([
                'file_submission' => 'Tim belum memenuhi persyaratan untuk mengikuti tahap ini.',
            ]);
        }

        // Periksa periode pengumpulan.
        $sekarang = now();

        if (
            $sekarang->lt($tahapLomba->batas_mulai)
            || $sekarang->gt($tahapLomba->batas_akhir)
        ) {
            throw ValidationException::withMessages([
                'file_submission' => 'Pengumpulan hanya dapat dilakukan selama periode tahap berlangsung.',
            ]);
        }

        // Validasi format dan ukuran file.
        $request->validate([
            'file_submission' => [
                'required',
                'file',
                'mimes:' . $tahapLomba->jenis_berkas,
                'max:10240',
            ],
        ]);

        $disk = BerkasPendaftaran::DISK;
        $fileBaru = null;
        $fileLama = null;
        $diskLama = null;

        try {
            DB::transaction(function () use (
                $tim,
                $tahapLomba,
                $request,
                $disk,
                &$fileBaru,
                &$fileLama,
                &$diskLama
            ) {
                // Kunci record tim untuk mencegah perubahan bersamaan.
                Tim::query()
                    ->whereKey($tim->id)
                    ->lockForUpdate()
                    ->firstOrFail();

                // Cari pengumpulan sebelumnya.
                $pengumpulan = Pengumpulan::query()
                    ->where('tim_id', $tim->id)
                    ->where('tahap_lomba_id', $tahapLomba->id)
                    ->lockForUpdate()
                    ->first();

                // Proposal yang sudah dinilai tidak boleh diganti.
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

                // Simpan file baru ke private storage.
                $fileBaru = $request->file('file_submission')->store(
                    "pengumpulan/{$tim->event_id}/{$tim->id}",
                    $disk
                );

                if (! is_string($fileBaru) || trim($fileBaru) === '') {
                    throw new \RuntimeException(
                        'Gagal menyimpan file proposal.'
                    );
                }

                if ($pengumpulan !== null) {
                    $pengumpulan->file_submission = $fileBaru;
                    $pengumpulan->submitted_at = now();
                    $pengumpulan->save();
                } else {
                    $tim->pengumpulan()->create([
                        'tahap_lomba_id' => $tahapLomba->id,
                        'file_submission' => $fileBaru,
                        'submitted_at' => now(),
                    ]);
                }
            });
        } catch (Throwable $exception) {
            // Hapus file baru jika transaksi gagal.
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

        // Hapus file lama setelah transaksi berhasil.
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

        return back()->with(
            'success',
            'Proposal berhasil dikumpulkan.'
        );
    }

    public function download(
        Request $request,
        Tim $tim,
        Pengumpulan $pengumpulan
    ): StreamedResponse {
        // Pastikan tim milik peserta yang login.
        abort_unless(
            (int) $tim->ketua_id === (int) $request->user()->id,
            403
        );

        // Pastikan pengumpulan memang milik tim tersebut.
        abort_unless(
            (int) $pengumpulan->tim_id === (int) $tim->id,
            404
        );

        $path = $pengumpulan->file_submission;
        $disk = BerkasPendaftaran::locate($path);

        abort_if($disk === null, 404);

        $namaFile = 'proposal-' . $tim->kode_tim . '-tahap-'
            . $pengumpulan->tahapLomba->nomor_tahap . '.'
            . pathinfo($path, PATHINFO_EXTENSION);

        return $disk->download($path, $namaFile);
    }
}
