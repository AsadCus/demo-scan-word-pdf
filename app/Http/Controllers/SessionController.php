<?php

namespace App\Http\Controllers;

use App\Models\Biodata;
use App\Models\User;
use App\Support\Visitor;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rules\Password;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class SessionController extends Controller
{
    public function home(Request $request): View|RedirectResponse
    {
        return Visitor::from($request) ? redirect()->route('biodata.index') : view('home');
    }

    public function guest(Request $request): RedirectResponse
    {
        if (! Visitor::from($request)) {
            Visitor::startGuest($request);
        }

        return redirect()->route('biodata.index');
    }

    public function login(Request $request): RedirectResponse
    {
        $credentials = $request->validate(['username' => 'required|string|max:60', 'password' => 'required|string|max:200']);

        if (! Auth::attempt($credentials)) {
            throw ValidationException::withMessages(['username' => 'That username and password do not match.']);
        }

        $request->session()->forget('guest_id');
        $request->session()->regenerate();

        return redirect()->route('biodata.index');
    }

    /** Leaving as a guest deletes that guest's uploads straight away. */
    public function leave(Request $request): RedirectResponse
    {
        $visitor = Visitor::from($request);

        if ($visitor?->isGuest) {
            Biodata::where('owner', $visitor->owner)->get()->each->delete();
        }

        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('home');
    }

    public function setup(string $token): View
    {
        $this->userForSetup($token);

        return view('setup', ['token' => $token]);
    }

    public function completeSetup(Request $request, string $token): RedirectResponse
    {
        $user = $this->userForSetup($token);
        $request->validate(['password' => ['required', 'confirmed', 'max:200', Password::min(12)]]);

        $user->update(['password' => $request->string('password')->value(), 'setup_token' => null, 'setup_expires_at' => null]);

        Auth::login($user);
        $request->session()->forget('guest_id');
        $request->session()->regenerate();

        return redirect()->route('biodata.index')->with('status', 'Your password is set.');
    }

    private function userForSetup(string $token): User
    {
        return User::where('setup_token', hash('sha256', $token))->where('setup_expires_at', '>', now())->firstOrFail();
    }
}
