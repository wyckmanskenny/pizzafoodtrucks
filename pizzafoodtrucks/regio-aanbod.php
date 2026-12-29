<?php
declare(strict_types=1);
if (!defined('PIZZA_SITE')) {http_response_code(404);exit;}
function regionalNames(): array {
    return ['antwerpen'=>'Antwerpen','limburg'=>'Limburg','oost-vlaanderen'=>'Oost-Vlaanderen','west-vlaanderen'=>'West-Vlaanderen','vlaams-brabant'=>'Vlaams-Brabant'];
}
function regionalInventory(array $seeds,array $profiles): array {
    $links=profileLinks($profiles);
    $output=[];
    foreach($seeds as $item) if(!isset($links[$item['id']])) $output[]=$item;
    foreach($profiles as $p) if(activeProfile($p)) $output[]=profileData($p);
    return $output;
}
function regionalTrucks(array $inventory,string $region): array {
    return array_values(array_filter($inventory,static fn($t)=>in_array($region,$t['regions']??[],true)));
}
function regionalIndexable(array $inventory,string $region): bool {
    return count(regionalTrucks($inventory,$region))>=2;
}
