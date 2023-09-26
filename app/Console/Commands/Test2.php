<?php

namespace App\Console\Commands;

use App\Models\Account;
use App\Models\Proxy;
use App\Traits\SearchDateTrait;
use GuzzleHttp\Cookie\CookieJar;
use GuzzleHttp\Cookie\SetCookie;
use Illuminate\Console\Command;

class Test2 extends Command
{
    protected $signature = 'command:test2';

    protected $description = 'Command description';

    use SearchDateTrait;

    public function handle()
    {
        $this->bindConstants();

        /*$this->account = Account::where("id", 2)->first();
        $proxy = Proxy::where("active", false)->where("hidden", false)->first();
        $this->setProxy($proxy);
        $res = $this->base();
        var_dump($res);*/

//        $email = "gavrielb894@gmail.com";
//        $password = "206849853";

        $account = Account::where(["id" => 2])->first();
        $this->account = $account;

        $this->selected_proxy = ["id" => "-23", "auth" => "jicuoneg:6hkd2vk078ix", "ip" => "184.174.44.10:6436"];
        $res1 = $this->signInFormInfo();

        $cookie = $res1["cookie"];
        $token = $res1["token"];

        $res2 = $this->signIn($cookie, $token, $account->email, $account->password);
        $cookie = $res2["cookie"];

        $res3 = $this->accountPageInfo($cookie);

        $cookie = $res3["cookie"];
        $appointment = $res3['appointments'][0];
        $link = $appointment["link"];

        $res4 = $this->rescheduleActionInfo($cookie, $link);
        $cookie = $res4["cookie"];
        $link = $res4["link"];
        var_dump($link, $account->start_point_link);

        var_dump("56: ", $cookie);
        $res5 = $this->appointmentPageInfo($cookie, $link);
        $cities = $res5["cities"];
        $token = $res5["token"];

        $account->cookie = $this->convertCookieToJson($cookie);
        $saved_login_details = json_decode($account->saved_login_details, true);
        $saved_login_details['token'] = $token;
        $account->saved_login_details = json_encode($saved_login_details);
        $account->save();

        $cookie = $this->cookieJarFromJson($account->cookie);

        $cities_key_first = array_keys($cities)[0];
        $city_id = $cities[$cities_key_first]["id"];
        var_dump("70: ", $cookie);
        $res6 = $this->freeDays($cookie, $account->start_point_link, $city_id, $token);
        $days = $res6['days'];
        var_dump("days", $days);

        $days_key_first = array_keys($days)[0];
        $day = (array)$days[$days_key_first];

        $day_date = $day["date"];
        var_dump("78: ", $cookie);
        $res7 = $this->freeDayFreeTimes($cookie, $account->start_point_link, $city_id, $day_date, $token);
        $times = $res7['times']->available_times;

        $times_key_first = array_keys($times)[0];
        $time = $times[$times_key_first];
        var_dump("times", $time);

//        try {
//            var_dump("86: ", $cookie);
//            $success_booked = $this->saveNewDate($cookie, $link, $day_date, $time, $city_id, $token, $account->email);
//            //$success_booked = $this->saveNewDate($operation_res['cookie'], $operation_res['link'], $operation_res['date'], $operation_res['time'], $operation_res['city_id'], $operation_res['token'], $account->email);
//            var_dump("Booking res: ", $success_booked);
//        } catch (\Exception $e) {
//            var_dump($e);
//        }

        /*$res_booking = $this->saveNewDate($cookie, $link, $day_date, $time, $city_id, $token, $email);
        var_dump("res_booking", $res_booking);*/
        return Command::SUCCESS;
    }
}
