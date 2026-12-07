<?php

use Illuminate\Foundation\Application;
use Illuminate\Http\Request;
// Laravel lietotnes sākuma punkts, kas inicializē lietotni un apstrādā ienākošo pieprasījumu
define('LARAVEL_START', microtime(true));
if (file_exists($maintenance = __DIR__.'/../storage/framework/maintenance.php')) {
    require $maintenance;
}

// Reģistrē automātisko ielādi, kas ļauj automātiski ielādēt nepieciešamās klases
require __DIR__.'/../vendor/autoload.php';

// Bootstrap Laravel lietotni, kas ielādē konfigurācijas failus un sagatavo lietotni darbībai
/** @var Application $app */
$app = require_once __DIR__.'/../bootstrap/app.php';

$app->handleRequest(Request::capture());
