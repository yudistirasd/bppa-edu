<?php

namespace App\Console\Commands;

use App\Models\User;
use App\Notifications\AppUpdateNotification;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Notification;

class BroadcastAppUpdateCommand extends Command
{
    protected $signature = 'webpush:broadcast-update
        {--title=Update Aplikasi BBP Academy : Judul notifikasi}
        {--message= : Isi pesan update aplikasi}
        {--url=/dashboard : URL tujuan saat notifikasi diklik}
        {--role=all : Target role (all, peserta, admin)}';

    protected $description = 'Broadcast app update notification to all users subscribed to WebPush';

    public function handle(): int
    {
        $title = trim((string) $this->option('title')) ?: 'Update Aplikasi BBP Academy';
        $message = trim((string) $this->option('message'));
        $url = trim((string) $this->option('url')) ?: '/dashboard';
        $role = strtolower(trim((string) $this->option('role')));

        if (! in_array($role, ['all', 'peserta', 'admin'], true)) {
            $this->error('Option --role harus bernilai all, peserta, atau admin.');

            return self::FAILURE;
        }

        if ($message === '') {
            $message = (string) $this->ask(
                'Masukkan pesan update aplikasi',
                'Update tersedia. Silakan muat ulang aplikasi.',
            );
            $message = trim($message);
        }

        if ($message === '') {
            $this->error('Pesan notifikasi tidak boleh kosong.');

            return self::FAILURE;
        }

        $query = User::query()->whereHas('pushSubscriptions');
        if ($role !== 'all') {
            $query->where('role', $role);
        }

        $totalUsers = (clone $query)->count();
        if ($totalUsers === 0) {
            $this->warn('Tidak ada user yang sedang subscribe WebPush untuk target tersebut.');

            return self::SUCCESS;
        }

        if ($this->input->isInteractive() && ! $this->confirm("Kirim notifikasi update ke {$totalUsers} user?", true)) {
            $this->info('Broadcast dibatalkan.');

            return self::SUCCESS;
        }

        $notification = new AppUpdateNotification(
            title: $title,
            message: $message,
            actionUrl: $url,
        );

        $sentCount = 0;
        $query->chunkById(100, function ($users) use ($notification, &$sentCount): void {
            Notification::send($users, $notification);
            $sentCount += $users->count();
        });

        $this->info("Broadcast update berhasil dikirim ke {$sentCount} user yang subscribe WebPush.");

        return self::SUCCESS;
    }
}
