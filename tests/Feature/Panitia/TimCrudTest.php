<?php

use App\Models\AnggotaTim;
use App\Models\Event;
use App\Models\Pengumpulan;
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
    Storage::fake('public');
});

function adminTim(): User
{
    return User::factory()->panitia()->create();
}

// ---------- Akses ----------

it('guest di-redirect dari semua route kelola tim', function () {
    $tim = Tim::factory()->create();
    $pengumpulan = Pengumpulan::factory()->create([
        'tim_id' => $tim->id,
        'tahap_lomba_id' => TahapLomba::factory()->pdf()->create(['event_id' => $tim->event_id])->id,
    ]);

    foreach ([
        ['get', '/panitia/tim'],
        ['get', "/panitia/tim/{$tim->id}"],
        ['get', "/panitia/tim/{$tim->id}/edit"],
        ['put', "/panitia/tim/{$tim->id}"],
        ['get', "/panitia/tim/{$tim->id}/berkas/ktm"],
        ['get', "/panitia/tim/{$tim->id}/pengumpulan/{$pengumpulan->id}/file"],
    ] as [$method, $url]) {
        $this->{$method}($url)->assertRedirect('/');
    }
});

it('peserta mendapat 403 di semua route kelola tim', function () {
    $tim = Tim::factory()->create();
    $pengumpulan = Pengumpulan::factory()->create([
        'tim_id' => $tim->id,
        'tahap_lomba_id' => TahapLomba::factory()->pdf()->create(['event_id' => $tim->event_id])->id,
    ]);
    $peserta = User::factory()->create();

    foreach ([
        ['get', '/panitia/tim'],
        ['get', "/panitia/tim/{$tim->id}"],
        ['get', "/panitia/tim/{$tim->id}/edit"],
        ['put', "/panitia/tim/{$tim->id}"],
        ['get', "/panitia/tim/{$tim->id}/berkas/ktm"],
        ['get', "/panitia/tim/{$tim->id}/pengumpulan/{$pengumpulan->id}/file"],
    ] as [$method, $url]) {
        $this->actingAs($peserta)->{$method}($url)->assertForbidden();
    }
});

// ---------- Index ----------

it('panitia dapat melihat daftar tim beserta info ringkas', function () {
    $event = Event::factory()->uiux()->create(['nama_event' => 'Event UIUX']);
    $ketua = User::factory()->create(['nama_lengkap' => 'Ketua Satu']);
    $tim = Tim::factory()->create([
        'event_id' => $event->id,
        'ketua_id' => $ketua->id,
        'nama_tim' => 'Tim Alpha',
        'asal_perguruan_tinggi' => 'Universitas Hasanuddin',
        'status_verifikasi' => 'menunggu',
    ]);
    AnggotaTim::factory()->count(2)->create(['tim_id' => $tim->id, 'event_id' => $event->id]);

    $this->actingAs(adminTim())->get('/panitia/tim')
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('Panitia/Tim/Index', false)
            ->has('tim.data', 1)
            ->where('tim.data.0.nama_tim', 'Tim Alpha')
            ->where('tim.data.0.nama_ketua', 'Ketua Satu')
            ->where('tim.data.0.jumlah_anggota', 3)
            ->where('tim.data.0.status_verifikasi', 'menunggu')
            ->where('tim.data.0.event.label_jenis_lomba', 'UI/UX')
            ->has('opsiJenisLomba', 3)
            ->has('opsiStatus', 3));
});

it('filter jenis, event, status, dan pencarian bekerja', function () {
    $uiux = Event::factory()->uiux()->create(['nama_event' => 'UIUX Cup']);
    $ict = Event::factory()->ict()->create(['nama_event' => 'ICT Cup']);

    $ketuaA = User::factory()->create(['nama_lengkap' => 'Budi Ketua']);
    $ketuaB = User::factory()->create(['nama_lengkap' => 'Sari Ketua']);

    Tim::factory()->create([
        'event_id' => $uiux->id,
        'ketua_id' => $ketuaA->id,
        'nama_tim' => 'Tim Mawar',
        'asal_perguruan_tinggi' => 'Unhas',
        'status_verifikasi' => 'menunggu',
    ]);
    Tim::factory()->disetujui()->create([
        'event_id' => $ict->id,
        'ketua_id' => $ketuaB->id,
        'nama_tim' => 'Tim Melati',
        'asal_perguruan_tinggi' => 'UNM',
    ]);

    $admin = adminTim();

    $this->actingAs($admin)->get('/panitia/tim?jenis=uiux')
        ->assertInertia(fn (Assert $page) => $page
            ->has('tim.data', 1)
            ->where('tim.data.0.event.jenis_lomba', 'uiux')
            ->where('filters.jenis', 'uiux'));

    $this->actingAs($admin)->get('/panitia/tim?event_id='.$ict->id)
        ->assertInertia(fn (Assert $page) => $page
            ->has('tim.data', 1)
            ->where('tim.data.0.nama_tim', 'Tim Melati')
            ->where('filters.event_id', $ict->id));

    $this->actingAs($admin)->get('/panitia/tim?status=menunggu')
        ->assertInertia(fn (Assert $page) => $page
            ->has('tim.data', 1)
            ->where('tim.data.0.status_verifikasi', 'menunggu'));

    $this->actingAs($admin)->get('/panitia/tim?q=Mawar')
        ->assertInertia(fn (Assert $page) => $page
            ->has('tim.data', 1)
            ->where('tim.data.0.nama_tim', 'Tim Mawar')
            ->where('filters.q', 'Mawar'));
});

// ---------- Show ----------

it('panitia dapat melihat detail tim, anggota, berkas, dan progress', function () {
    $event = Event::factory()->uiux()->create(['nama_event' => 'Lomba Detail']);
    $tahap1 = TahapLomba::factory()->pdf()->create(['event_id' => $event->id]);
    $tahap2 = TahapLomba::factory()->pptx()->create(['event_id' => $event->id]);
    $ketua = User::factory()->create(['nama_lengkap' => 'Ketua Detail', 'email' => 'ketua@detail.test']);
    $tim = Tim::factory()->create([
        'event_id' => $event->id,
        'ketua_id' => $ketua->id,
        'nama_tim' => 'Tim Detail',
        'file_ktm' => 'berkas/ktm.pdf',
        'file_pakta' => 'berkas/pakta.pdf',
        'file_bukti_bayar' => null,
    ]);
    AnggotaTim::factory()->create(['tim_id' => $tim->id, 'event_id' => $event->id, 'nama_lengkap' => 'Anggota A', 'nim' => 'D121241001']);
    Pengumpulan::factory()->create([
        'tim_id' => $tim->id,
        'tahap_lomba_id' => $tahap1->id,
        'file_submission' => 'submission/proposal.pdf',
    ]);
    Storage::disk('local')->put('berkas/ktm.pdf', 'ktm');
    Storage::disk('local')->put('berkas/pakta.pdf', 'pakta');

    $this->actingAs(adminTim())->get("/panitia/tim/{$tim->id}")
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('Panitia/Tim/Show', false)
            ->where('tim.nama_tim', 'Tim Detail')
            ->where('tim.event.nama_event', 'Lomba Detail')
            ->where('tim.ketua.email', 'ketua@detail.test')
            ->has('anggota', 1)
            ->where('anggota.0.nama_lengkap', 'Anggota A')
            ->has('berkasPendaftaran', 3)
            ->where('berkasPendaftaran.0.jenis', 'ktm')
            ->where('berkasPendaftaran.0.ada', true)
            ->whereNot('berkasPendaftaran.0.url', null)
            ->where('berkasPendaftaran.1.jenis', 'pakta')
            ->where('berkasPendaftaran.1.ada', true)
            ->whereNot('berkasPendaftaran.1.url', null)
            ->where('berkasPendaftaran.2.jenis', 'bukti_bayar')
            ->where('berkasPendaftaran.2.ada', false)
            ->where('berkasPendaftaran.2.url', null)
            ->has('progressTahap', 2)
            ->where('progressTahap.0.sudah_kumpul', true)
            ->where('progressTahap.1.sudah_kumpul', false));
});

// ---------- Edit / Update (verifikasi) ----------

it('panitia dapat membuka halaman edit verifikasi', function () {
    $tim = Tim::factory()->create(['nama_tim' => 'Tim Verif']);

    $this->actingAs(adminTim())->get("/panitia/tim/{$tim->id}/edit")
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('Panitia/Tim/Edit', false)
            ->where('tim.nama_tim', 'Tim Verif')
            ->where('tim.status_verifikasi', 'menunggu')
            ->has('opsiStatus', 2));
});

it('panitia dapat menyetujui tim', function () {
    $admin = adminTim();
    $tim = Tim::factory()->create(['status_verifikasi' => 'menunggu']);

    $this->actingAs($admin)
        ->put("/panitia/tim/{$tim->id}", [
            'status_verifikasi' => 'disetujui',
            'catatan_verifikasi' => 'Berkas lengkap.',
        ])
        ->assertRedirect("/panitia/tim/{$tim->id}")
        ->assertSessionHas('success');

    $tim->refresh();
    expect($tim->status_verifikasi)->toBe('disetujui');
    expect($tim->catatan_verifikasi)->toBe('Berkas lengkap.');
    expect($tim->verifikator_id)->toBe($admin->id);
    expect($tim->diverifikasi_at)->not->toBeNull();
});

it('panitia dapat menolak tim dengan catatan', function () {
    $admin = adminTim();
    $tim = Tim::factory()->create(['status_verifikasi' => 'menunggu']);

    $this->actingAs($admin)
        ->put("/panitia/tim/{$tim->id}", [
            'status_verifikasi' => 'ditolak',
            'catatan_verifikasi' => 'Bukti bayar tidak jelas.',
        ])
        ->assertRedirect("/panitia/tim/{$tim->id}")
        ->assertSessionHas('success');

    $tim->refresh();
    expect($tim->status_verifikasi)->toBe('ditolak');
    expect($tim->catatan_verifikasi)->toBe('Bukti bayar tidak jelas.');
    expect($tim->verifikator_id)->toBe($admin->id);
});

it('penolakan tanpa catatan menghasilkan validasi error', function () {
    $tim = Tim::factory()->create(['status_verifikasi' => 'menunggu']);

    $this->actingAs(adminTim())
        ->put("/panitia/tim/{$tim->id}", [
            'status_verifikasi' => 'ditolak',
            'catatan_verifikasi' => '',
        ])
        ->assertSessionHasErrors('catatan_verifikasi');

    $tim->refresh();
    expect($tim->status_verifikasi)->toBe('menunggu');
    expect($tim->verifikator_id)->toBeNull();
});

it('status verifikasi yang tidak valid ditolak', function () {
    $tim = Tim::factory()->create(['status_verifikasi' => 'menunggu']);

    $this->actingAs(adminTim())
        ->put("/panitia/tim/{$tim->id}", [
            'status_verifikasi' => 'menunggu',
            'catatan_verifikasi' => 'coba',
        ])
        ->assertSessionHasErrors('status_verifikasi');

    expect($tim->fresh()->status_verifikasi)->toBe('menunggu');
});

// ---------- Download berkas (otorisasi & IDOR) ----------

it('panitia dapat download ktm, pakta, dan bukti bayar', function () {
    $tim = Tim::factory()->create([
        'file_ktm' => 'berkas/tim-ktm.pdf',
        'file_pakta' => 'berkas/tim-pakta.pdf',
        'file_bukti_bayar' => 'berkas/tim-bukti.pdf',
    ]);
    Storage::disk('local')->put('berkas/tim-ktm.pdf', 'isi-ktm');
    Storage::disk('local')->put('berkas/tim-pakta.pdf', 'isi-pakta');
    Storage::disk('local')->put('berkas/tim-bukti.pdf', 'isi-bukti');

    $admin = adminTim();

    $this->actingAs($admin)->get("/panitia/tim/{$tim->id}/berkas/ktm")->assertOk()->assertDownload();
    $this->actingAs($admin)->get("/panitia/tim/{$tim->id}/berkas/pakta")->assertOk()->assertDownload();
    $this->actingAs($admin)->get("/panitia/tim/{$tim->id}/berkas/bukti_bayar")->assertOk()->assertDownload();
});

it('download berkas menolak jenis tidak valid dan file yang tidak tersedia', function () {
    $tim = Tim::factory()->create([
        'file_ktm' => 'berkas/missing.pdf', // path ada di db tapi file tidak ada
        'file_bukti_bayar' => null,
    ]);

    $admin = adminTim();

    $this->actingAs($admin)->get("/panitia/tim/{$tim->id}/berkas/ktm")->assertNotFound();
    $this->actingAs($admin)->get("/panitia/tim/{$tim->id}/berkas/bukti_bayar")->assertNotFound();
    $this->actingAs($admin)->get("/panitia/tim/{$tim->id}/berkas/npwp")->assertNotFound();
});

it('menampilkan dan mengunduh berkas baru dari disk pendaftaran privat', function () {
    Storage::fake('local');
    $tim = Tim::factory()->create(['file_ktm' => 'tim/1/ktm.pdf']);
    Storage::disk('local')->put('tim/1/ktm.pdf', '%PDF-1.4');

    $this->actingAs(adminTim())->get("/panitia/tim/{$tim->id}")
        ->assertInertia(fn (Assert $page) => $page->where('berkasPendaftaran.0.ada', true));
    $response = $this->get("/panitia/tim/{$tim->id}/berkas/ktm")->assertOk()->assertDownload();
    expect($response->streamedContent())->toBe('%PDF-1.4');
});

it('download submission hanya bisa untuk pengumpulan milik tim terkait', function () {
    $timA = Tim::factory()->create();
    $timB = Tim::factory()->create();
    $pengumpulanB = Pengumpulan::factory()->create([
        'tim_id' => $timB->id,
        'tahap_lomba_id' => TahapLomba::factory()->pdf()->create(['event_id' => $timB->event_id])->id,
        'file_submission' => 'submission/b.pdf',
    ]);
    Storage::disk('local')->put('submission/b.pdf', 'isi');

    // Coba akses pengumpulan milik tim B lewat URL tim A => harus 404 (anti-IDOR)
    $this->actingAs(adminTim())
        ->get("/panitia/tim/{$timA->id}/pengumpulan/{$pengumpulanB->id}/file")
        ->assertNotFound();
});

it('panitia dapat download submission milik tim dan 404 bila file tidak ada', function () {
    $tim = Tim::factory()->create();
    $pengumpulan = Pengumpulan::factory()->create([
        'tim_id' => $tim->id,
        'tahap_lomba_id' => TahapLomba::factory()->pdf()->create(['event_id' => $tim->event_id])->id,
        'file_submission' => 'submission/ada.pdf',
    ]);
    Storage::disk('local')->put('submission/ada.pdf', 'isi-submission');

    $admin = adminTim();
    $response = $this->actingAs($admin)
        ->get("/panitia/tim/{$tim->id}/pengumpulan/{$pengumpulan->id}/file")
        ->assertOk()
        ->assertDownload();
    expect($response->streamedContent())->toBe('isi-submission');

    $missing = Pengumpulan::factory()->create([
        'tim_id' => $tim->id,
        'tahap_lomba_id' => TahapLomba::factory()->pptx()->create(['event_id' => $tim->event_id])->id,
        'file_submission' => 'submission/tidak-ada.pdf',
    ]);

    $this->actingAs($admin)
        ->get("/panitia/tim/{$tim->id}/pengumpulan/{$missing->id}/file")
        ->assertNotFound();
});
