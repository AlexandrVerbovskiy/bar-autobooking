<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;

class Worker extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'command:worker {seconds=0}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Command description';

    use FindDateTrait;

    /**
     * Execute the console command.
     *
     * @return int
     */
    public function handle()
    {
        $seconds = intval($this->argument('seconds'));
        if($seconds>0) sleep($seconds);
        $this->main();
        return Command::SUCCESS;
    }
}
