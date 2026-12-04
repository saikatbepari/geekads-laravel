<?php

declare(strict_types=1);

namespace GeekAds\Laravel\Notifications;

/**
 * What a notification sends over WhatsApp. Return it from toGeekAds():
 *
 *   return GeekAdsMessage::template('invoice_ready', 'en')
 *       ->body($invoice->number, $invoice->total)
 *       ->document($invoice->pdfUrl, "{$invoice->number}.pdf");
 */
final class GeekAdsMessage
{
    /** @var list<string> */
    public array $bodyParams = [];

    /** @var list<array<string, mixed>> */
    public array $components = [];

    public ?string $idempotencyKey = null;

    /** Send with this workspace's key instead of the default (partner apps). */
    public ?string $apiKey = null;

    private function __construct(
        public readonly string $kind,
        public readonly string $template = '',
        public readonly string $language = '',
        public readonly string $text = '',
    ) {}

    public static function template(string $name, string $language): self
    {
        return new self('template', $name, $language);
    }

    /** Free-form text: only delivered within 24 hours of the customer's last message. */
    public static function text(string $text): self
    {
        return new self('text', text: $text);
    }

    public function body(string ...$params): self
    {
        $this->bodyParams = array_values($params);

        return $this;
    }

    public function image(string $url): self
    {
        return $this->header('image', ['link' => $url]);
    }

    public function document(string $url, ?string $filename = null): self
    {
        return $this->header('document', array_filter(['link' => $url, 'filename' => $filename]));
    }

    public function video(string $url): self
    {
        return $this->header('video', ['link' => $url]);
    }

    /** Fills the {{1}} of a URL button (index 0 = first button). */
    public function urlButton(string $suffix, int $index = 0): self
    {
        $this->components[] = ['type' => 'button', 'sub_type' => 'url', 'index' => (string) $index, 'parameters' => [['type' => 'text', 'text' => $suffix]]];

        return $this;
    }

    /** @param  array<string, mixed>  $component  a raw WhatsApp component */
    public function component(array $component): self
    {
        $this->components[] = $component;

        return $this;
    }

    public function idempotencyKey(string $key): self
    {
        $this->idempotencyKey = $key;

        return $this;
    }

    public function usingKey(string $apiKey): self
    {
        $this->apiKey = $apiKey;

        return $this;
    }

    /** @param  array<string, mixed>  $media */
    private function header(string $type, array $media): self
    {
        array_unshift($this->components, ['type' => 'header', 'parameters' => [['type' => $type, $type => $media]]]);

        return $this;
    }
}
