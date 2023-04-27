<?php

namespace App\Http\Controllers;

use App\Models\Log;
use Illuminate\Http\Request;

class LogsController
{
    public function getLogs(Request $request, $id=null)
    {
        if (!auth()->check()) return json_encode(["error" => true, "message" => json_encode(auth()->check())]);

        $limit = $_GET['limit'] ?? 20;
        $start = $_GET['start'] ?? 0;
        $order_by = $_GET['order_by'] ?? "id";
        $order_type = $_GET['order_type'] ?? "asc";
        $logs_type = $_GET['logs_type'] ?? "success";

        if ($logs_type == "success") $success = 1;
        else $success = 0;

        $log_query = Log::where("success", $success);
        if(!is_null($id)) $log_query = $log_query->where("account_id", $id);
        $log_query=$log_query->join("accounts", "accounts.id", "=", "logs.account_id");
        $log_query = $log_query->orderBy($order_by, $order_type);
        $log_query = $log_query->skip($start);
        $res = $log_query->take($limit)->get(["logs.*", "accounts.email"]);
        return json_encode(["data" => $res, "can_show_more" => count($res) == $limit]);
    }

    public function all(Request $request){
        return view("logs");
    }
}
