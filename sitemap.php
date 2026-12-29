<?php
declare(strict_types=1);
define('PIZZA_SITE',true);
require __DIR__.'/platform.php';
require __DIR__.'/profielen.php';
require __DIR__.'/pizzafoodtrucks/regio-aanbod.php';
header('Content-Type: application/xml; charset=utf-8');
header('Cache-Control: no-cache');
$xml=file_get_contents(__DIR__.'/sitemap.xml');
try {
    $profiles=profilesAt(privateArea());
    $links=profileLinks($profiles);
    $lines=explode("\n",$xml);
    foreach(originals() as $seed) if(isset($links[$seed['id']])) {
        $lines=array_filter($lines,static fn($line)=>!str_contains($line,'/'.$seed['url'].'</loc>'));
    }
    $inventory=regionalInventory(originals(),$profiles);
    foreach(regionalNames() as $slug=>$name) if(!regionalIndexable($inventory,$name)) {
        $url='https://www.pizzafoodtrucks.be/pizzafoodtrucks/'.$slug.'/';
        $lines=array_filter($lines,static fn($line)=>!str_contains($line,'<loc>'.$url.'</loc>'));
    }
    $extra='';
    foreach($profiles as $p) if(activeProfile($p)) {
        $extra.=' <url><loc>https://www.pizzafoodtrucks.be/truck.php?id='.rawurlencode($p['id'])."</loc></url>\n";
    }
    $xml=str_replace('</urlset>',$extra.'</urlset>',implode("\n",$lines));
} catch (Throwable $e) {error_log('Sitemap niet bijgewerkt');}
echo $xml;

