<?php

namespace App\Http\Controllers\Peserta;

use App\Http\Controllers\Controller;
use App\Models\ParticipantProfile;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class ProfileController extends Controller
{
    public function edit(Request $request): Response
    {
        $user = $request->user();
        $profile = $user->participantProfile;

        return Inertia::render('peserta/Profile', [
            'participantCode' => $user->participant_code,
            'email' => $user->email,
            'profile' => [
                'full_name' => $profile?->full_name ?? $user->name,
                'father_name' => $profile?->father_name ?? '',
                'mother_name' => $profile?->mother_name ?? '',
                'parent_phone' => $profile?->parent_phone ?? '',
                'participant_phone' => $profile?->participant_phone ?? '',
                'address' => $profile?->address ?? '',
                'completed_at' => $profile?->completed_at?->toIso8601String(),
            ],
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'full_name' => ['required', 'string', 'max:255'],
            'father_name' => ['required', 'string', 'max:255'],
            'mother_name' => ['required', 'string', 'max:255'],
            'parent_phone' => ['required', 'string', 'max:30'],
            'participant_phone' => ['required', 'string', 'max:30'],
            'address' => ['required', 'string', 'max:2000'],
        ], [
            'required' => 'Field :attribute wajib diisi.',
        ], [
            'full_name' => 'nama lengkap',
            'father_name' => 'nama ayah',
            'mother_name' => 'nama ibu',
            'parent_phone' => 'no HP orang tua',
            'participant_phone' => 'no HP peserta',
            'address' => 'alamat',
        ]);

        $user = $request->user();

        ParticipantProfile::query()->updateOrCreate(
            ['user_id' => $user->id],
            [
                ...$validated,
                'completed_at' => now(),
            ],
        );

        if ($user->name !== $validated['full_name']) {
            $user->forceFill(['name' => $validated['full_name']])->save();
        }

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Biodata peserta berhasil disimpan.']);

        return redirect()->route('peserta.registrations.index');
    }
}
