<?php

namespace App\Console\Commands;


use App\Models\Account;
use App\Models\Proxy;
use App\Traits\SearchDateTrait;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\DomCrawler\Crawler;

class Test extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'command:test {number=7} {id=0}';

    private $start_time = null;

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
        $this->start_time = date("Y-m-d H:i:s", time());
        $account_id = $this->argument('id');
        $number = $this->argument('number');
        switch ($number) {
            case 1:
                $proxy = Proxy::where("active", false)->where("hidden", false)->first();
                $this->setProxy($proxy);
                $this->base($account_id);
                break;
            case 2:
                $this->generateControllerTask(["account_id" => $account_id], "searcher");
                break;
            case 3:
                $proxy = Proxy::where("active", false)->where("hidden", false)->first();
                $this->setProxy($proxy);
                $this->base($account_id);
                break;
            case 4:
                $this->generateControllerTask(["accounts" => [["id" => $account_id, "priority" => null]]], "checker");
                break;
            case 5:
                $this->bookFirstPayedUserWithDateBefore("2022-05-10", 10);
                break;
            case 6:
                $account = Account::where("id", $account_id)->first();
                $firstResult = $this->signInFormInfo();
                $secondResult = $this->signIn($firstResult['cookie'], $firstResult['token'], $account->email, $account->password);
                $thirdResult = $this->accountPageInfo($secondResult['cookie']);
                var_dump($thirdResult["appointments"]);
                break;
            case 7:
                $accounts_to_send[] = ["id" => 294, "priority" => 1];
                $accounts_to_send[] = ["id" => 295, "priority" => 2];
                $accounts_to_send[] = ["id" => 299, "priority" => 4];
                $accounts_to_send[] = ["id" => 300, "priority" => 5];
                $accounts_to_send[] = ["id" => 301, "priority" => 6];
                $this->generateControllerTask(["accounts" => $accounts_to_send], "checker");
                break;
            default:
                var_dump("what do you want");
                break;
        }
        //test
        return Command::SUCCESS;
    }
}
