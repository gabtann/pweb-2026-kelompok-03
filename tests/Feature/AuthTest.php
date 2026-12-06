<?php

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\RateLimiter;
use Tests\TestCase;

uses(TestCase::class, RefreshDatabase::class);
function dataRegister(array $override = []): array
{
    return array_merge([
        'nama_lengkap'          => 'Budi Santoso',
        'email'                 => 'budi@example.com',
        'no_telepon'            => '081234567890',
        'password'              => 'password123',
        'password_confirmation' => 'password123',
    ], $override);
}

it('mendaftarkan ketua tim sebagai peserta dan redirect ke dashboard', function () {
    $this->post('/register', dataRegister())
        ->assertRedirect('/dashboard');

    $this->assertAuthenticated();

    expect(User::where('email', 'budi@example.com')->first()->role)
        ->toBe('peserta');
});

it('tidak bisa mendaftar sebagai panitia lewat input role', function () {
    $this->post('/register', dataRegister(['role' => 'panitia']));

    expect(User::where('email', 'budi@example.com')->first()->role)
        ->toBe('peserta');
});

it('menolak email yang sudah terdaftar', function () {
    User::factory()->create([
        'email' => 'budi@example.com',
    ]);

    $this->post('/register', dataRegister())
        ->assertSessionHasErrors('email');
});

it('menolak konfirmasi password yang tidak cocok', function () {
    $this->post('/register', dataRegister([
        'password_confirmation' => 'beda',
    ]))->assertSessionHasErrors('password');
});

it('login dengan kredensial benar lalu redirect ke dashboard', function () {
    User::factory()->create([
        'email' => 'a@example.com',
        'password' => 'password123',
    ]);

    $this->post('/login', [
        'email' => 'a@example.com',
        'password' => 'password123',
    ])->assertRedirect('/dashboard');

    $this->assertAuthenticated();
});

it('menolak login dengan password salah', function () {
    User::factory()->create([
        'email' => 'a@example.com',
        'password' => 'password123',
    ]);

    $this->post('/login', [
        'email' => 'a@example.com',
        'password' => 'salah',
    ])->assertSessionHasErrors('email');

    $this->assertGuest();
});

it('logout mengarahkan ke route login', function () {
    $user = User::factory()->create();

    $this->actingAs($user)
        ->post('/logout')
        ->assertRedirect(route('login'));

    $this->assertGuest();
});

it('membatasi percobaan login yang gagal', function () {
    $email = 'ratelimit@example.com';

    $key = 'login:' . hash(
        'sha256',
        strtolower(trim($email)) . '|' . request()->ip()
    );

    RateLimiter::clear($key);

    User::factory()->create([
        'email' => $email,
        'password' => 'password123',
    ]);

    // Lima percobaan login dengan password salah.
    for ($i = 0; $i < 5; $i++) {
        $this->post('/login', [
            'email' => $email,
            'password' => 'password-salah',
        ])->assertSessionHasErrors('email');
    }

    // Percobaan keenam harus ditolak meskipun password benar.
    $this->post('/login', [
        'email' => $email,
        'password' => 'password123',
    ])->assertSessionHasErrors('email');

    $this->assertGuest();

    RateLimiter::clear($key);
});


it('memberikan header anti-cache pada halaman peserta yang terautentikasi', function () {
    $user = User::factory()->create([
        'role' => 'peserta',
    ]);

    $response = $this->actingAs($user)
        ->get('/peserta/dashboard')
        ->assertOk()
        ->assertHeader('Pragma', 'no-cache')
        ->assertHeader('Expires', '0');

    $cacheControl = $response->headers->get('Cache-Control');

    expect($cacheControl)->toContain('no-store')
        ->toContain('no-cache')
        ->toContain('must-revalidate')
        ->toContain('private');
});
