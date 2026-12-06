<?php

namespace App\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class ProfileController extends Controller
{
    public function redirectToProfile(Request $request): RedirectResponse
    {
        return redirect()->route($request->user()->isPanitia() ? 'panitia.profil.edit' : 'peserta.profil.edit');
    }

    public function edit(Request $request): Response
    {
        $user = $request->user();

        return Inertia::render($user->isPanitia() ? 'Panitia/Profil/Edit' : 'Peserta/Profil/Index', [
            'profile' => $user->only(['nama_lengkap', 'email', 'no_telepon']),
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        $user = $request->user();
        $validated = $request->validate([
            'nama_lengkap' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', Rule::unique('users')->ignore($user)],
            'no_telepon' => ['required', 'string', 'max:20'],
        ], attributes: [
            'nama_lengkap' => 'nama lengkap',
            'no_telepon' => 'nomor telepon',
        ]);

        $user->fill($validated);

        if ($user->isDirty('email')) {
            $user->email_verified_at = null;
        }

        $user->save();

        return $this->redirectToProfile($request)->with('success', 'Perubahan profil berhasil disimpan.');
    }
}
