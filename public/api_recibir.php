<?php

/**
 * Punto de entrada compatible con el firmware de la sonda.
 *
 * El firmware hace POST a /api_recibir.php. nginx ejecuta este archivo y
 * Laravel resuelve la ruta POST /api_recibir.php declarada en routes/web.php.
 *
 * Importante: ajustamos SCRIPT_NAME para que Symfony no tome el nombre del
 * archivo como "base path" (si no, el path interno queda vacío y matchea "/").
 */

$_SERVER['SCRIPT_NAME'] = '/index.php';
$_SERVER['PHP_SELF'] = '/index.php';
$_SERVER['SCRIPT_FILENAME'] = __DIR__.'/index.php';

require __DIR__.'/index.php';
