<?php

namespace App\Http\Controllers\Panitia;

use App\Http\Controllers\Controller;
use App\Http\Requests\Panitia\UpdateTimVerifikasiRequest;
use App\Models\Event;
use App\Models\Pengumpulan;
use App\Models\TahapLomba;
use App\Models\Tim;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Inertia\Inertia;
use Inertia\Response;
use InvalidArgumentException;

class TimController extends Controller
{
    private const DISK = 'public';

    public function index(Request $request): Response
    {
        $jenis = $request->query('jenis');
        $jenis = is_string($jenis) && array_key_exists($jenis, Event::JENIS_LOMBA) ? $jenis : null;

        $eventId = $request->query('event_id');
        $eventId = is_numeric($eventId) ? (int) $eventId : null;

        $status = $request->query('status');
        $status = is_string($status) && in_array($status, ['menunggu', 'disetujui', 'ditolak'], true) ? $status : null;

        $q = $request->query('q');
        $q = is_string($q) && trim($q) !== '' ? trim($q) : null;

        $tim = Tim::query()
            ->with(['event:id,nama_event,jenis_lomba', 'ketua:id,nama_lengkap'])
            ->withCount('anggota')
            ->filterJenis($jenis)
            ->filterEvent($eventId)
            ->when($status !== null, fn ($query) => $query->where('status_verifikasi', $status))
            ->when($q !== null, function ($query) use ($q) {
                $query->where(function ($inner) use ($q) {
                    $inner->where('nama_tim', 'like', '%'.$q.'%')
                        ->orWhere('asal_perguruan_tinggi', 'like', '%'.$q.'%')
                        ->orWhere('kode_tim', 'like', '%'.$q.'%')
                        ->orWhereHas('ketua', fn ($k) => $k->where('nama_lengkap', 'like', '%'.$q.'%'));
                });
            })
            ->latest('id')
            ->paginate(10)
            ->withQueryString()
            ->through(fn (Tim $tim) => [
                'id' => $tim->id,
                'nama_tim' => $tim->nama_tim,
                'kode_tim' => $tim->kode_tim,
                'asal_perguruan_tinggi' => $tim->asal_perguruan_tinggi,
                'nama_ketua' => $tim->ketua?->nama_lengkap,
                'jumlah_anggota' => $tim->anggota_count + 1, // anggota + ketua
                'status_verifikasi' => $tim->status_verifikasi,
                'diverifikasi_at' => $tim->diverifikasi_at?->toIso8601String(),
                'event' => [
                    'id' => $tim->event->id,
                    'nama_event' => $tim->event->nama_event,
                    'jenis_lomba' => $tim->event->jenis_lomba,
                    'label_jenis_lomba' => $tim->event->label_jenis_lomba,
                ],
            ]);

        $opsiEvent = Event::query()
            ->urutJenis()
            ->orderBy('event.id')
            ->get(['id', 'nama_event', 'jenis_lomba'])
            ->map(fn (Event $event) => [
                'value' => $event->id,
                'label' => $event->nama_event.' ('.($event->label_jenis_lomba ?? $event->jenis_lomba).')',
            ])
            ->values()
            ->all();

        return Inertia::render('Panitia/Tim/Index', [
            'tim' => $tim,
            'filters' => [
                'jenis' => $jenis,
                'event_id' => $eventId,
                'status' => $status,
                'q' => $q ?? '',
            ],
            'opsiJenisLomba' => $this->opsiJenisLomba(),
            'opsiEvent' => $opsiEvent,
            'opsiStatus' => $this->opsiStatus(),
        ]);
    }

    public function show(Tim $tim): Response
    {
        $tim->load([
            'event.tahapLomba.pengumuman',
            'ketua:id,nama_lengkap,email,no_telepon',
            'anggota:id,tim_id,nama_lengkap,nim',
            'pengumpulan.tahapLomba:id,event_id,nomor_tahap,nama_tahap,jenis_berkas,batas_mulai,batas_akhir',
            'verifikator:id,nama_lengkap',
        ]);

        $pengumpulanByTahap = $tim->pengumpulan->keyBy('tahap_lomba_id');

        $progressTahap = $tim->event->tahapLomba
            ->sortBy('nomor_tahap')
            ->values()
            ->map(function (TahapLomba $tahap) use ($tim, $pengumpulanByTahap) {
                /** @var Pengumpulan|null $pengumpulan */
                $pengumpulan = $pengumpulanByTahap->get($tahap->id);

                return [
                    'id' => $tahap->id,
                    'nomor_tahap' => $tahap->nomor_tahap,
                    'nama_tahap' => $tahap->nama_tahap,
                    'jenis_berkas' => $tahap->jenis_berkas,
                    'batas_mulai' => $tahap->batas_mulai->toIso8601String(),
                    'batas_akhir' => $tahap->batas_akhir->toIso8601String(),
                    'sudah_diumumkan' => $tahap->pengumuman?->isDipublikasikan() ?? false,
                    'sudah_kumpul' => $pengumpulan !== null,
                    'submitted_at' => $pengumpulan?->submitted_at?->toIso8601String(),
                    'skor' => $pengumpulan?->skor !== null ? (string) $pengumpulan->skor : null,
                    'status_kelulusan' => $pengumpulan?->status_kelulusan,
                    'peringkat' => $pengumpulan?->peringkat,
                    'file_submission_url' => $pengumpulan
                        ? route('panitia.tim.pengumpulan.file', ['tim' => $tim->id, 'pengumpulan' => $pengumpulan->id])
                        : null,
                ];
            });

        return Inertia::render('Panitia/Tim/Show', [
            'tim' => [
                'id' => $tim->id,
                'nama_tim' => $tim->nama_tim,
                'kode_tim' => $tim->kode_tim,
                'asal_perguruan_tinggi' => $tim->asal_perguruan_tinggi,
                'nim_ketua' => $tim->nim_ketua,
                'status_verifikasi' => $tim->status_verifikasi,
                'catatan_verifikasi' => $tim->catatan_verifikasi,
                'diverifikasi_at' => $tim->diverifikasi_at?->toIso8601String(),
                'verifikator' => $tim->verifikator?->only(['id', 'nama_lengkap']),
                'event' => [
                    'id' => $tim->event->id,
                    'nama_event' => $tim->event->nama_event,
                    'jenis_lomba' => $tim->event->jenis_lomba,
                    'label_jenis_lomba' => $tim->event->label_jenis_lomba,
                ],
                'ketua' => $tim->ketua?->only(['id', 'nama_lengkap', 'email', 'no_telepon']),
            ],
            'anggota' => $tim->anggota
                ->map(fn ($anggota) => [
                    'id' => $anggota->id,
                    'nama_lengkap' => $anggota->nama_lengkap,
                    'nim' => $anggota->nim,
                ])
                ->values(),
            'berkasPendaftaran' => $this->mapBerkasPendaftaran($tim),
            'progressTahap' => $progressTahap,
        ]);
    }

    public function edit(Tim $tim): Response
    {
        $tim->load(['event:id,nama_event']);

        return Inertia::render('Panitia/Tim/Edit', [
            'tim' => [
                'id' => $tim->id,
                'nama_tim' => $tim->nama_tim,
                'kode_tim' => $tim->kode_tim,
                'status_verifikasi' => $tim->status_verifikasi,
                'catatan_verifikasi' => $tim->catatan_verifikasi,
                'nama_event' => $tim->event->nama_event,
            ],
            'opsiStatus' => $this->opsiStatusVerifikasi(),
        ]);
    }

    public function update(UpdateTimVerifikasiRequest $request, Tim $tim): RedirectResponse
    {
        $data = $request->validated();

        try {
            $tim->verifikasi(
                $request->user(),
                $data['status_verifikasi'],
                $data['catatan_verifikasi'] ?? null,
            );
        } catch (InvalidArgumentException $e) {
            return back()->with('error', $e->getMessage());
        }

        return redirect()
            ->route('panitia.tim.show', $tim)
            ->with('success', 'Status verifikasi tim berhasil diperbarui.');
    }

    /**
     * @return list<array{jenis: string, label: string, ada: bool, url: ?string}>
     */
    private function mapBerkasPendaftaran(Tim $tim): array
    {
        $items = [
            ['jenis' => 'ktm', 'label' => 'KTM Ketua', 'path' => $tim->file_ktm],
            ['jenis' => 'pakta', 'label' => 'Pakta Integritas', 'path' => $tim->file_pakta],
            ['jenis' => 'bukti_bayar', 'label' => 'Bukti Pembayaran', 'path' => $tim->file_bukti_bayar],
        ];

        return array_map(function (array $item) use ($tim) {
            $ada = filled($item['path']) && Storage::disk(self::DISK)->exists($item['path']);

            return [
                'jenis' => $item['jenis'],
                'label' => $item['label'],
                'ada' => $ada,
                'url' => $ada
                    ? route('panitia.tim.berkas.show', ['tim' => $tim->id, 'jenis' => $item['jenis']])
                    : null,
            ];
        }, $items);
    }

    /** @return list<array{value: string, label: string}> */
    private function opsiJenisLomba(): array
    {
        return collect(Event::JENIS_LOMBA)
            ->map(fn (string $label, string $value) => ['value' => $value, 'label' => $label])
            ->values()
            ->all();
    }

    /** @return list<array{value: string, label: string}> */
    private function opsiStatus(): array
    {
        return [
            ['value' => 'menunggu', 'label' => 'Menunggu'],
            ['value' => 'disetujui', 'label' => 'Disetujui'],
            ['value' => 'ditolak', 'label' => 'Ditolak'],
        ];
    }

    /** @return list<array{value: string, label: string}> */
    private function opsiStatusVerifikasi(): array
    {
        return [
            ['value' => 'disetujui', 'label' => 'Disetujui'],
            ['value' => 'ditolak', 'label' => 'Ditolak'],
        ];
    }
}
