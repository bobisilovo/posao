<?php

namespace App\Http\Middleware;

use App\Models\User;
use Closure;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class EnsureAccountSessionIsCurrent
{
    /**
     * Log out sessions whose stored account fingerprint is no longer current.
     *
     * The fingerprint covers the password hash, role and institution, so
     * changing any of them invalidates sessions on other devices.
     *
     * @param  Closure(Request): Response  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if (! $user instanceof User || ! $request->hasSession()) {
            return $next($request);
        }

        $stamp = $user->sessionStamp();
        $stored = $request->session()->get('account_stamp');
        $storedUserId = is_array($stored) ? (string) ($stored['user_id'] ?? '') : null;
        $storedStamp = is_array($stored) ? ($stored['stamp'] ?? null) : null;

        if ($storedUserId !== (string) $user->getKey()) {
            $request->session()->put('account_stamp', [
                'user_id' => $user->getKey(),
                'stamp' => $stamp,
            ]);
        } elseif (! is_string($storedStamp) || ! hash_equals($storedStamp, $stamp)) {
            $locale = $request->session()->get('locale');

            Auth::guard('web')->logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            if (is_string($locale)) {
                $request->session()->put('locale', $locale);
            }

            $loginUrl = $request->is('admin', 'admin/*')
                ? route('filament.admin.auth.login')
                : route('login');

            throw new AuthenticationException('Unauthenticated.', ['web'], $loginUrl);
        }

        $response = $next($request);

        $currentUser = $request->user();

        if ($currentUser instanceof User) {
            $freshUser = $currentUser->fresh();
            $freshStamp = $freshUser?->sessionStamp();

            if ($freshUser !== null && $freshStamp !== $stamp) {
                $request->session()->put('account_stamp', [
                    'user_id' => $freshUser->getKey(),
                    'stamp' => $freshStamp,
                ]);
            }
        }

        return $response;
    }
}
