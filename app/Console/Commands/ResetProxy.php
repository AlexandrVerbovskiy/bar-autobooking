<?php

namespace App\Console\Commands;

use App\Models\Proxy;
use Illuminate\Console\Command;

class ResetProxy extends Command
{
    protected $signature = 'command:reset-proxy';

    public function handle()
    {
        Proxy::whereRaw("updated_at <  DATE_ADD(NOW(), INTERVAL -1 MINUTE) AND active=1")->update(["active"=> false]);
        return Command::SUCCESS;
    }
}
