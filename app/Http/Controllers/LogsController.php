<?php

namespace App\Http\Controllers;

use App\Models\CurlError;
use App\Models\Log;
use Illuminate\Http\Request;

class LogsController
{
    public function getLogs(Request $request, $id = null)
    {
        if (!auth()->check()) return json_encode(["error" => true, "message" => json_encode(auth()->check())]);

        $limit = $_GET['limit'] ?? 50;
        $start = $_GET['start'] ?? 0;
        $order_by = $_GET['order_by'] ?? "id";
        $order_type = $_GET['order_type'] ?? "asc";
        $logs_type = $_GET['logs_type'] ?? "success";
        $mode_type = $_GET['mode_type'] ?? "all";
        $interval_type = $_GET['interval_type'] ?? "all";
        $start_from = $_GET['start_from'] ?? null;
        $start_to = $_GET['start_to'] ?? null;
        $filter = $_GET['filter'] ?? "";

        if ($logs_type == "success") $success = 1;
        else $success = 0;

        $log_query = Log::where("success", $success);
        if ($mode_type != "all") $log_query = $log_query->where("mode_type", $mode_type);

        $log_query = $log_query->where("account_email", "like", "%$filter%");
        if (!is_null($id)) $log_query = $log_query->where("account_id", $id);

        if ($start_from) {
            $log_query = $log_query->whereRaw('start_operation_time >= ?', [$start_from]);
            if ($start_to) $log_query = $log_query->whereRaw('start_operation_time < ?', [$start_to]);
        } else if ($start_to) {
            $log_query = $log_query->whereRaw('start_operation_time < ?', [$start_to]);
        } else if ($interval_type == "day") {
            $log_query = $log_query->whereRaw('DATE(logs.created_at) = CURDATE()');
        } else if ($interval_type == "week") {
            $log_query = $log_query->whereRaw('WEEK(logs.created_at) = WEEK(NOW()) AND YEAR(logs.created_at) = YEAR(NOW())');
        } else if ($interval_type == "month") {
            $log_query = $log_query->whereRaw('MONTH(logs.created_at) = MONTH(NOW()) AND YEAR(logs.created_at) = YEAR(NOW())');
        }

        /*var_dump($log_query->toSql());
        die;*/

        $log_query = $log_query->orderBy($order_by, $order_type);
        $log_query = $log_query->skip($start);

        $res = $log_query->take($limit)->get(["logs.*"]);

        return json_encode(["data" => $res, "can_show_more" => count($res) == $limit]);
    }

    public function all(Request $request)
    {
        return view("logs");
    }

    public function getCurlErrors(Request $request)
    {
        if (!auth()->check()) return json_encode(["error" => true, "message" => json_encode(auth()->check())]);

        $limit = $_GET['limit'] ?? 50;
        $start = $_GET['start'] ?? 0;
        $order_by = $_GET['order_by'] ?? "id";
        $order_type = $_GET['order_type'] ?? "asc";
        $mode_type = $_GET['mode_type'] ?? "all";
        $start_from = $_GET['start_from'] ?? null;
        $start_to = $_GET['start_to'] ?? null;
        $filter = $_GET['filter'] ?? "";

        if ($mode_type != "all") $log_query = CurlError::where("account_mode", $mode_type);
        else $log_query = CurlError::whereNotNull("account_mode");

        $log_query = $log_query->where("account_email", "like", "%$filter%");

        if ($start_from) {
            $log_query = $log_query->whereRaw('created_at >= ?', [$start_from]);
            if ($start_to) $log_query = $log_query->whereRaw('created_at < ?', [$start_to]);
        } else if ($start_to) {
            $log_query = $log_query->whereRaw('created_at < ?', [$start_to]);
        }

        $log_query = $log_query->orderBy($order_by, $order_type);
        $log_query = $log_query->skip($start);

        $res = $log_query->take($limit)->get();

        return json_encode(["data" => $res, "can_show_more" => count($res) == $limit]);
    }

    public function curlErrorsAll(Request $request)
    {
        return view("curl");
    }
}
