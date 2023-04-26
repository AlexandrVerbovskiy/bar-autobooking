<?php

namespace App\Http\Controllers;

use App\Models\Log;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller as BaseController;
use Illuminate\Support\Facades\DB;
use \App\Models\Account;

class AccountsController
{
    private function generateCity($city)
    {
        return (strtolower($city) != "jerusalem" && strtolower($city) != "Tel Aviv") ? "Tel Aviv" : $city;
    }

    public function all()
    {
        if (!auth()->check())
            return redirect()->to('/login');
        $accounts = DB::table('accounts')->leftJoin("logs", function ($join) {
            $join->on('logs.account_id', '=', 'accounts.id')
                ->whereRaw('logs.created_at = (select max(created_at) from logs where logs.account_id = accounts.id)');
        })
            ->orderByRaw('ISNULL(priority), priority ASC, id ASC')->get(['accounts.*', 'logs.success']);
        return view('accounts', compact('accounts'));
    }

    public function accountInfo(Request $request, $id)
    {
        if (!auth()->check())
            return redirect()->to('/login');

        $account = Account::where(["id" => $id])->first();
        if (!$account) abort(404);

        return view('account-info', ["account" => $account]);
    }

    public function accountEdit(Request $request, $id = null)
    {
        if (!is_null($id)) {
            $account = Account::where(["id" => $id])->first();
            if (!$account) abort(404);
            return view('account-edit', ["account" => $account]);
        } else {
            return view('account-edit');
        }
    }

    public function getAccountLogs(Request $request, $id)
    {
        if (!auth()->check()) return json_encode(["error" => true, "message" => json_encode(auth()->check())]);

        $limit = $_GET['limit'] ?? 20;
        $start = $_GET['start'] ?? 0;
        $order_by = $_GET['order_by'] ?? "id";
        $order_type = $_GET['order_type'] ?? "asc";
        $logs_type = $_GET['logs_type'] ?? "success";

        if ($logs_type == "success") $success = 1;
        else $success = 0;

        $log_query = Log::where("account_id", $id);
        $log_query = $log_query->where("success", $success);
        $log_query = $log_query->orderBy($order_by, $order_type);
        $log_query = $log_query->skip($start);
        $res = $log_query->take($limit)->get();
        return json_encode(["data" => $res, "can_show_more" => count($res) == $limit]);
    }

    public function save(Request $request)
    {
        if (!auth()->check()) return redirect()->to('/login');

        $data = [];
        $data['id'] = $request->input('id');
        $data['email'] = $request->input('email');
        $data['password'] = $request->input('password');
        //$data['city'] = $request->input('city');
        $data['date'] = $request->input('date')??"";

        try {
            $findedByData = Account::where(["email" => $data['email']])->first();

            if ($findedByData && $findedByData['id'] != $data['id']) {
                return redirect()
                    ->back()
                    ->with('error', "An account with the same data was created earlier. His id = " . $findedByData['id'])
                    ->withInput(\Illuminate\Support\Facades\Request::except(''));
            } else if ($findedByData && $findedByData['id'] == $data['id']) {
                if (/*$findedByData["city"] == $data['city'] &&*/ $findedByData["password"] == $data['password'] && $findedByData["date"] == $data['date'])
                    return redirect()
                        ->back()
                        ->withInput(\Illuminate\Support\Facades\Request::except(''));
            }

            $account = Account::firstOrNew(['id' => $data['id']]);
            $account->email = $data['email'];
            $account->password = $data['password'];
            $account->date = $data['date'];
            //$account->city = $this->generateCity($data['city']);
            $account->city = "Tel Aviv";
            $account->save();

            return redirect()->to(url("/account-edit/" . $account["id"]))->with('success', "Account successfully saved");
        } catch (\Exception $e) {
            file_put_contents("log.txt", $e->getMessage());
            return redirect()
                ->back()
                ->with('error', "Something went wrong")
                ->withInput(\Illuminate\Support\Facades\Request::except(''));
        }
    }

    public function rewriteAll(Request $request)
    {

        if (!auth()->check()) return json_encode(["error" => true, "message" => json_encode(auth()->check())]);

        $accounts = json_decode($request->getContent(), true);
        $accounts_to_insert = [];
        foreach ($accounts as $account) {
            //$account["city"] = $this->generateCity($account['city']);
            $account["city"] = "Tel Aviv";
            $accounts_to_insert[] = $account;
        }

        try {
            Account::truncate();
            Account::insert($accounts_to_insert);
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

    public function changeAlgorythmType(Request $request)
    {
        if (!auth()->check()) return json_encode(["error" => true, "message" => "Something went wrong"]);
        $data = json_decode($request->getContent(), true);

        try {
            $account = Account::where(['id' => $data['id']])->first();
            if (!$account) return json_encode(["error" => true, "message" => "Account not found"]);

            $account->booked = !$account->booked;
            $account->save();
            return json_encode(["error" => false, "message" => "Account algorithm changed success", "status" => $account->booked]);
        } catch (\Exception $e) {
            file_put_contents("log.txt", $e->getMessage());
            return json_encode(["error" => true, "message" => "Something went wrong"]);
        }
    }

    public function changeAvoid(Request $request)
    {
        if (!auth()->check()) return json_encode(["error" => true, "message" => "Something went wrong"]);
        $data = json_decode($request->getContent(), true);

        try {
            $account = Account::where(['id' => $data['id']])->first();
            if (!$account) return json_encode(["error" => true, "message" => "Account not found"]);
            $account->avoid = !$account->avoid;
            $account->save();

            $message = "Account showed successfully";
            if ($account->avoid) $message = "Account hidden successfully";
            return json_encode(["error" => false, "message" => $message, "status" => $account->avoid]);
        } catch (\Exception $e) {
            file_put_contents("log.txt", $e->getMessage());
            return json_encode(["error" => true, "message" => "Something went wrong"]);
        }
    }

    public function changePriority(Request $request)
    {
        if (!auth()->check()) return json_encode(["error" => true, "message" => "Something went wrong"]);
        $data = json_decode($request->getContent(), true);

        try {
            $account = Account::where(['id' => $data['id']])->first();
            if (!$account) return json_encode(["error" => true, "message" => "Account not found"]);

            if ($data['priority'] !== null && (!is_numeric($data['priority']) || $data['priority'] < 1))
                return json_encode(["error" => true, "message" => "Invalid priority value"]);

            $account->priority = $data['priority'];
            $account->save();

            $message = "Account priority changed successfully";
            return json_encode(["error" => false, "message" => $message]);
        } catch (\Exception $e) {
            file_put_contents("log.txt", $e->getMessage());
            return json_encode(["error" => true, "message" => "Something went wrong", "full_message" => $e->getMessage()]);
        }
    }
}
