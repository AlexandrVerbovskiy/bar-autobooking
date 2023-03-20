<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;

class TestTelegram extends Command
{
    private $chat_id_dev = "-1001716757706";
    private $send_message_link = "https://api.telegram.org/bot5878051876:AAFPUbc21So8OP7HFhqYagLadizacrCBSzc/sendMessage";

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

    private function sendMessageBotBase($message)
    {
        $message = urlencode($message);
        var_dump( $this->send_message_link . "?chat_id=$this->chat_id_dev&text=$message");
        var_dump("sendMessageBotBase called");
        $curl = curl_init();
        $curl_array = $this->curl_arr;
        $curl_array[CURLOPT_URL] = $this->send_message_link . "?chat_id=$this->chat_id_dev&text=$message";
        curl_setopt_array($curl, $curl_array);
        $response = curl_exec($curl);
        $info = curl_getinfo($curl);
        var_dump("status: " . $info['http_code']);
        var_dump($response);
        curl_close($curl);
    }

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

    /**
     * Execute the console command.
     *
     * @return int
     */
    public function handle()
    {
        var_dump("Handle");
        $this->sendMessageBotBase("Telegram test!");
    }
}
