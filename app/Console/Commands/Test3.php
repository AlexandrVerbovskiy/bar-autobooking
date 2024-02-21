<?php

namespace App\Console\Commands;

use App\Models\Account;
use App\Models\Proxy;
use App\Traits\SearchDateTrait;
use GuzzleHttp\Cookie\CookieJar;
use GuzzleHttp\Cookie\SetCookie;
use Illuminate\Console\Command;

class Test3 extends Command
{
    protected $signature = 'command:test3';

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
//
//        $cookie = $res3["cookie"];
//        $appointment = $res3['appointments'][0];
//        $link = $appointment["link"];
//
//        $res4 = $this->rescheduleActionInfo($cookie, $link);
//        //$res4 = $this->scheduleActionInfo($cookie, $link);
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

        /*$res_booking = $this->saveNewDate($cookie, $link, $day_date, $time, $city_id, $token, $email);
        var_dump("res_booking", $res_booking);*/

//        $proxy = Proxy::where("active", false)->where("hidden", false)->first();
//        $this->setProxy($proxy);
//        $cookie = new CookieJar();
        /*$cookie->setCookie(new SetCookie([
            'Name' => "_yatri_session",
            'Value' => "Q2t2OURhZzNQc3hyeGN0bTd6ckwyRi9wcE9YaG5GRE9oZ2RPVXdjVTA2SnVnVE5XakIzZG1WT3hzUHdQMWNRRTlwS2w3ZmFlclRoVm1FNU5NZzdCam04dUk3VXcxMFIvbStxVisvdUhIWFA5VURIQkQxbHpYTXE3Qjhrak1BcXpnSllMYnhKenBUTTE0OUhjSXU0U29BMHM5T0JsdFo5Y1ZTQnVwMUpzYjlBQVFUS1d4dDlKanpqK3gwdHp5Qkc5a1FjV1FENEZJQXAxZ2VFYVlQUERSaHcyM2M1a2pwZ0x0aTZ2dWh0LzgzbVFNeEJ5dzhJOEVVdkJweEFJUGdpM0h6dWtBSkhkdWx5RGxpaEFFbHF1Qm1ZWUYrTnNzOVJXL1ZnbmQwMGFyLzhhWTQrTk15UTk3ZFlhMEd0Y0Y4RGZwZFhPWitBU2s4cngvR2RWQXQwWmY3QWdnWW1wck0zeE5ybkFzZ01udXNNUnBNc25mei9MbklZMlorVUk1ck5UVDVUT0dOV3BXTXo0VXU5ZXNQNGlxUWVJYUNJVUNZNUJSWW5RMEJhYmc4UG1UNGtIcjRscDVuUzJDZFBJeXRKTWVIVlpqb2IrOE8vV1ZBS1VsZ1QzOHNlWkFESHJFdVQzcnRDYzlYOXBxVm5ONThyZ01ZT1JlREViZzBsdUlUaUE4dVlzZWQrZHQzUVVqeUx2ME56aGc0bjdHZlJQd1hNeTZmTFJMK2lGaEdvPS0tOWtHQ2pPWXZDcFFnZWREQm9sOVlmdz09--cf1c3f1475f6e3653a7eaaec4efa9ce19faf9e9f",
            'Domain' => "ais.usvisa-info.com",
        ]));*/

//        $path = "/en-il/niv/account";
//        $payment_page_res =  $this->curlGet($this->site_link . $path, $cookie);
//        var_dump($payment_page_res);


        $account = Account::where(["id" => 2])->first();
        var_dump($account->cookie);

        $this->account = $account;
        $saved_login_details = json_decode($account->saved_login_details, true);
        $actual_cities = $saved_login_details["cities"];
        $token = $saved_login_details["token"];

        $cookie = $this->cookieJarFromJson($account->cookie);

        //$operation_res = $this->findBestDate($cookie, $actual_cities, $token);

        $cities_key_first = array_keys($actual_cities)[0];
        $city_id = $actual_cities[$cities_key_first]["id"];

        $cookie1 = $cookie;
        var_dump("110: ", $cookie1);
        $res6 = $this->freeDays($cookie1, $account->start_point_link, $city_id, $token);

        $days = $res6['days'];
        var_dump("days", $days);

        $days_key_first = array_keys($days)[0];
        $day = (array)$days[$days_key_first];

        $day_date = $day["date"];

        $cookie2 = $cookie;
        var_dump("122: ", $cookie1);
        $res7 = $this->freeDayFreeTimes($cookie2, $account->start_point_link, $city_id, $day_date, $token);
        $times = $res7['times']->available_times;

        $times_key_first = array_keys($times)[0];
        $time = $times[$times_key_first];
        var_dump("times", $time);


        try{
            $cookie3 = $cookie;
            var_dump("133: ", $cookie1);
            $success_booked = $this->saveNewDate($cookie3, $account->start_point_link, $day_date, $time, $city_id, $token, $account->email);
            //$success_booked = $this->saveNewDate($operation_res['cookie'], $operation_res['link'], $operation_res['date'], $operation_res['time'], $operation_res['city_id'], $operation_res['token'], $account->email);
            var_dump("Booking res: ", $success_booked);
        }catch(\Exception $e){
            var_dump($e);
        }

        return Command::SUCCESS;
    }
}
