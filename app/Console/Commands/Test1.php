<?php

namespace App\Console\Commands;

use App\Jobs\CheckerBookedDateJob;
use App\Jobs\SearcherJob;
use App\Jobs\TestJob;
use App\Models\Account;
use App\Traits\SearchDateTrait;
use Illuminate\Console\Command;

class Test1 extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'command:test1 {id}';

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
        $res = $this->signInFormInfoTest();
        /*$id = intval($this->argument('id'));
        $res = $this->base($id);*/
        var_dump($res);

        /*for ($i = 0; $i < 2; $i++) {
            TestJob::dispatch()->onQueue("test");
            sleep(20);
        }

        TestJob::dispatch()->onQueue("test");*/

        return Command::SUCCESS;
    }
}
