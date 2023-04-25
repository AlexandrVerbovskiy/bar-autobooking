<?php

namespace App\Http\Controllers;

use App\Models\User;

class SessionsController
{
    public function create()
    {
        if (auth()->check()) return redirect()->to('/accounts');
        return view('login');
    }

    public function store()
    {
        if (auth()->check()) return redirect()->to('/accounts');

        if (auth()->attempt(request(['email', 'password']), request('remember')) == false) {
            return back()->withErrors([
                'message' => 'The email or password is incorrect, please try again'
            ]);
        }

        return redirect()->to('/accounts')->with(["success"=>"Login successfully"]);
    }

    public function destroy()
    {
        if (!auth()->check()) return redirect()->to('/login');
        auth()->logout();

        return redirect()->to('/login');
    }
}
