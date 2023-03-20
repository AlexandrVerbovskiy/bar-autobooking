<?php

namespace App\Http\Controllers;

use App\Models\StaticModel;

class TestController
{
    private $curl_arr = array(
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_HEADER => true,
        CURLOPT_FOLLOWLOCATION => true,
        CURLOPT_ENCODING => "",
        CURLOPT_AUTOREFERER => true,
        CURLOPT_FRESH_CONNECT => true,
        CURLOPT_CONNECTTIMEOUT => 120,
        CURLOPT_TIMEOUT => 120,
        CURLOPT_MAXREDIRS => 10,
        CURLOPT_CUSTOMREQUEST => 'GET'
    );

    private function sendMessageBotBase($url, $headers=null)
    {
        $curl = curl_init();
        $curl_array = $this->curl_arr;
        $curl_array[CURLOPT_URL] = $url;
        if(!is_null($headers)){
            $curl_array[CURLOPT_HTTPHEADER] = $headers;
        }
        curl_setopt_array($curl, $curl_array);
        $response = curl_exec($curl);
        $info = curl_getinfo($curl);
        var_dump( $info);
        //var_dump("Response: ".$response."</br>");
        curl_close($curl);
    }

    public function test()
    {
        var_dump("<h2>Test site:</h2>");
        $this->sendMessageBotBase("https://ais.usvisa-info.com");
        var_dump("<h2>Telegram:</h2>");
        $this->sendMessageBotBase(
            "https://api.telegram.org/bot5878051876:AAFPUbc21So8OP7HFhqYagLadizacrCBSzc/sendMessage?chat_id=-1001716757706&text=Test work",
            array(
                'authority: api.telegram.org',
                'accept: text/html,application/xhtml+xml,application/xml;q=0.9,image/avif,image/webp,image/apng,*/*;q=0.8,application/signed-exchange;v=b3;q=0.7',
                'accept-language: uk-UA,uk;q=0.9,en-US;q=0.8,en;q=0.7,zh-TW;q=0.6,zh;q=0.5,ru;q=0.4',
                'cache-control: max-age=0',
                'sec-ch-ua: "Chromium";v="110", "Not A(Brand";v="24", "Google Chrome";v="110"',
                'sec-ch-ua-mobile: ?0',
                'sec-ch-ua-platform: "macOS"',
                'sec-fetch-dest: document',
                'sec-fetch-mode: navigate',
                'sec-fetch-site: none',
                'sec-fetch-user: ?1',
                'upgrade-insecure-requests: 1',
                'user-agent: Mozilla/5.0 (Macintosh; Intel Mac OS X 10_15_7) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/110.0.0.0 Safari/537.36'
            ));
    }
}
