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
        $validated = $request->validate([
            'image' => ['required', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
            'folder' => ['nullable', 'in:landing,classes,materials,blog'],
        ]);

        $folder = $validated['folder'] ?? 'landing';
        $uploaded = $this->mediaStorage->uploadImage($validated['image'], $folder, 'image');

        return response()->json([
            'disk' => $uploaded['disk'],
            'url' => $uploaded['url'],
            'path' => $uploaded['path'],
            'size' => $uploaded['size'],
        ]);
    }
}
