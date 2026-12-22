<?php
declare(strict_types=1);
if (!defined('PIZZA_SITE')) {http_response_code(404);exit;}
function ensureFolders(string $dir): void {
    foreach (['photos','profiles'] as $name) {
        $path=$dir.'/'.$name;
        if (!is_dir($path) && !@mkdir($path,0700) && !is_dir($path)) throw new RuntimeException('Opslag niet beschikbaar');
        if (is_link($path)) throw new RuntimeException('Ongeldige map');
    }
}
function profilesAt(string $dir): array {
    $items=[];
    foreach (glob(dataPath($dir.'/profiles/*.json')) ?: [] as $file) {
        $p=readData($file);
        if (!empty($p['id'])) $items[$p['id']]=$p;
    }
    return $items;
}
function profileAt(string $dir,string $id): array {
    if (!preg_match('/^[1-9][0-9]{7}$/D',$id)) return [];
    $p=readData($dir.'/profiles/'.$id.'.json');
    return ($p['id']??'')===$id?$p:[];
}
function activeProfile(array $p): bool {
    return ($p['approved']??false)===true && ($p['status']??'')==='live' && validAddress($p['verifiedReceiver']??'') && !empty($p['image']);
}
function photoURL(string $id,string $file): string {
    $base=defined('PIZZA_ADMIN')?'/admin':(defined('PIZZA_OWNER')?'/uitbater':'');
    return $base.'/foto.php?id='.rawurlencode($id).'&file='.rawurlencode($file);
}
function profileData(array $p): array {
    $id=(string)$p['id'];
    $d=array_intersect_key($p,array_flip(['id','name','about','description','concept','regions','tags','events','minGuests','maxGuests','closedDates','closedDays','availability']));
    $d['shortName']=$p['name'];
    $d['image']=photoURL($id,$p['image']);
    $d['alt']='Pizzafoodtruck van '.$d['name'];
    $d['photos']=array_map(static fn($v)=>photoURL($id,$v),$p['photos']??[]);
    $d['url']='truck.php?id='.$id;
    $d['quoteUrl']='offerte-foodtruck.html?id='.$id;
    return $d;
}
function publicProfile(string $id): ?array {
    $p=profileAt(privateArea(),$id);
    return activeProfile($p)?profileData($p):null;
}
function ownerProfile(string $dir,string $email): array {
    ensureFolders($dir);
    return withLock($dir,static function()use($dir,$email){
        foreach (profilesAt($dir) as $p) if ($p['owner']===$email) return $p;
        do {$id=(string)random_int(10000000,99999999);} while (profileAt($dir,$id));
        $p=['id'=>$id,'owner'=>$email,'created'=>time(),'receiver'=>$email,'verifiedReceiver'=>$email,'status'=>'draft',
            'approved'=>false,'image'=>'','photos'=>[],'name'=>'','concept'=>'','description'=>'','about'=>'',
            'minGuests'=>'','maxGuests'=>'','events'=>[],'regions'=>[],'tags'=>[],'availability'=>'','closedDates'=>[],'closedDays'=>[]];
        writeData($dir.'/profiles/'.$id.'.json',$p);
        return $p;
    });
}
function liveAddresses(string $dir): array {
    $a=readData($dir.'/addresses.json');
    foreach(profilesAt($dir) as $p) {
        if (!empty($p['replaces'])) unset($a[$p['replaces']]);
        if (activeProfile($p)) {
            $a[$p['id']]=$p['verifiedReceiver'];
            if (!empty($p['replaces'])) $a[$p['replaces']]=$p['verifiedReceiver'];
        }
    }
    return $a;
}
function unavailableDay(array $p,string $date): bool {
    return in_array($date,$p['closedDates']??[],true) ||
        in_array(date('N',strtotime($date)),$p['closedDays']??[],true);
}

function originals(): array {
    $source=file_get_contents(__DIR__.'/aanbod.js');
    return json_decode(rtrim(substr($source,strlen('const trucks = ')),";\n\r "),true,512,JSON_THROW_ON_ERROR);
}
function profileLinks(array $profiles): array {
    $linked=[];
    foreach($profiles as $p) if(!empty($p['replaces'])) $linked[$p['replaces']]=$p;
    return $linked;
}
