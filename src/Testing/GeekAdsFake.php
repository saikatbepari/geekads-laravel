<?php

declare(strict_types=1);

namespace GeekAds\Laravel\Testing;

use GeekAds\GeekAds;
use GeekAds\Laravel\GeekAdsManager;
use GuzzleHttp\Client;
use GuzzleHttp\HandlerStack;
use GuzzleHttp\Promise\Create;
use GuzzleHttp\Promise\PromiseInterface;
use GuzzleHttp\Psr7\Response;
use PHPUnit\Framework\Assert;
use Psr\Http\Message\RequestInterface;

/**
 * Records every API call your code makes and answers with plausible responses; nothing leaves the process.
 * OTP verification succeeds for the code set with acceptOtp() (default "123456").
 */
class GeekAdsFake extends GeekAdsManager
{
    /** @var list<array{method: string, path: string, body: array<string, mixed>, key: string}> */
    private array $calls = [];

    private string $validOtp = '123456';

    private int $nextId = 1;

    public function __construct(string $defaultKey = 'fake-key')
    {
        parent::__construct(['api_key' => $defaultKey]);
    }

    public function forKey(string $apiKey): GeekAds
    {
        $handler = function (RequestInterface $request) use ($apiKey): PromiseInterface {
            $path = ltrim(substr($request->getUri()->getPath(), strlen('/api/v1')), '/');
            $body = json_decode((string) $request->getBody(), true) ?: [];
            $this->calls[] = ['method' => $request->getMethod(), 'path' => $path, 'body' => $body, 'key' => $apiKey];

            return Create::promiseFor(new Response(...$this->respond($request->getMethod(), $path, $body)));
        };

        return new GeekAds($apiKey, 'https://fake.geekads/api/v1', new Client(['handler' => HandlerStack::create($handler)]), maxRetries: 0);
    }

    public function acceptOtp(string $code): self
    {
        $this->validOtp = $code;

        return $this;
    }

    public function assertTemplateSent(string $to, string $template, ?callable $callback = null): void
    {
        $matches = array_filter($this->calls, fn ($c) => $c['path'] === 'messages/template'
            && $c['body']['to'] === $to && $c['body']['template'] === $template
            && ($callback === null || $callback($c['body'])));

        Assert::assertNotEmpty($matches, "Template [{$template}] was not sent to [{$to}].");
    }

    public function assertTextSent(string $to, ?string $text = null): void
    {
        $matches = array_filter($this->calls, fn ($c) => $c['path'] === 'messages/text'
            && $c['body']['to'] === $to && ($text === null || $c['body']['text'] === $text));

        Assert::assertNotEmpty($matches, "No text message was sent to [{$to}].");
    }

    public function assertFormSent(string $to, ?int $formId = null): void
    {
        $matches = array_filter($this->calls, fn ($c) => $c['path'] === 'messages/form'
            && $c['body']['to'] === $to && ($formId === null || (int) $c['body']['form_id'] === $formId));

        Assert::assertNotEmpty($matches, "No form was sent to [{$to}].");
    }

    /** @param  list<string>|null  $retailerIds  null = any products (or the whole catalog) */
    public function assertProductsSent(string $to, ?array $retailerIds = null): void
    {
        $matches = array_filter($this->calls, fn ($c) => $c['path'] === 'messages/products'
            && $c['body']['to'] === $to && ($retailerIds === null || ($c['body']['products'] ?? []) === $retailerIds));

        Assert::assertNotEmpty($matches, "No products were sent to [{$to}].");
    }

    public function assertOtpSent(string $to): void
    {
        Assert::assertNotEmpty(array_filter($this->calls, fn ($c) => $c['path'] === 'otp/send' && $c['body']['to'] === $to), "No OTP was sent to [{$to}].");
    }

    public function assertNothingSent(): void
    {
        $sends = array_filter($this->calls, fn ($c) => str_starts_with($c['path'], 'messages/') || $c['path'] === 'otp/send');

        Assert::assertEmpty($sends, count($sends).' message(s) were sent unexpectedly.');
    }

    /** @return list<array{method: string, path: string, body: array<string, mixed>, key: string}> */
    public function calls(): array
    {
        return $this->calls;
    }

    /**
     * @param  array<string, mixed>  $body
     * @return array{0: int, 1: array<string, string>, 2: string}
     */
    private function respond(string $method, string $path, array $body): array
    {
        $json = fn (int $status, array $data) => [$status, ['Content-Type' => 'application/json'], (string) json_encode($data)];
        $id = $this->nextId++;

        return match (true) {
            str_starts_with($path, 'messages/') && $method === 'POST' => $json(201, ['data' => [
                'id' => $id, 'wamid' => "wamid.fake{$id}", 'to' => $body['to'] ?? null, 'status' => 'sent', 'type' => match ($path) { 'messages/text' => 'text', 'messages/form', 'messages/products' => 'interactive', default => 'template' },
            ]]),
            $path === 'otp/send' => $json(201, ['data' => ['otp_id' => "otp_fake{$id}", 'to' => $body['to'] ?? null, 'expires_at' => date(DATE_ATOM, time() + 600), 'message_id' => $id]]),
            $path === 'otp/verify' => ($body['code'] ?? null) === $this->validOtp
                ? $json(200, ['data' => ['verified' => true]])
                : $json(422, ['error' => ['code' => 'otp_invalid', 'message' => 'The code is not correct.']]),
            $path === 'contacts' && $method === 'PUT' => $json(201, ['data' => ['id' => $id, 'phone' => $body['phone'] ?? null, ...$body]]),
            default => $json(200, ['data' => [], 'meta' => ['current_page' => 1, 'last_page' => 1, 'total' => 0]]),
        };
    }
}
