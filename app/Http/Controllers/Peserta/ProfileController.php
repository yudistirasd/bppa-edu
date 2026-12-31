<?php

namespace App\Http\Controllers\Peserta;

use App\Http\Controllers\Controller;
use App\Models\ParticipantProfile;
use App\Services\MediaStorageService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class ProfileController extends Controller
{
    public function __construct(
        private readonly MediaStorageService $mediaStorage,
    ) {}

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
                'photo_url' => $profile?->photo_path
                    ? route('participant-photos.show', $user)
                    : null,
                'completed_at' => $profile?->completed_at?->toIso8601String(),
            ],
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        $user = $request->user();
        $existingProfile = $user->participantProfile;
        $hasExistingPhoto = $existingProfile?->photo_path !== null && trim((string) $existingProfile->photo_path) !== '';

        $validated = $request->validate([
            'full_name' => ['required', 'string', 'max:255'],
            'father_name' => ['required', 'string', 'max:255'],
            'mother_name' => ['required', 'string', 'max:255'],
            'parent_phone' => ['required', 'string', 'max:30'],
            'participant_phone' => ['required', 'string', 'max:30'],
            'address' => ['required', 'string', 'max:2000'],
            'photo' => [$hasExistingPhoto ? 'nullable' : 'required', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
        ], [
            'required' => 'Field :attribute wajib diisi.',
            'photo.required' => 'Foto peserta untuk kartu akses wajib diunggah.',
            'photo.image' => 'File foto harus berupa gambar.',
            'photo.mimes' => 'Format foto harus JPG, PNG, atau WEBP.',
            'photo.max' => 'Ukuran foto maksimal 5 MB.',
        ], [
            'full_name' => 'nama lengkap',
            'father_name' => 'nama ayah',
            'mother_name' => 'nama ibu',
            'parent_phone' => 'no HP orang tua',
            'participant_phone' => 'no HP peserta',
            'address' => 'alamat',
            'photo' => 'foto peserta',
        ]);

        $photoData = [];
        if ($request->hasFile('photo')) {
            if ($existingProfile?->photo_path) {
                $this->mediaStorage->delete($existingProfile->photo_disk, $existingProfile->photo_path);
            }

            $uploaded = $this->mediaStorage->uploadImage(
                $request->file('photo'),
                'participant-photos',
                'photo',
                maxWidth: 800,
                quality: 85,
            );

            $photoData = [
                'photo_disk' => $uploaded['disk'],
                'photo_path' => $uploaded['path'],
            ];
        }

        unset($validated['photo']);

        ParticipantProfile::query()->updateOrCreate(
            ['user_id' => $user->id],
            [
                ...$validated,
                ...$photoData,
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
