<?php

namespace App\Traits;

use App\Jobs\ControllerJob;
use App\Models\Account;
use App\Models\ControllerTask;
use App\Models\GlobalValue;
use App\Models\LastLog;
use App\Models\Log;
use App\Models\Proxy;
use App\Models\RequestLog;
use App\Models\StaticModel;
use GuzzleHttp\Client;
use GuzzleHttp\Cookie\CookieJar;
use GuzzleHttp\Cookie\SetCookie;
use DateTime;
use DateTimeZone;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use GuzzleHttp\Exception\RequestException;

trait HelperTrait
{
    use TelegramTrait;

    public $block_time = null;
    public $max_count_requests = null;
    public $count_visited = null;
    public $max_request_time = null;

    public function setMaxRequestTimeByAccountType($type)
    {
        $time = 5;
        if ($type == "paid") $time = 20;
        $this->max_request_time = $time;
    }

    public function bindConstants()
    {
        $this->block_time = StaticModel::where("key", "Timeout for a blocked account")->first()->value;
        $this->max_count_requests = intval(StaticModel::where("key", "Max count requests")->first()->value);
        $this->count_visited = StaticModel::where("key", "Number of visits by paid users")->first()->value;
        //$this->max_request_time = StaticModel::where("key", "Maximum waiting time for a response from the site(seconds)")->first()->value;
    }

    private function setProxyStatus($proxy, $status)
    {
        $proxy->active = $status;
        $proxy->save();
    }

    private function setActiveProxy($proxy)
    {
        $this->setProxyStatus($proxy, true);
    }

    private function setDectiveProxy($proxy)
    {
        $this->setProxyStatus($proxy, false);
    }

    private function setProxyStatusById($id, $status)
    {
        $proxy = Proxy::where("id", $id)->first();
        $this->setProxyStatus($proxy, $status);
    }

    private function setActiveProxyById($id)
    {
        $this->setProxyStatusById($id, true);
    }

    private function setDectiveProxyById($id)
    {
        $this->setProxyStatusById($id, false);
    }

    private function setServerIpStatus($status)
    {
        $is_server_ip_in_use = GlobalValue::where("key", "is_server_ip_in_use")->first();
        $is_server_ip_in_use->value = $status;
        $is_server_ip_in_use->save();
    }

    private function setActiveServerIp()
    {
        $this->setServerIpStatus("true");
    }

    private function setDectiveServerIp()
    {
        $this->setServerIpStatus("false");
    }

    private function mainProxyDeactivate()
    {
        if (!is_null($this->selected_proxy)) {
            /*$proxy = Proxy::where("id", $this->selected_proxy["id"])->first();
            $proxy->active = false;
            $proxy->save();*/
            DB::table("proxy")->where("id", $this->selected_proxy["id"])->update(["active" => false]);
            $proxy = Proxy::where("id", $this->selected_proxy["id"])->first();
            //DB::disconnect('default');
        } else {
            $this->setDectiveServerIp();
        }
    }


    private function getCity($city)
    {
        if (strtolower($city) == "jerusalem") return "Jerusalem";
        return "Tel Aviv";
    }


    private function defaultBlockedSessionTime()
    {
        $pause_durstion_in_seconds = 60 * 20;
        return "+$pause_durstion_in_seconds seconds";
    }

    private function dateFromDateObj($date)
    {
        $res = str_replace('-', '/', $date);
        $res = strtotime($res);
        return $res;
    }

    private function saveRequestResult($start_time, $message, $link, $success)
    {
        $account = $this->account;
        if (!isset($account)) return;
        $end_time = microtime(true);
        $durationMilliseconds = ($end_time - $start_time) * 1000;

        $timestamp = floor($start_time);
        $start_operation_time = date("Y-m-d H:i:s", $timestamp);

        RequestLog::create([
            'link' => $link,
            'link_name' => "Test",
            'account_email' => $account->email,
            'priority' => $account->priority,
            'mode_type' => $this->getAccountMode($account),
            'paid_type' => $account->paid_type ?? "-",
            'success' => $success,
            'duration' => $durationMilliseconds,
            'start_operation_time' => $start_operation_time,
            'result' => $message
        ]);
    }

    private function guzzleWrapper($type, $url, $send_data, $repeat_if_error = true)
    {
        $client = new Client();
        $send_data = $this->addProxy($send_data);
        $send_data['timeout'] = $this->max_request_time ?? 5;
        $send_data['verify'] = false;

        $start_time = microtime(true);
        try {
            $res = $client->request($type, $url, $send_data);
            //$this->saveRequestResult($start_time, "done", $url, true);
            return $res;
        } catch (RequestException $e) {
            if ($e->hasResponse()) {
                $error_data = json_encode([
                    "type" => $type,
                    "url" => $url,
                    "send_data" => $send_data
                ]);

                $file_name = "public/file_" . time() . ".txt";

                $response = $e->getResponse();
                $statusCode = $response->getStatusCode();

                if ($statusCode == 502) {
                    if($this->account){
                        $this->sendImportantMessageDevBot("Error 502. Site link: $this->site_link/en-il/niv/users/sign_in. Account email: " . $this->account->email . " .Account password: " . $this->account->password . ". Proxy id: " . $this->selected_proxy["id"] . " Proxy ip: " . $this->selected_proxy["ip"]);
                        $this->sendMessageDevBot("REQUEST ERROR! Code: $statusCode. Account email: " . $this->account->email ." Body: Before 502" . " Proxy id: " . $this->selected_proxy["id"] . " Proxy ip: " . $this->selected_proxy["ip"]);
                    }else{
                        $this->sendImportantMessageDevBot("Error 502. Site link: $this->site_link/en-il/niv/users/sign_in. No account. Proxy id: " . $this->selected_proxy["id"] . " Proxy ip: " . $this->selected_proxy["ip"]);
                        $this->sendMessageDevBot("REQUEST ERROR! Code: $statusCode. Account email: none. Body: Before 502" . " Proxy id: " . $this->selected_proxy["id"] . " Proxy ip: " . $this->selected_proxy["ip"]);
                    }
                }

                if ($repeat_if_error && $statusCode == 502) return $this->guzzleWrapper($type, $url, $send_data, false);

                $reason = $response->getReasonPhrase();
                $errorBody = $response->getBody()->getContents();

                $this->sendMessageDevBot("REQUEST ERROR! Code: $statusCode. Reason: $reason. Body: $errorBody" . " Proxy id: " . $this->selected_proxy["id"] . " Proxy ip: " . $this->selected_proxy["ip"]);
                Storage::put($file_name, "$error_data\nCode: $statusCode.\nReason: $reason.\nBody: $errorBody");

            }
        } catch (\Exception $e) {
            $message = $e->getMessage();
            //$this->saveRequestResult($start_time, $message, $url, false);

            if ($this->validateErrorMessage($message) && !is_null($this->selected_proxy)) {
                $proxy = Proxy::where("id", $this->selected_proxy["id"])->first();
                $proxy->hidden = true;
                $proxy->count_blocked = 1;
                $proxy->error = $message . ". Date: " . date("Y-m-d H:i:s");
                $proxy->save();
                throw new \Exception("Something is wrong with the proxy (" . $this->selected_proxy["ip"] . "), please check if it is paid and if its data is recorded correctly");
            } else {
                throw new \Exception($message);
            }
        }
    }

    private $start_time_micro = null;
    private $musted_start_date = null;
    private $trigger_account_id = null;
    private $log_id = null;

    private function saveLastLog($account_id, $data_to_save)
    {
        $log = LastLog::where("account_id", $account_id)->firstOrNew();
        $log->fill($data_to_save);
        $log->save();
    }

    private function saveSuccessLog($new_date, $city, $mode_type = "normal", $account = null, $triggered_date = null)
    {
        if (!isset($account)) $account = $this->account;
        if (!isset($triggered_date)) {
            if (isset($this->triggered_date)) $triggered_date = $this->triggered_date;
        }

        $start_operation_time = $this->start_time_micro ?? $this->getCurrentMicroTime();
        $data = ["success" => true, "account_id" => $account->id];

        if (!isset($this->log_id)) {
            $data["mode_type"] = $mode_type;
            $data["paid_type"] = $account->paid_type;
            $data["account_email"] = $account->email;
            $data["priority"] = $account->priority;
            $data["start_operation_time"] = $start_operation_time;
            $data["triggered_date"] = $triggered_date;
            $data["call_time"] = $this->musted_start_date;
            $data["triggered_id"] = $this->trigger_account_id;
            $this->saveLastLog($account->id, $data);
            $log = Log::create($data);
            $this->log_id = $log->id;
        } else {
            $data["mode_type"] = $mode_type;
            $data["available_date"] = $new_date;
            $data["available_city"] = $city;
            $data["paid_type"] = $account->paid_type;
            $this->saveLastLog($account->id, $data);
            Log::where("id", $this->log_id)->update($data);
        }
    }

    private function saveErrorLog($message, $mode_type = "normal", $account = null, $triggered_date = null)
    {
        if (!isset($account)) $account = $this->account;
        if (!isset($triggered_date)) {
            if (isset($this->triggered_date)) $triggered_date = $this->triggered_date;
        }

        $start_operation_time = $this->start_time_micro ?? $this->getCurrentMicroTime();

        $data = ["success" => false, "account_id" => $account->id, "error_message" => $message];

        if (!isset($this->log_id)) {
            $data["mode_type"] = $mode_type;
            $data["paid_type"] = $account->paid_type;
            $data["account_email"] = $account->email;
            $data["priority"] = $account->priority;
            $data["start_operation_time"] = $start_operation_time;
            $data["triggered_date"] = $triggered_date;
            $data["call_time"] = $this->musted_start_date;
            $data["triggered_id"] = $this->trigger_account_id;
            $this->saveLastLog($account->id, $data);
            $log = Log::create($data);
            $this->log_id = $log->id;
        } else {
            $data["mode_type"] = $mode_type;
            $data["paid_type"] = $account->paid_type;
            $this->saveLastLog($account->id, $data);
            Log::where("id", $this->log_id)->update($data);
        }
    }

    private function withoutAccounts($success, $account_email, $message)
    {
        $start_operation_time = $this->start_time_micro ?? $this->getCurrentMicroTime();
        $log = Log::create([
            "account_id" => 0,
            "account_email" => $account_email,
            "priority" => 0,
            "success" => $success,
            "error_message" => $message,
            "start_operation_time" => $start_operation_time,
            "mode_type" => "-",
            "call_time" => $this->musted_start_date
        ]);
        $this->log_id = $log->id;
    }

    private function withoutAccountsError($message)
    {
        $this->withoutAccounts(false, null, $message);
    }

    private function withoutAccountsSuccess($message)
    {
        $this->withoutAccounts(true, null, $message);
    }

    public function saveNowStartedError($message, $mode_type = "normal", $account = null, $triggered_date = null)
    {
        $this->saveErrorLog($message, $mode_type, $account, $triggered_date);
    }

    private function differenceTime()
    {
        $serverTime = time();
        $dbTimezone = env('DB_TIMEZONE', "Europe/Kiev");
        $datetime = new DateTime('now', new DateTimeZone('UTC'));
        $datetime->setTimezone(new DateTimeZone($dbTimezone));
        $dbTime = $datetime->format('Y-m-d H:i:s');

        var_dump(date('Y-m-d H:i:s', $serverTime));
        var_dump($dbTime);

        $diffInSeconds = $serverTime - strtotime($dbTime);
        $diffInHours = $diffInSeconds / 3600;
        return $diffInHours;
    }


    private function controllerJobDispatch($wait_time = null)
    {
        if (!is_null($wait_time)) ControllerJob::dispatch()->onQueue("controller")->delay($wait_time);
        else ControllerJob::dispatch()->onQueue("controller");
    }

    private function generateControllerTask($data, $type, $wait_time = null)
    {
        ControllerTask::create([
            "data" => json_encode($data),
            "type" => $type
        ]);
        $this->controllerJobDispatch($wait_time);
    }


    private function convertCookieToJson($cookie)
    {
        $cookie = $cookie->getCookieByName("_yatri_session");
        $cookie_name = $cookie->getName();
        $cookie_value = $cookie->getValue();
        $cookie_domain = $cookie->getDomain();
        return json_encode(["cookie_name" => $cookie_name, "cookie_value" => $cookie_value, "cookie_domain" => $cookie_domain]);
    }

    public function saveCookieAndLinkForAccount($cookie, $link)
    {
        $account = $this->account;
        if ($account->paid_type != "unpaid" && $account->paid_type != "paid") return;
        $account->cookie = $this->convertCookieToJson($cookie);
        $account->start_point_link = $link;
        $account->save();
    }

    public function cookieJarFromJson($json)
    {
        $cookie_info = json_decode($json, true);
        $cookieJar = new CookieJar();
        $cookieJar->setCookie(new SetCookie([
            'Name' => $cookie_info['cookie_name'],
            'Value' => $cookie_info['cookie_value'],
            'Domain' => $cookie_info['cookie_domain'],
        ]));
        return $cookieJar;
    }


    private function unpredictableError($e, $type = "Unpredictable")
    {
        $account = $this->account;
        try {
            $message = $type . "!";
            $has_account = isset($account) && $account;

            $message .= " Error: " . $e->getMessage() . ".";
            if ($this->selected_proxy) $message .= " Proxy: " . $this->selected_proxy["id"];

            if ($has_account) {
                $message .= " Account: " . $account->id;
                $account->fetching_now = false;
                $account->finish_activity = date("Y-m-d H:i:s");
                $account->save();

                $this->saveErrorLog($message, $this->getAccountMode($account));
                $this->sendMessageDevBot($message);
            } else {
                $this->sendMessageDevBot("Unknown:" . $message);
            }
        } catch (\Exception $e) {

        }
    }

    public function generateErrorMessage($data, $email)
    {
        if (array_key_exists("error", $data) && $data["error"]) {
            if (array_key_exists("message", $data)) return $data["message"];
            if (array_key_exists("page", $data)) return "An error occurred with the user $email on the page " . $data['page'];

            if (array_key_exists("action_type", $data) && $data["action_type"] == "blocked") {
                if (array_key_exists("type", $data) && $data['type'] == "paid")
                    return "For USER $email which is PAID for BOOKING status the site status is BLOCKED or HAS NO AVAILABLE DATE";
                if (array_key_exists("type", $data) && $data['type'] == "unpaid")
                    return "For USER $email which is UNPAID for BOOKING status the site status is BLOCKED";
                return "For USER $email which is UNKNOWN for BOOKING status the site status is BLOCKED";
            }
        }
        return false;
    }

    private function validateErrorMessage($message)
    {
        $account = $this->account;
        if (str_contains($message, "cURL error 5:")) {
            $this->sendMessageDevBot($message . " Proxy id: " . $this->selected_proxy["id"] . " Proxy ip: " . $this->selected_proxy["ip"]);
            return true;
        }
        if (str_contains($message, "cURL error 56: Proxy CONNECT aborted")) {
            $this->sendMessageDevBot($message . " Proxy id: " . $this->selected_proxy["id"] . " Proxy ip: " . $this->selected_proxy["ip"]);
            return false;
        }

        //the error occurred for an unknown reason, but it occurred on all proxies at once
        if (str_contains($message, "cURL error 7:") && str_contains($message, "Connection refused")) {
            if (!is_null($this->selected_proxy)) {
                $this->sendMessageDevBot($message . " Proxy id: " . $this->selected_proxy["id"] . " Proxy ip: " . $this->selected_proxy["ip"]);
            } else {
                $this->sendMessageDevBot($message . " Proxy id: " . " Server ip!");
            }
            return true;
        }

        //incorrect login or password
        if (str_contains($message, "cURL error 56: Received HTTP code") && str_contains($message, "from proxy after CONNECT")) {
            $this->sendMessageDevBot($message . " Proxy id: " . $this->selected_proxy["id"] . " Proxy ip: " . $this->selected_proxy["ip"]);
            return true;
        }

        if (str_contains($message, "cURL error 28: Connection timed out")) {
            $this->sendMessageDevBot("MyTest: " . $message . " Proxy id: " . $this->selected_proxy["id"] . " Proxy ip: " . $this->selected_proxy["ip"]);
            return true;
        }
        return false;
    }


    public function getFirstAccount()
    {
        return Account::whereRaw("!fetching_now AND !deactivated_on_site AND count_blocked < 2 AND (next_start_time is NULL or next_start_time < now()) AND (avoid = false or (avoid = true AND (paid_type is null or paid_type='unpredictable')))")->orderByRaw('IFNULL(priority, 999999999) ASC, id ASC')->first();
    }

    public function getNextAccount($account_id)
    {
        return Account::whereRaw("!fetching_now AND !deactivated_on_site AND count_blocked < 2 AND (next_start_time is NULL OR next_start_time < now() AND id >$account_id) AND (avoid = false or( avoid = true AND (paid_type is null or paid_type='unpredictable')))")->orderByRaw('IFNULL(priority, 999999999) ASC, id ASC')->first();
    }

    public function setActiveAccount($account, $account_start_time = null)
    {
        $account->start_activity = date("Y-m-d H:i:s");
        if (is_null($account->time_prev_reset_request_count)) $account->time_prev_reset_request_count = date('Y-m-d H:i:s');
        $account->finish_activity = null;
        $account->active_now = false;
        $account->fetching_now = true;
        $account->save();

        if ($account->paid_type == "paid") return null;

        $next_time = $this->defaultBlockedSessionTime();
        if (is_null($account_start_time)) $account_start_time = date("Y-m-d H:i:s", time());
        $time = strtotime($account_start_time . ' ' . $next_time);
        $account->next_start_time = date('Y-m-d H:i:s', $time);
        $account->save();

        $next_account = $this->getNextAccount($account->id);
        if (!$next_account) {
            $next_account = $this->getFirstAccount();
        }
        if (!$next_account) return false;

        $next_account->active_now = true;
        $next_account->save();
        return $next_account;
    }

    private function getAccountMode($account)
    {
        return ($account->paid_type == "paid" && $account->turbo_mode_duration_hours > 0 && $account->normal_mode == 0) ? "turbo" : "normal";
    }

    private function changeActiveAccount($account, $start_time, $next_time = null)
    {
        if (!is_null($next_time)) {
            $time = strtotime($start_time . ' ' . $next_time);
            $account->next_start_time = date('Y-m-d H:i:s', $time);
        }
        $account->active_now = false;
        $account->finish_activity = date('Y-m-d H:i:s');
        $account->save();
    }

    public function onSelectAccount($account_id, $account_start_time)
    {
        if (is_null($account_id)) {
            $account = Account::whereRaw("active_now = 1 AND (avoid = false or (avoid = true AND (paid_type is null or paid_type='unpredictable')))")->first();
            if (!$account) $account = $this->getFirstAccount();
        } else {
            $account = Account::where("id", $account_id)->first();
        }

        if (!$account) return null;
        $max_count_requests = intval(StaticModel::where("key", "Max count requests")->first()->value);

        if ($account->count_requests >= $max_count_requests) {
            $block_time = 1;
            $this->changeActiveAccount($account, $account_start_time, "+$block_time hour");
            //if ($account->paid_type === "paid") $this->sendMessageDevBot("Paid account $account->email spend all hours requests");

            $error_message = "Account $account->email has spent all hours on requests, so the booking attempt was skipped";
            $type = $this->getAccountMode($account);
            $this->saveNowStartedError($error_message, $type, $account);

            return false;
        }

        if (!$account->fetching_now) $this->setActiveAccount($account, $account_start_time);
        return $account;
    }

    public function checkAccountToBookingBeforeTrying($account, $date)
    {
        $prev_finded_date = $account->finded_date;
        if (!is_null($prev_finded_date) && ($prev_finded_date < $date)) {
            $this->saveNowStartedError("Account $account->email has previously booked date better than the '$date', so the booking attempt was skipped", $this->getAccountMode($account), $account, $date);
            return false;
        }

        /*
        //relevant logic part
        if ($account->prev_triggered_date == $date) {
            $this->saveNowStartedError("Account $account->email has previous verified date and it is equal to the current one('$date'), so the booking attempt was skipped", $this->getAccountMode($account), $account, $date);
            return false;
        }*/

        if (intval($account->count_requests) - intval($account->turbo_mode_requests_per_hours_done) >= $this->max_count_requests) {
            $this->saveNowStartedError("Account $account->email has spent all hours on requests, so the booking attempt was skipped", $this->getAccountMode($account), $account, $date);
            return false;
        }

        if ($account->count_blocked >= 2) {
            $this->saveNowStartedError("Account $account->email was blocked before, so the booking attempt was skipped", $this->getAccountMode($account), $account, $date);
            return false;
        }

        if ($account->booked) {
            $this->saveNowStartedError("Account $account->email wasn't started checking because it was booked before", $this->getAccountMode($account), $account, $date);
            return false;
        }
        return true;
    }

    private function getCurrentMicroTime()
    {
        $microtime = microtime(true);
        $date_info = \DateTime::createFromFormat('U.u', sprintf('%.6F', $microtime));
        $date_info = (array)$date_info;
        return $date_info["date"];
    }
}
