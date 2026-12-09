<?php

namespace App\Console\Commands;

use App\Services\LoginRateLimiter;
use Illuminate\Console\Command;

class UnlockLogin extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'sagara:unlock-login
        {--email= : Email yang akan dibuka blokirnya}
        {--ip= : Alamat IP yang akan dibuka blokirnya}
        {--all : Hapus semua state rate limit}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Hapus state rate limit login untuk email, IP, atau semua';

    /**
     * Execute the console command.
     */
    public function handle(LoginRateLimiter $limiter): int
    {
        $email = $this->option('email');
        $ip = $this->option('ip');
        $all = (bool) $this->option('all');

        $selected = (int) ($email !== null) + (int) ($ip !== null) + (int) $all;

        if ($selected !== 1) {
            $this->error('Pilih salah satu opsi: --email, --ip, atau --all.');

            return self::FAILURE;
        }

        $removed = match (true) {
            $all => $limiter->forgetAll(),
            $email !== null => $limiter->forgetEmail((string) $email),
            default => $limiter->forgetIp((string) $ip),
        };

        $this->info("OK: {$removed} baris state rate limit dihapus.");

        return self::SUCCESS;
    }
}
