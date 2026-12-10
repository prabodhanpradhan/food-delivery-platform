<?php

namespace App\Modules\Payments\Services;

use App\Modules\Ordering\Models\Order;
use App\Modules\Payments\Models\Payment;
use App\Modules\Shared\Enums\PaymentStatus;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use InvalidArgumentException;
use Razorpay\Api\Api as RazorpayApi;
use Razorpay\Api\Errors\SignatureVerificationError;
use Stripe\Exception\ApiErrorException;
use Stripe\Exception\SignatureVerificationException;
use Stripe\PaymentIntent;
use Stripe\Stripe;
use Stripe\Webhook;
use UnexpectedValueException;

class PaymentService
{
    public function createForOrder(Order $order, string $method): Payment
    {
        $isCod = $method === 'cod';

        if (! $isCod && ! $this->cardGatewayEnabled()) {
            throw new InvalidArgumentException(
                'No payment gateway configured. Enable Razorpay mock sandbox or add RAZORPAY_KEY / RAZORPAY_SECRET.',
            );
        }

        $driver = $isCod ? 'cod' : $this->preferredCardDriver();

        return Payment::query()->create([
            'order_id' => $order->id,
            'amount' => $order->total,
            'method' => $method,
            'status' => PaymentStatus::Pending,
            'transaction_ref' => null,
            'meta' => [
                'driver' => $driver,
                'mode' => $this->isTestMode() ? 'test' : 'live',
            ],
        ]);
    }

    public function cardGatewayEnabled(): bool
    {
        return $this->razorpayEnabled() || $this->stripeEnabled();
    }

    public function preferredCardDriver(): string
    {
        $preferred = strtolower((string) config('payments.driver', 'razorpay'));

        if ($preferred === 'stripe' && $this->stripeEnabled()) {
            return 'stripe';
        }

        if ($this->razorpayEnabled()) {
            return 'razorpay';
        }

        if ($this->stripeEnabled()) {
            return 'stripe';
        }

        throw new InvalidArgumentException('No card payment gateway is configured.');
    }

    public function razorpayEnabled(): bool
    {
        if ($this->razorpayMockEnabled()) {
            return true;
        }

        return filled(config('payments.razorpay.key'))
            && filled(config('payments.razorpay.secret'));
    }

    public function razorpayMockEnabled(): bool
    {
        if ((bool) config('payments.razorpay.mock', false)) {
            return true;
        }

        $base = strtolower((string) config('payments.razorpay.base_url', ''));

        return str_contains($base, 'beeceptor.com');
    }

    public function stripeEnabled(): bool
    {
        return filled(config('payments.stripe.secret'))
            && filled(config('payments.stripe.key'));
    }

    public function isTestMode(): bool
    {
        return (bool) config('payments.test_mode', true);
    }

    public function createRazorpayOrder(Payment $payment, ?Order $order = null): array
    {
        if (! $this->razorpayEnabled()) {
            throw new InvalidArgumentException('Razorpay is not configured.');
        }

        if (! $this->razorpayMockEnabled()) {
            $this->assertRazorpayTestKeysWhenRequired();
        }

        if ($payment->status === PaymentStatus::Paid) {
            throw new InvalidArgumentException('Payment is already completed.');
        }

        $order ??= $payment->order;
        $meta = $payment->meta ?? [];
        $amountPaise = (int) round(((float) $payment->amount) * 100);

        if ($amountPaise < 100) {
            throw new InvalidArgumentException('Order total is too low for Razorpay (minimum ₹1).');
        }

        $currency = strtoupper((string) config('payments.currency', 'INR'));
        $existingOrderId = $meta['razorpay_order_id'] ?? null;

        if (filled($existingOrderId)) {
            $razorOrderId = $existingOrderId;
        } elseif ($this->razorpayMockEnabled()) {
            $razorOrderId = $this->createBeeceptorOrLocalMockOrder($payment, $order, $amountPaise, $currency);
        } else {
            try {
                $razorOrder = $this->razorpayApi()->order->create([
                    'receipt' => 'pay_'.$payment->id.'_'.time(),
                    'amount' => $amountPaise,
                    'currency' => $currency,
                    'notes' => [
                        'payment_id' => (string) $payment->id,
                        'order_id' => (string) $payment->order_id,
                        'order_number' => (string) ($order?->order_number ?? ''),
                    ],
                ]);
            } catch (\Throwable $e) {
                throw new InvalidArgumentException('Unable to start Razorpay payment: '.$e->getMessage());
            }

            $razorOrderId = is_array($razorOrder)
                ? ($razorOrder['id'] ?? null)
                : ($razorOrder['id'] ?? $razorOrder->id ?? null);

            if (! filled($razorOrderId)) {
                throw new InvalidArgumentException('Razorpay did not return an order id.');
            }
        }

        $payment->update([
            'transaction_ref' => $razorOrderId,
            'meta' => [
                ...$meta,
                'driver' => 'razorpay',
                'mode' => $this->razorpayMockEnabled() ? 'beeceptor_mock' : ($this->isTestMode() ? 'test' : 'live'),
                'razorpay_order_id' => $razorOrderId,
                'mock' => $this->razorpayMockEnabled(),
            ],
        ]);

        return [
            'key' => config('payments.razorpay.key') ?: 'rzp_test_mock',
            'order_id' => $razorOrderId,
            'amount' => $amountPaise,
            'currency' => $currency,
            'name' => config('app.name', 'Food Delivery'),
            'description' => $order
                ? 'Order '.$order->order_number
                : 'Food delivery payment #'.$payment->id,
            'prefill' => [
                'name' => $order?->customer?->name,
                'email' => $order?->customer?->email,
                'contact' => $order?->customer?->phone,
            ],
            'theme' => [
                'color' => '#ea580c',
            ],
            'mode' => $this->razorpayMockEnabled() ? 'beeceptor_mock' : ($this->isTestMode() ? 'test' : 'live'),
            'mock' => $this->razorpayMockEnabled(),
            'base_url' => config('payments.razorpay.base_url'),
        ];
    }

    public function confirmRazorpayPayment(
        Payment $payment,
        string $razorpayOrderId,
        string $razorpayPaymentId,
        string $razorpaySignature,
    ): Payment {
        if (! $this->razorpayEnabled()) {
            throw new InvalidArgumentException('Razorpay is not configured.');
        }

        $storedOrderId = (string) (($payment->meta['razorpay_order_id'] ?? null) ?: $payment->transaction_ref);

        if ($storedOrderId === '' || $storedOrderId !== $razorpayOrderId) {
            throw new InvalidArgumentException('Razorpay order id mismatch.');
        }

        $expected = hash_hmac(
            'sha256',
            $storedOrderId.'|'.$razorpayPaymentId,
            (string) (config('payments.razorpay.secret') ?: 'mock_secret'),
        );

        if (! hash_equals($expected, $razorpaySignature)) {
            if (! $this->razorpayMockEnabled()) {
                try {
                    $this->razorpayApi()->utility->verifyPaymentSignature([
                        'razorpay_order_id' => $storedOrderId,
                        'razorpay_payment_id' => $razorpayPaymentId,
                        'razorpay_signature' => $razorpaySignature,
                    ]);
                } catch (SignatureVerificationError $e) {
                    throw new InvalidArgumentException('Invalid Razorpay payment signature: '.$e->getMessage());
                }
            } else {
                throw new InvalidArgumentException('Invalid Razorpay payment signature.');
            }
        }

        return $this->markPaid($payment, $razorpayPaymentId, [
            'driver' => 'razorpay',
            'mode' => $this->razorpayMockEnabled() ? 'beeceptor_mock' : ($this->isTestMode() ? 'test' : 'live'),
            'razorpay_order_id' => $storedOrderId,
            'razorpay_payment_id' => $razorpayPaymentId,
            'razorpay_signature' => $razorpaySignature,
        ]);
    }

    public function completeRazorpayMockPayment(Payment $payment): Payment
    {
        if (! $this->razorpayMockEnabled()) {
            throw new InvalidArgumentException('Razorpay mock sandbox is not enabled.');
        }

        if ($payment->status === PaymentStatus::Paid) {
            throw new InvalidArgumentException('Payment is already completed.');
        }

        $orderId = (string) (($payment->meta['razorpay_order_id'] ?? null) ?: $payment->transaction_ref);

        if ($orderId === '') {
            throw new InvalidArgumentException('Missing Razorpay mock order id.');
        }

        $paymentId = 'pay_mock_'.Str::lower(Str::random(14));
        $signature = hash_hmac(
            'sha256',
            $orderId.'|'.$paymentId,
            (string) (config('payments.razorpay.secret') ?: 'mock_secret'),
        );

        return $this->confirmRazorpayPayment($payment, $orderId, $paymentId, $signature);
    }

    public function assertRazorpayTestKeysWhenRequired(): void
    {
        if (! $this->isTestMode() || $this->razorpayMockEnabled()) {
            return;
        }

        $key = (string) config('payments.razorpay.key');
        $secret = (string) config('payments.razorpay.secret');

        if ($key !== '' && ! str_starts_with($key, 'rzp_test_')) {
            throw new InvalidArgumentException('PAYMENTS_TEST_MODE=true requires a Razorpay test key (rzp_test_…).');
        }

        if ($secret === '') {
            throw new InvalidArgumentException('Razorpay secret is missing.');
        }
    }

    private function createBeeceptorOrLocalMockOrder(
        Payment $payment,
        ?Order $order,
        int $amountPaise,
        string $currency,
    ): string {
        $baseUrl = rtrim((string) config('payments.razorpay.base_url'), '/');
        $payload = [
            'amount' => $amountPaise,
            'currency' => $currency,
            'receipt' => 'Receipt no. '.$payment->id,
            // Beeceptor OpenAPI sample requires these exact note keys.
            'notes' => [
                'notes_key_1' => 'payment_id:'.$payment->id,
                'notes_key_2' => 'order:'.($order?->order_number ?? $payment->order_id),
            ],
        ];

        try {
            $response = Http::timeout(8)
                ->acceptJson()
                ->asJson()
                ->withBasicAuth(
                    (string) (config('payments.razorpay.key') ?: 'rzp_test_mock'),
                    (string) (config('payments.razorpay.secret') ?: 'mock_secret'),
                )
                ->post($baseUrl.'/v1/orders', $payload);

            if ($response->successful()) {
                $id = $response->json('id');
                if (filled($id)) {
                    return (string) $id;
                }
            }
        } catch (\Throwable) {
            // Fall through to local mock order id.
        }

        // Beeceptor often returns empty 200s; keep checkout working with a local mock order id.
        return 'order_mock_'.Str::lower(Str::random(14));
    }

    public function assertStripeTestKeysWhenRequired(): void
    {
        if (! $this->isTestMode()) {
            return;
        }

        $key = (string) config('payments.stripe.key');
        $secret = (string) config('payments.stripe.secret');

        if ($key !== '' && ! str_starts_with($key, 'pk_test_')) {
            throw new InvalidArgumentException('PAYMENTS_TEST_MODE=true requires a Stripe publishable test key (pk_test_…).');
        }

        if ($secret !== '' && ! str_starts_with($secret, 'sk_test_')) {
            throw new InvalidArgumentException('PAYMENTS_TEST_MODE=true requires a Stripe secret test key (sk_test_…).');
        }
    }

    public function createStripeIntent(Payment $payment, ?Order $order = null): array
    {
        if (! $this->stripeEnabled()) {
            throw new InvalidArgumentException('Stripe is not configured.');
        }

        $this->assertStripeTestKeysWhenRequired();

        if ($payment->status === PaymentStatus::Paid) {
            throw new InvalidArgumentException('Payment is already completed.');
        }

        $this->bootStripe();

        $meta = $payment->meta ?? [];
        $existingIntentId = $meta['stripe_payment_intent_id'] ?? $payment->transaction_ref;
        $order ??= $payment->order;

        try {
            $intent = null;

            if (filled($existingIntentId) && str_starts_with((string) $existingIntentId, 'pi_')) {
                $intent = PaymentIntent::retrieve($existingIntentId);

                if ($intent->status === 'succeeded') {
                    $this->markPaid($payment, $intent->id, [
                        'driver' => 'stripe',
                        'stripe_status' => $intent->status,
                    ]);

                    throw new InvalidArgumentException('Payment is already completed.');
                }

                if (in_array($intent->status, ['canceled'], true)) {
                    $intent = null;
                }
            }

            if ($intent === null) {
                $amountMinor = (int) round(((float) $payment->amount) * 100);

                if ($amountMinor < 50) {
                    throw new InvalidArgumentException('Order total is too low for Stripe (minimum 0.50).');
                }

                $intent = PaymentIntent::create([
                    'amount' => $amountMinor,
                    'currency' => strtolower((string) config('payments.currency', 'INR')),
                    'automatic_payment_methods' => ['enabled' => true],
                    'description' => $order
                        ? 'Order '.$order->order_number
                        : 'Food delivery payment #'.$payment->id,
                    'metadata' => [
                        'payment_id' => (string) $payment->id,
                        'order_id' => (string) $payment->order_id,
                        'order_number' => (string) ($order?->order_number ?? ''),
                        'app' => 'food-delivery-platform',
                        'mode' => $this->isTestMode() ? 'test' : 'live',
                    ],
                ]);
            }

            $payment->update([
                'transaction_ref' => $intent->id,
                'meta' => [
                    ...$meta,
                    'driver' => 'stripe',
                    'mode' => $this->isTestMode() ? 'test' : 'live',
                    'stripe_payment_intent_id' => $intent->id,
                    'stripe_status' => $intent->status,
                ],
            ]);
        } catch (ApiErrorException $e) {
            throw new InvalidArgumentException('Unable to start Stripe payment: '.$e->getMessage());
        }

        return [
            'client_secret' => $intent->client_secret,
            'payment_intent_id' => $intent->id,
            'publishable_key' => config('payments.stripe.key'),
            'mode' => $this->isTestMode() ? 'test' : 'live',
        ];
    }

    public function confirmStripeIntent(Payment $payment, string $paymentIntentId): Payment
    {
        if (! $this->stripeEnabled()) {
            throw new InvalidArgumentException('Stripe is not configured.');
        }

        $this->bootStripe();

        try {
            $intent = PaymentIntent::retrieve($paymentIntentId);
        } catch (ApiErrorException $e) {
            throw new InvalidArgumentException('Unable to verify Stripe payment: '.$e->getMessage());
        }

        return $this->applySucceededIntent($payment, $intent);
    }

    public function handleWebhook(string $payload, ?string $signatureHeader): array
    {
        $secret = (string) config('payments.stripe.webhook_secret');

        if ($secret === '') {
            $event = json_decode($payload, false);

            if (! is_object($event) || ! isset($event->type, $event->data->object)) {
                throw new InvalidArgumentException('Invalid Stripe webhook payload.');
            }
        } else {
            try {
                $event = Webhook::constructEvent(
                    $payload,
                    (string) $signatureHeader,
                    $secret,
                );
            } catch (UnexpectedValueException|SignatureVerificationException $e) {
                throw new InvalidArgumentException('Invalid Stripe webhook signature: '.$e->getMessage());
            }
        }

        if ($event->type === 'payment_intent.succeeded') {
            $intent = $event->data->object;
            $paymentId = (int) ($intent->metadata->payment_id ?? 0);
            $payment = Payment::query()->find($paymentId);

            if ($payment) {
                $this->applySucceededIntent($payment, $intent);
            }
        }

        return ['received' => true, 'type' => $event->type ?? null];
    }

    public function markPaid(Payment $payment, ?string $transactionRef = null, array $meta = []): Payment
    {
        if ($payment->status === PaymentStatus::Paid) {
            return $payment;
        }

        $payment->update([
            'status' => PaymentStatus::Paid,
            'transaction_ref' => $transactionRef ?? $payment->transaction_ref,
            'meta' => [
                ...($payment->meta ?? []),
                ...$meta,
                'paid_at' => now()->toIso8601String(),
            ],
        ]);

        return $payment->fresh();
    }

    public function markCodPaidForOrder(int $orderId): void
    {
        Payment::query()
            ->where('order_id', $orderId)
            ->where('method', 'cod')
            ->where('status', PaymentStatus::Pending)
            ->update(['status' => PaymentStatus::Paid]);
    }

    private function applySucceededIntent(Payment $payment, object $intent): Payment
    {
        $status = (string) ($intent->status ?? '');

        if ($status !== 'succeeded') {
            throw new InvalidArgumentException('Payment has not succeeded yet (status: '.$status.').');
        }

        $rawMeta = $intent->metadata ?? null;
        $metaPaymentId = 0;

        if (is_object($rawMeta)) {
            $metaPaymentId = (int) ($rawMeta->payment_id ?? 0);
        } elseif (is_array($rawMeta)) {
            $metaPaymentId = (int) ($rawMeta['payment_id'] ?? 0);
        }

        if ($metaPaymentId !== 0 && $metaPaymentId !== (int) $payment->id) {
            throw new InvalidArgumentException('Payment intent does not match this payment.');
        }

        return $this->markPaid($payment, (string) $intent->id, [
            'driver' => 'stripe',
            'stripe_status' => $status,
            'stripe_payment_intent_id' => (string) $intent->id,
        ]);
    }

    private function razorpayApi(): RazorpayApi
    {
        return new RazorpayApi(
            (string) config('payments.razorpay.key'),
            (string) config('payments.razorpay.secret'),
        );
    }

    private function bootStripe(): void
    {
        Stripe::setApiKey((string) config('payments.stripe.secret'));
    }
}
