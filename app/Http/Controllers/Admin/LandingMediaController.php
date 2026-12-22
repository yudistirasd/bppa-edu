<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\MediaStorageService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class LandingMediaController extends Controller
{
    public function __construct(
        private readonly MediaStorageService $mediaStorage,
    ) {}

    public function store(Request $request): JsonResponse
    {
        $isBannerRequest = $request->input('variant') === 'banner';
        $imageRules = ['required', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120'];
        if ($isBannerRequest) {
            $imageRules[] = 'dimensions:min_width=1200';
        }

        $validated = $request->validate(
            [
                'image' => $imageRules,
                'folder' => ['nullable', 'in:landing,classes,materials,blog'],
                'variant' => ['nullable', 'in:default,banner'],
            ],
            [
                'image.dimensions' => 'Resolusi banner terlalu kecil. Minimal lebar 1200px agar tetap tajam di layar desktop.',
            ],
        );

        $folder = $validated['folder'] ?? 'landing';
        $isBanner = ($validated['variant'] ?? 'default') === 'banner';
        $uploaded = $this->mediaStorage->uploadImage(
            file: $validated['image'],
            directory: $folder,
            errorField: 'image',
            maxWidth: $isBanner ? 1920 : 1055,
            quality: $isBanner ? 86 : 80,
        );

        return response()->json([
            'disk' => $uploaded['disk'],
            'url' => $uploaded['url'],
            'path' => $uploaded['path'],
            'size' => $uploaded['size'],
        ]);
    }
}
