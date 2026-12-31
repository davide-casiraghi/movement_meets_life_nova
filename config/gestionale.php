<?php

/*
 * Settings of the physiotherapy panel (/gestionale).
 * They will move to the "Impostazioni" page when it is built.
 */
return [

    // Time zone of the practice: dates are stored in UTC and shown in this zone.
    'timezone' => env('GESTIONALE_TIMEZONE', 'Europe/Rome'),

    // Where the patients are received: the address in the messages to them (booking confirmation, reminders,
    // directions). Invoices and forms have the one of Impostazioni > Dati studio, used here too when this is empty.
    'visit_address' => env('GESTIONALE_VISIT_ADDRESS', 'corso Vercelli 4, Torino'),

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
     * Online booking of the website ("Prenota un trattamento").
     * The free hours come from the working hours of the professional
     * (Impostazioni > Collaboratori > Orario Lavorativo) and their calendar.
     */
    'online_booking' => [
        // Empty: the first owner of the practice ("Fisioterapista" role).
        'professional_email' => env('GESTIONALE_BOOKING_PROFESSIONAL_EMAIL'),
        // Title of the event in the calendar. The texts of the page are in resources/lang/*/booking.php.
        'title' => 'Sessione da 60 minuti',
        'duration_minutes' => 60,
        // How far ahead and how soon a session can be booked.
        'days_ahead' => 90,
        'min_notice_hours' => 24,
        // Where the booking notification goes. Empty: the email of Impostazioni > Dati studio, else the professional.
        'notify_email' => env('GESTIONALE_BOOKING_NOTIFY_EMAIL'),
    ],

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

        // "Dicitura centrale" proposed for a new proforma.
        'proforma_central_text' => "Il presente documento non costituisce fattura valida ai fini del DpR 633 26/10/1972 e successive modifiche. La fattura definitiva verrà emessa all'atto del pagamento del corrispettivo (articolo 6, comma 3, DpR 633/72)",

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
            'updated_on' => '2026-12-24',
            'file' => 'informed_consent.html',
        ],
        'gdpr' => [
            'name' => 'GDPR - Consenso al trattamento dei dati personali e sensibili',
            'updated_on' => '2026-12-11',
            'file' => 'gdpr.html',
        ],
        // Bodywork / massage by the physiotherapist: still a health professional (L. 4/2013 does not
        // apply to health professions), so a specific informed consent like the clinical one.
        'bodywork_consent' => [
            'name' => 'Consenso informato al trattamento di bodywork e massaggio',
            'updated_on' => '2026-12-24',
            'file' => 'bodywork_consent.html',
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
            'studio.professione' => 'Professione o attività',
            'data_odierna' => 'Data di oggi',
        ],
        // Caselle SI / NO, barrate con la scelta fatta dal paziente quando firma.
        'Consensi' => [
            'consenso.appointment_reminders' => 'Promemoria appuntamenti (SI / NO)',
            'consenso.marketing' => 'Consenso Marketing (SI / NO)',
        ],
    ],

    /*
     * "Contabilità > Tasse": estimate for the regime forfettario with the INPS Gestione Separata.
     * "defaults" are proposed until the parameters of a year are saved from the page.
     */
    'taxes' => [
        'defaults' => [
            'coefficient' => 78,       // Health professions (allegato 4, L. 190/2014)
            'substitute_rate' => 5,    // First five years of a new activity, if the requirements are met; then 15
            'inps_rate' => 26.07,      // Professionals without another fund nor a pension (circ. INPS 8/2026)
        ],
        // The year proposed as "Primo anno di attività", until its parameters are saved.
        'first_year' => 2027,
        // Highest income subject to INPS contributions, by year. A missing year uses the last one known.
        'inps_income_cap' => [2025 => 120607, 2026 => 122295],
        // Revenue limits, by year: over "limit" the regime ends the year after, over "exit" at once.
        // 2027: Legge di Bilancio 2027; for the VAT the limit is still 85.000 €.
        'limits' => [
            2026 => ['limit' => 85000, 'exit' => 100000, 'vat_limit' => 85000],
            2027 => ['limit' => 100000, 'exit' => 115000, 'vat_limit' => 85000],
        ],
    ],

    // Data of the practice printed in the forms (placeholders "Studio").
    'studio' => [
        'practitioner' => env('GESTIONALE_PRACTITIONER', 'Casiraghi Davide'),
        'name' => env('GESTIONALE_STUDIO_NAME', ''),
        'street' => env('GESTIONALE_STUDIO_STREET', 'via don Giovenzana 6/a'),
        'postal_code' => env('GESTIONALE_STUDIO_POSTAL_CODE', '23880'),
        'city' => env('GESTIONALE_STUDIO_CITY', 'Casatenovo'),
        'province' => env('GESTIONALE_STUDIO_PROVINCE', 'LC'),
        'register_number' => env('GESTIONALE_REGISTER_NUMBER', ''),

        // Header of the proforma PDF ("Dott. Casiraghi Davide", P.IVA, Cell, Email).
        'title' => env('GESTIONALE_PRACTITIONER_TITLE', 'Dott.'),
        'vat_number' => env('GESTIONALE_VAT_NUMBER', ''),
        'phone' => env('GESTIONALE_STUDIO_PHONE', ''),
        'email' => env('GESTIONALE_STUDIO_EMAIL', ''), // empty: the email of the logged-in user
    ],
];

