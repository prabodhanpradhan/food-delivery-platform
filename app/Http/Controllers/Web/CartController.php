<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Modules\Ordering\Services\CartService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;
use InvalidArgumentException;

class CartController extends Controller
{
    public function __construct(
        private readonly CartService $cartService,
    ) {}

    public function show(): Response
    {
        return Inertia::render('Customer/Cart/Index', [
            'cart' => $this->cartService->get(),
        ]);
    }

    public function store(Request $request): JsonResponse|RedirectResponse
    {
        $data = $request->validate([
            'menu_item_id' => ['required', 'integer'],
            'quantity' => ['nullable', 'integer', 'min:1', 'max:20'],
        ]);

        try {
            $cart = $this->cartService->add((int) $data['menu_item_id'], (int) ($data['quantity'] ?? 1));
        } catch (InvalidArgumentException $e) {
            return $this->failure($request, $e->getMessage());
        }

        return $this->success($request, $cart, 'Added to cart.');
    }

    public function update(Request $request, int $menuItem): JsonResponse|RedirectResponse
    {
        $data = $request->validate([
            'quantity' => ['required', 'integer', 'min:0', 'max:20'],
        ]);

        try {
            $cart = $this->cartService->update($menuItem, (int) $data['quantity']);
        } catch (InvalidArgumentException $e) {
            return $this->failure($request, $e->getMessage());
        }

        return $this->success($request, $cart, 'Cart updated.');
    }

    public function destroy(Request $request, int $menuItem): JsonResponse|RedirectResponse
    {
        $cart = $this->cartService->remove($menuItem);

        return $this->success($request, $cart, 'Item removed.');
    }

    public function clear(Request $request): JsonResponse|RedirectResponse
    {
        $this->cartService->clear();

        if ($this->wantsJson($request)) {
            return response()->json([
                'cart' => $this->cartService->get(),
                'message' => 'Cart cleared.',
            ]);
        }

        return redirect()->route('cart.show')->with('success', 'Cart cleared.');
    }

    private function wantsJson(Request $request): bool
    {
        return $request->expectsJson() || $request->wantsJson() || $request->ajax();
    }

    private function success(Request $request, array $cart, string $message): JsonResponse|RedirectResponse
    {
        if ($this->wantsJson($request)) {
            return response()->json([
                'cart' => $cart,
                'message' => $message,
            ]);
        }

        return back()->with('success', $message);
    }

    private function failure(Request $request, string $message): JsonResponse|RedirectResponse
    {
        if ($this->wantsJson($request)) {
            return response()->json(['message' => $message], 422);
        }

        return back()->with('error', $message);
    }
}
