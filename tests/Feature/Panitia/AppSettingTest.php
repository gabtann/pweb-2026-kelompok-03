<?php

use App\Models\AppSetting;
use App\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

uses(TestCase::class, RefreshDatabase::class);

beforeEach(function () {
    $this->withoutVite();
    Storage::fake('public');
});

function adminPengaturan(array $override = []): User
{
    return User::factory()->panitia()->create($override);
}

function dataPengaturanValid(array $override = []): array
{
    return array_merge([
        'nama_aplikasi' => 'Iterate 2026',
        'deskripsi_aplikasi' => 'Platform kompetisi kampus.',
        'email_pengelola' => 'panitia@iterate.ac.id',
        'nomor_whatsapp' => '081234567890',
        'informasi_kontak' => 'Gedung A, Kampus Unhas',
        'tentang_aplikasi' => 'Tentang Iterate.',
        'syarat_ketentuan' => 'Syarat berlaku.',
        'kebijakan_privasi' => 'Data dijaga.',
    ], $override);
}

it('guest di-redirect dari halaman dan endpoint pengaturan', function () {
    $this->get('/panitia/pengaturan')->assertRedirect('/');
    $this->put('/panitia/pengaturan', dataPengaturanValid())->assertRedirect('/');

    expect(AppSetting::count())->toBe(0);
});

it('peserta mendapat 403 saat mengakses pengaturan', function () {
    $peserta = User::factory()->create();

    $this->actingAs($peserta)->get('/panitia/pengaturan')->assertForbidden();
    $this->actingAs($peserta)->put('/panitia/pengaturan', dataPengaturanValid())->assertForbidden();

    expect(AppSetting::count())->toBe(0);
});

it('panitia dapat membuka halaman edit dengan props settings singleton', function () {
    AppSetting::query()->forceCreate([
        'singleton_key' => AppSetting::SINGLETON_KEY,
        'nama_aplikasi' => 'Iterate',
        'email_pengelola' => 'lama@example.com',
    ]);

    $this->actingAs(adminPengaturan())
        ->get('/panitia/pengaturan')
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('Panitia/Pengaturan/Edit')
            ->where('settings.nama_aplikasi', 'Iterate')
            ->where('settings.email_pengelola', 'lama@example.com')
            ->where('settings.logo_url', null)
        );

    expect(AppSetting::count())->toBe(1);
});

it('panitia dapat memperbarui seluruh field pengaturan', function () {
    $this->actingAs(adminPengaturan())
        ->from('/panitia/pengaturan')
        ->put('/panitia/pengaturan', dataPengaturanValid())
        ->assertRedirect(route('panitia.pengaturan.edit'))
        ->assertSessionHas('success');

    $settings = AppSetting::query()->firstOrFail();

    expect(AppSetting::count())->toBe(1)
        ->and($settings->nama_aplikasi)->toBe('Iterate 2026')
        ->and($settings->deskripsi_aplikasi)->toBe('Platform kompetisi kampus.')
        ->and($settings->email_pengelola)->toBe('panitia@iterate.ac.id')
        ->and($settings->nomor_whatsapp)->toBe('081234567890')
        ->and($settings->informasi_kontak)->toBe('Gedung A, Kampus Unhas')
        ->and($settings->tentang_aplikasi)->toBe('Tentang Iterate.')
        ->and($settings->syarat_ketentuan)->toBe('Syarat berlaku.')
        ->and($settings->kebijakan_privasi)->toBe('Data dijaga.');
});

it('validasi pengaturan berjalan untuk field wajib, email, dan logo', function () {
    $admin = adminPengaturan();

    $this->actingAs($admin)
        ->from('/panitia/pengaturan')
        ->put('/panitia/pengaturan', dataPengaturanValid(['nama_aplikasi' => '', 'email_pengelola' => 'bukan-email']))
        ->assertRedirect('/panitia/pengaturan')
        ->assertSessionHasErrors(['nama_aplikasi', 'email_pengelola']);

    $this->actingAs($admin)
        ->from('/panitia/pengaturan')
        ->put('/panitia/pengaturan', dataPengaturanValid([
            'logo' => UploadedFile::fake()->create('logo.pdf', 100, 'application/pdf'),
        ]))
        ->assertRedirect('/panitia/pengaturan')
        ->assertSessionHasErrors('logo');

    $this->actingAs($admin)
        ->from('/panitia/pengaturan')
        ->put('/panitia/pengaturan', dataPengaturanValid([
            'logo' => UploadedFile::fake()->image('logo.jpg')->size(3000),
        ]))
        ->assertRedirect('/panitia/pengaturan')
        ->assertSessionHasErrors('logo');

    expect(AppSetting::count())->toBe(0);
});

it('menolak logo yang dimensinya melebihi 2000 piksel', function () {
    $this->actingAs(adminPengaturan())
        ->from('/panitia/pengaturan')
        ->put('/panitia/pengaturan', dataPengaturanValid([
            'logo' => $this->uploadNyata('logo.png', $this->pngNyata(2001, 1)),
        ]))
        ->assertRedirect('/panitia/pengaturan')
        ->assertSessionHasErrors('logo');

    expect(AppSetting::count())->toBe(0);
});

it('menerima logo yang valid dan tidak terlalu besar', function () {
    $this->actingAs(adminPengaturan())
        ->put('/panitia/pengaturan', dataPengaturanValid([
            'logo' => $this->uploadNyata('logo.png', $this->pngNyata(200, 200)),
        ]))
        ->assertSessionHasNoErrors();

    $settings = AppSetting::query()->firstOrFail();
    Storage::disk('public')->assertExists($settings->logo_path);
});

it('upload logo berhasil, path disimpan, dan logo_url tersedia', function () {
    $logo = UploadedFile::fake()->image('logo.png', 200, 200);

    $this->actingAs(adminPengaturan())
        ->put('/panitia/pengaturan', dataPengaturanValid(['logo' => $logo]))
        ->assertRedirect(route('panitia.pengaturan.edit'))
        ->assertSessionHasNoErrors();

    $settings = AppSetting::query()->firstOrFail();

    expect($settings->logo_path)->not->toBeNull()
        ->and($settings->logoUrl())->toContain('/storage/');
    Storage::disk('public')->assertExists($settings->logo_path);

    $this->actingAs(adminPengaturan())
        ->get('/panitia/pengaturan')
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('settings.logo_url', $settings->logoUrl())
        );
});

it('mengganti logo menghapus file lama dan menyimpan file baru', function () {
    $lama = UploadedFile::fake()->image('lama.png');
    $this->actingAs(adminPengaturan())->put('/panitia/pengaturan', dataPengaturanValid(['logo' => $lama]));

    $pathLama = AppSetting::query()->firstOrFail()->logo_path;
    Storage::disk('public')->assertExists($pathLama);

    $baru = UploadedFile::fake()->image('baru.webp');
    $this->actingAs(adminPengaturan())->put('/panitia/pengaturan', dataPengaturanValid(['logo' => $baru]))
        ->assertSessionHasNoErrors();

    $settings = AppSetting::query()->firstOrFail();

    expect($settings->logo_path)->not->toBe($pathLama);
    Storage::disk('public')->assertMissing($pathLama);
    Storage::disk('public')->assertExists($settings->logo_path);
});

it('update tanpa logo mempertahankan logo lama', function () {
    $logo = UploadedFile::fake()->image('logo.jpg');
    $this->actingAs(adminPengaturan())->put('/panitia/pengaturan', dataPengaturanValid(['logo' => $logo]));

    $pathLama = AppSetting::query()->firstOrFail()->logo_path;

    $this->actingAs(adminPengaturan())
        ->put('/panitia/pengaturan', dataPengaturanValid(['nama_aplikasi' => 'Iterate Baru']))
        ->assertSessionHasNoErrors();

    $settings = AppSetting::query()->firstOrFail();

    expect($settings->nama_aplikasi)->toBe('Iterate Baru')
        ->and($settings->logo_path)->toBe($pathLama);
    Storage::disk('public')->assertExists($pathLama);
});

it('input logo_path dari pengguna tidak mengubah path logo', function () {
    $logo = UploadedFile::fake()->image('logo.jpg');
    $this->actingAs(adminPengaturan())->put('/panitia/pengaturan', dataPengaturanValid(['logo' => $logo]));

    $pathLama = AppSetting::query()->firstOrFail()->logo_path;

    $this->actingAs(adminPengaturan())
        ->put('/panitia/pengaturan', dataPengaturanValid([
            'nama_aplikasi' => 'Iterate Aman',
            'logo_path' => 'settings/palsu.png',
        ]))
        ->assertSessionHasNoErrors();

    $settings = AppSetting::query()->firstOrFail();

    expect($settings->nama_aplikasi)->toBe('Iterate Aman')
        ->and($settings->logo_path)->toBe($pathLama);
    Storage::disk('public')->assertExists($pathLama);
});

it('singleton tidak membuat record duplikat saat diupdate berulang', function () {
    $admin = adminPengaturan();

    $this->actingAs($admin)->put('/panitia/pengaturan', dataPengaturanValid(['nama_aplikasi' => 'Satu']));
    $this->actingAs($admin)->put('/panitia/pengaturan', dataPengaturanValid(['nama_aplikasi' => 'Dua']));

    expect(AppSetting::count())->toBe(1)
        ->and(AppSetting::query()->firstOrFail()->nama_aplikasi)->toBe('Dua');
});

it('database menolak duplikasi singleton app setting', function () {
    AppSetting::query()->forceCreate([
        'singleton_key' => AppSetting::SINGLETON_KEY,
        'nama_aplikasi' => 'Iterate',
    ]);

    expect(fn () => AppSetting::query()->forceCreate([
        'singleton_key' => AppSetting::SINGLETON_KEY,
        'nama_aplikasi' => 'Duplikat',
    ]))->toThrow(QueryException::class);

    expect(AppSetting::count())->toBe(1);
});

it('shared props appSettings tersedia pada response inertia', function () {
    AppSetting::query()->forceCreate([
        'singleton_key' => AppSetting::SINGLETON_KEY,
        'nama_aplikasi' => 'Iterate Publik',
        'email_pengelola' => 'kontak@iterate.ac.id',
        'nomor_whatsapp' => '08123',
        'tentang_aplikasi' => 'Tentang',
    ]);

    $this->actingAs(adminPengaturan())
        ->get('/panitia/pengaturan')
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('appSettings.nama_aplikasi', 'Iterate Publik')
            ->where('appSettings.email_pengelola', 'kontak@iterate.ac.id')
            ->where('appSettings.nomor_whatsapp', '08123')
            ->where('appSettings.tentang_aplikasi', 'Tentang')
            ->where('appSettings.logo_url', null)
            ->missing('appSettings.id')
            ->missing('appSettings.created_at')
            ->missing('appSettings.updated_at')
            ->missing('appSettings.logo_path')
        );
});



