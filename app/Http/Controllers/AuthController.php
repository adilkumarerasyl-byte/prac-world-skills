<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class AuthController extends Controller
{
    public function showLogin()
    {
        if (session()->has('organizer_id')) {
            return redirect()->route('events.index');
        }

        return view('auth.login');
    }

    public function login(Request $request)
    {
        $request->validate([
            'email' => 'required|email',
            'password' => 'required',
        ]);

        $organizer = DB::table('organizers')
            ->where('email', $request->email)
            ->first();

        $hash = $organizer->password_hash ?? $organizer->password ?? null;

        if (!$organizer || !$hash || !Hash::check($request->password, $hash)) {
            return back()
                ->withInput($request->only('email'))
                ->withErrors(['login' => 'Email or password not correct']);
        }

        $request->session()->regenerate();
        session([
            'organizer_id' => $organizer->id,
            'organizer_name' => $organizer->name,
        ]);

        return redirect()->route('events.index');
    }

    public function logout(Request $request)
    {
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login');
    }
}