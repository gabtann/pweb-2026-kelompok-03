<?php

use App\Models\Event;
use App\Models\Pengumpulan;
use App\Models\TahapLomba;
use App\Models\Tim;
use App\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

uses(TestCase::class, RefreshDatabase::class);

beforeEach(function () {
    $this->withoutVite();
    Storage::fake('local');
    Storage::fake('public');
});

/**
 * @return array{0: User, 1: Tim, 2: TahapLomba, 3: Event}
 */
function proposalPesertaFixture(string $jenisBerkas = 'pdf', array $tahapOverride = []): array
{
    $event = Event::factory()->create();
    $peserta = User::factory()->create();
    $tim = Tim::factory()->disetujui()->create([
        'event_id' => $event->id,
        'ketua_id' => $peserta->id,
    ]);
    $tahap = TahapLomba::factory()->create(array_merge([
        'event_id' => $event->id,
        'nomor_tahap' => 1,
        'jenis_berkas' => $jenisBerkas,
        'batas_mulai' => now()->subHour(),
        'batas_akhir' => now()->addHour(),
    ], $tahapOverride));

    return [$peserta, $tim, $tahap, $event];
}

function proposalUploadUrl(Tim $tim, TahapLomba $tahap): string
{
    return route('peserta.pengumpulan.store', [
        'tim' => $tim,
        'tahapLomba' => $tahap,
    ]);
}

function proposalDownloadUrl(Tim $tim, Pengumpulan $pengumpulan): string
{
    return route('peserta.pengumpulan.download', [
        'tim' => $tim,
        'pengumpulan' => $pengumpulan,
    ]);
}

function proposalPesertaFile(string $extension, int $sizeKb = 100): UploadedFile
{
    $mime = match ($extension) {
        'pdf' => 'application/pdf',
        'pptx' => 'application/vnd.openxmlformats-officedocument.presentationml.presentation',
        'docx' => 'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
        default => 'text/plain',
    };

    return UploadedFile::fake()->create("proposal.{$extension}", $sizeKb, $mime);
}

function pengumpulanProposalUntuk(Tim $tim, TahapLomba $tahap, string $path, array $attributes = []): Pengumpulan
{
    return Pengumpulan::factory()->create(array_merge([
        'tim_id' => $tim->id,
        'tahap_lomba_id' => $tahap->id,
        'file_submission' => $path,
    ], $attributes));
}

it('peserta dapat mengunggah PDF dan menyimpannya secara privat', function () {
    [$peserta, $tim, $tahap] = proposalPesertaFixture();

    $this->actingAs($peserta)
        ->from('/peserta/tim')
        ->post(proposalUploadUrl($tim, $tahap), [
            'file_submission' => proposalPesertaFile('pdf'),
        ])
        ->assertRedirect('/peserta/tim')
        ->assertSessionHas('success');

    $pengumpulan = Pengumpulan::query()->where('tim_id', $tim->id)->firstOrFail();

    expect($pengumpulan->tahap_lomba_id)->toBe($tahap->id);
    Storage::disk('local')->assertExists($pengumpulan->file_submission);
    Storage::disk('public')->assertMissing($pengumpulan->file_submission);
});

it('peserta dapat mengunggah PPTX setelah lolos tahap sebelumnya', function () {
    [$peserta, $tim, $tahapSatu, $event] = proposalPesertaFixture();
    $tahapDua = TahapLomba::factory()->pptx()->create([
        'event_id' => $event->id,
        'batas_mulai' => now()->subHour(),
        'batas_akhir' => now()->addHour(),
    ]);
    pengumpulanProposalUntuk($tim, $tahapSatu, 'pengumpulan/sebelumnya.pdf', [
        'status_kelulusan' => 'lolos',
    ]);

    $this->actingAs($peserta)
        ->post(proposalUploadUrl($tim, $tahapDua), [
            'file_submission' => proposalPesertaFile('pptx'),
        ])
        ->assertSessionHasNoErrors();

    $submission = Pengumpulan::query()
        ->where('tim_id', $tim->id)
        ->where('tahap_lomba_id', $tahapDua->id)
        ->firstOrFail();

    Storage::disk('local')->assertExists($submission->file_submission);
});

it('menolak format file yang tidak sesuai dengan tahap', function () {
    [$peserta, $tim, $tahap] = proposalPesertaFixture();

    $this->actingAs($peserta)
        ->post(proposalUploadUrl($tim, $tahap), [
            'file_submission' => proposalPesertaFile('docx'),
        ])
        ->assertSessionHasErrors('file_submission');

    expect(Pengumpulan::query()->where('tim_id', $tim->id)->exists())->toBeFalse()
        ->and(Storage::disk('local')->allFiles())->toBeEmpty();
});

it('menolak file yang melebihi batas ukuran 10 MB', function () {
    [$peserta, $tim, $tahap] = proposalPesertaFixture();

    $this->actingAs($peserta)
        ->post(proposalUploadUrl($tim, $tahap), [
            'file_submission' => proposalPesertaFile('pdf', 10241),
        ])
        ->assertSessionHasErrors('file_submission');

    expect(Pengumpulan::query()->where('tim_id', $tim->id)->exists())->toBeFalse()
        ->and(Storage::disk('local')->allFiles())->toBeEmpty();
});

it('menolak upload dari tim yang belum disetujui', function () {
    [$peserta, $tim, $tahap] = proposalPesertaFixture();
    $tim->update(['status_verifikasi' => 'menunggu']);

    $this->actingAs($peserta)
        ->post(proposalUploadUrl($tim, $tahap), [
            'file_submission' => proposalPesertaFile('pdf'),
        ])
        ->assertSessionHasErrors('file_submission');

    expect(Pengumpulan::query()->where('tim_id', $tim->id)->exists())->toBeFalse();
    expect(Storage::disk('local')->allFiles())->toBeEmpty();
});

it('menolak upload oleh peserta yang bukan pemilik tim', function () {
    [, $tim, $tahap] = proposalPesertaFixture();

    $this->actingAs(User::factory()->create())
        ->post(proposalUploadUrl($tim, $tahap), [
            'file_submission' => proposalPesertaFile('pdf'),
        ])
        ->assertForbidden();

    expect(Pengumpulan::query()->where('tim_id', $tim->id)->exists())->toBeFalse();
    expect(Storage::disk('local')->allFiles())->toBeEmpty();
});

it('menolak upload sebelum periode dimulai dan setelah tenggat', function () {
    foreach ([
        ['batas_mulai' => now()->addHour(), 'batas_akhir' => now()->addHours(2)],
        ['batas_mulai' => now()->subHours(2), 'batas_akhir' => now()->subHour()],
    ] as $periode) {
        [$peserta, $tim, $tahap] = proposalPesertaFixture('pdf', $periode);

        $this->actingAs($peserta)
            ->post(proposalUploadUrl($tim, $tahap), [
                'file_submission' => proposalPesertaFile('pdf'),
            ])
            ->assertSessionHasErrors('file_submission');

        expect(Pengumpulan::query()->where('tim_id', $tim->id)->exists())->toBeFalse();
    }

    expect(Storage::disk('local')->allFiles())->toBeEmpty();
});

it('mengganti proposal sebelum tenggat dan menghapus file lama setelah berhasil', function () {
    [$peserta, $tim, $tahap] = proposalPesertaFixture();
    $lama = pengumpulanProposalUntuk($tim, $tahap, 'pengumpulan/lama.pdf');
    Storage::disk('local')->put($lama->file_submission, 'proposal lama');

    $this->actingAs($peserta)
        ->post(proposalUploadUrl($tim, $tahap), [
            'file_submission' => proposalPesertaFile('pdf'),
        ])
        ->assertSessionHas('success');

    $lama->refresh();

    expect(Pengumpulan::query()->where('tim_id', $tim->id)->count())->toBe(1)
        ->and($lama->file_submission)->not->toBe('pengumpulan/lama.pdf');
    Storage::disk('local')->assertMissing('pengumpulan/lama.pdf');
    Storage::disk('local')->assertExists($lama->file_submission);
});

it('menghapus file lama dari disk public saat mengganti proposal legacy', function () {
    [$peserta, $tim, $tahap] = proposalPesertaFixture();
    $lama = pengumpulanProposalUntuk($tim, $tahap, 'legacy/proposal-lama.pdf');
    Storage::disk('public')->put($lama->file_submission, 'proposal legacy');

    $this->actingAs($peserta)
        ->post(proposalUploadUrl($tim, $tahap), [
            'file_submission' => proposalPesertaFile('pdf'),
        ])
        ->assertSessionHas('success');

    $lama->refresh();

    expect($lama->file_submission)->not->toBe('legacy/proposal-lama.pdf');
    Storage::disk('public')->assertMissing('legacy/proposal-lama.pdf');
    Storage::disk('local')->assertExists($lama->file_submission);
    Storage::disk('public')->assertMissing($lama->file_submission);
});

it('tetap mengganti proposal jika file lama tidak ditemukan', function () {
    [$peserta, $tim, $tahap] = proposalPesertaFixture();
    $lama = pengumpulanProposalUntuk($tim, $tahap, 'missing/proposal-lama.pdf');

    $this->actingAs($peserta)
        ->post(proposalUploadUrl($tim, $tahap), [
            'file_submission' => proposalPesertaFile('pdf'),
        ])
        ->assertSessionHas('success');

    $lama->refresh();

    expect($lama->file_submission)->not->toBe('missing/proposal-lama.pdf');
    Storage::disk('local')->assertExists($lama->file_submission);
});

it('mempertahankan referensi file baru jika penghapusan file lama gagal', function () {
    [$peserta, $tim, $tahap] = proposalPesertaFixture();
    $lama = pengumpulanProposalUntuk($tim, $tahap, 'legacy/gagal-hapus.pdf');
    $publicDisk = Storage::disk('public');
    $localDisk = Storage::disk('local');
    $publicDisk->put($lama->file_submission, 'proposal legacy');

    $publicDiskMock = \Mockery::mock($publicDisk)->makePartial();
    $publicDiskMock->shouldReceive('delete')
        ->once()
        ->with($lama->file_submission)
        ->andReturn(false);

    Storage::shouldReceive('disk')->with('local')->andReturn($localDisk);
    Storage::shouldReceive('disk')->with('public')->andReturn($publicDiskMock);

    $this->actingAs($peserta)
        ->post(proposalUploadUrl($tim, $tahap), [
            'file_submission' => proposalPesertaFile('pdf'),
        ])
        ->assertSessionHas('success');

    $lama->refresh();

    expect($lama->file_submission)->not->toBe('legacy/gagal-hapus.pdf')
        ->and($publicDisk->exists('legacy/gagal-hapus.pdf'))->toBeTrue()
        ->and($localDisk->exists($lama->file_submission))->toBeTrue();
});

it('tidak menghapus file lama jika transaksi penggantian gagal', function () {
    [$peserta, $tim, $tahap] = proposalPesertaFixture();
    $lama = pengumpulanProposalUntuk($tim, $tahap, 'pengumpulan/transaksi-lama.pdf');
    Storage::disk('local')->put($lama->file_submission, 'proposal lama');
    DB::statement("CREATE TRIGGER fail_proposal_replacement BEFORE UPDATE ON pengumpulan BEGIN SELECT RAISE(ABORT, 'forced failure'); END");
    $this->withoutExceptionHandling();

    expect(fn () => $this->actingAs($peserta)
        ->post(proposalUploadUrl($tim, $tahap), [
            'file_submission' => proposalPesertaFile('pdf'),
        ]))
        ->toThrow(QueryException::class);

    expect($lama->fresh()->file_submission)->toBe('pengumpulan/transaksi-lama.pdf');
    Storage::disk('local')->assertExists('pengumpulan/transaksi-lama.pdf');
    expect(Storage::disk('local')->allFiles())->toBe(['pengumpulan/transaksi-lama.pdf']);
});

it('tidak menghapus file lama jika penyimpanan file baru gagal', function () {
    [$peserta, $tim, $tahap] = proposalPesertaFixture();
    $lama = pengumpulanProposalUntuk($tim, $tahap, 'legacy/gagal-simpan.pdf');
    $publicDisk = Storage::disk('public');
    $localDisk = Storage::disk('local');
    $publicDisk->put($lama->file_submission, 'proposal legacy');

    $localDiskMock = \Mockery::mock($localDisk)->makePartial();
    $localDiskMock->shouldReceive('putFileAs')->once()->andReturn(false);
    $localDiskMock->shouldNotReceive('delete');

    Storage::shouldReceive('disk')->with('local')->andReturn($localDiskMock);
    Storage::shouldReceive('disk')->with('public')->andReturn($publicDisk);
    $this->withoutExceptionHandling();

    expect(fn () => $this->actingAs($peserta)
        ->post(proposalUploadUrl($tim, $tahap), [
            'file_submission' => proposalPesertaFile('pdf'),
        ]))
        ->toThrow(RuntimeException::class);

    expect($lama->fresh()->file_submission)->toBe('legacy/gagal-simpan.pdf')
        ->and($publicDisk->exists('legacy/gagal-simpan.pdf'))->toBeTrue();
});

it('menolak penggantian proposal setelah tenggat dan mempertahankan file lama', function () {
    [$peserta, $tim, $tahap] = proposalPesertaFixture('pdf', [
        'batas_akhir' => now()->subMinute(),
    ]);
    $lama = pengumpulanProposalUntuk($tim, $tahap, 'pengumpulan/lama.pdf');
    Storage::disk('local')->put($lama->file_submission, 'proposal lama');

    $this->actingAs($peserta)
        ->post(proposalUploadUrl($tim, $tahap), [
            'file_submission' => proposalPesertaFile('pdf'),
        ])
        ->assertSessionHasErrors('file_submission');

    expect($lama->fresh()->file_submission)->toBe('pengumpulan/lama.pdf')
        ->and(Pengumpulan::query()->where('tim_id', $tim->id)->count())->toBe(1);
    Storage::disk('local')->assertExists('pengumpulan/lama.pdf');
    expect(Storage::disk('local')->allFiles())->toBe(['pengumpulan/lama.pdf']);
});

it('menolak penggantian jika proposal sudah memiliki data penilaian atau kelulusan', function () {
    foreach ([
        ['skor' => 85],
        ['dinilai_at' => now()],
        ['status_kelulusan' => 'lolos'],
    ] as $index => $penilaian) {
        [$peserta, $tim, $tahap] = proposalPesertaFixture();
        $pathLama = "pengumpulan/lama-{$index}.pdf";
        $lama = pengumpulanProposalUntuk($tim, $tahap, $pathLama, $penilaian);
        Storage::disk('local')->put($pathLama, 'proposal lama');

        $this->actingAs($peserta)
            ->post(proposalUploadUrl($tim, $tahap), [
                'file_submission' => proposalPesertaFile('pdf'),
            ])
            ->assertSessionHasErrors('file_submission');

        expect($lama->fresh()->file_submission)->toBe($pathLama)
            ->and(Pengumpulan::query()->where('tim_id', $tim->id)->count())->toBe(1);
        Storage::disk('local')->assertExists($pathLama);
    }

    expect(Storage::disk('local')->allFiles())->toHaveCount(3);
});

it('peserta dapat mengunduh proposal milik timnya dari disk privat', function () {
    [$peserta, $tim, $tahap] = proposalPesertaFixture();
    $pengumpulan = pengumpulanProposalUntuk($tim, $tahap, 'pengumpulan/proposal.pdf');
    Storage::disk('local')->put($pengumpulan->file_submission, 'isi proposal');

    $response = $this->actingAs($peserta)
        ->get(proposalDownloadUrl($tim, $pengumpulan))
        ->assertOk()
        ->assertDownload("proposal-{$tim->kode_tim}-tahap-1.pdf");

    expect($response->streamedContent())->toBe('isi proposal');
});

it('menolak peserta mengunduh proposal tim lain atau memasangkan id tim dan pengumpulan yang berbeda', function () {
    [$pesertaA, $timA, $tahapA] = proposalPesertaFixture();
    [, $timB, $tahapB] = proposalPesertaFixture();
    $submissionB = pengumpulanProposalUntuk($timB, $tahapB, 'pengumpulan/tim-b.pdf');
    Storage::disk('local')->put($submissionB->file_submission, 'proposal tim B');

    $this->actingAs($pesertaA)
        ->get(proposalDownloadUrl($timA, $submissionB))
        ->assertNotFound();

    $this->actingAs($pesertaA)
        ->get(proposalDownloadUrl($timB, $submissionB))
        ->assertForbidden();
});

it('menolak tahap berikutnya jika tahap sebelumnya belum dinyatakan lolos', function () {
    foreach ([null, 'tidak_lolos'] as $statusKelulusan) {
        [$peserta, $tim, $tahapSatu, $event] = proposalPesertaFixture();
        $tahapDua = TahapLomba::factory()->pptx()->create([
            'event_id' => $event->id,
            'batas_mulai' => now()->subHour(),
            'batas_akhir' => now()->addHour(),
        ]);

        if ($statusKelulusan !== null) {
            pengumpulanProposalUntuk($tim, $tahapSatu, 'pengumpulan/tahap-satu.pdf', [
                'status_kelulusan' => $statusKelulusan,
            ]);
        }

        $this->actingAs($peserta)
            ->post(proposalUploadUrl($tim, $tahapDua), [
                'file_submission' => proposalPesertaFile('pptx'),
            ])
            ->assertSessionHasErrors('file_submission');

        expect(Pengumpulan::query()
            ->where('tim_id', $tim->id)
            ->where('tahap_lomba_id', $tahapDua->id)
            ->exists())->toBeFalse();
    }
});

it('mengabaikan field penilaian yang dikirim peserta saat upload', function () {
    [$peserta, $tim, $tahap] = proposalPesertaFixture();
    $panitia = User::factory()->panitia()->create();

    $this->actingAs($peserta)
        ->post(proposalUploadUrl($tim, $tahap), [
            'file_submission' => proposalPesertaFile('pdf'),
            'skor' => 100,
            'catatan_penilaian' => 'nilai palsu',
            'penilai_id' => $panitia->id,
            'dinilai_at' => now()->toDateTimeString(),
            'peringkat' => 1,
            'status_kelulusan' => 'lolos',
        ])
        ->assertSessionHas('success');

    $submission = Pengumpulan::query()->where('tim_id', $tim->id)->firstOrFail();

    expect($submission->skor)->toBeNull()
        ->and($submission->catatan_penilaian)->toBeNull()
        ->and($submission->penilai_id)->toBeNull()
        ->and($submission->dinilai_at)->toBeNull()
        ->and($submission->peringkat)->toBeNull()
        ->and($submission->status_kelulusan)->toBeNull();
});

it('menghasilkan 404 untuk tahap dari event lain', function () {
    [$peserta, $tim] = proposalPesertaFixture();
    $eventLain = Event::factory()->create();
    $tahapLain = TahapLomba::factory()->create(['event_id' => $eventLain->id]);

    $this->actingAs($peserta)
        ->post(proposalUploadUrl($tim, $tahapLain), [
            'file_submission' => proposalPesertaFile('pdf'),
        ])
        ->assertNotFound();
});

it('menghasilkan 404 jika file proposal milik sendiri tidak ditemukan', function () {
    [$peserta, $tim, $tahap] = proposalPesertaFixture();
    $pengumpulan = pengumpulanProposalUntuk($tim, $tahap, 'pengumpulan/file-hilang.pdf');

    $this->actingAs($peserta)
        ->get(proposalDownloadUrl($tim, $pengumpulan))
        ->assertNotFound();
});

it('melindungi endpoint pengumpulan dari guest dan panitia', function () {
    [$peserta, $tim, $tahap] = proposalPesertaFixture();
    $pengumpulan = pengumpulanProposalUntuk($tim, $tahap, 'pengumpulan/proposal.pdf');

    $this->post(proposalUploadUrl($tim, $tahap), [
        'file_submission' => proposalPesertaFile('pdf'),
    ])->assertRedirect('/');
    $this->get(proposalDownloadUrl($tim, $pengumpulan))->assertRedirect('/');

    $panitia = User::factory()->panitia()->create();
    $this->actingAs($panitia)
        ->post(proposalUploadUrl($tim, $tahap), [
            'file_submission' => proposalPesertaFile('pdf'),
        ])
        ->assertForbidden();
    $this->get(proposalDownloadUrl($tim, $pengumpulan))->assertForbidden();
});
