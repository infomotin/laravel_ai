<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use App\Models\User;
use Illuminate\Support\Facades\Mail;

class AdminController extends Controller
{
    //adminLogout
    public function adminLogout(Request $request){
        Auth::guard('web')->logout();

        $request->session()->invalidate();

        $request->session()->regenerateToken();

        return redirect('/');
    }

    //adminLogin
    public function adminLogin(Request $request){
        $credentials = $request->only('email', 'password');

       if(Auth::attempt($credentials)){
           $user = Auth::user();
           $verifiedCode = rand(100000, 999999);
           session(['verification_code' => $verifiedCode, 'user_id' => $user->id]);
           Mail::to($user->email)->send(new \App\Mail\VerificationCodeMail($verifiedCode));
           Auth::logout();
           return redirect()->route('custom.verify.form')->with('success', 'Verification code sent to your email. Please verify to login.');
       }

       return redirect()->back()->withErrors(['email' => 'Invalid credentials.'])->withInput();
    }

    //showVerificationForm
    public function showVerificationForm(){
        return view('auth.custom_verify');
    }
    //verifyLogin
    public function verifyLogin(Request $request){
        $request->validate([
            'verification_code' => 'required|digits:6',
        ]);

        $verificationCode = session('verification_code');
        $userId = session('user_id');

        if ($request->input('verification_code') == $verificationCode) {
            $user = User::find($userId);
            Auth::login($user);
            // Clear verification data from session
            $request->session()->forget(['verification_code', 'user_id']);
            // Redirect to intended page or dashboard
            return redirect()->intended('/dashboard');
            // return redirect()->route('dashboard')->with('success', 'Verification successful. You are now logged in.');
        } else {
            return redirect()->back()->withErrors(['verification_code' => 'Invalid verification code.'])->withInput();
        }
    }
}
