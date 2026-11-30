<?php

/*
 * Settings of the physiotherapy panel (/gestionale).
 * They will move to the "Impostazioni" page when it is built.
 */
return [

    // Time zone of the practice: dates are stored in UTC and shown in this zone.
    'timezone' => env('GESTIONALE_TIMEZONE', 'Europe/Rome'),

    // Name of the (single) calendar of the practice.
    'calendar_name' => env('GESTIONALE_CALENDAR_NAME', 'Studio'),

    /*
     * Opening hours used by "Trova disponibilità".
     * Keys are ISO weekdays (1 = Monday ... 7 = Sunday); each day has a list of [from, to] blocks.
     */
    'working_hours' => [
        1 => [['09:00', '13:00'], ['14:00', '20:00']],
        2 => [['09:00', '13:00'], ['14:00', '20:00']],
        3 => [['09:00', '13:00'], ['14:00', '20:00']],
        4 => [['09:00', '13:00'], ['14:00', '20:00']],
        5 => [['09:00', '13:00'], ['14:00', '20:00']],
        6 => [],
        7 => [],
    ],

    // Free slots are proposed every N minutes and right after the end of each appointment.
    'slot_step_minutes' => 30,

    /*
     * Defaults of a new invoice ("Nuova fattura").
     */
    'invoice' => [
        'type' => 'health',
        'payment_method' => 'cash',
        'tax_regime' => 'RF19',            // Regime forfettario
        'pension_fund' => 'inps_separate', // Gestione Separata INPS
        'contribution_enabled' => true,
        'contribution_rate' => 4,
        'contribution_included' => true,
        'stamp_amount' => 2,
        'withholding_rate' => 20,
        'vat_code' => 'N2.2',              // Non soggette - regime forfettario

        'bank' => [
            'name' => env('GESTIONALE_BANK_NAME'),
            'holder' => env('GESTIONALE_BANK_HOLDER'),
            'iban' => env('GESTIONALE_BANK_IBAN'),
            'bic' => env('GESTIONALE_BANK_BIC'),
        ],

        // "Scegli Template" of the "Dicitura centrale"; the default one is pre-filled.
        'central_texts' => [
            [
                'name' => 'Dicitura personalizzata 1',
                'default' => true,
                'text' => "Operazione effettuata ai sensi dell'articolo 1, commi da 54 a 89 della Legge n. 190/2014, così come modificato dalla Legge numero 208/2015. Si richiede la non applicazione della ritenuta d'acconto ai sensi dell'articolo 1 comma 67 della Legge numero 190/2014.",
            ],
        ],
    ],

    /*
     * Modulistica.
     *
     * "Libreria Standard": ready-made forms. "file" is their HTML in
     * resources/forms (with {{placeholders}}); without it the form is still a
     * placeholder ("in arrivo").
     */
    'form_library' => [
        'informed_consent' => [
            'name' => 'Consenso informato al trattamento fisioterapico e al preventivo',
            'updated_on' => '2026-11-30',
            'file' => 'informed_consent.html',
        ],
        'gdpr' => [
            'name' => 'GDPR - Consenso al trattamento dei dati personali e sensibili',
            'updated_on' => '2026-11-30',
            'file' => 'gdpr.html',
        ],
    ],

    // "Inserisci placeholder" of the editor: replaced with the real data when a form is generated.
    'form_placeholders' => [
        'Paziente' => [
            'paziente.nome_completo' => 'Nome e cognome',
            'paziente.nome' => 'Nome',
            'paziente.cognome' => 'Cognome',
            'paziente.codice_fiscale' => 'Codice fiscale',
            'paziente.data_nascita' => 'Data di nascita',
            'paziente.luogo_nascita' => 'Luogo di nascita',
            'paziente.indirizzo' => 'Indirizzo',
            'paziente.indirizzo_completo' => 'Indirizzo completo (via, CAP, città)',
            'paziente.email' => 'Email',
            'paziente.cellulare' => 'Cellulare',
        ],
        'Rappresentante legale' => [
            'rappresentante.nome_completo' => 'Nome e cognome',
            'rappresentante.codice_fiscale' => 'Codice fiscale',
        ],
        'Studio' => [
            'fisioterapista.nome_completo' => 'Nome del fisioterapista',
            'studio.nome' => 'Nome dello studio',
            'studio.indirizzo' => 'Sede dello studio',
            'studio.albo' => 'N. iscrizione all\'albo',
            'data_odierna' => 'Data di oggi',
        ],
    ],

    // Data of the practice printed in the forms (placeholders "Studio").
    'studio' => [
        'practitioner' => env('GESTIONALE_PRACTITIONER', 'Casiraghi Davide'),
        'name' => env('GESTIONALE_STUDIO_NAME', ''),
        'address' => env('GESTIONALE_STUDIO_ADDRESS', 'via Giovenzana 6/a, Casatenovo (LC), 23880'),
        'register_number' => env('GESTIONALE_REGISTER_NUMBER', ''),
    ],
];

