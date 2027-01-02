<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Minishlink\WebPush\VAPID;

class GenerateVapidKeysCommand extends Command
{
    protected $signature = 'webpush:vapid';

    protected $description = 'Generate VAPID public and private keys for WebPush notifications';

    public function handle(): int
    {
        $keys = VAPID::createVapidKeys();

        $this->line('Tambahkan key berikut ke file .env Anda:');
        $this->newLine();
        $this->info('WEBPUSH_VAPID_PUBLIC_KEY='.$keys['publicKey']);
        $this->info('WEBPUSH_VAPID_PRIVATE_KEY='.$keys['privateKey']);
        $this->info('WEBPUSH_VAPID_SUBJECT=mailto:admin@bbpedu.com');

        return self::SUCCESS;
    }
}
