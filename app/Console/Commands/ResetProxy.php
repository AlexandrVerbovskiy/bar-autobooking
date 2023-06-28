<?php

namespace App\Console\Commands;

use App\Models\Proxy;
use App\Models\GlobalValue;
use Illuminate\Console\Command;

class ResetProxy extends Command
{
    protected $signature = 'command:reset-proxy';

    public function handle()
    {
            Proxy::whereRaw("updated_at <  DATE_ADD(NOW(), INTERVAL -2 MINUTE) AND active=1")->update(["active" => false]);
            GlobalValue::whereRaw("updated_at <  DATE_ADD(NOW(), INTERVAL -2 MINUTE) AND `key`='is_server_ip_in_use' AND `value`='true'")->update(["value" => "false"]);
        return Command::SUCCESS;
    }
}
