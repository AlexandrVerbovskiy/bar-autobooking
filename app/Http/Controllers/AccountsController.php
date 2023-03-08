<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Routing\Controller as BaseController;
use Illuminate\Support\Facades\DB;
use \App\Models\Account;

class AccountsController
{
    public function all()
    {
        if (!auth()->check())
            return redirect()->to('/login');
        $accounts = DB::table('accounts')->orderByRaw('ISNULL(priority), priority ASC')->get();
        return view('accounts', compact('accounts'));
    }

    public function save(Request $request)
    {
        if (!auth()->check()) return json_encode(["error" => true, "message" => json_encode(auth()->check())]);

        $data = json_decode($request->getContent(), true);
        try {
            $findedByData = Account::where(["email" => $data['email'], "password" => $data['password'], "date" => $data['date']])->first();
            if ($findedByData && $findedByData['id'] != $data['id']) {
                return json_encode(["error" => true, "message" => "An account with the same data was created earlier. His id = " . $findedByData['id']]);
            } else if ($findedByData && $findedByData['id'] == $data['id']) {
                return json_encode(["error" => false, "message" => ""]);
            }

            $account = Account::firstOrNew(['id' => $data['id']]);
            $account->email = $data['email'];
            $account->password = $data['password'];
            $account->date = $data['date'];
            $account->save();

            return json_encode(["error" => false, "message" => "Account successfully saved", 'data' => $account]);
        } catch (\Exception $e) {
            file_put_contents("log.txt", $e->getMessage());
            return json_encode(["error" => true, "message" => "Something went wrong"]);
        }
    }

    public function rewriteAll(Request $request)
    {

        if (!auth()->check()) return json_encode(["error" => true, "message" => json_encode(auth()->check())]);

        $accounts = json_decode($request->getContent(), true);

        try {
            Account::truncate();
            Account::insert($accounts);
            $new_accounts = DB::table('accounts')->orderByRaw('ISNULL(priority), priority ASC')->get();
            return json_encode(["error" => false, "message" => "Account successfully saved", 'data' => $new_accounts]);
        } catch (\Exception $e) {
            file_put_contents("log.txt", $e->getMessage());
            return json_encode(["error" => true, "message" => $e->getMessage()]);
        }
    }

    public function delete(Request $request)
    {
        if (!auth()->check()) return json_encode(["error" => true, "message" => "Something went wrong"]);

        $data = json_decode($request->getContent(), true);

        try {
            $account = Account::where(['id' => $data['id']])->first();
            if (!$account) {
                return json_encode(["error" => true, "message" => "Account not found"]);
            }
            $account->delete();
            return json_encode(["error" => false, "message" => "Account deleted successfully"]);
        } catch (\Exception $e) {
            file_put_contents("log.txt", $e->getMessage());
            return json_encode(["error" => true, "message" => "Something went wrong"]);
        }
    }

    public function changeAlgorythmType(Request $request){
        if (!auth()->check()) return json_encode(["error" => true, "message" => "Something went wrong"]);
        $data = json_decode($request->getContent(), true);

        try {
            $account = Account::where(['id' => $data['id']])->first();
            if (!$account) {
                return json_encode(["error" => true, "message" => "Account not found"]);
            }
            $account->booked=!$account->booked;
            $account->save();
            return json_encode(["error" => false, "message" => "Account algorithm changed success", "status"=>$account->booked]);
        } catch (\Exception $e) {
            file_put_contents("log.txt", $e->getMessage());
            return json_encode(["error" => true, "message" => "Something went wrong"]);
        }
    }

    public function changeAvoid(Request $request){
        if (!auth()->check()) return json_encode(["error" => true, "message" => "Something went wrong"]);
        $data = json_decode($request->getContent(), true);

        try {
            $account = Account::where(['id' => $data['id']])->first();
            if (!$account) return json_encode(["error" => true, "message" => "Account not found"]);
            $account->avoid=$data['status'];
            $account->save();

            $message = "Account showed successfully";
            if($data['status'])$message = "Account hidden successfully";
            return json_encode(["error" => false, "message" => $message]);
        } catch (\Exception $e) {
            file_put_contents("log.txt", $e->getMessage());
            return json_encode(["error" => true, "message" => "Something went wrong"]);
        }
    }

    public function changePriority(Request $request){
        if (!auth()->check()) return json_encode(["error" => true, "message" => "Something went wrong"]);
        $data = json_decode($request->getContent(), true);

        try {
            $account = Account::where(['id' => $data['id']])->first();
            if (!$account) return json_encode(["error" => true, "message" => "Account not found"]);

            if($data['priority'] !== null && (!is_numeric($data['priority']) || $data['priority'] < 1))
                return json_encode(["error" => true, "message" => "Invalid priority value"]);

            $account->priority=$data['priority'];
            $account->save();

            $message = "Account priority changed successfully";
            return json_encode(["error" => false, "message" => $message]);
        } catch (\Exception $e) {
            file_put_contents("log.txt", $e->getMessage());
            return json_encode(["error" => true, "message" => "Something went wrong", "full_message"=>$e->getMessage()]);
        }
    }
}
