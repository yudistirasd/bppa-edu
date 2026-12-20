<?php

namespace App\Http\Controllers\Settings;

use App\Http\Controllers\Controller;
use App\Services\MediaStorageService;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use Inertia\Response;

class DiskUsageController extends Controller
{
    public function __construct(
        private readonly MediaStorageService $mediaStorage,
    ) {}

    public function edit(): Response
    {
        return Inertia::render('settings/DiskUsage', [
            'usage' => $this->mediaStorage->getUsage(),
        ]);
    }

    public function refresh(): RedirectResponse
    {
        $this->mediaStorage->getUsage(fresh: true);

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => 'Statistik penggunaan penyimpanan berhasil diperbarui.',
        ]);

        return back();
    }
}
