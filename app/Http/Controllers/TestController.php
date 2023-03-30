<?php

namespace App\Http\Controllers;

use App\Models\Account;

class TestController
{
    public function test()
    {
        return view("test", ["accounts"=>Account::all()]);
    }
}
