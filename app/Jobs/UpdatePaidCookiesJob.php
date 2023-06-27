<?php

namespace App\Jobs;

use App\Models\ControllerTask;
use App\Models\GlobalValue;
use App\Models\Proxy;
use App\Traits\HelperTrait;
use App\Traits\SearchDateTrait;
use App\Traits\TelegramTrait;
use DateTime;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;

class UpdatePaidCookiesJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;
    use SearchDateTrait;

    /**
     * Create a new job instance.
     *
     * @return void
     */
    public function __construct($data)
    {

    }

    /**
     * Execute the job.
     *
     * @return void
     */
    public function handle()
    {

    }
}
