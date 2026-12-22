<?php

namespace App\Http\Controllers\Settings;

use App\Http\Controllers\Controller;
use App\Services\MediaStorageService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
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

    public function destroyFile(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'path' => ['required', 'string', 'max:512'],
        ]);

        $path = ltrim(trim($validated['path']), '/');

        if ($path === '' || str_contains($path, '..')) {
            Inertia::flash('toast', [
                'type' => 'error',
                'message' => 'Path file tidak valid.',
            ]);

            return back()->withErrors(['path' => 'Path file tidak valid.']);
        }

        $references = $this->mediaStorage->getReferencedPaths();
        if (array_key_exists($path, $references)) {
            $usedBy = $references[$path];
            $message = "Media tidak dapat dihapus karena masih digunakan oleh {$usedBy}. Hapus atau ganti data utamanya terlebih dahulu.";

            Inertia::flash('toast', [
                'type' => 'error',
                'message' => $message,
            ]);

            return back()->withErrors(['path' => $message]);
        }

        $this->mediaStorage->delete(null, $path);
        $this->mediaStorage->forgetUsageCache();

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => 'File media berhasil dihapus dari penyimpanan.',
        ]);

        return back();
    }
}
