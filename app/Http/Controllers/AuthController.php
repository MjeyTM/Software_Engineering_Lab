<?php

namespace App\Http\Controllers;

use App\Support\Audit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\ValidationException;

class AuthController extends Controller
{
    public const DEMO_ACCOUNTS = [
        'reception' => 'پذیرش',
        'doctor' => 'پزشک',
        'nurse' => 'پرستار',
        'lab' => 'ثبت آزمایش',
        'reviewer' => 'تأیید آزمایش',
        'imaging' => 'تصویربرداری',
        'pharmacy' => 'داروخانه',
        'finance' => 'امور مالی',
        'manager' => 'مدیر بیمارستان',
        'admin' => 'مدیر سامانه',
    ];

    public function show(Request $request)
    {
        $account = $request->query('account');
        $email = is_string($account) && isset(self::DEMO_ACCOUNTS[$account]) ? $account.'@his.test' : '';

        return view('auth.login', ['accounts' => self::DEMO_ACCOUNTS, 'email' => $email]);
    }

    public function login(Request $request)
    {
        $credentials = $request->validate([
            'email' => ['required', 'email', 'max:255'],
            'password' => ['required', 'string', 'max:255'],
        ]);
        $credentials['email'] = mb_strtolower($credentials['email']);
        $key = 'login:'.$request->ip().':'.$credentials['email'];

        if (RateLimiter::tooManyAttempts($key, 6)) {
            throw ValidationException::withMessages(['email' => 'تلاش‌های ورود بیش از حد است. یک دقیقه دیگر دوباره امتحان کنید.']);
        }

        if (! Auth::attempt($credentials + ['active' => true])) {
            RateLimiter::hit($key, 60);

            throw ValidationException::withMessages(['email' => 'ایمیل یا گذرواژه درست نیست، یا حساب غیرفعال است.']);
        }

        RateLimiter::clear($key);
        $request->session()->regenerate();
        Audit::record($request->user(), 'auth.login', 'user', $request->user()->id);

        return redirect()->intended(route('dashboard'));
    }

    public function logout(Request $request)
    {
        Audit::record($request->user(), 'auth.logout', 'user', $request->user()->id);
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login');
    }
}
