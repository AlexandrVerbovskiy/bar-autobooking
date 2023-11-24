<?php

namespace App\Console\Commands;

use App\Jobs\Test1Job;
use App\Models\Account;
use App\Models\ControllerTask;
use App\Models\Proxy;
use App\Traits\SearchDateTrait;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use GuzzleHttp\Cookie\CookieJar;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\DomCrawler\Crawler;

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
        $this->start_time_micro = $this->getCurrentMicroTime();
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
                $this->generateControllerTask(["accounts" => [["id" => $account_id, "priority" => null]], "triggered_id" => 11, "triggered_date" => "2022-12-11", "start_date" => date("Y-m-d H:i:s"), "time_available_date_changed" => date('Y-m-d H:i:s')], "checker");
                break;
            case 4:
                $this->bookFirstPayedUserWithDateBefore("2023-07-27");
                break;
            case 5:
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
                    $this->unpredictableError($e, "Turbo");
                } finally {
                    var_dump("this");
                    $this->mainProxyDeactivate();
                    DB::table('accounts')->where("id", $account_id)->update(["fetching_now" => 0]);
                }
                break;
            case 6:
                $proxy = Proxy::where("id", "2")->first();
                $this->setProxy($proxy);
                //$res = $this->curlGet("https://ais.usvisa-info.com/en-il/niv");
                $res = $this->curlGet("https://meteofor.com.ua/ru/");

                var_dump($res);
                break;
            case 7:
                //$res = $this->curlGet("https://ais.usvisa-info.com/en-il/niv");
                $res = $this->curlGet("https://meteofor.com.ua/ru/");
                var_dump($res);
                break;
            default:
                var_dump("what do you want");
                break;
        }
        return Command::SUCCESS;
    }
}
