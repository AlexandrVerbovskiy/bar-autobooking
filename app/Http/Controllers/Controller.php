<?php

namespace App\Http\Controllers;

use Carbon\Carbon;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Foundation\Bus\DispatchesJobs;
use Illuminate\Foundation\Validation\ValidatesRequests;
use Illuminate\Routing\Controller as BaseController;

class Controller extends BaseController
{
    use AuthorizesRequests, DispatchesJobs, ValidatesRequests;

    public function getTimeDiff(){
        $client_time = $_GET['client_time'];
        $server_time = date("Y-m-d H:i");

        $date_time1 = new Carbon($client_time);
        $date_time2 = new Carbon($server_time);
        $diff = $date_time1->diff($date_time2);
        $diff_time = $diff->h;
        return json_encode($diff_time);
    }
}
