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
        $this->sendMessageBotBase("https://api.telegram.org/bot5878051876:AAFPUbc21So8OP7HFhqYagLadizacrCBSzc/sendMessage?chat_id=-1001716757706&text=".urldecode("Test work"));
    }
}
