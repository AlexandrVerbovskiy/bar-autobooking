<?php

namespace App\Jobs;

use App\Models\ControllerTask;
use App\Models\GlobalValue;
use App\Models\Proxy;
use App\Traits\HelperTrait;
use App\Traits\TelegramTrait;
use DateTime;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;

class SenderMessageJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    use TelegramTrait;

    private $message = null;
    private $chat_id = null;

    /**
     * Create a new job instance.
     *
     * @return void
     */
    public function __construct($data)
    {
        $this->message = $data["message"];
        $this->chat_id = $data["chat_id"];
    }

    /**
     * Execute the job.
     *
     * @return void
     */
    public function handle()
    {
        $sleep_microseconds = 1000000;
        if(!is_null($this->message) && !is_null($this->chat_id)) {
            $this->sendMessageBotBase($this->message, $this->chat_id);
            usleep($sleep_microseconds);
        }
    }
}
