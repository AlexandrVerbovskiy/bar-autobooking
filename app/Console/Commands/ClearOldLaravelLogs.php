<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;

class ClearOldLaravelLogs extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'command:clear-old-laravel-logs';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Command description';

    /**
     * Execute the console command.
     */
    public function handle()
    {
        $logsPath = storage_path('logs');
        $logFiles = scandir($logsPath);
        foreach ($logFiles as $file) {
            $filePath = $logsPath . '/' . $file;
            if (is_file($filePath) && filemtime($filePath) < strtotime('-6 hours')) {
                unlink($filePath);
            }
        }
    }
}
