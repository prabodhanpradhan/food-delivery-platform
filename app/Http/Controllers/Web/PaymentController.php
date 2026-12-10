<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Modules\Ordering\Services\OrderService;
use App\Modules\Payments\Models\Payment;
use App\Modules\Payments\Services\PaymentService;
use App\Modules\Shared\Enums\PaymentStatus;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;
use InvalidArgumentException;

class PaymentController extends Controller
{
    public function __construct(
        private readonly OrderService $orderService,
        private readonly PaymentService $paymentService,
    ) {}

    public function show(Request $request, int $order): Response|RedirectResponse
    {
        $orderModel = $this->orderService->getById($order);
        $this->authorizeOrder($request, $orderModel);

        $payment = $orderModel->payments->sortByDesc('id')->first();

        if (! $payment) {
            return redirect()->route('orders.show', $order)->with('error', 'No payment found for this order.');
        }

        if ($payment->status === PaymentStatus::Paid || $payment->method === 'cod') {
            return redirect()->route('orders.show', $order);
        }

        $driver = (string) (($payment->meta['driver'] ?? null) ?: $this->safePreferredDriver());
        $razorpay = null;
        $stripe = null;

        try {
            if ($driver === 'razorpay' && $this->paymentService->razorpayEnabled()) {
                $razorpay = $this->paymentService->createRazorpayOrder($payment, $orderModel);
            } elseif ($driver === 'stripe' && $this->paymentService->stripeEnabled()) {
                $stripe = $this->paymentService->createStripeIntent($payment, $orderModel);
            } elseif ($this->paymentService->razorpayEnabled()) {
                $driver = 'razorpay';
                $razorpay = $this->paymentService->createRazorpayOrder($payment, $orderModel);
            } elseif ($this->paymentService->stripeEnabled()) {
                $driver = 'stripe';
                $stripe = $this->paymentService->createStripeIntent($payment, $orderModel);
            }
        } catch (InvalidArgumentException $e) {
            return redirect()->route('orders.show', $order)->with('error', $e->getMessage());
        }

        return Inertia::render('Customer/Orders/Pay', [
            'order' => [
                'id' => $orderModel->id,
                'order_number' => $orderModel->order_number,
                'total' => $orderModel->total,
            ],
            'payment' => [
                'id' => $payment->id,
                'amount' => $payment->amount,
                'method' => $payment->method,
                'status' => $payment->status?->value ?? $payment->status,
            ],
            'driver' => $driver,
            'razorpay' => $razorpay,
            'stripe' => $stripe,
            'gatewayConfigured' => $razorpay !== null || $stripe !== null,
            'testMode' => $this->paymentService->isTestMode(),
        ]);
    }

    public function confirmRazorpay(Request $request, int $order): JsonResponse|RedirectResponse
    {
        $data = $request->validate([
            'razorpay_order_id' => ['required', 'string'],
            'razorpay_payment_id' => ['required', 'string'],
            'razorpay_signature' => ['required', 'string'],
        ]);

        try {
            $orderModel = $this->orderService->getById($order);
            $this->authorizeOrder($request, $orderModel);
            $payment = $this->latestPayable($orderModel);
            $this->paymentService->confirmRazorpayPayment(
                $payment,
                $data['razorpay_order_id'],
                $data['razorpay_payment_id'],
                $data['razorpay_signature'],
            );
        } catch (InvalidArgumentException $e) {
            if ($request->expectsJson() || $request->ajax()) {
                return response()->json(['message' => $e->getMessage()], 422);
            }

            return back()->with('error', $e->getMessage());
        }

        if ($request->expectsJson() || $request->ajax()) {
            return response()->json([
                'message' => 'Payment successful.',
                'redirect' => route('orders.show', $order),
            ]);
        }

        return redirect()
            ->route('orders.show', $order)
            ->with('success', 'Payment successful via Razorpay.');
    }

    public function completeRazorpayMock(Request $request, int $order): JsonResponse|RedirectResponse
    {
        try {
            $orderModel = $this->orderService->getById($order);
            $this->authorizeOrder($request, $orderModel);
            $payment = $this->latestPayable($orderModel);
            $this->paymentService->completeRazorpayMockPayment($payment);
        } catch (InvalidArgumentException $e) {
            if ($request->expectsJson() || $request->ajax()) {
                return response()->json(['message' => $e->getMessage()], 422);
            }

            return back()->with('error', $e->getMessage());
        }

        if ($request->expectsJson() || $request->ajax()) {
            return response()->json([
                'message' => 'Mock payment successful.',
                'redirect' => route('orders.show', $order),
            ]);
        }

        return redirect()
            ->route('orders.show', $order)
            ->with('success', 'Payment successful via Razorpay Beeceptor sandbox.');
    }

    public function returnFromStripe(Request $request, int $order): RedirectResponse
    {
        $paymentIntentId = (string) $request->query('payment_intent', '');

        if ($paymentIntentId === '') {
            return redirect()
                ->route('orders.pay', $order)
                ->with('error', 'Missing Stripe payment reference.');
        }

        try {
            $orderModel = $this->orderService->getById($order);
            $this->authorizeOrder($request, $orderModel);
            $payment = $this->latestPayable($orderModel);
            $this->paymentService->confirmStripeIntent($payment, $paymentIntentId);
        } catch (InvalidArgumentException $e) {
            return redirect()
                ->route('orders.pay', $order)
                ->with('error', $e->getMessage());
        }

        return redirect()
            ->route('orders.show', $order)
            ->with('success', 'Payment successful via Stripe.');
    }

    public function confirmStripe(Request $request, int $order): RedirectResponse
    {
        $data = $request->validate([
            'payment_intent_id' => ['required', 'string'],
        ]);

        try {
            $orderModel = $this->orderService->getById($order);
            $this->authorizeOrder($request, $orderModel);
            $payment = $this->latestPayable($orderModel);
            $this->paymentService->confirmStripeIntent($payment, $data['payment_intent_id']);
        } catch (InvalidArgumentException $e) {
            return back()->with('error', $e->getMessage());
        }

        return redirect()
            ->route('orders.show', $order)
            ->with('success', 'Payment successful via Stripe.');
    }

    private function safePreferredDriver(): string
    {
        try {
            return $this->paymentService->preferredCardDriver();
        } catch (InvalidArgumentException) {
            return (string) config('payments.driver', 'razorpay');
        }
    }

    private function authorizeOrder(Request $request, $order): void
    {
        abort_unless((int) $order->customer_id === (int) $request->user()->id, 403);
    }

    private function latestPayable($order): Payment
    {
        $payment = $order->payments->sortByDesc('id')->first();

        if (! $payment || $payment->method === 'cod') {
            throw new InvalidArgumentException('This order is not awaiting card payment.');
        }

        if ($payment->status === PaymentStatus::Paid) {
            throw new InvalidArgumentException('Payment is already completed.');
        }

        return $payment;
    }
}
