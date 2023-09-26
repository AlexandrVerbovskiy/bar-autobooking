<?php

namespace App\Traits;

use DateTime;
use GuzzleHttp\Cookie\CookieJar;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\DomCrawler\Crawler;

trait SiteOperationsTrait
{
    use HelperTrait;

    private $site_link = "https://ais.usvisa-info.com";
    private $userAgent = "User-Agent: Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/109.0.0.0 Safari/537.36";

    private $selected_proxy = null;

    private function addProxy($data)
    {
        if (!is_null($this->selected_proxy)) {
            $auth = $this->selected_proxy['auth'];
            $ip = $this->selected_proxy['ip'];
            $data["proxy"] = "http://$auth@$ip";
        }
        return $data;
    }

    private function setProxy($proxy)
    {
        if ($proxy) var_dump("Started $proxy->id");
        else var_dump("Started server ip");
        if (!$proxy) return;
        $proxy->active = true;
        $proxy->save();
        $auth = $proxy->login . ":" . $proxy->password;
        $ip = $proxy->address;
        $this->selected_proxy = ["id" => $proxy->id, "auth" => $auth, "ip" => $ip];
    }

    private function curlGet($url, $cookie = null, $token = null)
    {
        $headers = [];
        $headers['User-Agent'] = $this->userAgent;
        $cookieJar = new CookieJar();
        if (isset($cookie)) $cookieJar = $cookie;
        if (isset($token)) {
            $headers["X-CSRF-Token"] = $token;
            $headers["X-Requested-With"] = 'XMLHttpRequest';
        }
        if (isset($token)) $headers["X-CSRF-Token"] = $token;

        $send_data = ['headers' => $headers, 'cookies' => $cookieJar];
        $response = $this->guzzleWrapper("get", $url, $send_data);

        if ($response) {
            $body = (string)$response->getBody()->getContents();
            return ['cookie' => $cookieJar, 'body' => $body];
        } else {
            return $response;
        }
    }

    public function signInFormInfo()
    {
        $response = $this->curlGet($this->site_link . '/en-il/niv/users/sign_in');
        if ($response) {
            $crawler = new Crawler($response['body']);
            $token = $crawler->filter('meta[name="csrf-token"]')->attr('content');
            return ['cookie' => $response['cookie'], 'token' => $token];
        } else {
            return false;
        }
    }

    public function signIn($cookie, $token, $email, $password)
    {
        $send_data = ['headers' => [
            'Accept' => '*/*;q=0.5, text/javascript, application/javascript, application/ecmascript, application/x-ecmascript',
            'Accept-Language' => 'uk-UA,uk;q=0.9,en-US;q=0.8,en;q=0.7,zh-TW;q=0.6,zh;q=0.5,ru;q=0.4',
            'Content-Type' => 'application/x-www-form-urlencoded; charset=UTF-8',
            'X-CSRF-Token' => $token,
            'User-Agent' => $this->userAgent,

        ],
            'form_params' => [
                'utf8' => '✓',
                'user' => [
                    'email' => $email,
                    'password' => $password
                ],
                'policy_confirmed' => '1',
                'commit' => 'Sign In'
            ],
            'cookies' => $cookie];

        $response = $this->guzzleWrapper("post", $this->site_link . '/en-il/niv/users/sign_in', $send_data);

        $body = $response->getBody()->getContents();

        if ($body && $cookie) {
            return ["cookie" => $cookie];
        } else {
            return false;
        }
    }

    public function accountPageInfo($cookie)
    {
        $response = $this->curlGet($this->site_link . '/en-il/niv/account', $cookie);
        $crawler = new Crawler($response['body']);
        $appointments = [];

        if ($crawler->filter("body.sessions.new.niv")->count() > 0) return ["error" => true, "error_type" => "signin_page"];
        if ($crawler->filter("body.account_no_mission_access")->count() > 0) return ["error" => true, "error_type" => "inactive"];

        $crawler->filter('.alert.application.card.needs_payment, .application.attend_appointment.card.success, .alert.application.card.ready_to_schedule')->each(function ($node) use (&$appointments) {
            $classes = $node->attr('class');

            if (str_contains($classes, "needs_payment")) {
                $link = $node->filter('.button.primary')->attr("href");
                $appointments[] = ["link" => $link, "paid" => false, "schedule_type" => null];
            }

            if (str_contains($classes, "ready_to_schedule")) {
                $link = $node->filter('.button.primary')->attr("href");
                $appointments[] = ["link" => $link, "paid" => true, "schedule_type" => "schedule"];
            }

            if (str_contains($classes, "success")) {
                $link = $node->filter('.button.primary')->attr("href");
                $date_string = $node->filter('.consular-appt');
                $date_string->each(function (Crawler $node, $i) {
                    $node->filter('a')->each(function (Crawler $childNode, $j) {
                        $childNode->getNode(0)->parentNode->removeChild($childNode->getNode(0));
                    });
                    $node->filter('strong')->each(function (Crawler $childNode, $j) {
                        $childNode->getNode(0)->parentNode->removeChild($childNode->getNode(0));
                    });
                });

                $date_string = $date_string->text();
                $date_parts = explode(' ', $date_string);
                $appointment_time = null;

                if (count($date_parts) > 4) {
                    $filtered_date = explode(',', $date_parts[0])[0] . ' ' . explode(',', $date_parts[1])[0] . ' ' . explode(',', $date_parts[2])[0] . ' ' . explode(',', $date_parts[3])[0];
                    $appointment_time = date("Y-m-d H:i:s", strtotime($filtered_date));
                }

                $appointments[] = ["link" => $link, "paid" => true, "schedule_type" => "reschedule", "appointment_time" => $appointment_time];
            }
        });
        $paid_appointments = [];
        $unpaid_appointments = [];

        foreach ($appointments as $appointment) {
            if ($appointment["paid"]) {
                $paid_appointments[] = $appointment;
            } else {
                $unpaid_appointments[] = $appointment;
            }
        }

        $res_appoinments = count($paid_appointments) > 0 ? $paid_appointments : $unpaid_appointments;
        return ["cookie" => $response['cookie'], "appointments" => $res_appoinments];
    }

    private
    function baseContinueAction($cookie, $link, $btn_key, $test = false)
    {
        $response = $this->curlGet($this->site_link . $link, $cookie);
        $crawler = new Crawler($response['body']);
        $reshedule_btn = $crawler->filter(".button.primary.small-only-expanded[href$=$btn_key]");

        if ($test) return $response;

        if ($reshedule_btn->count() < 1) return false;
        $link = $reshedule_btn->attr("href");
        var_dump($link);

        if (!$response['cookie']) return false;
        return ["cookie" => $response['cookie'], "link" => $link];
    }

    public
    function scheduleActionInfo($cookie, $link, $test = false)
    {
        return $this->baseContinueAction($cookie, $link, "continue", $test);
    }

    public
    function rescheduleActionInfo($cookie, $link)
    {
        return $this->baseContinueAction($cookie, $link, "appointment");
    }

    public
    function unpaidContinueActionInfo($cookie, $link)
    {
        return $this->baseContinueAction($cookie, $link, "continue");
    }

    public
    function preappointmentForm($response, $cookie)
    {
        $crawler = new Crawler($response['body']);
        $link = $crawler->filter("form")->attr("action");

        $dop_url = '?utf8=%E2%9C%93';
        $crawler->filter('[name=\'applicants[]\'][checked=checked]')->each(function (Crawler $node, $i) use (&$dop_url) {
            $dop_url .= '&applicants%5B%5D=' . $node->attr('value');
        });
        $dop_url .= '&confirmed_limit_message=1&commit=Continue';

        $response = $this->curlGet($this->site_link . $link . $dop_url, $cookie);

        if ($response['cookie']) return $response;
        return false;
    }

    public function checkIsLoginPage($crawler)
    {
        $login_input = $crawler->filter('#user_email');
        if ($login_input->count() < 1) return false;

        $token = $crawler->filter('meta[name="csrf-token"]')->attr('content');
        return ['token' => $token];

    }


    public
    function appointmentPageInfo($cookie, $link)
    {
        $response = $this->curlGet($this->site_link . $link, $cookie);
        $crawler = new Crawler($response['body']);
        $preappointment_form = $crawler->filter("[method='get']");

        if (!$response['cookie']) return false;

        if ($preappointment_form->count() > 0) {
            $response = $this->preappointmentForm($response, $response['cookie']);
            if (!$response) return false;
            $crawler = new Crawler($response['body']);
        }

        $city_select = $crawler->filter('#appointments_consulate_appointment_facility_id');
        if ($city_select->count() < 1) {
            $check_is_login = $this->checkIsLoginPage($crawler);
            if ($check_is_login) return [
                "error" => true,
                "unlogin" => true,
                "token" => $check_is_login["token"],
                "cookie" => $response['cookie']
            ];
            return false;
        }

        $cities = $city_select->filter('option')->each(function ($option) {
            if ($option->attr('value')) return [
                'id' => $option->attr('value'),
                'name' => $option->text()
            ];
            return null;
        });
        foreach ($cities as $key => $elem) {
            if (is_null($elem)) unset($cities[$key]);
        }

        $token = $crawler->filter("[name=authenticity_token]")->attr("value");
        if (!$response['cookie']) return false;
        return ["cookie" => $response['cookie'], "cities" => $cities, 'token' => $token];
    }

    public
    function freeDays($cookie, $parent_link, $id, $token)
    {
        $url = $this->site_link . $parent_link . '/days/' . $id . '.json?appointments[expedite]=false';
        var_dump($url);
        $response = $this->curlGet($url, $cookie, $token);

        if (!$response) throw new \Exception("401 unauthorized");

        $days = json_decode($response['body']);
        if (!$response['cookie']) return false;
        return ["cookie" => $response['cookie'], "days" => $days];
    }

    public
    function freeDayFreeTimes($cookie, $parent_link, $id, $day, $token)
    {
        $url = $this->site_link . $parent_link . '/times/' . $id . '.json?date=' . $day . '&appointments[expedite]=false';
        $response = $this->curlGet($url, $cookie, $token);
        $times = json_decode($response['body']);
        if ($response['cookie']) {
            return ["cookie" => $response['cookie'], "times" => $times];
        }
        return false;
    }

    public
    function paymentPageInfo($cookie, $link)
    {
        $response = $this->curlGet($this->site_link . $link, $cookie);
        $crawler = new Crawler($response['body']);
        $body = $crawler->filter('#paymentOptions');

        if ($body->count() < 1) return false;

        $dates_table = $body->filter('table.for-layout');
        $parsed_dates = [];

        $dates_table->filter("tr")->each(function (Crawler $node, $i) use (&$parsed_dates) {
            $td_key = $node->filter("td")->eq(0)->text();
            $td_value = $node->filter("td")->eq(1)->text();

            if ($td_value != 'No Appointments Available') {
                $td_value = DateTime::createFromFormat("d F, Y", $td_value);
                if ($td_value !== false) $parsed_dates[$td_key] = $td_value->format("Y-m-d");
            }
        });

        $keys = array_keys($parsed_dates);
        if (count($keys) < 1) return "banned";

        $best_city = $base_city = 'Tel Aviv';
        if (in_array($base_city, $keys) && strtotime($parsed_dates[$base_city]) < strtotime("+1 month")) {
            $first_date = $parsed_dates[$base_city];
            $best_city = $base_city;
        } else {
            $temp = array();
            foreach ($parsed_dates as $key => $value) $temp[$key] = date(strtotime($value));
            array_multisort($temp, SORT_ASC, $parsed_dates);
            $new_keys = array_keys($parsed_dates);
            $first_date = $parsed_dates[$new_keys[0]];
            $best_city = $new_keys[0];
        }

        if ($response['cookie']) return ["cookie" => $response['cookie'], "link" => $link, "city" => $best_city, 'date' => $first_date];
        return false;
    }

    public
    function saveNewDate($cookie, $link, $date, $time, $city_id, $token, $email)
    {
        $send_data = [
            'headers' => [
                'Accept' => '*/*;q=0.5, text/javascript, application/javascript, application/ecmascript, application/x-ecmascript',
                'Accept-Language' => 'uk-UA,uk;q=0.9,en-US;q=0.8,en;q=0.7,zh-TW;q=0.6,zh;q=0.5,ru;q=0.4',
                'Content-Type' => 'application/x-www-form-urlencoded; charset=UTF-8',
                'User-Agent' => $this->userAgent,

            ],
            'form_params' => [
                'utf8' => '✓',
                'authenticity_token' => $token,
                'confirmed_limit_message' => "1",
                'use_consulate_appointment_capacity' => "true",
                'appointments' => [
                    'consulate_appointment' => [
                        'facility_id' => $city_id,
                        'date' => $date,
                        'time' => $time
                    ]
                ]
            ],
            'cookies' => $cookie,
        ];

        var_dump("371: ", $send_data);

        $response = $this->guzzleWrapper("post", $this->site_link . $link, $send_data);

        if ($response) {
            var_dump("post response has: " . $this->site_link . $link);
        } else {
            var_dump("post no response: " . $this->site_link . $link);
        }

        $body = (string)$response->getBody()->getContents();
        $crawler = new Crawler($body);
        $has_instruction = $crawler->filter('.instructions_body_applicant');

        //$fileName = "public/bookings/" . $email . ".json";
        //Storage::put($fileName, $response);

        return $has_instruction->count() > 0;
    }

    public
    function rescheduleResetContinueAction($cookie, $link)
    {
        $response = $this->curlGet($this->site_link . $link, $cookie);
        $crawler = new Crawler($response['body']);
        $reshedule_btn = $crawler->filter(".button.small.primary.small-only-expanded[data-method='delete']");

        if ($reshedule_btn->count() < 1) return false;
        $link = $reshedule_btn->attr("href");
        $token = $crawler->filter("[name='csrf-token']")->attr("content");

        if (!$response['cookie']) return false;
        return ["cookie" => $response['cookie'], "link" => $link, "token" => $token];
    }

    public
    function rescheduleResetAction($cookie, $link, $token)
    {
        $send_data = ['headers' => [
            'Accept' => '*/*;q=0.5, text/javascript, application/javascript, application/ecmascript, application/x-ecmascript',
            'Accept-Language' => 'uk-UA,uk;q=0.9,en-US;q=0.8,en;q=0.7,zh-TW;q=0.6,zh;q=0.5,ru;q=0.4',
            'Content-Type' => 'application/x-www-form-urlencoded; charset=UTF-8',
            'User-Agent' => $this->userAgent,

        ],
            'form_params' => [
                '_method' => 'delete',
                'authenticity_token' => $token
            ],
            'cookies' => $cookie];
        $this->guzzleWrapper("post", $this->site_link . $link, $send_data);
    }
}
