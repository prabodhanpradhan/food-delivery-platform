<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Modules\Auth\Services\AuthService;
use App\Modules\Shared\Enums\UserRole;
use App\Support\RoleHome;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

class AuthController extends Controller
{
    public function __construct(
        private readonly AuthService $authService,
    ) {}

    public function showLogin(Request $request): Response
    {
        return Inertia::render('Auth/Login', [
            'openSignup' => $request->boolean('signup'),
        ]);
    }

    public function showRegister(): RedirectResponse
    {
        return redirect()->route('login', ['signup' => 1]);
    }

    public function login(Request $request): RedirectResponse
    {
        $credentials = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
        ]);

        if (! Auth::attempt($credentials, $request->boolean('remember'))) {
            return back()->withErrors([
                'email' => 'The provided credentials are incorrect.',
            ])->onlyInput('email');
        }

        $request->session()->regenerate();

        return redirect()->intended(route(RoleHome::routeName($request->user())));
    }

    public function register(Request $request): RedirectResponse
    {
        try {
            $data = $request->validate([
                'name' => ['required', 'string', 'max:255'],
                'email' => ['required', 'email', 'max:255', 'unique:users,email'],
                'phone' => ['nullable', 'string', 'max:30'],
                'role' => [
                    'nullable',
                    Rule::in([
                        UserRole::Customer->value,
                        UserRole::RestaurantOwner->value,
                        UserRole::Rider->value,
                    ]),
                ],
                'password' => ['required', 'confirmed', Password::defaults()],
            ]);
        } catch (ValidationException $exception) {
            throw $exception->redirectTo(route('login', ['signup' => 1]));
        }

        $result = $this->authService->register($data);

        Auth::login($result['user']);
        $request->session()->regenerate();

        // Web session auth does not need the API token created during register.
        $result['user']->tokens()->delete();

        return redirect()->route(RoleHome::routeName($result['user']));
    }

    public function logout(Request $request): RedirectResponse
    {
        Auth::guard('web')->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('home');
    }
}
