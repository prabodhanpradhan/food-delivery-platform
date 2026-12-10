<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Modules\Auth\Services\AddressService;
use App\Modules\Ordering\Services\CartService;
use App\Modules\Ordering\Services\OrderService;
use App\Modules\Payments\Services\PaymentService;
use App\Modules\Shared\Enums\PaymentStatus;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;
use InvalidArgumentException;

class CheckoutController extends Controller
{
    public function __construct(
        private readonly CartService $cartService,
        private readonly AddressService $addressService,
        private readonly OrderService $orderService,
        private readonly PaymentService $paymentService,
    ) {}

    public function show(Request $request): Response|RedirectResponse
    {
        $cart = $this->cartService->get();

        if (($cart['count'] ?? 0) < 1) {
            return redirect()->route('cart.show')->with('error', 'Your cart is empty.');
        }

        return Inertia::render('Customer/Checkout/Index', [
            'cart' => $cart,
            'addresses' => $this->addressService->listForUser($request->user()->id),
            'paymentOptions' => [
                'razorpay_enabled' => $this->paymentService->razorpayEnabled(),
                'razorpay_mock' => $this->paymentService->razorpayMockEnabled(),
                'stripe_enabled' => $this->paymentService->stripeEnabled(),
                'card_enabled' => $this->paymentService->cardGatewayEnabled(),
                'driver' => config('payments.driver', 'razorpay'),
                'test_mode' => (bool) config('payments.test_mode', true),
            ],
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'address_id' => ['required', 'integer', 'exists:addresses,id'],
            'payment_method' => ['required', 'string', 'in:cod,card'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ]);

        if ($data['payment_method'] === 'card' && ! $this->paymentService->cardGatewayEnabled()) {
            return back()->with(
                'error',
                'Online payment is not configured. Enable RAZORPAY_MOCK or add Razorpay keys.',
            );
        }

        try {
            $payload = $this->cartService->toOrderPayload(
                $request->user()->id,
                (int) $data['address_id'],
                $data['notes'] ?? null,
                $data['payment_method'],
            );

            $order = $this->orderService->create($payload);
            $this->cartService->clear();
        } catch (InvalidArgumentException $e) {
            return back()->with('error', $e->getMessage());
        }

        $payment = $order->payments->sortByDesc('id')->first();
        $needsCardPayment = $payment
            && $payment->method === 'card'
            && $payment->status !== PaymentStatus::Paid;

        if ($needsCardPayment) {
            return redirect()
                ->route('orders.pay', $order->id)
                ->with('success', 'Order created. Complete payment to confirm.');
        }

        return redirect()
            ->route('orders.show', $order->id)
            ->with('success', 'Order placed successfully.');
    }
}
