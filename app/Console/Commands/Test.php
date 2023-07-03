<?php

namespace App\Console\Commands;


use App\Jobs\Test1Job;
use App\Models\Account;
use App\Models\Proxy;
use App\Traits\SearchDateTrait;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class Test extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'command:test {number=1} {id=0} {proxy_id=null}';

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
        $this->bindConstants();
        $this->start_time = date("Y-m-d H:i:s", time());
        $account_id = $this->argument('id');
        $number = $this->argument('number');
        switch ($number) {
            case 1:
                $proxy = Proxy::where("active", false)->where("hidden", false)->first();
                $this->setProxy($proxy);
                try {
                    $this->base($account_id);
                } catch (\Exception $e) {
                    var_dump($e);
                } finally {
                    $this->setDectiveProxy($proxy);
                    DB::table('accounts')->where("id", $account_id)->update(["fetching_now" => 0]);
                }
                break;
            case 2:
                $this->generateControllerTask(["account_id" => null], "searcher");
                break;
            case 3:
                $this->generateControllerTask(["accounts" => [["id" => $account_id, "priority" => null]]], "checker");
                break;
            case 4:
                $this->bookFirstPayedUserWithDateBefore("2023-10-10");
                break;
            case 6:
                $account = Account::where("id", $account_id)->first();
                $this->updateCookies($account);
                break;
            case 7:
                $account = Account::where("id", $account_id)->first();

                $start_time = microtime(true);
                $res = $this->base($account_id);
                $end_time = microtime(true);
                $execution_time = $end_time - $start_time;

                if (array_key_exists("error", $res) && $res["error"]) {
                    if (array_key_exists("message", $res)) {
                        $this->sendMessageDevBot($res["message"]);
                    } else if (array_key_exists("action_type", $res) && $res["action_type"] == "blocked") {
                        // $this->sendMessageDevBot("Account $account->email was blocked");
                    } else if (array_key_exists("page", $res)) {
                        $this->sendMessageDevBot("Account $account->email. Error on page" . $res["page"]);
                    } else {
                        $this->sendMessageDevBot("Account $account->email. Unknown error");
                    }
                } else {
                    $this->sendMessageDevBot("For account $account->email was finded new date " . $res["new_date"] . " At the city " . $res["city"] . " Duration $execution_time");
                }
                break;
            case 8:
                $account = Account::inRandomOrder()->first();
                var_dump($account->id);
                break;
            case 9:
                $this->saveSuccessLog(1, "test@gmail.com", "2024-24-12", "test", "2024-05-25 15:07:09");
                break;
            case 10:
                DB::table("proxy")->where("id", 82)->update(["active" => false]);
                break;
            case 11:
                break;
            default:
                var_dump("what do you want");
                break;
        }
        return Command::SUCCESS;
    }

    function updateCookies($account)
    {

        $start_time = microtime(true);

        $cookie = $this->cookieJarFromJson($account->cookie);
        $res = $this->appointmentPageInfo($cookie, $account->start_point_link);

        if (!$res || !is_array($res) || (array_key_exists("unlogin", $res) && $res["unlogin"])) {
            $this->sendMessageDevBot("Cookies error: $account->email");

            $res_getting_form = $this->signInFormInfo();
            if (!$res_getting_form) {
                $this->sendMessageDevBot("Problem with accessing the site (make sure the site is working). User: $account->email");
                return;
            }

            $res = $this->signIn($res_getting_form["cookie"], $res_getting_form["token"], $account->email, $account->password);
            if (!$res) {
                $this->sendMessageDevBot("Problem with accessing the account (make sure that the login and password match). User: $account->email");
                return;
            }
        }

        $end_time = microtime(true);
        $execution_time = $end_time - $start_time;

        $account->cookie = $this->convertCookieToJson($res["cookie"]);
        $account->save();
        $this->sendMessageDevBot("User: $account->email successfully updated cookie. Duration $execution_time");
    }
}
