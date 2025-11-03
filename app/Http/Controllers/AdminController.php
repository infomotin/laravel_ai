<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use App\Models\User;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Hash;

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
    //adminProfile
    public function adminProfile(){
        $user = Auth::user();
        return view('admin.admin_profile', compact('user'));
    }
    //adminProfileUpdate
    public function adminProfileUpdate(Request $request){
        $userId = $request->input('id');
        $user = User::find($userId);
        //if file has profile_picture
        if($request->hasFile('profile_picture')){
            $file = $request->file('profile_picture');
            @unlink(public_path('upload/admin_images/'.$user->profile_picture));
            $filename = date('YmdHi').$file->getClientOriginalName();
            $file->move(public_path('upload/admin_images'), $filename);
            $user->profile_picture = $filename;
        }


        $user->first_name = $request->input('first_name');
        $user->last_name = $request->input('last_name');
        $user->email = $request->input('email');
        $user->phone = $request->input('phone');
        $user->address = $request->input('address');
        $user->city = $request->input('city');
        $user->state = $request->input('state');
        $user->country = $request->input('country');
        $user->zip_code = $request->input('zip_code');
        $user->save();
        return redirect()->route('admin.profile')->with('success', 'Profile updated successfully.');
    }
    //adminChangePassword
    public function adminChangePassword(Request $request){
        // dd('here');
        $request->validate([
            'old_password' => 'required',
            'new_password' => 'required|min:6|confirmed',
        ]);

        $user = Auth::user();
        if (Hash::check($request->input('old_password'), $user->password)) {
            $user->password = Hash::make($request->input('new_password'));
            $user->save();
            return redirect()->route('admin.profile')->with('success', 'Password changed successfully.');
        } else {
            return redirect()->back()->withErrors(['old_password' => 'Old password does not match.'])->withInput();
        }
    }
}
