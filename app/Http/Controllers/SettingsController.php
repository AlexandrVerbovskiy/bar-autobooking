<?php

namespace App\Http\Controllers;

use App\Models\Proxy;
use App\Models\StaticModel;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller as BaseController;
use Illuminate\Support\Facades\DB;
use \App\Models\Account;


class SettingsController
{
    public function all()
    {
        if (!auth()->check())
            return redirect()->to('/login');
        $static = StaticModel::all();
        $proxy = Proxy::all();
        return view('settings', compact('static', 'proxy'));
    }

    public function save(Request $request)
    {
        if (!auth()->check())
            return redirect()->to('/login');
        foreach ($request->except('_token') as $key => $value) {
            $static = StaticModel::where('id', $key)->first();
            $static->value = $value;
            $static->save();
        }
        return redirect()->to('/settings')->with(["success"=>"Saved successfully"]);
    }

    public function saveProxy(Request $request){

    }
}
