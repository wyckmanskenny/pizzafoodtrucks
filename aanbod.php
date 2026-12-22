<?php
declare(strict_types=1);
define('PIZZA_SITE',true);
require __DIR__.'/platform.php';
require __DIR__.'/profielen.php';
header('Content-Type: application/javascript; charset=utf-8');
header('X-Content-Type-Options: nosniff');
header('Cache-Control: no-store');
header('X-LiteSpeed-Cache-Control: no-cache');
header('X-Robots-Tag: noindex');
readfile(__DIR__.'/aanbod.js');
try {
    foreach(profilesAt(privateArea()) as $p) {
        if (activeProfile($p)) echo "\ntrucks.push(",json_encode(profileData($p), JSON_HEX_TAG|JSON_HEX_AMP|JSON_THROW_ON_ERROR),");";
    }
} catch (Throwable $e) {error_log('Pizzafoodtrucks profieloverzicht niet beschikbaar');}
