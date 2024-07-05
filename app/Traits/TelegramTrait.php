<?php

namespace App\Traits;

use App\Jobs\SearcherJob;
use App\Jobs\SenderMessageJob;
use GuzzleHttp\Client;

trait TelegramTrait
{
   // private $user_chats = [];
    private $user_chats = [/*'-1001530246231', '-934217616', '-1001869160894',*/ '-1001858802083', '-4222047058'];
    private $dev_chats = ["-1001716757706"];
//    private $dev_chats = [];
    private $dev_notification_chats = ["-998519040"];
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
        SenderMessageJob::dispatch(["message" => $message, "chat_id" => $chat_id])->onQueue("sender-message");
    }

    private function sendMessageBot($message)
    {
        foreach ($this->user_chats as $chat) $this->sendMessageBotBaseJob($message, $chat);
        foreach ($this->dev_chats as $chat) $this->sendMessageBotBaseJob($message, $chat);
    }

    private function sendMessageDevBot($message)
    {
        foreach ($this->dev_chats as $chat) $this->sendMessageBotBaseJob($message, $chat);
    }

    private function sendImportantMessageDevBot($message)
    {
        foreach ($this->dev_notification_chats as $chat) $this->sendMessageBotBaseJob($message, $chat);
    }
}
