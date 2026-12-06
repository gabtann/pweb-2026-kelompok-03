<?php

use App\Models\Event;
use App\Models\Tim;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

uses(TestCase::class, RefreshDatabase::class);

beforeEach(function () {
    $this->withoutVite();
});

it('opens the participant dashboard and profile with the signed-in account', function () {
    $peserta = User::factory()->create();

    $this->actingAs($peserta)->get('/peserta/dashboard')
        ->assertOk()->assertInertia(fn (Assert $page) => $page->component('Peserta/Dashboard'));
    $this->get('/profile')->assertRedirect('/peserta/profil');
    $this->get('/peserta/profil')->assertOk()->assertInertia(fn (Assert $page) => $page
        ->component('Peserta/Profil/Index')
        ->where('profile.email', $peserta->email)
        ->missing('profile.password'));
    $this->get('/panitia/profil')->assertForbidden();
});

it('updates the signed-in admin profile without changing roles', function () {
    $admin = User::factory()->panitia()->create();
    $lain = User::factory()->create();

    $this->actingAs($admin)->get('/profile')->assertRedirect('/panitia/profil');
    $this->get('/panitia/profil')->assertOk()->assertInertia(fn (Assert $page) => $page->component('Panitia/Profil/Edit'));
    $this->patch('/panitia/profil', [
        'nama_lengkap' => 'Nama Baru',
        'email' => $lain->email,
        'no_telepon' => '081234567890',
    ])->assertSessionHasErrors('email');

    $this->patch('/panitia/profil', [
        'nama_lengkap' => 'Nama Baru',
        'email' => $admin->email,
        'no_telepon' => '081234567890',
        'role' => 'peserta',
    ])->assertRedirect('/panitia/profil')->assertSessionHas('success');

    expect($admin->fresh()->nama_lengkap)->toBe('Nama Baru')
        ->and($admin->fresh()->role)->toBe('panitia');
});

it('opens and updates the participant team form without replacing files', function () {
    $peserta = User::factory()->create();
    $event = Event::factory()->create([
        'min_anggota' => 2,
        'max_anggota' => 3,
        'registrasi_mulai' => now()->subDay(),
        'registrasi_selesai' => now()->addDay(),
    ]);
    $tim = Tim::factory()->create([
        'ketua_id' => $peserta->id,
        'event_id' => $event->id,
        'status_verifikasi' => 'menunggu',
        'file_ktm' => 'tim/1/ktm.pdf',
    ]);

    $this->actingAs($peserta)->get("/peserta/tim/{$tim->id}/edit")
        ->assertOk()->assertInertia(fn (Assert $page) => $page
            ->component('Peserta/Tim/Edit')
            ->where('tim.id', $tim->id));
    $this->post("/peserta/tim/{$tim->id}", [
        '_method' => 'PUT',
        'nama_tim' => 'Nama Tim Baru',
        'asal_perguruan_tinggi' => 'Universitas Contoh',
        'nim_ketua' => 'KETUA01',
        'anggota' => [['nama_lengkap' => 'Anggota Uji', 'nim' => 'ANGGOTA01']],
    ])->assertRedirect('/peserta/tim')->assertSessionHas('success');

    expect($tim->fresh()->nama_tim)->toBe('Nama Tim Baru')
        ->and($tim->fresh()->file_ktm)->toBe('tim/1/ktm.pdf');
});
