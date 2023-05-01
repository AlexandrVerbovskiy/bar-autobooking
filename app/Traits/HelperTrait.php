<?php
namespace App\Traits;

use App\Models\Account;
use App\Models\GlobalValue;
use App\Models\Log;
use App\Models\Proxy;
use App\Models\StaticModel;

trait HelperTrait
{
    private function setProxyStatus($proxy, $status){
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

    private function saveSuccessLog($account_id, $new_date, $city)
    {
        Log::create([
            "account_id" => $account_id,
            "success" => true,
            "available_date" => $new_date,
            "available_city" => $city
        ]);
    }

    private function saveErrorLog($account_id, $message)
    {
        Log::create([
            "account_id" => $account_id,
            "success" => false,
            "error_message" => $message
        ]);
    }

    private function unpredictableError($account, $e, $type = "Unpredictable")
    {
        $message = $type . "!";
        $has_account = isset($account) && $account;

        if ($e->hasResponse()) {
            $response = $e->getResponse();
            $status = $response->getStatusCode();
            $content = " HTTP status code: $status. Error: ".$e->getMessage();

            if($this->selected_proxy->id) {
                $proxy = Proxy::where("id", $this->selected_proxy->id)->first();
                if ($proxy) {
                    $proxy->error = $content;
                    $proxy->hidden = true;
                }
            }
        } else {
            $content = " Error: ".$e->getMessage();
        }

        $message .= $content;


        if ($proxy){
            $proxy->active = false;
            $proxy->save();
            $message .= " Proxy: " . $proxy->id;
        }else{
            $this->setDectiveServerIp();
        }

        if ($has_account) {
            $message .= " Account: " . $account->id;
            $this->sendMessageDevBot("Searcher:".$message);
            $this->saveErrorLog($account->id, $message);
            $account->fetching_now = false;
            $account->save();
        } else {
            $this->sendMessageDevBot("Searcher:" . $message);
        }
    }
}
