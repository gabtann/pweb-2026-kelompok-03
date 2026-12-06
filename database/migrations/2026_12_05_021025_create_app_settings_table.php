<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('app_settings', function (Blueprint $table) {
            $table->id();
            $table->string('singleton_key', 32)->unique();
            $table->string('nama_aplikasi', 150)->default('Iterate');
            $table->text('deskripsi_aplikasi')->nullable();
            $table->string('logo_path', 255)->nullable();
            $table->string('email_pengelola', 255)->nullable();
            $table->string('nomor_whatsapp', 30)->nullable();
            $table->text('informasi_kontak')->nullable();
            $table->longText('tentang_aplikasi')->nullable();
            $table->longText('syarat_ketentuan')->nullable();
            $table->longText('kebijakan_privasi')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('app_settings');
    }
};
