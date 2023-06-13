<?php

namespace App\Console\Commands;


use App\Models\Account;
use App\Models\Proxy;
use App\Traits\SearchDateTrait;
use Illuminate\Console\Command;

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
                $this->base($account_id);
                break;
            case 2:
                $this->generateControllerTask(["account_id" => $account_id], "searcher");
                break;
            case 3:
                $this->generateControllerTask(["accounts" => [["id" => $account_id, "priority" => null]]], "checker");
                break;
            case 4:
                $this->bookFirstPayedUserWithDateBefore("2022-05-10");
                break;
            case 5:
                try {
                    $proxy_id = $this->argument('proxy_id');
                    $proxy = Proxy::where("id", $proxy_id)->first();
                    $this->setProxy($proxy);
                    $account = Account::where("id", $account_id)->first();
                    $res = $this->signPaid($account);
                    if (is_array($res) && array_key_exists("error", $res) && $res["error"]) {
                        $this->sendMessageDevBot($res["message"]);
                    } else {
                        $this->sendMessageDevBot("Successfully saved cookies $account_id");
                    }
                } catch (\Exception $e) {
                    $this->sendMessageDevBot($e->getMessage());
                }
                break;
            case 6:
                $account = Account::where("id", $account_id)->first();
                $this->updateCookies($account);
                break;
            case 7:
                $account = Account::where("id", $account_id)->first();

                $res = $this->base($account_id);

                if (array_key_exists("error", $res) && $res["error"]) {
                    if (array_key_exists("message", $res)) {
                        $this->sendMessageDevBot($res["message"]);
                    } else if (array_key_exists("action_type", $res) && $res["action_type"] == "blocked") {
                        $this->sendMessageDevBot("Account $account->email was blocked");
                    } else if (array_key_exists("page", $res)) {
                        $this->sendMessageDevBot("Account $account->email. Error on page" . $res["page"]);
                    } else {
                        $this->sendMessageDevBot("Account $account->email. Unknown error");
                    }
                }
                $this->sendMessageDevBot("For account $account->email was finded new date " . $res["new_date"] . " At the city " . $res["city"]);
                break;
            default:
                var_dump("what do you want");
                break;
        }
        //test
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
