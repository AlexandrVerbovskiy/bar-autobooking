<?php

namespace App\Traits;

use App\Models\Account;
use App\Models\GlobalValue;
use App\Models\Log;
use App\Models\Proxy;
use App\Models\StaticModel;
use GuzzleHttp\Client;
use GuzzleHttp\Exception\RequestException;
use DateTime;
use DateTimeZone;

trait HelperTrait
{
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

    private function getCity($city)
    {
        if (strtolower($city) == "jerusalem") return "Jerusalem";
        return "Tel Aviv";
    }

    private function defaultBlockedSessionTime()
    {
        $accounts_count = Account::where("id", ">", "-1")->where("avoid", "0")->count();
        $frequency = StaticModel::where("key", "Execution frequency")->first()->value;
        $frequency = intval($frequency);
        $blocked_account_duration = ($accounts_count - 1) * $frequency;
        return strtotime("+$blocked_account_duration seconds");
    }

    private function dateFromDateObj($date)
    {
        $res = str_replace('-', '/', $date);
        $res = strtotime($res);
        return $res;
    }

    private function validateErrorMessage($message)
    {
        if (str_contains($message, "cURL error 5:")) return true;
        if (str_contains($message, "cURL error 56: Proxy CONNECT aborted")) return true;
        if (str_contains($message, "cURL error 7:") && str_contains($message, "Connection refused")) return true;
        return false;
    }

    private function guzzleWrapper($type, $url, $send_data)
    {
        try {
            $client = new Client();
            $send_data = $this->addProxy($send_data);
            $send_data['timeout'] = 10;
            return $client->request($type, $url, $send_data);
        } catch (\Exception $e) {
            $message = $e->getMessage();
            if ($this->validateErrorMessage($message)) {
                if (!is_null($this->selected_proxy)) {
                    $proxy = Proxy::where("id", $this->selected_proxy["id"])->first();
                    $proxy->hidden = true;
                    $proxy->error = $message . ". Date: " . date("Y-m-d H:i:s");
                    $proxy->save();
                    throw new \Exception("Something is wrong with the proxy (" . $this->selected_proxy["ip"] . "), please check if it is paid and if its data is recorded correctly");
                } else {
                    throw new \Exception($message);
                }
            } else {
                throw new \Exception($message);
            }
        }
    }

    private function saveSuccessLog($account_id, $new_date, $city, $operation_time)
    {
        Log::create([
            "account_id" => $account_id,
            "success" => true,
            "available_date" => $new_date,
            "available_city" => $city,
            "start_operation_time" => $operation_time
        ]);
    }

    private function saveErrorLog($account_id, $message, $operation_time)
    {
        Log::create([
            "account_id" => $account_id,
            "success" => false,
            "error_message" => $message,
            "start_operation_time" => $operation_time
        ]);
    }

    private function mainProxyDeactivate()
    {
        if ($this->selected_proxy) {
            $proxy = Proxy::where("id", $this->selected_proxy["id"])->first();
            $proxy->active = false;
            $proxy->save();
        } else {
            $this->setDectiveServerIp();
        }
    }

    private function unpredictableError($account, $e, $start_time, $type = "Unpredictable", $need_to_deactivate_proxy = false)
    {
        $message = $type . "!";
        $has_account = isset($account) && $account;

        $message .= " Error: " . $e->getMessage() . ".";

        if ($need_to_deactivate_proxy) $this->mainProxyDeactivate();

        if ($this->selected_proxy) $message .= " Proxy: " . $this->selected_proxy["id"];

        if ($has_account) {
            $message .= " Account: " . $account->id;
            $this->sendMessageDevBot($message);
            $this->saveErrorLog($account->id, $message, $start_time);
            $account->fetching_now = false;
            $account->save();
        } else {
            $this->sendMessageDevBot("Unknown:" . $message);
        }

        if (str_contains($e->getMessage(), "Something is wrong with the proxy")) $this->sendMessageMainBot("Error: " . $e->getMessage());
    }

    private function differenceTime(){
        $serverTime = time();
        $dbTimezone = env('DB_TIMEZONE', "Europe/Kiev");
        $datetime = new DateTime('now', new DateTimeZone('UTC'));
        $datetime->setTimezone(new DateTimeZone($dbTimezone));
        $dbTime = $datetime->format('Y-m-d H:i:s');

        var_dump(date('Y-m-d H:i:s',$serverTime));
        var_dump($dbTime);

        $diffInSeconds = $serverTime - strtotime($dbTime);
        $diffInHours = $diffInSeconds / 3600;
        return $diffInHours;
    }
}
