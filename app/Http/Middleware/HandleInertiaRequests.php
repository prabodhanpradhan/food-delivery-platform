<?php

namespace App\Http\Middleware;

use App\Modules\Catalog\Services\RestaurantService;
use App\Modules\Ordering\Services\CartService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Inertia\Middleware;

class HandleInertiaRequests extends Middleware
{
    protected $rootView = 'app';

    public function version(Request $request): ?string
    {
        return parent::version($request);
    }

    public function share(Request $request): array
    {
        $user = $request->user();

        return [
            ...parent::share($request),
            'auth' => [
                'user' => $user ? [
                    'id' => $user->id,
                    'name' => $user->name,
                    'email' => $user->email,
                    'role' => $user->role?->value ?? $user->role,
                ] : null,
            ],
            'app' => [
                'name' => config('app.name'),
            ],
            // Lazy shared props — evaluated only when the page actually uses them.
            'cartCount' => function () use ($user) {
                $role = $user?->role?->value ?? $user?->role;
                if (! in_array($role, [null, 'customer', 'admin'], true)) {
                    return 0;
                }

                return app(CartService::class)->itemCount();
            },
            'locations' => function () use ($user) {
                $role = $user?->role?->value ?? $user?->role;
                if (in_array($role, ['restaurant_owner', 'rider'], true)) {
                    return [];
                }

                return Cache::remember(
                    'restaurants.locations',
                    60,
                    fn () => app(RestaurantService::class)->locations(),
                );
            },
            'search' => [
                'q' => $request->string('q')->toString(),
                'location' => $request->string('location')->toString(),
            ],
            'payments' => fn () => [
                'driver' => config('payments.driver', 'razorpay'),
                'razorpay_enabled' => filled(config('payments.razorpay.key'))
                    && filled(config('payments.razorpay.secret')),
                'stripe_enabled' => filled(config('payments.stripe.secret'))
                    && filled(config('payments.stripe.key')),
                'stripe_key' => config('payments.stripe.key'),
                'test_mode' => (bool) config('payments.test_mode', true),
            ],
            'flash' => [
                'success' => fn () => $request->session()->get('success'),
                'error' => fn () => $request->session()->get('error'),
            ],
        ];
    }
}
