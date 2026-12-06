<?php

namespace App\Services;

use App\Models\Pengumpulan;
use App\Models\Pengumuman;
use App\Models\TahapLomba;
use App\Models\User;
use DomainException;
use Illuminate\Support\Facades\DB;

class PengumumanService
{
    /**
     * Publikasikan pengumuman: hitung peringkat + status kelulusan otomatis.
     *
     * @throws DomainException
     */
    public function publikasikan(Pengumuman $pengumuman, User $admin): void
    {
        if (! $admin->isPanitia()) {
            throw new DomainException('Hanya panitia yang boleh mempublikasikan pengumuman.');
        }

        DB::transaction(function () use ($pengumuman) {
            // Pengumpulan dan publikasi memakai kunci tahap yang sama.
            $tahap = TahapLomba::whereKey($pengumuman->tahap_lomba_id)->lockForUpdate()->firstOrFail();
            // Kunci baris supaya publish ganda bersamaan tidak lolos dua kali.
            $locked = Pengumuman::whereKey($pengumuman->id)->lockForUpdate()->firstOrFail();

            if ($locked->isDipublikasikan()) {
                throw new DomainException('Pengumuman sudah dipublikasikan.');
            }

            if (blank($locked->link_penilaian) || blank($locked->link_sertifikat)) {
                throw new DomainException('Link penilaian dan link sertifikat harus diisi sebelum dipublikasikan.');
            }

            if ($tahap->pengumpulan()->whereNull('skor')->exists()) {
                throw new DomainException('Masih ada pengumpulan yang belum dinilai.');
            }

            $urut = $tahap->pengumpulan()
                ->orderByDesc('skor')
                ->orderBy('submitted_at')
                ->orderBy('id')
                ->get();

            // Reset dulu agar tidak bentrok dengan unique (tahap_lomba_id, peringkat).
            Pengumpulan::where('tahap_lomba_id', $tahap->id)
                ->update(['peringkat' => null, 'status_kelulusan' => null]);

            foreach ($urut as $i => $pengumpulan) {
                $peringkat = $i + 1;

                $pengumpulan->update([
                    'peringkat' => $peringkat,
                    'status_kelulusan' => $peringkat <= $tahap->kuota_lolos ? 'lolos' : 'tidak_lolos',
                ]);
            }

            $locked->update(['dipublikasikan_at' => now()]);
        });

        $pengumuman->refresh();
    }

    /**
     * Simpan penilaian selama pengumuman belum dipublikasikan.
     *
     * @param  array{skor: int|float|string, catatan_penilaian: ?string}  $data
     *
     * @throws DomainException
     */
    public function simpanPenilaian(
        Pengumuman $pengumuman,
        Pengumpulan $pengumpulan,
        User $admin,
        array $data,
    ): void {
        if (! $admin->isPanitia()) {
            throw new DomainException('Hanya panitia yang boleh menilai proposal.');
        }

        DB::transaction(function () use ($pengumuman, $pengumpulan, $admin, $data) {
            $tahap = TahapLomba::query()
                ->whereKey($pengumuman->tahap_lomba_id)
                ->lockForUpdate()
                ->firstOrFail();
            $lockedPengumuman = Pengumuman::query()
                ->whereKey($pengumuman->id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($lockedPengumuman->isDipublikasikan()) {
                throw new DomainException('Penilaian tidak dapat diubah setelah pengumuman dipublikasikan.');
            }

            $lockedPengumpulan = Pengumpulan::query()
                ->whereKey($pengumpulan->id)
                ->where('tahap_lomba_id', $tahap->id)
                ->whereHas('tim', fn ($query) => $query->where('event_id', $tahap->event_id))
                ->lockForUpdate()
                ->firstOrFail();

            $lockedPengumpulan->update([
                'skor' => $data['skor'],
                'catatan_penilaian' => $data['catatan_penilaian'],
                'penilai_id' => $admin->id,
                'dinilai_at' => now(),
            ]);
        });
    }

    /**
     * Perbarui tautan dokumen selama pengumuman belum dipublikasikan.
     *
     * @param  array{link_penilaian?: ?string, link_sertifikat?: ?string}  $data
     *
     * @throws DomainException
     */
    public function perbaruiTautan(Pengumuman $pengumuman, User $admin, array $data): void
    {
        if (! $admin->isPanitia()) {
            throw new DomainException('Hanya panitia yang boleh mengubah tautan pengumuman.');
        }

        DB::transaction(function () use ($pengumuman, $data) {
            TahapLomba::query()
                ->whereKey($pengumuman->tahap_lomba_id)
                ->lockForUpdate()
                ->firstOrFail();
            $lockedPengumuman = Pengumuman::query()
                ->whereKey($pengumuman->id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($lockedPengumuman->isDipublikasikan()) {
                throw new DomainException('Pengumuman yang sudah dipublikasikan tidak bisa diubah.');
            }

            $lockedPengumuman->update($data);
        });
    }
}
