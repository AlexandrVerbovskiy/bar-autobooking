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
                    $this->account = Account::where("id", $account_id)->first();
                    $res = $this->base();
                } catch (\Exception $e) {
                    var_dump($e);
                } finally {
                    $this->mainProxyDeactivate();
                    DB::table('accounts')->where("id", $account_id)->update(["fetching_now" => 0]);
                }
                break;
            case 2:
                $this->generateControllerTask(["account_id" => $account_id, "account_start_time" => date("Y-m-d H:i:s", time())], "searcher");
                break;
            case 3:
                $this->generateControllerTask(["accounts" => [["id" => $account_id, "priority" => null]], "triggered_date" => "2022-12-11"], "checker");
                break;
            case 4:
                $this->bookFirstPayedUserWithDateBefore("2022-12-10");
                break;
            case 5:
                for($i=0; $i < 1200;$i++){
                    for($j=0; $j < 15;$j++){
                        $this->generateControllerTask([], "test1");
                    }

                    for ($j = 0; $j < 15; $j++) {
                        $this->generateControllerTask([], "test2");
                    }

                    for ($j = 0; $j < 1; $j++) {
                        $this->generateControllerTask([], "test3");
                    }

                    for ($j = 0; $j < 3; $j++) {
                        $this->generateControllerTask([], "test4");
                    }
                }
                break;
            case 6:
                $account_id = $this->argument('id');
                $this->start_time = date("Y-m-d H:i:s", time());
                $account = Account::where("id", $account_id)->first();
                $this->account = $account;

                try {
                    $proxy = Proxy::where("active", false)->where("hidden", false)->first();
                    $this->setProxy($proxy);

                    if (!$account) throw new \Exception("Account wasn't find");

                    $this->setActiveAccount($account);

                    if (!$account->saved_login_details) {
                        $this->base();
                    } else {
                        $res = $this->updateCookiesForPaid();
                        $this->logByRes($res);
                        $this->sendMessageByRes($res);

                        if (count(array_keys($res)) < 1) throw new \Exception("Unknown error");

                        if (array_key_exists("action_type", $res) && $res["action_type"] == "blocked") {
                            $account->count_blocked++;
                            if ($account->count_blocked >= 2) {
                                $time = strtotime($this->start_time . ' ' . "+$this->block_time hour");
                                //$account->next_start_time = date('Y-m-d H:i:s', $time);
                                $account->finish_activity = date('Y-m-d H:i:s');
                                $account->next_update_cookies_start = date('Y-m-d H:i:s', $time);
                                $account->next_reset_mode_time = null;
                                $account->normal_mode = false;
                                $account->turbo_mode_requests_done = 0;
                                $this->sendMessageDevBot("UpdatePaidCookies. $account->email was banned");
                            }
                        } else {
                            $account->turbo_mode_requests_done++;
                            if ($account->turbo_mode_requests_done >= ($account->turbo_mode_duration_hours * 3 + 1)) {
                                $time = strtotime($this->start_time . ' ' . "+$account->normal_mode_duration_hours hour");
                                $account->next_reset_mode_time = date('Y-m-d H:i:s', $time);
                                $account->normal_mode = true;
                            } else {
                                $time = strtotime($this->start_time . ' ' . "+20 minute");
                                $account->next_update_cookies_start = date('Y-m-d H:i:s', $time);
                            }
                        }
                    }

                    $account->turbo_mode_requests_per_hours_done++;
                    $account->save();
                } catch (\Exception $e) {
                    var_dump($e);
                    $this->unpredictableError($e, $this->start_time, "Turbo");
                } finally {
                    var_dump("this");
                    $this->mainProxyDeactivate();
                    DB::table('accounts')->where("id", $account_id)->update(["fetching_now" => 0]);
                }
                break;
            case 7:
                var_dump(DB::raw('NOW()'));
                break;
            default:
                var_dump("what do you want");
                break;
        }
        return Command::SUCCESS;
    }
}
