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
}
