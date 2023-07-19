<?php

namespace App\Console\Commands;

use App\Models\Proxy;
use App\Models\GlobalValue;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\File;

class LogCleaner extends Command
{
    protected $signature = 'command:file-log-cleaner';

    private function removeFile($filename){
        $filePath = storage_path("logs/$filename.log");
        if (File::exists($filePath)) {
            var_dump("deleted");
            File::delete($filePath);
        }
    }

    public function handle()
    {
        //$this->removeFile('laravel');
        $this->removeFile('checker');
        $this->removeFile('searcher');
        $this->removeFile('controller');
        $this->removeFile('sender-message');
        $this->removeFile('update-paid-cookies');

        return Command::SUCCESS;
    }
}
