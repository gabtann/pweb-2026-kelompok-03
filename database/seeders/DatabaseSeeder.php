<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

/**
 * AppSettingSeeder berjalan di semua environment agar singleton pengaturan
 * aplikasi selalu tersedia. Demo seeder hanya berjalan di local/testing.
 *
 * Sengaja TIDAK memakai WithoutModelEvents: Tim::booted() membuat kode_tim
 * lewat event "creating", dan akan terlewat jika event model dimatikan.
 * Tidak idempotent: pakai bersama `migrate:fresh`.
 */
class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->call(AppSettingSeeder::class);

        if (! app()->environment(['local', 'testing'])) {
            return;
        }

        DB::transaction(function () {
            $this->call([
                PenggunaSeeder::class,
                LombaSeeder::class,
                TimSeeder::class,
                PengumpulanSeeder::class,
                PengumumanSeeder::class,
            ]);
        });
    }
}
