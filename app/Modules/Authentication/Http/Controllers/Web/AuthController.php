<?php

namespace App\Modules\Authentication\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Modules\Authentication\Http\Requests\LoginRequest;
use App\Modules\Users\Models\User;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class AuthController extends Controller
{
    public function showLogin(): View|RedirectResponse
    {
        $admin = Auth::guard('admin')->user();
        if ($admin instanceof User && $admin->isActive() && $admin->isSuperAdmin()) {
            return redirect()->route('admin.dashboard');
        }

        return view('authentication::login');
    }

    public function login(LoginRequest $request): JsonResponse|RedirectResponse
    {
        $credentials = $request->safe()->only(['email', 'password']);
        $remember = $request->boolean('remember');

        if (! Auth::guard('admin')->attempt($credentials, $remember)) {
            return $this->failedLoginResponse($request, 'Invalid administrator credentials.', 422);
        }

        /** @var User $admin */
        $admin = Auth::guard('admin')->user();
        if (! $admin->isSuperAdmin()) {
            Auth::guard('admin')->logout();

            return $this->failedLoginResponse($request, 'Invalid administrator credentials.', 422);
        }

        if (! $admin->isActive()) {
            Auth::guard('admin')->logout();

            return $this->failedLoginResponse($request, 'Administrator account is inactive.', 403);
        }

        $request->session()->regenerate();

        if ($request->expectsJson()) {
            return response()->json([
                'message' => 'Administrator authenticated.',
                'administrator' => [
                    'id' => $admin->id,
                    'name' => $admin->name,
                    'email' => $admin->email,
                    'is_super_admin' => true,
                    'roles' => $admin->getRoleNames(),
                ],
            ]);
        }

        return redirect()->intended(route('admin.dashboard'));
    }

    public function logout(Request $request): JsonResponse|RedirectResponse
    {
        Auth::guard('admin')->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        if ($request->expectsJson()) {
            return response()->json(['message' => 'Administrator logged out.']);
        }

        return redirect()
            ->route('admin.login')
            ->with('status', 'You have been signed out.');
    }

    private function failedLoginResponse(Request $request, string $message, int $jsonStatus): JsonResponse|RedirectResponse
    {
        if ($request->expectsJson()) {
            return response()->json(['message' => $message], $jsonStatus);
        }

        return back()
            ->withInput($request->only('email', 'remember'))
            ->withErrors(['email' => $message]);
    }
}
