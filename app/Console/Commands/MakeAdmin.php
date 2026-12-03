<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Command;

class MakeAdmin extends Command
{
    /**
     * @var string
     */
    protected $signature = 'app:make-admin {email : Email user yang dipromosikan jadi admin}';

    /**
     * @var string
     */
    protected $description = 'Promosikan user menjadi admin berdasarkan email';

    public function handle(): int
    {
        $user = User::query()->where('email', $this->argument('email'))->first();

        if (! $user) {
            $this->error("User dengan email {$this->argument('email')} tidak ditemukan.");

            return self::FAILURE;
        }

        $user->forceFill(['role' => 'admin'])->save();
        $this->info("{$user->email} sekarang admin.");

        return self::SUCCESS;
    }
}
