<?php

namespace App\Console\Commands;

use App\Jobs\CheckerBookedDateJob;
use App\Jobs\SearcherJob;
use App\Jobs\TestJob;
use App\Models\Account;
use App\Models\StaticModel;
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
    protected $signature = 'command:test {number} {id}';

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
        switch ($this->argument('number')) {
            case 1:
                $this->base($account_id);
                break;
            case 2:
                $account = Account::where("id", $account_id)->first();
                $this->setActiveAccount($account);
                $maxCountRequests = intval(StaticModel::where("key", "Max count requests")->first()->value);
                if (is_null($account->time_prev_reset_request_count)) {
                    $account->time_prev_reset_request_count = date('Y-m-d H:i:s');
                }
                var_dump("searcher: " . $account->id);

                $res = $this->main($account);

                var_dump('searcher res: ', $res);

                $account->fetching_now = false;
                $account->save();

                if ($res["error"]) {
                    $this->saveErrorLog($account->id, $res["message"]);
                } else {
                    $this->saveSuccessLog($account->id, $res["new_date"], $res["city"]);
                }

                if (!$res["error"] && array_key_exists("message", $res)) $this->sendMessageBot($res["message"]);
                if (array_key_exists("new_date", $res)) {
                    $this->bookFirstPayedUserWithDateBefore($res["new_date"], $maxCountRequests);
                }

                $changed = $this->changeUserStatusByRes($res, $account, $maxCountRequests, true);
                if (!$changed) $this->changeActiveAccount($account);
                break;
            case 3:
                $account = Account::where("id", $account_id)->first();

                $account->fetching_now = true;
                $account->save();

                $res = $this->main($account);

                $account->fetching_now = false;
                $account->save();

                var_dump($account->fetching_now);
                
                if (array_key_exists("booked", $res) && array_key_exists("message", $res) && !$res['error'])
                    $this->sendMessageBot($res['message']);
                break;
            default:
                var_dump("what do you want");
                break;
        }
        return Command::SUCCESS;
    }
}
