<?php

declare(strict_types=1);

namespace GeekAds\Laravel\Tests;

use GeekAds\Laravel\Facades\GeekAds;
use GeekAds\Laravel\GeekAdsServiceProvider;
use GeekAds\Laravel\Notifications\GeekAdsMessage;
use Illuminate\Notifications\Notifiable;
use Illuminate\Notifications\Notification;
use Illuminate\Support\Facades\Route;
use Orchestra\Testbench\TestCase;

final class GeekAdsLaravelTest extends TestCase
{
    protected function getPackageProviders($app): array
    {
        return [GeekAdsServiceProvider::class];
    }

    protected function defineEnvironment($app): void
    {
        $app['config']->set('geekads.api_key', 'key_default');
        $app['config']->set('geekads.webhook_secret', 'whsec_test');
    }

    public function test_notifications_send_templates_with_media_and_buttons(): void
    {
        $fake = GeekAds::fake();

        (new Customer('919876543210'))->notify(new InvoiceReady);
        (new Customer(null))->notify(new InvoiceReady); // no number: skipped

        $fake->assertTemplateSent('919876543210', 'invoice_ready', function (array $body) {
            return $body['language'] === 'en'
                && $body['components'][0] === ['type' => 'body', 'parameters' => [['type' => 'text', 'text' => 'INV-7']]]
                && $body['components'][1]['parameters'][0]['document'] === ['link' => 'https://x.test/inv.pdf', 'filename' => 'INV-7.pdf']
                && $body['components'][2]['sub_type'] === 'url';
        });
        self::assertCount(1, $fake->calls());
        self::assertSame('key_default', $fake->calls()[0]['key']);
    }

    public function test_partner_apps_can_send_with_a_customers_own_key(): void
    {
        $fake = GeekAds::fake();

        (new Customer('919876543210'))->notify(new InvoiceReady(apiKey: 'key_agency_17'));

        self::assertSame('key_agency_17', $fake->calls()[0]['key']);
    }

    public function test_the_fake_handles_otp_and_asserts_nothing_sent(): void
    {
        $fake = GeekAds::fake()->acceptOtp('654321');
        $fake->assertNothingSent();

        $otp = GeekAds::otp()->send('919876543210', 'login_otp');
        $fake->assertOtpSent('919876543210');

        self::assertFalse(GeekAds::otp()->verify($otp['otp_id'], '000000'));
        self::assertTrue(GeekAds::otp()->verify($otp['otp_id'], '654321'));
    }

    public function test_the_fake_records_form_sends(): void
    {
        $fake = GeekAds::fake();

        $message = GeekAds::messages()->form('919876543210', 7, 'Book your table');

        $fake->assertFormSent('919876543210', 7);
        self::assertSame('interactive', $message['type']);
    }

    public function test_webhook_middleware_accepts_signed_and_rejects_forged_deliveries(): void
    {
        Route::post('hooks/geekads', fn () => response()->json(request()->attributes->get('geekads_event')['data']))
            ->middleware('geekads.webhook');

        $body = json_encode(['id' => 'evt_1', 'event' => 'message.received', 'created_at' => 'x', 'data' => ['from' => '919876543210', 'body' => 'Hi']]);
        $time = time();
        $signature = 't='.$time.',v1='.hash_hmac('sha256', $time.'.'.$body, 'whsec_test');

        $this->call('POST', 'hooks/geekads', [], [], [], ['CONTENT_TYPE' => 'application/json', 'HTTP_X_GEEKADS_SIGNATURE' => $signature], $body)
            ->assertOk()->assertJson(['body' => 'Hi']);

        $this->call('POST', 'hooks/geekads', [], [], [], ['CONTENT_TYPE' => 'application/json', 'HTTP_X_GEEKADS_SIGNATURE' => 't='.$time.',v1=forged'], $body)
            ->assertStatus(400);
    }
}

final class Customer
{
    use Notifiable;

    public function __construct(public ?string $whatsapp) {}

    public function routeNotificationForGeekads(): ?string
    {
        return $this->whatsapp;
    }

    public function getKey(): string
    {
        return 'c1';
    }
}

final class InvoiceReady extends Notification
{
    public function __construct(private readonly ?string $apiKey = null) {}

    public function via(object $notifiable): array
    {
        return ['geekads'];
    }

    public function toGeekAds(object $notifiable): GeekAdsMessage
    {
        $message = GeekAdsMessage::template('invoice_ready', 'en')
            ->body('INV-7')
            ->document('https://x.test/inv.pdf', 'INV-7.pdf')
            ->urlButton('invoices/7');

        return $this->apiKey !== null ? $message->usingKey($this->apiKey) : $message;
    }
}
