<?php

namespace App\Console\Commands;

use App\Models\Proxy;
use App\Traits\HelperTrait;
use App\Traits\SiteOperationsTrait;
use App\Traits\TelegramTrait;
use GuzzleHttp\Client;
use GuzzleHttp\Cookie\CookieJar;
use Illuminate\Console\Command;

class ProxyChecker extends Command
{
    use SiteOperationsTrait;
    use TelegramTrait;

    protected $signature = 'command:check-proxy';

    public function handle()
    {
        $max_count_blocked = 4;
        $proxy = Proxy::whereRaw("count_blocked < $max_count_blocked AND count_blocked >0 AND hidden = 1")->get();
        $all_proxy_count = Proxy::all()->count();
        $prev_count = Proxy::whereRaw("count_blocked >= $max_count_blocked AND hidden = 1")->count();

        $unblocked_ids = [];
        $increment_count_blocked_ids = [];
        $totaly_blocked_ids = [];

        foreach ($proxy as $elem) {
            try {
                $headers = [];
                $headers['User-Agent'] = $this->userAgent;
                $cookieJar = new CookieJar();
                $send_data = ['headers' => $headers, 'cookies' => $cookieJar];
                $send_data['timeout'] = 10;

                $auth = $elem->login . ":" . $elem->password;
                $ip = $elem->address;
                $send_data["proxy"] = "http://$auth@$ip";

                $client = new Client();
                $response = $client->request("get", $this->site_link . '/en-il/niv/users/sign_in', $send_data);

                if (!$response) {
                    if ($elem->count_blocked == $max_count_blocked - 1) $totaly_blocked_ids[] = $elem->id;
                    $increment_count_blocked_ids[] = $elem->id;
                } else {
                    $unblocked_ids[] = $elem->id;
                }
            } catch (\Exception $exception) {
                if ($elem->count_blocked == $max_count_blocked - 1) $totaly_blocked_ids[] = $elem->id;
                $increment_count_blocked_ids[] = $elem->id;
            }
        }

        Proxy::whereIn('id', $increment_count_blocked_ids)->increment('count_blocked');
        Proxy::whereIn('id', $unblocked_ids)->update(['count_blocked' => 0, 'hidden' => false]);

        $new_count = count($totaly_blocked_ids);

        if ($prev_count + $new_count >= ($all_proxy_count / 2) && $prev_count < ($all_proxy_count / 2)) {
            $this->sendMessageBot("Error! 50% of your proxies are inactive due to errors");
        }

        return Command::SUCCESS;
    }
}
