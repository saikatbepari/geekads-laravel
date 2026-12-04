<?php

declare(strict_types=1);

namespace GeekAds\Laravel\Facades;

use GeekAds\Laravel\GeekAdsManager;
use GeekAds\Laravel\Testing\GeekAdsFake;
use Illuminate\Support\Facades\Facade;

/**
 * @method static \GeekAds\GeekAds client()
 * @method static \GeekAds\GeekAds forKey(string $apiKey)
 * @method static \GeekAds\Partner\PartnerClient partner()
 * @method static \GeekAds\Resources\Messages messages()
 * @method static \GeekAds\Resources\Otp otp()
 * @method static \GeekAds\Resources\Contacts contacts()
 * @method static \GeekAds\Resources\Conversions conversions()
 * @method static \GeekAds\Resources\Templates templates()
 * @method static \GeekAds\Resources\WebhookEndpoints webhooks()
 *
 * @see GeekAdsManager
 */
class GeekAds extends Facade
{
    /**
     * Swap GeekAds for a fake that records sends and never calls the API:
     *   $fake = GeekAds::fake();  ...  $fake->assertTemplateSent('919876543210', 'order_update');
     */
    public static function fake(): GeekAdsFake
    {
        $key = function_exists('config') ? config('geekads.api_key') : null;
        $fake = new GeekAdsFake(is_string($key) && $key !== '' ? $key : 'fake-key');
        static::swap($fake);

        return $fake;
    }

    protected static function getFacadeAccessor(): string
    {
        return GeekAdsManager::class;
    }
}
