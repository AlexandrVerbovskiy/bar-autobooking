<?php

namespace App\Console\Commands;

use App\Jobs\CheckerBookedDateJob;
use App\Jobs\SearcherJob;
use App\Jobs\TestJob;
use App\Models\Account;
use App\Traits\SearchDateTrait;
use GuzzleHttp\Client;
use GuzzleHttp\Cookie\CookieJar;
use Illuminate\Console\Command;
use Symfony\Component\DomCrawler\Crawler;

class Test extends Command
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

    private $site_link = "https://ais.usvisa-info.com";
    private $userAgent = "User-Agent: Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/109.0.0.0 Safari/537.36";

    //use SearchDateTrait;

    private function curlGet($url, $cookie = null, $token = null)
    {
        $headers = [];
        $headers['User-Agent'] = $this->userAgent;
        $cookieJar = new CookieJar();
        if (isset($cookie)) $cookieJar = $cookie;
        if (isset($token)) {
            $headers["X-CSRF-Token"] = $token;
            $headers["X-Requested-With"] = 'XMLHttpRequest';
        }
        if (isset($token)) $headers["X-CSRF-Token"] = $token;

        $client = new Client();

        $response = $client->request('get', $url, [
            'headers' => $headers,
            'cookies' => $cookieJar/*,
            "proxy" => "http://$this->proxyAuth@$this->proxy"*/
        ]);

        if ($response) {
            $body = (string)$response->getBody()->getContents();
            return ['cookie' => $cookieJar, 'body' => $body];
        } else {
            return $response;
        }
    }

    /**
     * Execute the console command.
     *
     * @return int
     */
    public function handle()
    {
        try {
            $response = $this->curlGet('https://ais.usvisa-info.com/en-il/niv/users/sign_in');
            if ($response) {
                $crawler = new Crawler($response['body']);
                $token = $crawler->filter('meta[name="csrf-token"]')->attr('content');
                var_dump($token);
            } else {
                var_dump("error");
            }
        }catch(\Exception $e){
            var_dump($e->getMessage());
        }

        return Command::SUCCESS;
    }
}
