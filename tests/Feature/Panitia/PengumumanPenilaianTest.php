<?php

use App\Models\Event;
use App\Models\Pengumpulan;
use App\Models\Pengumuman;
use App\Models\TahapLomba;
use App\Models\Tim;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

uses(TestCase::class, RefreshDatabase::class);

beforeEach(function () {
    $this->withoutVite();
    Storage::fake('local');
});

it('menampilkan tim eligible termasuk yang belum mengumpulkan tanpa mencampur event lain', function () {
    $event = Event::factory()->create();
    $tahap = TahapLomba::factory()->pdf()->create([
        'event_id' => $event->id,
        'nomor_tahap' => 1,
    ]);
    $pengumuman = Pengumuman::factory()->create(['tahap_lomba_id' => $tahap->id]);

    $timMasuk = Tim::factory()->disetujui()->create([
        'event_id' => $event->id,
        'nama_tim' => 'Alpha',
    ]);
    $timBelumMasuk = Tim::factory()->disetujui()->create([
        'event_id' => $event->id,
        'nama_tim' => 'Beta',
    ]);
    $timBelumDinilai = Tim::factory()->disetujui()->create([
        'event_id' => $event->id,
        'nama_tim' => 'Gamma',
    ]);
    Tim::factory()->create(['event_id' => $event->id, 'nama_tim' => 'Menunggu']);
    Tim::factory()->disetujui()->create(['nama_tim' => 'Event Lain']);

    $submission = Pengumpulan::factory()->create([
        'tim_id' => $timMasuk->id,
        'tahap_lomba_id' => $tahap->id,
        'file_submission' => 'pengumpulan/alpha.pdf',
        'skor' => 87.5,
        'catatan_penilaian' => 'Proposal baik.',
        'dinilai_at' => now(),
    ]);
    Pengumpulan::factory()->create([
        'tim_id' => $timBelumDinilai->id,
        'tahap_lomba_id' => $tahap->id,
        'file_submission' => 'pengumpulan/gamma.pdf',
    ]);
    Storage::disk('local')->put('pengumpulan/alpha.pdf', '%PDF-1.4');

    $this->actingAs(User::factory()->panitia()->create())
        ->get(route('panitia.pengumuman.edit', $pengumuman))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('Panitia/Pengumuman/Edit')
            ->where('pengumuman.event_id', $event->id)
            ->has('timTahap', 3)
            ->where('timTahap.0.tim.id', $timMasuk->id)
            ->where('timTahap.0.status_pengumpulan', 'terkumpul')
            ->where('timTahap.0.submission.id', $submission->id)
            ->where('timTahap.0.submission.skor', '87.50')
            ->where('timTahap.0.submission.catatan_penilaian', 'Proposal baik.')
            ->where('timTahap.0.submission.sudah_dinilai', true)
            ->where('timTahap.0.submission.file_url', route('panitia.tim.pengumpulan.file', [
                'tim' => $timMasuk->id,
                'pengumpulan' => $submission->id,
            ]))
            ->where('timTahap.1.tim.id', $timBelumMasuk->id)
            ->where('timTahap.1.status_pengumpulan', 'belum')
            ->where('timTahap.1.submission', null)
            ->where('timTahap.2.tim.id', $timBelumDinilai->id)
            ->where('timTahap.2.submission.sudah_dinilai', false)
            ->where('ringkasan.jumlah_submission_masuk', 2)
            ->where('ringkasan.jumlah_belum_dinilai', 1)
            ->where('ringkasan.jumlah_sudah_dinilai', 1));
});

it('hanya menampilkan tim yang lolos tahap sebelumnya untuk tahap berikutnya', function () {
    $event = Event::factory()->create();
    $tahapSatu = TahapLomba::factory()->pdf()->create([
        'event_id' => $event->id,
        'nomor_tahap' => 1,
    ]);
    $tahapDua = TahapLomba::factory()->pptx()->create([
        'event_id' => $event->id,
        'nomor_tahap' => 2,
    ]);
    $pengumuman = Pengumuman::factory()->create(['tahap_lomba_id' => $tahapDua->id]);
    $timLolos = Tim::factory()->disetujui()->create(['event_id' => $event->id, 'nama_tim' => 'Lolos']);
    $timTidakLolos = Tim::factory()->disetujui()->create(['event_id' => $event->id, 'nama_tim' => 'Tidak Lolos']);

    Pengumpulan::factory()->create([
        'tim_id' => $timLolos->id,
        'tahap_lomba_id' => $tahapSatu->id,
        'status_kelulusan' => 'lolos',
    ]);
    Pengumpulan::factory()->create([
        'tim_id' => $timTidakLolos->id,
        'tahap_lomba_id' => $tahapSatu->id,
        'status_kelulusan' => 'tidak_lolos',
    ]);

    $this->actingAs(User::factory()->panitia()->create())
        ->get(route('panitia.pengumuman.edit', $pengumuman))
        ->assertInertia(fn (Assert $page) => $page
            ->has('timTahap', 1)
            ->where('timTahap.0.tim.id', $timLolos->id));
});

it('menyimpan dan memperbarui skor serta catatan dengan evaluator dan waktu dari server', function () {
    $event = Event::factory()->create();
    $tahap = TahapLomba::factory()->pdf()->create(['event_id' => $event->id]);
    $pengumuman = Pengumuman::factory()->create(['tahap_lomba_id' => $tahap->id]);
    $tim = Tim::factory()->disetujui()->create(['event_id' => $event->id]);
    $submission = Pengumpulan::factory()->create([
        'tim_id' => $tim->id,
        'tahap_lomba_id' => $tahap->id,
    ]);
    $admin = User::factory()->panitia()->create();
    $url = route('panitia.pengumuman.penilaian.update', [$pengumuman, $submission]);

    $this->actingAs($admin)
        ->from(route('panitia.pengumuman.edit', $pengumuman))
        ->put($url, [
            'skor' => 87.5,
            'catatan_penilaian' => 'Proposal baik.',
            'penilai_id' => 999,
            'dinilai_at' => '2000-01-01 00:00:00',
            'peringkat' => 99,
            'status_kelulusan' => 'lolos',
        ])
        ->assertRedirect(route('panitia.pengumuman.edit', $pengumuman))
        ->assertSessionHas('success');

    $submission->refresh();
    expect($submission->skor)->toBe('87.50')
        ->and($submission->catatan_penilaian)->toBe('Proposal baik.')
        ->and($submission->penilai_id)->toBe($admin->id)
        ->and($submission->dinilai_at)->not->toBeNull()
        ->and($submission->dinilai_at->toDateTimeString())->not->toBe('2000-01-01 00:00:00')
        ->and($submission->peringkat)->toBeNull()
        ->and($submission->status_kelulusan)->toBeNull();

    $this->put($url, [
        'skor' => 92,
        'catatan_penilaian' => null,
    ])->assertSessionHas('success');

    expect($submission->fresh()->skor)->toBe('92.00')
        ->and($submission->fresh()->catatan_penilaian)->toBeNull()
        ->and($submission->fresh()->penilai_id)->toBe($admin->id);
});

it('menerima skor valid dengan dua angka desimal', function () {
    $event = Event::factory()->create();
    $tahap = TahapLomba::factory()->pdf()->create(['event_id' => $event->id]);
    $pengumuman = Pengumuman::factory()->create(['tahap_lomba_id' => $tahap->id]);
    $tim = Tim::factory()->disetujui()->create(['event_id' => $event->id]);
    $submission = Pengumpulan::factory()->create([
        'tim_id' => $tim->id,
        'tahap_lomba_id' => $tahap->id,
    ]);

    $this->actingAs(User::factory()->panitia()->create())
        ->put(route('panitia.pengumuman.penilaian.update', [$pengumuman, $submission]), [
            'skor' => '87.55',
            'catatan_penilaian' => null,
        ])
        ->assertSessionHas('success');

    expect($submission->fresh()->skor)->toBe('87.55');
});

it('menerima skor minimum dan maksimum', function (int $skor) {
    $event = Event::factory()->create();
    $tahap = TahapLomba::factory()->pdf()->create(['event_id' => $event->id]);
    $pengumuman = Pengumuman::factory()->create(['tahap_lomba_id' => $tahap->id]);
    $tim = Tim::factory()->disetujui()->create(['event_id' => $event->id]);
    $submission = Pengumpulan::factory()->create([
        'tim_id' => $tim->id,
        'tahap_lomba_id' => $tahap->id,
    ]);

    $this->actingAs(User::factory()->panitia()->create())
        ->put(route('panitia.pengumuman.penilaian.update', [$pengumuman, $submission]), [
            'skor' => $skor,
            'catatan_penilaian' => null,
        ])
        ->assertSessionHas('success');

    expect($submission->fresh()->skor)->toBe(number_format($skor, 2, '.', ''));
})->with([0, 100]);

it('menolak skor di luar rentang 0 sampai 100 atau dengan lebih dari dua angka desimal', function (mixed $skor) {
    $event = Event::factory()->create();
    $tahap = TahapLomba::factory()->pdf()->create(['event_id' => $event->id]);
    $pengumuman = Pengumuman::factory()->create(['tahap_lomba_id' => $tahap->id]);
    $tim = Tim::factory()->disetujui()->create(['event_id' => $event->id]);
    $submission = Pengumpulan::factory()->create([
        'tim_id' => $tim->id,
        'tahap_lomba_id' => $tahap->id,
    ]);

    $this->actingAs(User::factory()->panitia()->create())
        ->put(route('panitia.pengumuman.penilaian.update', [$pengumuman, $submission]), [
            'skor' => $skor,
            'catatan_penilaian' => '',
        ])
        ->assertSessionHasErrors('skor');

    expect($submission->fresh()->skor)->toBeNull();
})->with([-0.01, 100.01, 12.345, 'bukan angka']);

it('menolak penilaian jika submission bukan milik tahap dalam pengumuman', function () {
    $event = Event::factory()->create();
    $tahapA = TahapLomba::factory()->pdf()->create(['event_id' => $event->id]);
    $tahapB = TahapLomba::factory()->pptx()->create(['event_id' => $event->id]);
    $pengumuman = Pengumuman::factory()->create(['tahap_lomba_id' => $tahapA->id]);
    $tim = Tim::factory()->disetujui()->create(['event_id' => $event->id]);
    $submission = Pengumpulan::factory()->create([
        'tim_id' => $tim->id,
        'tahap_lomba_id' => $tahapB->id,
    ]);

    $this->actingAs(User::factory()->panitia()->create())
        ->put(route('panitia.pengumuman.penilaian.update', [$pengumuman, $submission]), [
            'skor' => 85,
            'catatan_penilaian' => null,
        ])
        ->assertNotFound();

    expect($submission->fresh()->skor)->toBeNull();
});

it('menolak penilaian submission tahap ini jika tim berasal dari event lain', function () {
    $eventTahap = Event::factory()->create();
    $eventTim = Event::factory()->create();
    $tahap = TahapLomba::factory()->pdf()->create(['event_id' => $eventTahap->id]);
    $pengumuman = Pengumuman::factory()->create(['tahap_lomba_id' => $tahap->id]);
    $timEventLain = Tim::factory()->disetujui()->create(['event_id' => $eventTim->id]);
    $submission = Pengumpulan::factory()->create([
        'tim_id' => $timEventLain->id,
        'tahap_lomba_id' => $tahap->id,
    ]);

    $this->actingAs(User::factory()->panitia()->create())
        ->put(route('panitia.pengumuman.penilaian.update', [$pengumuman, $submission]), [
            'skor' => 85,
            'catatan_penilaian' => null,
        ])
        ->assertNotFound();

    expect($submission->fresh()->skor)->toBeNull();
});

it('menolak perubahan penilaian setelah publikasi', function () {
    $event = Event::factory()->create();
    $tahap = TahapLomba::factory()->pdf()->create(['event_id' => $event->id]);
    $pengumuman = Pengumuman::factory()->lengkap()->create([
        'tahap_lomba_id' => $tahap->id,
        'dipublikasikan_at' => now(),
    ]);
    $tim = Tim::factory()->disetujui()->create(['event_id' => $event->id]);
    $submission = Pengumpulan::factory()->create([
        'tim_id' => $tim->id,
        'tahap_lomba_id' => $tahap->id,
        'skor' => 80,
        'catatan_penilaian' => 'Nilai lama.',
    ]);

    $this->actingAs(User::factory()->panitia()->create())
        ->put(route('panitia.pengumuman.penilaian.update', [$pengumuman, $submission]), [
            'skor' => 95,
            'catatan_penilaian' => 'Nilai baru.',
        ])
        ->assertSessionHas('error');

    expect($submission->fresh()->skor)->toBe('80.00')
        ->and($submission->fresh()->catatan_penilaian)->toBe('Nilai lama.');
});

it('membatasi endpoint penilaian untuk panitia', function () {
    $event = Event::factory()->create();
    $tahap = TahapLomba::factory()->pdf()->create(['event_id' => $event->id]);
    $pengumuman = Pengumuman::factory()->create(['tahap_lomba_id' => $tahap->id]);
    $tim = Tim::factory()->disetujui()->create(['event_id' => $event->id]);
    $submission = Pengumpulan::factory()->create([
        'tim_id' => $tim->id,
        'tahap_lomba_id' => $tahap->id,
    ]);
    $url = route('panitia.pengumuman.penilaian.update', [$pengumuman, $submission]);
    $payload = ['skor' => 85, 'catatan_penilaian' => null];

    $this->put($url, $payload)->assertRedirect('/');
    $this->actingAs(User::factory()->create())->put($url, $payload)->assertForbidden();

    expect($submission->fresh()->skor)->toBeNull();
});

it('publikasi tidak terhalang oleh tim eligible yang belum mengumpulkan', function () {
    $event = Event::factory()->create();
    $tahap = TahapLomba::factory()->pdf()->create([
        'event_id' => $event->id,
        'kuota_lolos' => 1,
    ]);
    $pengumuman = Pengumuman::factory()->lengkap()->create(['tahap_lomba_id' => $tahap->id]);
    $timDinilai = Tim::factory()->disetujui()->create(['event_id' => $event->id]);
    Tim::factory()->disetujui()->create(['event_id' => $event->id]);
    $submission = Pengumpulan::factory()->create([
        'tim_id' => $timDinilai->id,
        'tahap_lomba_id' => $tahap->id,
        'skor' => 80,
    ]);

    $this->actingAs(User::factory()->panitia()->create())
        ->post(route('panitia.pengumuman.publikasi', $pengumuman))
        ->assertRedirect(route('panitia.pengumuman.index'))
        ->assertSessionHas('success');

    expect($submission->fresh()->peringkat)->toBe(1)
        ->and($submission->fresh()->status_kelulusan)->toBe('lolos')
        ->and($pengumuman->fresh()->dipublikasikan_at)->not->toBeNull();
});

it('publikasi dapat berjalan ketika belum ada submission', function () {
    $event = Event::factory()->create();
    $tahap = TahapLomba::factory()->pdf()->create(['event_id' => $event->id]);
    $pengumuman = Pengumuman::factory()->lengkap()->create(['tahap_lomba_id' => $tahap->id]);

    $this->actingAs(User::factory()->panitia()->create())
        ->post(route('panitia.pengumuman.publikasi', $pengumuman))
        ->assertRedirect(route('panitia.pengumuman.index'))
        ->assertSessionHas('success');

    expect($pengumuman->fresh()->dipublikasikan_at)->not->toBeNull()
        ->and(Pengumpulan::where('tahap_lomba_id', $tahap->id)->count())->toBe(0);
});
