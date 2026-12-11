<?php

namespace App\Services\Gestionale;

use Illuminate\Support\Facades\Http;
use RuntimeException;

/**
 * WhatsApp Business Platform (Meta Cloud API) for the automatic reminders: off until the token, the
 * phone number id and the approved message template are set on the server (.env WHATSAPP_CLOUD_*).
 * A message started by the studio must use a template approved by Meta (category "Utility", about
 * 0,025 € each); its {{1}}, {{2}}... are filled with the given parameters.
 */
class WhatsAppCloud
{
    /** On, with the template of the reminders (to a legal representative: the one for the representative). */
    public static function configured(bool $representative = false): bool
    {
        return filled(config('services.whatsapp_cloud.token'))
            && filled(config('services.whatsapp_cloud.phone_number_id'))
            && filled(self::reminderTemplate($representative));
    }

    public static function reminderTemplate(bool $representative = false): ?string
    {
        return config($representative ? 'services.whatsapp_cloud.reminder_template_representative' : 'services.whatsapp_cloud.reminder_template') ?: null;
    }

    /**
     * Sends the template to a number with the country code, digits only (e.g. 393331234567).
     *
     * @param  array<int, string>  $parameters  for {{1}}, {{2}}... of the body
     *
     * @throws RuntimeException when not configured or refused by Meta
     */
    public static function sendTemplate(string $to, string $template, array $parameters): void
    {
        if (! self::configured()) {
            throw new RuntimeException('WhatsApp Business Platform non configurato.');
        }

        $url = sprintf('https://graph.facebook.com/%s/%s/messages',
            config('services.whatsapp_cloud.version', 'v21.0'), config('services.whatsapp_cloud.phone_number_id'));

        $response = Http::withToken((string) config('services.whatsapp_cloud.token'))
            ->acceptJson()
            ->timeout(20)
            ->post($url, [
                'messaging_product' => 'whatsapp',
                'to' => $to,
                'type' => 'template',
                'template' => [
                    'name' => $template,
                    'language' => ['code' => config('services.whatsapp_cloud.language', 'it')],
                    'components' => [[
                        'type' => 'body',
                        // WhatsApp refuses new lines and long spaces in the parameters.
                        'parameters' => array_map(fn (string $text) => ['type' => 'text', 'text' => trim(preg_replace('/\s+/', ' ', $text)) ?: '-'], $parameters),
                    ]],
                ],
            ]);

        if ($response->failed()) {
            // Not the body: it could hold the number.
            throw new RuntimeException('WhatsApp Business Platform: invio rifiutato (HTTP '.$response->status().', '.($response->json('error.code') ?? '-').').');
        }
    }
}
