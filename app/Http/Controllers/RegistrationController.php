<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\User;

class RegistrationController extends Controller
{
    public function create()
    {
        if (auth()->check()) return redirect()->to('/accounts');
        return view('registration');
    }

    public function store()
    {
        if (auth()->check()) return redirect()->to('/accounts');

        $this->validate(request(), [
            'email' => 'required|email',
            'password' => 'required|confirmed|min:8',
            'name'=> 'required',
        ]);

        User::create(request(['name', 'email', 'password']));

        return redirect()->to('/accounts')->with(["success"=>"Register successfully"]);
    }
}
