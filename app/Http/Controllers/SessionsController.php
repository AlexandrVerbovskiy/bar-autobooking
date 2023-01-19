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
        if (auth()->attempt(request(['email', 'password'])) == false) {
            return back()->withErrors(json_encode(User::where(request(['email', 'password']))->first()));
            return back()->withErrors([
                'message' => 'The email or password is incorrect, please try again'
            ]);
        }

        return redirect()->to('/accounts');
    }

    public function destroy()
    {
        if (!auth()->check()) return redirect()->to('/login');
        auth()->logout();

        return redirect()->to('/login');
    }
}
