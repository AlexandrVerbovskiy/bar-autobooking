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
        return redirect()->to('/settings')->with(["success" => "Saved successfully"]);
    }

    public function saveProxy(Request $request)
    {
        $data = json_decode($request->getContent(), true);
        $proxy_ids = [];

        try {
            foreach ($data as $elem) {
                if (array_key_exists("id", $elem)) {
                    $proxy = Proxy::where("id", $elem["id"])->first();
                    $proxy->login = $elem['login'];
                    $proxy->password = $elem['password'];
                    $proxy->address = $elem['address'];
                    $proxy->hidden = $elem['hidden'] ?? false;
                    if (!$elem['hidden']) $proxy->count_blocked = 0;
                    $proxy->save();
                    $proxy_ids[] = $proxy->id;
                } else {
                    $proxy = Proxy::create($elem);
                    $proxy_ids[] = $proxy->id;
                }
            }

            Proxy::whereNotIn("id", $proxy_ids)->delete();

            session()->flash('success', 'Saved successfully');
            return json_encode(["error" => false, "message" => "Saved successfully"]);
        } catch (\Exception $e) {
            return json_encode(["error" => true, "message" => $e->getMessage()]);
        }
    }
}
