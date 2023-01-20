<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;

class TestCommand extends Command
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

    /**
     * Execute the console command.
     *
     * @return int
     */
    public function handle()
    {
       /* $curl = curl_init();

        curl_setopt_array($curl, array(
            CURLOPT_URL => 'https://ais.usvisa-info.com/en-il/niv/users/sign_in',
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_ENCODING => '',
            CURLOPT_MAXREDIRS => 10,
            CURLOPT_TIMEOUT => 0,
            CURLOPT_FOLLOWLOCATION => true,
            CURLOPT_HTTP_VERSION => CURL_HTTP_VERSION_1_1,
            CURLOPT_CUSTOMREQUEST => 'POST',
            CURLOPT_POSTFIELDS => 'utf8=%E2%9C%93&user%5Bemail%5D=Omerkahana15%40gmail.com&user%5Bpassword%5D=0544347444&commit=Sign%20In&policy_confirmed=1',
            CURLOPT_HTTPHEADER => array(
                'Content-Type: application/x-www-form-urlencoded; charset=UTF-8',
            ),
            CURLOPT_HEADER => 1
        ));

        $response = curl_exec($curl);

        curl_close($curl);

        preg_match_all('/^Set-Cookie:\s*([^;]*)/mi', $response, $matches);
        $cookies = array();
        foreach ($matches[1] as $item) {
            parse_str($item, $cookie);
            $cookies = array_merge($cookies, $cookie);
        }
        var_dump($cookies);

        echo $response;*/

        $curl = curl_init();
        curl_setopt_array($curl, array(
            CURLOPT_URL => 'https://ais.usvisa-info.com/en-il/niv',
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_ENCODING => '',
            CURLOPT_MAXREDIRS => 10,
            CURLOPT_TIMEOUT => 0,
            CURLOPT_FOLLOWLOCATION => true,
            CURLOPT_HTTP_VERSION => CURL_HTTP_VERSION_1_1,
            CURLOPT_CUSTOMREQUEST => 'POST',
            CURLOPT_HTTPHEADER => array(
                'Content-Type: application/x-www-form-urlencoded; charset=UTF-8',
            ),
            CURLOPT_HEADER => 1
        ));

        $response = curl_exec($curl);

        curl_close($curl);
        var_dump($response);
    }
}
