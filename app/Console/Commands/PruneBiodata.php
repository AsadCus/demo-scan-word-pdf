<?php

namespace App\Console\Commands;

use App\Models\Biodata;
use Illuminate\Console\Command;

class PruneBiodata extends Command
{
    protected $signature = 'biodata:prune';

    protected $description = 'Delete the uploads of demo visitors that are older than 24 hours, with their photos';

    public function handle(): int
    {
        $count = 0;
        Biodata::where('expires_at', '<=', now())->lazyById()->each(function (Biodata $biodata) use (&$count) {
            $biodata->delete();
            $count++;
        });
        $this->line("Deleted {$count}.");

        return self::SUCCESS;
    }
}
