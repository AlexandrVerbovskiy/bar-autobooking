<?php
namespace App\Traits;

use GuzzleHttp\Client;

trait TelegramTrait{
    private $chat_id_dev = "-1001716757706";
    private $chat_id_main = '-1001530246231';
    private $send_message_link = "https://api.telegram.org/bot5878051876:AAFPUbc21So8OP7HFhqYagLadizacrCBSzc/sendMessage";

    private function sendMessageBotBase($message, $chat_id)
    {
        $client = new Client();
        $url = $this->send_message_link . "?chat_id=$chat_id&text=Alex_Local_Test $message";
        $client->request('get', $url);
    }

    private function sendMessageBot($message)
    {
        $this->sendMessageBotBase($message, $this->chat_id_dev);
        //$this->sendMessageBotBase($message, $this->chat_id_main);
    }

    private function sendMessageDevBot($message)
    {
        $this->sendMessageBotBase($message, $this->chat_id_dev);
    }

    private function sendMessageUserBot($message)
    {
        $this->sendMessageBotBase("For client ".$message, $this->chat_id_dev);
        //$this->sendMessageBotBase($message, $this->chat_id_main);
    }
}
