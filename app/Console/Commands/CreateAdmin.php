<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Str;

class CreateAdmin extends Command
{
    protected $signature = 'admin:invite {username}';

    protected $description = 'Create an admin, or reset one, and print a link where they choose a password';

    public function handle(): int
    {
        $token = Str::random(48);
        // The old password stops working at once; the link works once, for two days.
        User::updateOrCreate(['username' => $this->argument('username')], [
            'password' => Str::random(64),
            'setup_token' => hash('sha256', $token),
            'setup_expires_at' => now()->addDays(2),
        ]);

        $this->line(route('setup', $token));

        return self::SUCCESS;
    }
}
