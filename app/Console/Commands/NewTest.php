<?php

namespace App\Console\Commands;

use App\Models\Account;
use App\Traits\NewSiteOperationsTrait;
use Illuminate\Console\Command;

class NewTest extends Command
{
    use NewSiteOperationsTrait;

    protected $signature = 'command:new-test {id=0}';

    protected $description = 'Command description';

    private function newSiteAction($account)
    {
        $firstResult = $this->signInFormInfo();
        if (!$firstResult)
            return ["error" => true, 'type' => "unpredictable", "message" => "Problem with accessing the site (make sure the site is working). User: $account->email"];

        $secondResult = $this->signIn($firstResult['cookie'], $firstResult['token'], $account->email, $account->password);

        if (!$secondResult) {
            $this->sendMessageUserBot("Problem with accessing the account (make sure that the login and password match). User: $account->email");
            return ["error" => true, 'type' => "unpredictable", "message" => "Problem with accessing the account (make sure that the login and password match). User: $account->email"];
        }

        $thirdResult = $this->accountPageInfo($secondResult['cookie']);
        if (!$thirdResult || !array_key_exists("appointments", $thirdResult) || count($thirdResult["appointments"]) < 1)
            return ["error" => true, 'type' => "unpredictable", "message" => "Problem with accessing the site (make sure the site is working). User: $account->email"];

        return $thirdResult;

        //return $this->findDateMainAlgorythm($thirdResult, $account);
    }

    public function handle()
    {
        $account_id = $this->argument('id');
        $account = Account::where("id", $account_id)->first();
        if (!$account) return;

        $res = $this->newSiteAction($account);
        var_dump($res);
        return;
    }
}
