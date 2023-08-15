<?php

namespace App\Http\Controllers;

use App\Models\LastLog;
use App\Traits\HelperTrait;
use App\Traits\SiteOperationsTrait;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use \App\Models\Account;

class AccountsController
{
    use SiteOperationsTrait;
    use HelperTrait;

    private function highestPriority()
    {
        $highest_priority_account = Account::orderBy('priority', 'desc')->first();
        return ($highest_priority_account->priority ?? 0);
    }

    public function all()
    {
        if (!auth()->check())
            return redirect()->to('/login');

        $paginate_count = $_GET["count"] ?? 50;
        $paginate_search = $_GET["search"] ?? "";

        $accounts = DB::table('accounts')->leftJoin("last_logs", "accounts.id", "=", "last_logs.account_id")
            ->where("accounts.email", "like", "%$paginate_search%")
            ->orderByRaw('ISNULL(priority), priority ASC, id ASC')->paginate($paginate_count, ['accounts.*', 'last_logs.success']);

        return view('accounts', ['accounts' => $accounts, "count" => $paginate_count, "search" => $paginate_search]);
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

    public function save(Request $request)
    {
        if (!auth()->check()) return redirect()->to('/login');

        $data = [];
        $data['id'] = $request->input('id');
        $data['email'] = $request->input('email');
        $data['password'] = $request->input('password');
        $data['city'] = $request->input('city');
        $data['date'] = $request->input('date') ?? "";

        try {
            $findedByData = Account::where(["email" => $data['email']])->first();

            if ($findedByData && $findedByData['id'] != $data['id']) {
                return redirect()
                    ->back()
                    ->with('error', "An account with the same data was created earlier. His id = " . $findedByData['id'])
                    ->withInput(\Illuminate\Support\Facades\Request::except(''));
            } else if ($findedByData && $findedByData['id'] == $data['id']) {
                if ($findedByData["city"] == $data['city'] && $findedByData["password"] == $data['password'] && $findedByData["date"] == $data['date'])
                    return redirect()
                        ->back()
                        ->withInput(\Illuminate\Support\Facades\Request::except(''));
            }

            $account = Account::firstOrNew(['id' => $data['id']]);
            $account->email = $data['email'];
            $account->password = $data['password'];

            if (!is_null($data['id']) && $account->date != $data['date'])
                $this->sendMessageDevBot("Date changed for account with id = " . $account->id . " from " . $account->date . " to " . $data['date']);

            if (is_null($data['id'])) $account->priority = $this->highestPriority() + 1;

            $account->date = $data['date'];
            $account->city = $data['city'] ?? null;
            $account->save();

            return redirect()->to(url("/account-edit/" . $account["id"]))->with('success', "Account successfully saved");
        } catch (\Exception $e) {
            return redirect()
                ->back()
                ->with('error', $e->getMessage())
                ->withInput(\Illuminate\Support\Facades\Request::except(''));
        }
    }

    public function multyInsert()
    {
        return view("accounts-file-insert");
    }

    public function exportAccounts()
    {
        if (!auth()->check()) return json_encode(["error" => true, "message" => json_encode(auth()->check())]);
        $accounts = Account::all();
        $data = [];
        foreach ($accounts as $account) {
            $new_elem = [];
            $new_elem["email"] = $account->email;
            $new_elem["password"] = $account->password;
            $new_elem["date"] = $account->date;
            $data[] = $new_elem;
        }
        return json_encode(["error" => false, "data" => $data]);
    }

    public function addAll(Request $request)
    {

        if (!auth()->check()) return json_encode(["error" => true, "message" => json_encode(auth()->check())]);

        $accounts = json_decode($request->getContent(), true);
        try {
            $new_accounts_emails = [];
            $highest_priority = $this->highestPriority();

            foreach ($accounts as $key => $account) {
                $accounts[$key]["priority"] = $highest_priority + $key + 1;
                $accounts[$key]['created_at'] = now();
                $accounts[$key]['updated_at'] = now();
                $new_accounts_emails[] = $account["email"];
            }

            $duplicated_accounts = Account::whereIn("email", $new_accounts_emails)->get();
            if ($duplicated_accounts->count() > 0) return json_encode(["error" => true, "message" => "Account " . $duplicated_accounts->first()->email . " was added before"]);

            Account::insert($accounts);
            $new_accounts = DB::table('accounts')->orderByRaw('ISNULL(priority), priority ASC')->get();
            return json_encode(["error" => false, "message" => "Account successfully saved", 'data' => $new_accounts]);
        } catch (\Exception $e) {
            return json_encode(["error" => true, "message" => $e->getMessage()]);
        }
    }

    public function rewriteAll(Request $request)
    {
        if (!auth()->check()) return json_encode(["error" => true, "message" => json_encode(auth()->check())]);

        $accounts = json_decode($request->getContent(), true);
        try {
            Account::truncate();
            LastLog::truncate();
            
            foreach ($accounts as $key => $account) {
                $accounts[$key]["priority"] = $key + 1;
                $accounts[$key]['created_at'] = now();
                $accounts[$key]['updated_at'] = now();
            }

            Account::insert($accounts);
            $new_accounts = DB::table('accounts')->orderByRaw('ISNULL(priority), priority ASC')->get();
            return json_encode(["error" => false, "message" => "Account successfully saved", 'data' => $new_accounts]);
        } catch (\Exception $e) {
            return json_encode(["error" => true, "message" => $e->getMessage()]);
        }
    }

    public function delete(Request $request)
    {
        if (!auth()->check()) return json_encode(["error" => true, "message" => "Something went wrong"]);

        $data = json_decode($request->getContent(), true);

        try {
            $account = Account::where(['id' => $data['id']])->first();
            $priority = $account->priority;

            if ($priority) Account::where("priority", ">", $priority)->update(['priority' => DB::raw('priority - 1')]);
            if (!$account) return json_encode(["error" => true, "message" => "Account not found"]);

            $account->delete();
            return json_encode(["error" => false, "message" => "Account deleted successfully"]);
        } catch (\Exception $e) {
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

            $prev_type = $account->booked ? "Notification" : "Booking";
            $new_type = $account->booked ? "Booking" : "Notification";
            $this->sendMessageDevBot("Algorithm for account with id = " . $account->id . " from " . $prev_type . " to " . $new_type);

            $account->booked = !$account->booked;
            $account->save();
            return json_encode(["error" => false, "message" => "Account algorithm changed success", "status" => $account->booked]);
        } catch (\Exception $e) {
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

            $type = !$account->avoid ? "hidden" : "shown";
            $this->sendMessageDevBot("Account with id = " . $account->id . " was " . $type . " for normal queue");

            $account->avoid = !$account->avoid;
            $account->save();

            $message = "Account showed successfully";
            if ($account->avoid) $message = "Account hidden successfully";
            return json_encode(["error" => false, "message" => $message, "status" => $account->avoid]);
        } catch (\Exception $e) {
            return json_encode(["error" => true, "message" => "Something went wrong"]);
        }
    }

    public function changePriority(Request $request)
    {
        if (!auth()->check()) return json_encode(["error" => true, "message" => "Something went wrong"]);
        $data = json_decode($request->getContent(), true);

        $account = Account::where(['id' => $data['id']])->first();

        if (!$account) return json_encode(["error" => true, "message" => "Account not found"]);

        $prev_priority = $account->priority;
        $new_priority = $data['priority'];
        $highest_priority = $this->highestPriority();

        if ($new_priority < $highest_priority) {
            $account->priority = $new_priority;
            if ($new_priority < $prev_priority) {
                Account::where("priority", "<", $prev_priority)->where("priority", ">=", $new_priority)->update(['priority' => DB::raw('priority + 1')]);
            } else {
                Account::where("priority", ">", $prev_priority)->where("priority", "<=", $new_priority)->update(['priority' => DB::raw('priority - 1')]);
            }
        } else {
            $account->priority = $highest_priority;
            Account::where("priority", ">", $prev_priority)->where("priority", "<=", $highest_priority)->update(['priority' => DB::raw('priority - 1')]);
        }

        $page = intval($new_priority / 50) + 1;
        $account->save();
        return json_encode(["error" => false, "page" => $page, "message" => "Priority changed success"]);
    }

    public function changeCity(Request $request)
    {
        if (!auth()->check()) return json_encode(["error" => true, "message" => "Something went wrong"]);
        $data = json_decode($request->getContent(), true);

        try {
            $account = Account::where(['id' => $data['id']])->first();
            if (!$account) return json_encode(["error" => true, "message" => "Account not found"]);
            $account->city = strlen($data['city']) < 1 ? null : $data['city'];
            $account->save();

            $message = "Account target city changed successfully";
            return json_encode(["error" => false, "message" => $message]);
        } catch (\Exception $e) {
            return json_encode(["error" => true, "message" => "Something went wrong", "full_message" => $e->getMessage()]);
        }
    }

    public function changeDuration(Request $request)
    {
        if (!auth()->check()) return json_encode(["error" => true, "message" => "Something went wrong"]);
        $data = json_decode($request->getContent(), true);

        try {
            $account = Account::where(['id' => $data['id']])->first();
            if (!$account) return json_encode(["error" => true, "message" => "Account not found"]);
            $type = $data['type'];

            if ($type == "normal") {
                $account->normal_mode_duration_hours = $data['duration'];
            } else if ($type == "turbo") {
                $account->turbo_mode_duration_hours = $data['duration'];
            }

            $account->save();
            $message = "Account $type duration changed successfully";
            return json_encode(["error" => false, "message" => $message]);
        } catch (\Exception $e) {
            return json_encode(["error" => true, "message" => "Something went wrong", "full_message" => $e->getMessage()]);
        }
    }

    public function resetScheduleType(Request $request)
    {
        if (!auth()->check()) return json_encode(["error" => true, "message" => "Something went wrong"]);
        $data = json_decode($request->getContent(), true);

        try {
            $account = Account::where(['id' => $data['id']])->first();
            $type = $data['type'] ?? 1;
            if (!$account) {
                var_dump("Account not found");
                return json_encode(["error" => true, "message" => "Account not found"]);
            }

            $sign_in_form_res = $this->signInFormInfo();
            $sign_in_res = $this->signIn($sign_in_form_res["cookie"], $sign_in_form_res["token"], $account->email, $account->password);
            $account_info = $this->accountPageInfo($sign_in_res["cookie"]);

            $reschedule_appointments = [];
            foreach ($account_info["appointments"] as $appointment) {
                if ($appointment["schedule_type"] == "reschedule") {
                    $reschedule_appointments[] = $appointment;
                }
            }


            if (count($reschedule_appointments) < 1) {
                return json_encode(["error" => true, "message" => "Reset schedule type not found for this account"]);
            }

            foreach ($reschedule_appointments as $appointment) {
                $continue_res = $this->rescheduleResetContinueAction($account_info["cookie"], $appointment["link"]);
                if ($continue_res) {
                    $this->rescheduleResetAction($continue_res["cookie"], $continue_res["link"], $continue_res["token"]);
                } else {
                    return json_encode(["error" => true, "message" => "Reset schedule type not found for this account"]);
                }
                if ($type == 1) break;
            }

            $account->schedule_type = "schedule";
            $account->save();
            return json_encode(["error" => false, "message" => "Schedule type reset successfully"]);
        } catch (\Exception $e) {
            return json_encode(["error" => true, $e->getMessage()]);
        }
    }

    public $account = null;

    public function getAccountAppointments(Request $request)
    {
        if (!auth()->check()) return json_encode(["error" => true, "message" => "Something went wrong"]);
        $data = json_decode($request->getContent(), true);
        $account_id = $data["id"];

        try {
            $account = Account::where("id", $account_id)->first();
            if (!$account) return json_encode(["error" => false, "message" => "Account was not found"]);

            $this->account = $account;
            $sign_in_form_res = $this->signInFormInfo();
            $sign_in_res = $this->signIn($sign_in_form_res["cookie"], $sign_in_form_res["token"], $account->email, $account->password);
            $account_info = $this->accountPageInfo($sign_in_res["cookie"]);

            $appointments_info = $account_info["appointments"];
            $reschedule_appointment_dates = [];

            foreach ($appointments_info as $appointment) {
                if ($appointment["schedule_type"] == "reschedule") $reschedule_appointment_dates[] = $appointment["appointment_time"];
            }

            return json_encode(["error" => false, "dates" => $reschedule_appointment_dates]);
        } catch (\Exception $e) {
            var_dump($e);
            return json_encode(["error" => true, "message" => $e->getMessage()]);
        }
    }
}
