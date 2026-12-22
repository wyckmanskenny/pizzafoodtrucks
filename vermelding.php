<?php
declare(strict_types=1);
define('PIZZA_SITE',true);
require __DIR__.'/platform.php';
require __DIR__.'/profielen.php';
$slug=is_string($_GET['slug']??null)?$_GET['slug']:'';
foreach (originals() as $truck) {
    if ($truck['url']!=='foodtruck/'.$slug.'/') continue;
    $link=profileLinks(profilesAt(privateArea()))[$truck['id']]??null;
    header('Cache-Control: no-cache');
    if ($link) {
        header('Location: '.(activeProfile($link)?'/truck.php?id='.$link['id']:'/pizzafoodtrucks/'),true,302);
        exit;
    }
    readfile(__DIR__.'/'.$truck['url'].'index.html');
    exit;
}
http_response_code(404);
