<?php

declare(strict_types=1);

namespace GeekAds\Laravel\Notifications;

use GeekAds\Laravel\GeekAdsManager;
use Illuminate\Notifications\Notification;
use InvalidArgumentException;

/**
 * Notification channel "geekads". The notifiable says where to send:
 *
 *   public function routeNotificationForGeekads(): ?string { return $this->whatsapp_number; }
 *
 * and the notification builds the message:
 *
 *   public function via($notifiable): array { return ['geekads']; }
 *   public function toGeekAds($notifiable): GeekAdsMessage { return GeekAdsMessage::template('order_update', 'en')->body($this->order->number); }
 */
class GeekAdsChannel
{
    public function __construct(private readonly GeekAdsManager $geekads) {}

    /**
     * @return array<string, mixed>|null the sent message, or null when the notifiable has no number
     */
    public function send(object $notifiable, Notification $notification): ?array
    {
        $to = method_exists($notifiable, 'routeNotificationFor') ? $notifiable->routeNotificationFor('geekads', $notification) : null;

        if (! is_string($to) || $to === '') {
            return null;
        }

        if (! method_exists($notification, 'toGeekAds')) {
            throw new InvalidArgumentException($notification::class.' must define toGeekAds($notifiable): GeekAdsMessage.');
        }

        $message = $notification->toGeekAds($notifiable);

        if (! $message instanceof GeekAdsMessage) {
            throw new InvalidArgumentException($notification::class.'::toGeekAds() must return a GeekAdsMessage.');
        }

        $client = $message->apiKey !== null ? $this->geekads->forKey($message->apiKey) : $this->geekads->client();

        return $message->kind === 'text'
            ? $client->messages()->text($to, $message->text)
            : $client->messages()->template($to, $message->template, $message->language, $message->bodyParams, $message->components, $message->idempotencyKey);
    }
}
