<?php

/*
 * One app, two public websites:
 * - "mml": movementmeetslife.com (Contact Improvisation, classes, bodywork), plus the gestionale and the backend;
 * - "fisio": iltuofisio.it (physiotherapy), routes/fisio.php and resources/views/fisio.
 *
 * See App\Support\Site.
 */
return [
    'fisio' => [
        // "iltuofisio.it". Empty: the second website doesn't exist and movementmeetslife.com is as before.
        'domain' => env('FISIO_DOMAIN'),

        // false: iltuofisio.it can be seen but not indexed, and movementmeetslife.com doesn't change.
        // true: the physiotherapy page and its articles leave movementmeetslife.com with a 301.
        'launched' => (bool) env('FISIO_LAUNCHED', false),

        // Logo in public/ ("images/fisio/logo.svg"). Empty: the name is written as text.
        'logo' => env('FISIO_LOGO'),

        // Same place as the map of movementmeetslife.com.
        'map_query' => env('FISIO_MAP_QUERY', 'corso Vercelli 5, 10152 Torino'),
    ],
];
