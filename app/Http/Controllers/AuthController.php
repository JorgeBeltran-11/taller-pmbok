<?php

namespace App\Http\Controllers;

use App\Http\Requests\LoginRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class AuthController extends Controller
{
    public function formulario(): View
    {
        return view('auth.login');
    }

    public function entrar(LoginRequest $request): RedirectResponse
    {
        $credenciales = [
            'email' => mb_strtolower($request->string('email')->toString()),
            'password' => $request->string('password')->toString(),
            'activo' => true,
        ];

        if (! Auth::attempt($credenciales, $request->boolean('recordar'))) {
            return back()
                ->withInput($request->only('email'))
                ->withErrors(['email' => 'Las credenciales no son correctas o la cuenta está desactivada.']);
        }

        $request->session()->regenerate();

        return redirect()->intended(route('panel'));
    }

    public function salir(Request $request): RedirectResponse
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login');
    }
}
