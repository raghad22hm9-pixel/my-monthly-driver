<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class AuthenticatedSessionController extends Controller
{
    public function create(): View
    {
        return view('auth.login');
    }

    public function store(Request $request): RedirectResponse
    {
        $credentials = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
        ]);

        if (! Auth::attempt($credentials, $request->boolean('remember'))) {
            return back()->withErrors(['email' => 'The provided credentials do not match our records.'])->onlyInput('email');
        }

        $request->session()->regenerate();

        if ($request->user()->status !== 'active') {
            Auth::logout();
            return back()->withErrors(['email' => 'This account is not currently active.']);
        }

        $dashboard=route($request->user()->dashboardRoute());
        $intended=$request->session()->get('url.intended');
        if ($intended) {
            $base=parse_url($dashboard,PHP_URL_PATH);
            $path=parse_url($intended,PHP_URL_PATH)??'';
            if (parse_url($intended,PHP_URL_HOST)!==parse_url($dashboard,PHP_URL_HOST)
                || !($path===$base || str_starts_with($path,$base.'/')))
                $request->session()->forget('url.intended');
        }
        return redirect()->intended($dashboard);
    }

    public function destroy(Request $request): RedirectResponse
    {
        Auth::guard('web')->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('home')->with('success', 'You have been signed out safely.')->with('logout_notice', true);
    }
}
