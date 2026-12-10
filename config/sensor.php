<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Zona horaria de visualización
    |--------------------------------------------------------------------------
    |
    | Toda la base de datos guarda fechas en UTC. Esta zona se usa únicamente
    | para mostrar los datos en el dashboard.
    |
    */

    'display_timezone' => env('APP_DISPLAY_TZ', 'America/Argentina/Buenos_Aires'),

    /*
    |--------------------------------------------------------------------------
    | Seguridad de la ingesta
    |--------------------------------------------------------------------------
    */

    'api_key_header' => 'X-API-Key',

    'max_readings_per_request' => 50,

    /*
    |--------------------------------------------------------------------------
    | Administración del panel
    |--------------------------------------------------------------------------
    |
    | Si ADMIN_TOKEN está vacío, el panel queda abierto (sin login), tal como
    | se definió para este proyecto. Si se define un token, las acciones de
    | creación/edición/borrado de dispositivos lo van a requerir.
    |
    */

    'admin_token' => env('ADMIN_TOKEN'),

    'offline_minutes_default' => (int) env('SENSOR_OFFLINE_MINUTES', 30),

];
