<?php

namespace App\Console\Commands;

use App\Jobs\CheckerBookedDateJob;
use App\Models\Account;
use App\Traits\NewFindDateTrait;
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

    use NewFindDateTrait;

    /**
     * Execute the console command.
     *
     * @return int
     */
    public function handle()
    {
        /*$id = intval($this->argument('id'));
        $account = Account::where("id", "=", $id)->first();
        $res = $this->siteActions($account);
        var_dump($res);*/
        CheckerBookedDateJob::dispatch(["account_id" => 33])->onQueue("worker");
        return Command::SUCCESS;
    }
}
