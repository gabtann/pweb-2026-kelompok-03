<?php

use App\Models\Pengumuman;
use App\Models\TahapLomba;
use App\Models\Tim;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

uses(TestCase::class, RefreshDatabase::class);

beforeEach(function () {
    $this->withoutVite();
    Storage::fake('local');
    Storage::fake('public');
    $this->tim = Tim::factory()->disetujui()->create();
    $this->proposal = TahapLomba::factory()->pdf()->create(['event_id' => $this->tim->event_id]);
    $this->upload = route('peserta.tim.pengumpulan.store', ['tim' => $this->tim, 'tahap' => $this->proposal]);
    $this->berkas = ['file_submission' => UploadedFile::fake()->create('proposal.pdf', 100, 'application/pdf')];
});

it('menampilkan tahap terbuka, menyimpan proposal sekali di disk privat, dan mengizinkan ketua dan panitia mengunduhnya', function () {
    $this->actingAs($this->tim->ketua)->get('/peserta/tim')
        ->assertInertia(fn (Assert $page) => $page
            ->component('Peserta/Tim/Index')
            ->where('tim.data.0.tahapan.0.upload_url', $this->upload));

    $file = tmpfile();
    fwrite($file, "%PDF-1.4\n1 0 obj\n<< /Type /Catalog >>\nendobj\n%%EOF\n");
    $proposal = new UploadedFile(stream_get_meta_data($file)['uri'], 'proposal.pdf', test: true);
    $this->from('/peserta/tim')->post($this->upload, ['file_submission' => $proposal])
        ->assertRedirect('/peserta/tim')
        ->assertSessionHasNoErrors();
    fclose($file);

    $pengumpulan = $this->tim->pengumpulan()->sole();
    Storage::disk('local')->assertExists($pengumpulan->file_submission);
    Storage::disk('public')->assertMissing($pengumpulan->file_submission);

    $unduh = route('peserta.tim.pengumpulan.file', ['tim' => $this->tim, 'pengumpulan' => $pengumpulan]);
    $this->get('/peserta/tim')->assertInertia(fn (Assert $page) => $page
        ->where('tim.data.0.tahapan.0.upload_url', null)
        ->where('tim.data.0.tahapan.0.download_url', $unduh));
    $this->get($unduh)->assertDownload();

    $this->post($this->upload, $this->berkas)->assertSessionHasErrors('file_submission');
    expect($this->tim->pengumpulan()->count())->toBe(1);

    $this->actingAs(User::factory()->create())->get($unduh)->assertNotFound();
    $this->actingAs(User::factory()->panitia()->create())
        ->get(route('panitia.tim.pengumpulan.file', ['tim' => $this->tim, 'pengumpulan' => $pengumpulan]))
        ->assertDownload();
});

it('menolak unggahan untuk tim milik orang lain atau tahap dari event lain', function () {
    $this->actingAs(User::factory()->create())
        ->post($this->upload, $this->berkas)->assertNotFound();

    $tahapLain = TahapLomba::factory()->create();
    $this->actingAs($this->tim->ketua)
        ->post(route('peserta.tim.pengumpulan.store', ['tim' => $this->tim, 'tahap' => $tahapLain]), $this->berkas)
        ->assertNotFound();

    $this->assertDatabaseCount('pengumpulan', 0);
});

it('menolak berkas tidak sesuai format dan menutup tahap di luar jadwal atau setelah hasil diterbitkan', function () {
    $file = tmpfile();
    fwrite($file, 'Isi teks biasa.');
    $proposal = new UploadedFile(stream_get_meta_data($file)['uri'], 'proposal.pdf', test: true);
    $this->actingAs($this->tim->ketua)->from('/peserta/tim')
        ->post($this->upload, ['file_submission' => $proposal])
        ->assertSessionHasErrors(['file_submission' => 'Berkas harus berformat PDF.']);
    fclose($file);

    $this->travelTo($this->proposal->batas_mulai->copy()->subMinute());
    $this->post($this->upload, $this->berkas)
        ->assertSessionHasErrors(['file_submission' => 'Pengumpulan belum dibuka.']);

    $this->travelTo($this->proposal->batas_akhir->copy()->addMinute());
    $this->post($this->upload, $this->berkas)
        ->assertSessionHasErrors(['file_submission' => 'Batas pengumpulan sudah lewat.']);

    $this->travelBack();
    Pengumuman::factory()->create(['tahap_lomba_id' => $this->proposal->id, 'dipublikasikan_at' => now()]);
    $this->post($this->upload, $this->berkas)
        ->assertSessionHasErrors(['file_submission' => 'Pengumpulan ditutup karena hasil tahap ini sudah diumumkan.']);

    $this->assertDatabaseCount('pengumpulan', 0);
});

it('memeriksa persetujuan tim dan kelulusan tahap sebelumnya sebelum menerima presentasi', function () {
    $presentasi = TahapLomba::factory()->pptx()->create(['event_id' => $this->tim->event_id]);
    $uploadPresentasi = route('peserta.tim.pengumpulan.store', ['tim' => $this->tim, 'tahap' => $presentasi]);
    $berkas = ['file_submission' => UploadedFile::fake()->create(
        'presentasi.pptx', 100, 'application/vnd.openxmlformats-officedocument.presentationml.presentation',
    )];

    $this->tim->update(['status_verifikasi' => 'menunggu']);
    $this->actingAs($this->tim->ketua)->get('/peserta/tim')
        ->assertInertia(fn (Assert $page) => $page->has('tim.data.0.tahapan', 0));

    $this->post($this->upload, $this->berkas)
        ->assertSessionHasErrors(['file_submission' => 'Berkas pendaftaran tim harus disetujui terlebih dahulu.']);

    $this->tim->update(['status_verifikasi' => 'disetujui']);
    $this->post($uploadPresentasi, $berkas)
        ->assertSessionHasErrors(['file_submission' => 'Tim harus lolos tahap sebelumnya untuk mengumpulkan berkas.']);

    $this->tim->pengumpulan()->create([
        'tahap_lomba_id' => $this->proposal->id,
        'file_submission' => 'pengumpulan/proposal.pdf',
        'submitted_at' => now(),
        'status_kelulusan' => 'lolos',
    ]);
    $this->post($uploadPresentasi, $berkas)->assertSessionHasNoErrors();
    $this->assertDatabaseHas('pengumpulan', ['tim_id' => $this->tim->id, 'tahap_lomba_id' => $presentasi->id]);
});
