<?php

namespace App\Console\Commands;

use App\Models\Proxy;
use App\Models\GlobalValue;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\File;

class LogCleaner extends Command
{
    protected $signature = 'command:file-log-cleaner';

    public function handle()
    {
        $filePath = storage_path('logs/laravel.log');
        if (File::exists($filePath)) {
            var_dump("deleted");
            File::delete($filePath);
        }
        return Command::SUCCESS;
    }
}
