<?php

namespace App\Support\Gestionale;

use App\Models\StudioSetting;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;

/**
 * Practice data and invoice defaults, as saved in Gestionale > Impostazioni.
 * What was never saved comes from config/gestionale.php.
 */
class Studio
{
    public const LOGO_DISK = 'private';

    public const DEFAULT_FOOTER = 'Ai sensi del D.Lgs. 196/2003 Vi informiamo che i vostri dati saranno utilizzati esclusivamente per i fini connessi ai rapporti commerciali tra di noi in essere. Vi preghiamo di controllare i vostri dati anagrafici, la P. IVA e il Cod. Fiscale. Non ci riteniamo responsabili di eventuali errori.';

    /** Keys of config('gestionale.invoice') that are set in "Fiscalità" / "Personalizzazioni". */
    private const INVOICE_KEYS = [
        'tax_regime' => 'tax_regime',
        'pension_fund' => 'pension_fund',
        'stamp_amount' => 'stamp_amount',
        'stamp_enabled' => 'stamp_enabled',
        'stamp_charged_to_issuer' => 'stamp_charged_to_issuer',
        'stamp_virtual' => 'stamp_virtual',
        'contribution_rate' => 'contribution_rate',
        'contribution_enabled' => 'contribution_enabled',
        'contribution_included' => 'contribution_included',
        'withholding_enabled' => 'withholding_enabled',
        'bank.name' => 'bank_name',
        'bank.holder' => 'bank_holder',
        'bank.iban' => 'iban',
        'bank.bic' => 'bic',
        'central_texts' => 'central_texts',
    ];

    /** Kept in the container (one read per request, nothing left between tests). */
    private const BINDING = 'gestionale.studio-setting';

    public static function setting(): StudioSetting
    {
        if (! app()->bound(self::BINDING)) {
            $setting = Schema::hasTable('studio_settings') ? StudioSetting::query()->first() : null;
            app()->instance(self::BINDING, $setting ?? new StudioSetting(['data' => []]));
        }

        return app(self::BINDING);
    }

    public static function flush(): void
    {
        app()->forgetInstance(self::BINDING);
    }

    /** @return array<string, mixed> */
    public static function data(): array
    {
        return static::setting()->data ?? [];
    }

    public static function get(string $key, mixed $default = null): mixed
    {
        return data_get(static::data(), $key, $default);
    }

    public static function isSaved(): bool
    {
        // The default template of the Esercizi and the parameters of "Contabilità > Tasse" are kept here too, but they are not the data of the practice.
        return \Illuminate\Support\Arr::except(static::data(), ['exercise_template', 'exercise_template_saved_at', 'taxes', 'tax_plan']) !== [];
    }

    public static function isCompany(): bool
    {
        return static::get('entity_type') === 'company';
    }

    /**
     * The practice, with the keys of config('gestionale.studio'):
     * practitioner, name, street, postal_code, city, province, register_number,
     * title, vat_number, phone, email; plus tax_code and pec.
     */
    public static function config(): array
    {
        $config = config('gestionale.studio');

        if (! static::isSaved()) {
            return $config + ['tax_code' => '', 'pec' => '', 'profession' => ''];
        }

        $name = static::isCompany()
            ? (string) static::get('company_name')
            : trim(static::get('first_name').' '.static::get('last_name'));

        return [
            'practitioner' => $name,
            'name' => static::isCompany() ? (string) static::get('company_name') : (string) ($config['name'] ?? ''),
            'street' => (string) static::get('street'),
            'postal_code' => (string) static::get('postal_code'),
            'city' => (string) static::get('city'),
            'province' => (string) static::get('province'),
            'register_number' => (string) static::get('register_number'),
            // "Professione o attività" of Impostazioni > Dati studio > Generali.
            'profession' => (string) static::get('profession'),
            'title' => static::get('show_title', true) ? (string) static::get('professional_title', $config['title'] ?? '') : '',
            'vat_number' => (string) static::get('vat_number'),
            'tax_code' => static::get('show_tax_code') ? (string) static::get('tax_code') : '',
            'phone' => (string) (static::get('mobile') ?: static::get('phone')),
            'email' => (string) static::get('email'),
            'pec' => (string) static::get('pec'),
        ];
    }

    /** Who signs the messages to the patients ("Grazie e a presto, Davide"): the first name of the physiotherapist, or the company. */
    public static function senderName(): string
    {
        return trim((string) (static::isCompany() ? static::get('company_name') : static::get('first_name')));
    }

    /** A default of a new invoice, like config("gestionale.invoice.$key"). */
    public static function invoice(string $key): mixed
    {
        $saved = self::INVOICE_KEYS[$key] ?? null;

        if ($saved !== null && array_key_exists($saved, static::data())) {
            return static::data()[$saved];
        }

        return config("gestionale.invoice.$key");
    }

    /** "Dicitura centrale" proposed for a new invoice. */
    public static function defaultCentralText(): ?string
    {
        return collect(static::invoice('central_texts'))->firstWhere('default', true)['text'] ?? null;
    }

    public static function footerText(): string
    {
        return (string) static::get('footer_text', self::DEFAULT_FOOTER);
    }

    public static function footerOnProforma(): bool
    {
        return (bool) static::get('footer_on_proforma', true);
    }

    public static function hideRevenueSummary(): bool
    {
        return (bool) static::get('hide_revenue_summary', false);
    }

    public static function logoPath(): ?string
    {
        $path = static::setting()->logo_path;

        return $path && Storage::disk(self::LOGO_DISK)->exists($path) ? $path : null;
    }

    /** The logo as a data URI, for PDFs and printed pages. */
    public static function logoDataUri(): ?string
    {
        $path = static::logoPath();

        if (! $path) {
            return null;
        }

        $disk = Storage::disk(self::LOGO_DISK);

        return 'data:'.$disk->mimeType($path).';base64,'.base64_encode($disk->get($path));
    }
}
