<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;

class TestCommand extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'command:test';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Command description';


    public $curlHeaders = [];
    public $cutlToken = "";

    public function curlResponseHeaderCallback($ch, $headerLine)
    {
        if (strpos($headerLine, ': ') !== false) {
            if (strpos($headerLine, 'Set-Cookie') !== false) {
                $str = explode('Set-Cookie: ', $headerLine);
                $str[0] = 'Set-Cookie';
                $str[1] = "_yatri_session=" . explode('_yatri_session=', $str[1])[1];
                $str[1] = explode('; ', $str[1])[0];
            } else {
                $str = explode(': ', $headerLine);
            }
            if (!isset($this->curlHeaders[$str[0]])) {
                $this->curlHeaders[$str[0]] = trim($str[1]);
            } else {
                if (!is_array($this->curlHeaders[$str[0]])) {
                    $this->curlHeaders[$str[0]] = [$this->curlHeaders[$str[0]]];
                }
                $this->curlHeaders[$str[0]] = trim($str[1]);
            }
        }

        return strlen($headerLine);
    }

    public function hasCookie()
    {
        if (isset($this->curlHeaders['Set-Cookie'])) {
            if ($this->curlHeaders['Set-Cookie'] != '') {
                return true;
            } else {
                return false;
            }
        } else {
            return false;
        }
    }

    public function task1()
    {
        $curl = curl_init();
        $this->curlHeaders = [];
        curl_setopt_array($curl, array(
            CURLOPT_URL => 'https://ais.usvisa-info.com/en-il/niv/users/sign_in',
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_ENCODING => '',
            CURLOPT_MAXREDIRS => 10,
            CURLOPT_TIMEOUT => 0,
            CURLOPT_FOLLOWLOCATION => true,
            CURLOPT_HTTP_VERSION => CURL_HTTP_VERSION_1_1,
            CURLOPT_CUSTOMREQUEST => 'GET',
            CURLOPT_FOLLOWLOCATION => 0,
            CURLOPT_HEADERFUNCTION => array($this, "curlResponseHeaderCallback"),
            CURLOPT_HTTPHEADER => array(
                'Content-Type: application/json',
            ),
        ));

        $response = curl_exec($curl);

        $token = explode('<meta name="csrf-token" content="', $response)[1];
        $token = explode('" />', $token)[0];
        $this->cutlToken = $token;
        curl_close($curl);

        if ($this->hasCookie() && isset($token)) {
            return ['cookie' => $this->curlHeaders['Set-Cookie'], 'token' => $token];
        }
        return false;
    }

    public function task2($cookie, $token)
    {
        $password = '0544347444';
        $email = 'Omerkahana15%40gmail.com';
        $curl = curl_init();

        curl_setopt_array($curl, array(
            CURLOPT_URL => 'https://ais.usvisa-info.com/en-il/niv/users/sign_in',
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_ENCODING => '',
            CURLOPT_MAXREDIRS => 10,
            CURLOPT_TIMEOUT => 0,
            CURLOPT_FOLLOWLOCATION => true,
            CURLOPT_HTTP_VERSION => CURL_HTTP_VERSION_1_1,
            CURLOPT_HEADERFUNCTION => array($this, "curlResponseHeaderCallback"),
            CURLOPT_CUSTOMREQUEST => 'POST',
            CURLOPT_POSTFIELDS => "utf8=%E2%9C%93&user%5Bemail%5D=$email&user%5Bpassword%5D=$password&commit=Sign%20In&policy_confirmed=1",
            CURLOPT_HTTPHEADER => array(
                'Content-Type: application/x-www-form-urlencoded; charset=UTF-8',
            ),
            CURLOPT_HEADER => 1,
            CURLOPT_HTTPHEADER => array(
                "Cookie: $cookie",
                'x-csrf-token: '.$token,
                'Connection: keep-alive'
            )
        ));

        $response = curl_exec($curl);

        var_dump($response);

        curl_close($curl);

        if ($this->hasCookie()) {
            return ["cookie" => $this->curlHeaders['Set-Cookie']];
        }
        return false;
    }


    public function action_aisAuth()
    {
        $firstResult = $this->task1();
        if (!$firstResult) return;
        var_dump($firstResult);
        $secondResult = $this->task2($firstResult['cookie'], $firstResult['token']);
        var_dump($secondResult);
    }

    /**
     * Execute the console command.
     *
     * @return int
     */
    public function handle()
    {
        $this->action_aisAuth();
    }
}
