<?php

declare(strict_types=1);

namespace GeekAds\Laravel;

use GeekAds\GeekAds;
use GeekAds\Partner\PartnerClient;
use GeekAds\Resources\Contacts;
use GeekAds\Resources\Conversions;
use GeekAds\Resources\Messages;
use GeekAds\Resources\Otp;
use GeekAds\Resources\Templates;
use GeekAds\Resources\WebhookEndpoints;
use RuntimeException;

/**
 * What the GeekAds facade resolves to. Uses the configured key, or another workspace's key via forKey().
 */
class GeekAdsManager
{
    /** @var array<string, GeekAds> */
    private array $clients = [];

    /** @param  array<string, mixed>  $config */
    public function __construct(private readonly array $config) {}

    /** The client for a specific workspace API key (partner apps keep one per customer). */
    public function forKey(string $apiKey): GeekAds
    {
        return $this->clients[$apiKey] ??= new GeekAds(
            $apiKey,
            (string) ($this->config['base_url'] ?? GeekAds::DEFAULT_BASE_URL),
            maxRetries: (int) ($this->config['retries'] ?? 2),
            timeout: (float) ($this->config['timeout'] ?? 20),
        );
    }

    public function client(): GeekAds
    {
        $key = $this->config['api_key'] ?? null;

        if (! is_string($key) || $key === '') {
            throw new RuntimeException('GEEKADS_API_KEY is not set. Add it to .env or use GeekAds::forKey($key).');
        }

        return $this->forKey($key);
    }

    public function partner(): PartnerClient
    {
        $partner = (array) ($this->config['partner'] ?? []);

        if (empty($partner['key']) || empty($partner['secret'])) {
            throw new RuntimeException('GEEKADS_PARTNER_KEY and GEEKADS_PARTNER_SECRET are not set.');
        }

        return new PartnerClient((string) $partner['key'], (string) $partner['secret'], (string) ($partner['base_url'] ?? PartnerClient::DEFAULT_BASE_URL));
    }

    public function messages(): Messages
    {
        return $this->client()->messages();
    }

    public function otp(): Otp
    {
        return $this->client()->otp();
    }

    public function contacts(): Contacts
    {
        return $this->client()->contacts();
    }

    public function conversions(): Conversions
    {
        return $this->client()->conversions();
    }

    public function templates(): Templates
    {
        return $this->client()->templates();
    }

    public function webhooks(): WebhookEndpoints
    {
        return $this->client()->webhooks();
    }
}
