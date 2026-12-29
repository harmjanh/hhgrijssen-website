<?php

namespace Tests\Feature;

use App\Models\TreatOrder;
use App\Notifications\TreatOrderConfirmation;
use Carbon\Carbon;
use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Route;
use Mollie\Api\Fake\MockResponse;
use Mollie\Api\Http\Requests\CreatePaymentRequest;
use Mollie\Api\Http\Requests\GetPaymentRequest;
use Mollie\Laravel\Facades\Mollie;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class MolliePaymentTest extends TestCase
{
    use RefreshDatabase;

    private function payment(array $overrides = []): MockResponse
    {
        return MockResponse::ok([
            'resource' => 'payment',
            'id' => 'tr_test123',
            'mode' => 'test',
            'status' => 'open',
            'description' => 'Test',
            'profileId' => 'pfl_test',
            'amount' => ['currency' => 'EUR', 'value' => '7.35'],
            'metadata' => null,
            '_links' => ['checkout' => ['href' => 'https://www.mollie.com/checkout/test', 'type' => 'text/html']],
            ...$overrides,
        ]);
    }

    private function order(): TreatOrder
    {
        return TreatOrder::create([
            'name' => 'Jan de Vries',
            'email' => 'jan@example.com',
            'phone' => '0612345678',
            'snoeprollen_quantity' => 1,
            'stroopwafels_quantity' => 0,
            'total_amount' => 7.35,
            'status' => 'pending',
            'payment_id' => 'tr_test123',
        ]);
    }

    public function test_treat_order_redirects_to_mollie_checkout(): void
    {
        Carbon::setTestNow('2026-07-06 12:00:00');
        config(['services.mollie.key' => 'test_key']);

        $body = null;
        $mollie = Mollie::fake([
            CreatePaymentRequest::class => function ($pendingRequest) use (&$body) {
                $body = json_decode(json_encode($pendingRequest->payload()?->all()), true);

                return $this->payment();
            },
        ]);

        $this->post(route('treat-orders.store'), [
            'name' => 'Jan de Vries',
            'email' => 'jan@example.com',
            'phone' => '0612345678',
            'snoeprollen_quantity' => 1,
            'stroopwafels_quantity' => 0,
        ])->assertRedirect('https://www.mollie.com/checkout/test');

        $order = TreatOrder::sole();
        $this->assertSame('tr_test123', $order->payment_id);
        $this->assertSame(['currency' => 'EUR', 'value' => '7.35'], $body['amount']);
        $this->assertSame(['order_id' => $order->id, 'order_type' => 'treat'], $body['metadata']);
        $mollie->assertSentCount(1);

        Carbon::setTestNow();
    }

    #[DataProvider('statuses')]
    public function test_webhook_updates_the_order(string $mollieStatus, string $orderStatus): void
    {
        Notification::fake();
        $order = $this->order();

        Mollie::fake([
            GetPaymentRequest::class => $this->payment([
                'status' => $mollieStatus,
                'paidAt' => $mollieStatus === 'paid' ? '2026-07-06T12:00:00+00:00' : null,
                'metadata' => ['order_id' => $order->id, 'order_type' => 'treat'],
            ]),
        ]);

        $this->post(route('treat-orders.webhook'), ['id' => 'tr_test123'])->assertOk();

        $this->assertSame($orderStatus, $order->fresh()->status);
        Notification::assertSentOnDemandTimes(TreatOrderConfirmation::class, $orderStatus === 'paid' ? 1 : 0);
    }

    public static function statuses(): array
    {
        return [
            'betaald' => ['paid', 'paid'],
            'mislukt' => ['failed', 'failed'],
            'verlopen' => ['expired', 'failed'],
            'geannuleerd' => ['canceled', 'failed'],
            'open' => ['open', 'pending'],
        ];
    }

    public function test_status_command_marks_paid_orders(): void
    {
        Notification::fake();
        config(['services.mollie.key' => 'test_key']);
        $order = $this->order();
        TreatOrder::whereKey($order->id)->update(['created_at' => now()->subHour()]);

        Mollie::fake([
            GetPaymentRequest::class => $this->payment([
                'status' => 'paid',
                'paidAt' => '2026-07-06T12:00:00+00:00',
                'metadata' => ['order_id' => $order->id, 'order_type' => 'treat'],
            ]),
        ]);

        $this->artisan('mollie:check-payment-status', ['--type' => 'treat'])->assertSuccessful();

        $this->assertSame('paid', $order->fresh()->status);
    }

    public function test_treat_webhook_is_reachable_without_csrf_token(): void
    {
        $route = Route::getRoutes()->getByName('treat-orders.webhook');

        $this->assertNotContains(PreventRequestForgery::class, Route::gatherRouteMiddleware($route));
    }
}
