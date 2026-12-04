<?php

declare(strict_types=1);

namespace GeekAds\Laravel\Http;

use Closure;
use GeekAds\Exceptions\InvalidSignatureException;
use GeekAds\Webhook;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Route middleware "geekads.webhook": rejects deliveries with a bad or old signature and puts the
 * verified event on the request:
 *
 *   Route::post('geekads/webhook', HandleGeekAds::class)->middleware('geekads.webhook')->withoutMiddleware(VerifyCsrfToken::class);
 *   // in the controller: $event = $request->attributes->get('geekads_event');
 */
class VerifyGeekAdsWebhook
{
    public function handle(Request $request, Closure $next): Response
    {
        try {
            $event = Webhook::verify(
                $request->getContent(),
                (string) $request->header('X-GeekAds-Signature', ''),
                (string) config('geekads.webhook_secret', ''),
            );
        } catch (InvalidSignatureException $e) {
            return response()->json(['error' => $e->getMessage()], 400);
        }

        $request->attributes->set('geekads_event', $event);

        return $next($request);
    }
}
