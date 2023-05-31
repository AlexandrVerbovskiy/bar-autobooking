<?php

namespace App\Traits;

use App\Jobs\ControllerJob;
use App\Models\Account;
use App\Models\Log;
use App\Models\StaticModel;
use App\Models\Statistic;
use GuzzleHttp\Cookie\CookieJar;
use GuzzleHttp\Cookie\SetCookie;
use Illuminate\Support\Facades\DB;

trait NewSearchDateTrait
{
    use TelegramTrait;
    use NewSiteOperationsTrait;

    private $suspicion_ban = false;

    public function unpaidUsersAlgorithm($cookie, $link)
    {
        $fourthResult = $this->unpaidContinueActionInfo($cookie, $link);
        if (!$fourthResult) return ["error" => true, "page" => "unpaid_continue_action_info"];

        $fifthResult = $this->paymentPageInfo($fourthResult['cookie'], $fourthResult['link']);

        if (!$fifthResult) return ["error" => true, "page" => "payment_page_info"];
        if ($fifthResult == "banned") return ["error" => true, "banned" => true];

        return ["cookie" => $fifthResult["cookie"], "link" => $fourthResult["link"], "date" => $fifthResult['date'], "city" => $fifthResult["city"]];
    }

    public function findDateForUnpaid($cookie, $link, $account)
    {
        $finded_res = $this->unpaidUsersAlgorithm($cookie, $link);

        $is_banned = array_key_exists("banned", $finded_res) && $finded_res['banned'];
        if ($is_banned) return ["error" => true, 'type' => 'unpaid', "action_type" => "blocked", "message" => "For USER $account->email which is UNPAID for BOOKING status the site status is BLOCKED or HAS NO AVAILABLE DATE"];

        $is_error = array_key_exists("error", $finded_res) && $finded_res['error'];
        if ($is_error) return ["error" => true, 'type' => "unpredictable", "message" => "An error occurred with the user $account->email on the page " . $finded_res['page']];

        return ['type' => "unpaid", 'res' => $finded_res];
    }

    public function findDateMainAlgorythm($appointments_info, $account){
        $paid_infos = [];
        $unpaid_info = null;
        foreach ($appointments_info["appointments"] as $appointment){
            var_dump("before: ".$appointment["link"]);
            if($appointment['paid']) {
                $paid_infos[] = $this->paidUsersAlgorithm($appointments_info['cookie'], $appointment["link"], $appointment["schedule_type"]);
            }else{
                return $this->findDateForUnpaid($appointments_info['cookie'], $appointment['link'], $account);
            }
        }
    }

    public function siteActions($account)
    {
        $firstResult = $this->signInFormInfo();
        if (!$firstResult)
            return ["error" => true, 'type' => "unpredictable", "message" => "Problem with accessing the site (make sure the site is working). User: $account->email"];

        $secondResult = $this->signIn($firstResult['cookie'], $firstResult['token'], $account->email, $account->password);

        if (!$secondResult) {
            $this->sendMessageUserBot("Problem with accessing the account (make sure that the login and password match). User: $account->email");
            return ["error" => true, 'type' => "unpredictable", "message" => "Problem with accessing the account (make sure that the login and password match). User: $account->email"];
        }

        $thirdResult = $this->accountPageInfo($secondResult['cookie']);
        if (!$thirdResult || !array_key_exists("appointments", $thirdResult) || count($thirdResult["appointments"]) < 1)
            return ["error" => true, 'type' => "unpredictable", "message" => "Problem with accessing the site (make sure the site is working). User: $account->email"];

        /*$paid_infos = [];
        $unpaid_info = null;
        foreach ($thirdResult["links"] as $link_info){
            var_dump("before: ".$link_info["link"]);
            if($link_info['paid']) {
                $paid_infos[] = $this->localPaid($secondResult['cookie'], $link_info["link"], $link_info["schedule_type"]);
            }else{
                $unpaid_info = $this->unpaidUsersAlgorithm($secondResult['cookie'], $link_info['link']);
            }
        }*/

        return $this->findDateMainAlgorythm($thirdResult, $account);
    }

    public function main($account)
    {
        $res = null;
        if ($account->paid_type == "unpaid" && !is_null($account->cookie)) {
            try {
                $cookie_info = json_decode($account->cookie, true);
                $cookieJar = new CookieJar();
                $cookieJar->setCookie(new SetCookie([
                    'Name' => $cookie_info['cookie_name'],
                    'Value' => $cookie_info['cookie_value'],
                    'Domain' => $cookie_info['cookie_domain'],
                ]));

                $res = $this->paymentPageInfo($cookieJar, $account->start_point_link);
                if (is_array($res) && !array_key_exists("error", $res)) $res = ['res' => $res];
            } catch (\Exception $e) {
                var_dump("use saved cookie point error: ", $e->getMessage());
                $res = null;
            }
        }

        if (is_null($res)) {
            var_dump("unused 2");
            $res = $this->siteActions($account);
            var_dump("id3: ", $account->id);
        }

        //доробити

        var_dump($res);
        return $res;
    }

    public function bookFirstPayedUserWithDateBefore($date, $maxCountRequests)
    {
        $accounts = DB::table('accounts')
            ->whereRaw("count_requests < $maxCountRequests AND count_blocked < 2 AND booked=0 AND paid_type = 'paid' AND date > '$date' AND (finded_date is null or finded_date > '$date')")
            ->orderByRaw('ISNULL(priority), priority ASC')
            ->get();

        if (count($accounts) < 1) return;

        $accounts_to_send = [];
        foreach ($accounts as $obj_account) {
            $accounts_to_send[] = ["id" => $obj_account->id, "priority" => $obj_account->priority];
            var_dump("checker to: " . $obj_account->id);
        }
        $this->generateControllerTask(["accounts" => $accounts_to_send], "checker");
    }

    private function getFirstAccount()
    {
        return Account::whereRaw("!fetching_now AND (next_start_time is NULL or next_start_time < now()) AND (avoid = false or (avoid = true AND (paid_type is null or paid_type='unpredictable')))")->orderByRaw('IFNULL(priority, 999999999) ASC, id ASC')->first();
    }

    private function getNextAccount($account_id)
    {
        return Account::whereRaw("!fetching_now AND (next_start_time is NULL OR next_start_time < now() AND id >$account_id) AND (avoid = false or( avoid = true AND (paid_type is null or paid_type='unpredictable')))")->orderByRaw('IFNULL(priority, 999999999) ASC, id ASC')->first();
    }

    private function changeActiveAccount($account, $next_time = null)
    {
        if (is_null($next_time)) $next_time = $this->defaultBlockedSessionTime();
        $time = strtotime($this->start_time . ' ' . $next_time);
        var_dump("start: ", $this->start_time);
        var_dump("next_time: ", $next_time);
        var_dump("time: ", date('Y-m-d H:i:s', $time));

        $account->next_start_time = date('Y-m-d H:i:s', $time);
        $account->finish_activity = date('Y-m-d H:i:s');
        $account->save();
    }

    private function setActiveAccount($account)
    {
        $account->start_activity = date("Y-m-d H:i:s");
        $account->finish_activity = null;
        $account->active_now = false;
        $account->fetching_now = true;
        $account->save();

        $next_account = $this->getNextAccount($account->id);
        if (!$next_account) $next_account = $this->getFirstAccount();
        if (!$next_account) return false;

        $next_account->active_now = true;
        $next_account->save();
        return $next_account;
    }

    public function base($account_id)
    {
        $need_to_deactivate_proxy = true;
        if (is_null($account_id)) {
            $account = Account::where("active_now", true)->first();
            if (!$account) {
                $account = $this->getFirstAccount();
            }
            if (!$account) {
                $need_to_deactivate_proxy = false;
                $this->mainProxyDeactivate();
                return false;
            }
        } else {
            $account = Account::where("id", $account_id)->first();
        }

        $this->setActiveAccount($account);

        //доробити


        $res = $this->main($account);

        //доробити

    }
}
