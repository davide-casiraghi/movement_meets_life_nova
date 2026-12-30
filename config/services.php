<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Third Party Services
    |--------------------------------------------------------------------------
    |
    | This file is for storing the credentials for third party services such
    | as Mailgun, Postmark, AWS and more. This file provides the de facto
    | location for this type of information, allowing packages to have
    | a conventional file to locate the various service credentials.
    |
    */

    'mailgun' => [
        'domain' => env('MAILGUN_DOMAIN'),
        'secret' => env('MAILGUN_SECRET'),
        'endpoint' => env('MAILGUN_ENDPOINT', 'api.mailgun.net'),
    ],

    'postmark' => [
        'token' => env('POSTMARK_TOKEN'),
    ],

    'ses' => [
        'key' => env('AWS_ACCESS_KEY_ID'),
        'secret' => env('AWS_SECRET_ACCESS_KEY'),
        'region' => env('AWS_DEFAULT_REGION', 'us-east-1'),
    ],

    // "Write me on WhatsApp" button in the footer: international number, e.g. 393331234567 (empty = service unavailable)
    'whatsapp' => [
        'number' => env('WHATSAPP_NUMBER'),
    ],

    // WhatsApp Business Platform (Meta Cloud API) for the automatic reminders of the gestionale.
    // Empty token, number id or template: WhatsApp is off (only email).
    'whatsapp_cloud' => [
        'token' => env('WHATSAPP_CLOUD_TOKEN'),
        'phone_number_id' => env('WHATSAPP_CLOUD_PHONE_NUMBER_ID'),
        // Approved template (category Utility, Italian): {{1}} name, {{2}} when, {{3}} where, {{4}} phone of the
        // studio, {{5}} link to stop the reminders.
        'reminder_template' => env('WHATSAPP_CLOUD_REMINDER_TEMPLATE'),
        // To the legal representative (minors, patients with a representative): {{1}} name of the representative,
        // {{2}} name of the patient, {{3}} when, {{4}} where, {{5}} phone of the studio, {{6}} link to stop the reminders.
        'reminder_template_representative' => env('WHATSAPP_CLOUD_REMINDER_TEMPLATE_REPRESENTATIVE'),
        'language' => env('WHATSAPP_CLOUD_LANGUAGE', 'it'),
        'version' => env('WHATSAPP_CLOUD_API_VERSION', 'v21.0'),
    ],

    // Google Analytics of movementmeetslife.com: loaded only after the consent (resources/views/analytics.blade.php).
    'google_analytics' => [
        'id' => env('GOOGLE_ANALYTICS_ID', env('APP_ENV') === 'production' ? 'G-E8J8KSDTGD' : null),
    ],

    'twitter' => [
        'client_id' => env('TWITTER_CLIENT_ID'),
        'client_secret' => env('TWITTER_CLIENT_SECRET'),
        'redirect' => env('TWITTER_REDIRECT_URI'),


      'consumer_key'    => env('TWITTER_CONSUMER_KEY'),
      'consumer_secret' => env('TWITTER_CONSUMER_SECRET'),
      'access_token'    => env('TWITTER_ACCESS_TOKEN'),
      'access_secret'   => env('TWITTER_ACCESS_SECRET')
    ],


];
