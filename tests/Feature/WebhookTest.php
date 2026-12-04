<?php

namespace Tests\Feature;

use App\Models\Payment;
use App\Models\Plan;
use App\Models\Subscription;
use App\Models\WebhookEvent;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Support\InteractsWithRestaurants;
use Tests\TestCase;

class WebhookTest extends TestCase
{
    use InteractsWithRestaurants;
    use RefreshDatabase;

    public function test_unknown_gateway_returns_404(): void
    {
        $this->postJson('/webhooks/unknown')->assertNotFound();
    }

    public function test_fake_webhook_is_idempotent(): void
    {
        $payload = ['event_id' => 'evt_duplicate_1', 'event' => 'fake.event'];

        $this->postJson('/webhooks/fake', $payload)->assertOk()->assertSee('OK');
        $this->postJson('/webhooks/fake', $payload)->assertOk()->assertSee('Duplicate ignored');

        $this->assertSame(1, WebhookEvent::count());
    }

    public function test_razorpay_webhook_with_bad_signature_is_rejected(): void
    {
        config(['billing.razorpay.webhook_secret' => 'topsecret']);

        $this->withHeader('X-Razorpay-Signature', 'not-a-real-signature')
            ->postJson('/webhooks/razorpay', ['event' => 'payment.captured'])
            ->assertStatus(400);

        $this->assertSame(0, WebhookEvent::count());
    }

    public function test_razorpay_webhook_without_signature_is_rejected(): void
    {
        config(['billing.razorpay.webhook_secret' => 'topsecret']);

        $this->postJson('/webhooks/razorpay', ['event' => 'payment.captured'])
            ->assertStatus(400);
    }

    public function test_valid_razorpay_webhook_captures_payment_and_is_idempotent(): void
    {
        $this->seedPlans();
        config(['billing.razorpay.webhook_secret' => 'topsecret']);

        [, $restaurant] = $this->createOwnerWithRestaurant();
        $pro = Plan::where('code', Plan::SINGLE)->firstOrFail();

        $payment = Payment::create([
            'restaurant_id' => $restaurant->id,
            'plan_id' => $pro->id,
            'reference' => 'pay_webhooktest0001',
            'amount_paise' => $pro->price_paise,
            'currency' => 'INR',
            'gateway' => 'razorpay',
            'status' => Payment::STATUS_PENDING,
        ]);

        $body = json_encode([
            'event' => 'payment.captured',
            'payload' => [
                'payment' => [
                    'entity' => [
                        'id' => 'pay_abc123',
                        'status' => 'captured',
                        'notes' => ['reference' => 'pay_webhooktest0001'],
                    ],
                ],
            ],
        ]);

        $signature = hash_hmac('sha256', $body, 'topsecret');

        $this->withHeader('X-Razorpay-Signature', $signature)
            ->call('POST', '/webhooks/razorpay', [], [], [], ['CONTENT_TYPE' => 'application/json', 'HTTP_X_RAZORPAY_SIGNATURE' => $signature], $body)
            ->assertOk()
            ->assertSee('OK');

        $this->assertSame(Payment::STATUS_CAPTURED, $payment->refresh()->status);

        $subscription = $restaurant->subscriptions()->latest('id')->firstOrFail();
        $this->assertSame(Subscription::STATUS_ACTIVE, $subscription->status);
        $this->assertSame($pro->id, $subscription->plan_id);

        $this->withHeader('X-Razorpay-Signature', $signature)
            ->call('POST', '/webhooks/razorpay', [], [], [], ['CONTENT_TYPE' => 'application/json', 'HTTP_X_RAZORPAY_SIGNATURE' => $signature], $body)
            ->assertOk()
            ->assertSee('Duplicate ignored');

        $this->assertSame(1, WebhookEvent::count());
        $this->assertSame(1, Subscription::count());
    }

    public function test_razorpay_webhook_payment_failed_marks_payment_failed(): void
    {
        $this->seedPlans();
        config(['billing.razorpay.webhook_secret' => 'topsecret']);

        [, $restaurant] = $this->createOwnerWithRestaurant();
        $pro = Plan::where('code', Plan::SINGLE)->firstOrFail();

        $payment = Payment::create([
            'restaurant_id' => $restaurant->id,
            'plan_id' => $pro->id,
            'reference' => 'pay_failtest00001',
            'amount_paise' => $pro->price_paise,
            'currency' => 'INR',
            'gateway' => 'razorpay',
            'status' => Payment::STATUS_PENDING,
        ]);

        $body = json_encode([
            'event' => 'payment.failed',
            'payload' => [
                'payment' => [
                    'entity' => [
                        'id' => 'pay_failed1',
                        'status' => 'failed',
                        'notes' => ['reference' => 'pay_failtest00001'],
                    ],
                ],
            ],
        ]);

        $signature = hash_hmac('sha256', $body, 'topsecret');

        $this->call('POST', '/webhooks/razorpay', [], [], [], ['CONTENT_TYPE' => 'application/json', 'HTTP_X_RAZORPAY_SIGNATURE' => $signature], $body)
            ->assertOk();

        $this->assertSame(Payment::STATUS_FAILED, $payment->refresh()->status);
        $this->assertSame(0, $restaurant->subscriptions()->count());
    }
}
