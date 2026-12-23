<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Symfony\Component\HttpFoundation\Response;

class EnsureProfileCompleted
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();
        $profile = $user?->participantProfile;

        if (! $profile || ! $profile->isComplete()) {
            Inertia::flash('toast', [
                'type' => 'warning',
                'message' => 'Lengkapi biodata peserta terlebih dahulu sebelum melanjutkan.',
            ]);

            return redirect()->route('peserta.profile.edit');
        }

        return $next($request);
    }
}
