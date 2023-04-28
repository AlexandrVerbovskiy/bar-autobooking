<?php

namespace App\Console\Commands;

use App\Jobs\CheckerBookedDateJob;
use App\Jobs\SearcherJob;
use App\Jobs\TestJob;
use App\Models\Account;
use App\Traits\SearchDateTrait;
use GuzzleHttp\Client;
use GuzzleHttp\Cookie\CookieJar;
use Illuminate\Console\Command;
use Symfony\Component\DomCrawler\Crawler;

class Test extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'command:test {id}';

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
        $account_id = $this->argument('id');
        $this->base($account_id);
        return Command::SUCCESS;
    }
}
