<?php

namespace App\Http\Controllers\Panitia;

use App\Http\Controllers\Controller;
use App\Http\Requests\Panitia\StorePengumumanRequest;
use App\Http\Requests\Panitia\UpdatePengumpulanPenilaianRequest;
use App\Http\Requests\Panitia\UpdatePengumumanRequest;
use App\Models\Event;
use App\Models\Pengumpulan;
use App\Models\Pengumuman;
use App\Models\TahapLomba;
use App\Models\Tim;
use App\Services\PengumumanService;
use DomainException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class PengumumanController extends Controller
{
    private const STATUS = ['draft', 'diumumkan'];

    public function index(Request $request): Response
    {
        $status = $request->query('status');
        $status = is_string($status) && in_array($status, self::STATUS, true) ? $status : null;

        $eventId = $request->query('event_id');
        $eventId = is_numeric($eventId) ? (int) $eventId : null;

        $pengumuman = Pengumuman::query()
            ->select('pengumuman.*')
            ->join('tahap_lomba', 'tahap_lomba.id', '=', 'pengumuman.tahap_lomba_id')
            ->join('event', 'event.id', '=', 'tahap_lomba.event_id')
            ->with(['tahapLomba' => fn ($q) => $q->withCount('pengumpulan')->with('event')])
            ->when($status === 'diumumkan', fn ($q) => $q->whereNotNull('pengumuman.dipublikasikan_at'))
            ->when($status === 'draft', fn ($q) => $q->whereNull('pengumuman.dipublikasikan_at'))
            ->when($eventId, fn ($q) => $q->where('tahap_lomba.event_id', $eventId))
            ->orderByDesc('event.waktu_mulai')
            ->orderByDesc('tahap_lomba.nomor_tahap')
            ->orderByDesc('pengumuman.dipublikasikan_at')
            ->orderByDesc('pengumuman.id')
            ->paginate(10)
            ->withQueryString()
            ->through(function (Pengumuman $p) {
                $tahap = $p->tahapLomba;

                return [
                    'id' => $p->id,
                    'tahap_lomba_id' => $tahap->id,
                    'nama_event' => $tahap->event?->nama_event,
                    'label_jenis_lomba' => $tahap->event?->label_jenis_lomba,
                    'nomor_tahap' => $tahap->nomor_tahap,
                    'nama_tahap' => $tahap->nama_tahap,
                    'kuota_lolos' => $tahap->kuota_lolos,
                    'jumlah_pengumpulan' => $tahap->pengumpulan_count,
                    'link_penilaian' => $p->link_penilaian,
                    'link_sertifikat' => $p->link_sertifikat,
                    'status_penilaian' => $p->status_penilaian,
                    'status_sertifikat' => $p->status_sertifikat,
                    'status_pengumuman' => $p->status_pengumuman,
                    'dipublikasikan_at' => $p->dipublikasikan_at?->toIso8601String(),
                    'dapat_diubah' => ! $p->isDipublikasikan(),
                    'dapat_dihapus' => ! $p->isDipublikasikan(),
                    'dapat_dipublikasikan' => ! $p->isDipublikasikan()
                        && filled($p->link_penilaian)
                        && filled($p->link_sertifikat),
                ];
            });

        return Inertia::render('Panitia/Pengumuman/Index', [
            'pengumuman' => $pengumuman,
            'filters' => ['status' => $status, 'event_id' => $eventId],
            'events' => Event::query()->orderBy('nama_event')->get(['id', 'nama_event'])
                ->map(fn (Event $e) => ['value' => $e->id, 'label' => $e->nama_event])
                ->values()
                ->all(),
        ]);
    }

    public function create(): Response
    {
        return Inertia::render('Panitia/Pengumuman/Create', [
            'tahapTersedia' => $this->tahapTersedia(),
        ]);
    }

    public function store(StorePengumumanRequest $request): RedirectResponse
    {
        // pembuat_id dari relasi pengumumanDibuat(); dipublikasikan_at tidak pernah dari input.
        $request->user()->pengumumanDibuat()->create($request->validated());

        return redirect()->route('panitia.pengumuman.index')->with('success', 'Pengumuman berhasil ditambahkan.');
    }

    public function edit(Pengumuman $pengumuman): Response|RedirectResponse
    {
        if ($pengumuman->isDipublikasikan()) {
            return redirect()->route('panitia.pengumuman.index')
                ->with('error', 'Pengumuman yang sudah dipublikasikan tidak bisa diubah.');
        }

        $tahap = $pengumuman->tahapLomba()->with('event')->firstOrFail();
        $timTahap = $this->timTahap($tahap);
        $submission = collect($timTahap)->pluck('submission')->filter();

        return Inertia::render('Panitia/Pengumuman/Edit', [
            'pengumuman' => [
                'id' => $pengumuman->id,
                'tahap_lomba_id' => $tahap->id,
                'event_id' => $tahap->event_id,
                'nama_event' => $tahap->event?->nama_event,
                'nomor_tahap' => $tahap->nomor_tahap,
                'nama_tahap' => $tahap->nama_tahap,
                'link_penilaian' => $pengumuman->link_penilaian,
                'link_sertifikat' => $pengumuman->link_sertifikat,
            ],
            'timTahap' => $timTahap,
            'ringkasan' => [
                'jumlah_submission_masuk' => $submission->count(),
                'jumlah_belum_dinilai' => $submission->where('sudah_dinilai', false)->count(),
                'jumlah_sudah_dinilai' => $submission->where('sudah_dinilai', true)->count(),
            ],
        ]);
    }

    public function updatePenilaian(
        UpdatePengumpulanPenilaianRequest $request,
        Pengumuman $pengumuman,
        Pengumpulan $pengumpulan,
        PengumumanService $service,
    ): RedirectResponse {
        abort_unless((int) $pengumpulan->tahap_lomba_id === (int) $pengumuman->tahap_lomba_id, 404);

        try {
            $service->simpanPenilaian(
                $pengumuman,
                $pengumpulan,
                $request->user(),
                $request->validated(),
            );
        } catch (DomainException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('success', 'Penilaian proposal berhasil disimpan.');
    }

    public function update(
        UpdatePengumumanRequest $request,
        Pengumuman $pengumuman,
        PengumumanService $service,
    ): RedirectResponse {
        try {
            $service->perbaruiTautan(
                $pengumuman,
                $request->user(),
                $request->validated(),
            );
        } catch (DomainException $e) {
            return back()->with('error', $e->getMessage());
        }

        return redirect()->route('panitia.pengumuman.index')->with('success', 'Pengumuman berhasil diperbarui.');
    }

    public function destroy(Pengumuman $pengumuman): RedirectResponse
    {
        if ($pengumuman->isDipublikasikan()) {
            return back()->with('error', 'Pengumuman yang sudah dipublikasikan tidak bisa dihapus.');
        }

        $pengumuman->delete();

        return redirect()->route('panitia.pengumuman.index')->with('success', 'Pengumuman berhasil dihapus.');
    }

    /** Hitung peringkat dan status lolos lalu tandai diumumkan; seluruh aturan ada di PengumumanService. */
    public function publikasi(Request $request, Pengumuman $pengumuman, PengumumanService $service): RedirectResponse
    {
        try {
            $service->publikasikan($pengumuman, $request->user());
        } catch (DomainException $e) {
            return back()->with('error', $e->getMessage());
        }

        return redirect()->route('panitia.pengumuman.index')->with('success', 'Pengumuman berhasil dipublikasikan.');
    }

    /** @return list<array<string, mixed>> */
    private function tahapTersedia(): array
    {
        return TahapLomba::query()
            ->whereDoesntHave('pengumuman')
            ->whereHas('event')
            ->with('event:id,nama_event,jenis_lomba')
            ->orderBy('event_id')
            ->orderBy('nomor_tahap')
            ->get()
            ->map(fn (TahapLomba $t) => [
                'id' => $t->id,
                'nama_event' => $t->event->nama_event,
                'nomor_tahap' => $t->nomor_tahap,
                'nama_tahap' => $t->nama_tahap,
                'kuota_lolos' => $t->kuota_lolos,
            ])
            ->values()
            ->all();
    }

    /**
     * Tim yang eligible ditampilkan walaupun belum memiliki submission pada tahap ini.
     *
     * @return list<array<string, mixed>>
     */
    private function timTahap(TahapLomba $tahap): array
    {
        $timQuery = Tim::query()
            ->where('event_id', $tahap->event_id)
            ->where('status_verifikasi', 'disetujui');

        if ($tahap->nomor_tahap > 1) {
            $tahapSebelumnya = $tahap->tahapSebelumnya();

            if ($tahapSebelumnya === null) {
                return [];
            }

            $timQuery->whereHas('pengumpulan', fn ($query) => $query
                ->where('tahap_lomba_id', $tahapSebelumnya->id)
                ->where('status_kelulusan', 'lolos'));
        }

        return $timQuery
            ->with(['pengumpulan' => fn ($query) => $query
                ->where('tahap_lomba_id', $tahap->id)
                ->select([
                    'id',
                    'tim_id',
                    'tahap_lomba_id',
                    'file_submission',
                    'submitted_at',
                    'skor',
                    'catatan_penilaian',
                    'dinilai_at',
                ])])
            ->orderBy('nama_tim')
            ->get(['id', 'event_id', 'nama_tim'])
            ->map(function (Tim $tim) {
                /** @var Pengumpulan|null $pengumpulan */
                $pengumpulan = $tim->pengumpulan->first();
                $sudahDinilai = $pengumpulan?->skor !== null;

                return [
                    'tim' => [
                        'id' => $tim->id,
                        'nama_tim' => $tim->nama_tim,
                    ],
                    'status_pengumpulan' => $pengumpulan === null ? 'belum' : 'terkumpul',
                    'submission' => $pengumpulan === null ? null : [
                        'id' => $pengumpulan->id,
                        'file_url' => route('panitia.tim.pengumpulan.file', [
                            'tim' => $tim->id,
                            'pengumpulan' => $pengumpulan->id,
                        ]),
                        'submitted_at' => $pengumpulan->submitted_at?->toIso8601String(),
                        'skor' => $pengumpulan->skor,
                        'catatan_penilaian' => $pengumpulan->catatan_penilaian,
                        'dinilai_at' => $pengumpulan->dinilai_at?->toIso8601String(),
                        'sudah_dinilai' => $sudahDinilai,
                        'status_penilaian' => $sudahDinilai ? 'sudah' : 'belum',
                    ],
                ];
            })
            ->values()
            ->all();
    }
}
