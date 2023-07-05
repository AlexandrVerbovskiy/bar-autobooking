<?php
namespace App\Traits;

use App\Jobs\SearcherJob;
use App\Jobs\SenderMessageJob;
use GuzzleHttp\Client;

trait TelegramTrait{
    private $chat_id_dev = "-1001716757706";
    private $chat_id_main = '-1001530246231';
    private $send_message_link = "https://api.telegram.org/bot5878051876:AAFPUbc21So8OP7HFhqYagLadizacrCBSzc/sendMessage";

    private function sendMessageBotBase($message, $chat_id)
    {
        $client = new Client();
        //$url = $this->send_message_link . "?chat_id=$chat_id&text=Local server.+$message";
        //$url = $this->send_message_link . "?chat_id=$chat_id&text=Test server.+$message";
        $url = $this->send_message_link . "?chat_id=$chat_id&text=$message";
        $client->request('get', $url);
    }

    private function sendMessageBotBaseJob($message, $chat_id)
    {
        //$this->sendMessageBotBase($message, $chat_id);
        SenderMessageJob::dispatch(["message"=>$message, "chat_id"=>$chat_id])->onQueue("sender-message");
    }

    private function sendMessageBot($message)
    {
        $this->sendMessageBotBaseJob($message, $this->chat_id_dev);
        //$this->sendMessageBotBaseJob($message, $this->chat_id_main);
    }

    private function sendMessageDevBot($message)
    {
        $this->sendMessageBotBaseJob($message, $this->chat_id_dev);
    }
}
