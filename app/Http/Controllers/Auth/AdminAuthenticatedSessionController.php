<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\AdminLoginRequest;
use App\Models\User;
use Filament\Facades\Filament;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class AdminAuthenticatedSessionController extends Controller
{
    public function __invoke(Request $request): View|RedirectResponse
    {
        if ($request->user() instanceof User && $request->user()->canAccessPanel(Filament::getPanel('admin'))) {
            return redirect()->route('filament.admin.pages.dashboard');
        }

        return view('auth.login', [
            'admin' => true,
        ]);
    }

    public function store(AdminLoginRequest $request): RedirectResponse
    {
        $request->authenticate();

        $request->session()->regenerate();

        return redirect()->intended(route('filament.admin.pages.dashboard'));
    }
}
