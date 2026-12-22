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
try {
    $profiles=profilesAt(privateArea());
    $links=profileLinks($profiles);
    $output=[];
    foreach(originals() as $item) {
        if (!isset($links[$item['id']])) $output[]=$item;
    }
    foreach($profiles as $p) if (activeProfile($p)) {
        $item=profileData($p);
        if (!empty($p['replaces'])) $item['previousId']=$p['replaces'];
        $output[]=$item;
    }
    $json=json_encode($output,JSON_HEX_TAG|JSON_HEX_AMP|JSON_THROW_ON_ERROR|JSON_UNESCAPED_UNICODE);
    echo 'const trucks = '.$json.';';
} catch (Throwable $e) {error_log('Pizzafoodtrucks profieloverzicht niet beschikbaar');readfile(__DIR__.'/aanbod.js');}
