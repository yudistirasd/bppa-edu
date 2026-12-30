<?php

namespace App\Console\Commands;

use App\Services\MediaStorageService;
use Illuminate\Console\Command;

class SyncMediaFilesCommand extends Command
{
    protected $signature = 'media:sync {--disk= : Storage disk name (defaults to configured media disk)}';

    protected $description = 'Backfill and synchronize the media_files table from remote storage (R2/S3/local)';

    public function handle(MediaStorageService $mediaStorage): int
    {
        $disk = $this->option('disk');
        $result = $mediaStorage->syncFromStorage(is_string($disk) && $disk !== '' ? $disk : null);

        $mb = round($result['total_bytes'] / 1024 / 1024, 2);
        $this->info("Synced {$result['synced']} files ({$mb} MB) on disk '{$result['disk']}'. Removed {$result['deleted']} stale rows.");

        return self::SUCCESS;
    }
}
