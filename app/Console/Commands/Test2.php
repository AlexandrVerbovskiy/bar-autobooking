<?php

namespace App\Console\Commands;

use App\Models\Account;
use App\Models\Proxy;
use App\Traits\SearchDateTrait;
use Illuminate\Console\Command;

class Test2 extends Command
{
    protected $signature = 'command:test2';

    protected $description = 'Command description';

    use SearchDateTrait;

    public function handle()
    {
        $this->bindConstants();
        $this->account = Account::where("id", 2)->first();
        $proxy = Proxy::where("active", false)->where("hidden", false)->first();
        $this->setProxy($proxy);
        $res = $this->base();
        var_dump($res);

//        $email = "gavrielb894@gmail.com";
//        $password = "206849853";
//
//        $this->selected_proxy = ["id" => "-23", "auth" => "jicuoneg:6hkd2vk078ix", "ip" => "184.174.44.10:6436"];
//        $res1 = $this->signInFormInfo();
//
//        $cookie = $res1["cookie"];
//        $token = $res1["token"];
//
//        $res2 = $this->signIn($cookie, $token, $email, $password);
//        $cookie = $res2["cookie"];
//
//        $res3 = $this->accountPageInfo($cookie);
//        $cookie = $res3["cookie"];
//        $appointment = $res3['appointments'][0];
//        $link = $appointment["link"];
//        var_dump("res3: ", $cookie, $link);
//
//        //$res4 = $this->rescheduleActionInfo($cookie, $link);
//        $res4 = $this->scheduleActionInfo($cookie, $link);
//
//        $cookie = $res4["cookie"];
//        $link = $res4["link"];
//
//        $res5 = $this->appointmentPageInfo($cookie, $link);
//        $cities = $res5["cities"];
//        $token = $res5["token"];
//
//        var_dump("cities", $cities);
//        if (strpos($link, 'continue') !== false) $link = str_replace('continue', 'appointment', $link);
//
//        $cities_key_first = array_keys($cities)[0];
//        $city_id = $cities[$cities_key_first]["id"];
//        $res6 = $this->freeDays($cookie, $link, $city_id, $token);
//        $days = $res6['days'];
//        var_dump("days", $days);
//
//        $days_key_first = array_keys($days)[0];
//        $day = (array)$days[$days_key_first];
//
//        $day_date = $day["date"];
//        $res7 = $this->freeDayFreeTimes($cookie, $link, $city_id, $day_date, $token);
//        $times = $res7['times']->available_times;
//
//        $times_key_first = array_keys($times)[0];
//        $time = $times[$times_key_first];
//        var_dump("times", $time);
//
//        $res_booking = $this->saveNewDate($cookie, $link, $day_date, $time, $city_id, $token, $email);
//        var_dump("res_booking", $res_booking);


        return Command::SUCCESS;
    }
}
