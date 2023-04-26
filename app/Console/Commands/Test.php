<?php

namespace App\Console\Commands;

use App\Jobs\CheckerBookedDateJob;
use App\Models\Account;
use App\Traits\SearchDateTrait;
use Illuminate\Console\Command;

class Test extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'command:test {id=162}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Command description';

    use SearchDateTrait;

    /**
     * Execute the console command.
     *
     * @return int
     */
    public function handle()
    {
        $id = intval($this->argument('id'));
        $res = $this->base($id);
        var_dump($res);
        return Command::SUCCESS;
    }
}
