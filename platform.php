<?php
declare(strict_types=1);
if (!defined('PIZZA_SITE')) {http_response_code(404); exit;}
date_default_timezone_set('Europe/Brussels');
ini_set('display_errors','0');
umask(0077);
const CENTRAL = 'hallo@pizzafoodtrucks.be';

function privateArea(): string {
    static $path=null;
    if ($path!==null) return $path;
    $root=realpath(($_SERVER['DOCUMENT_ROOT']??'') ?: __DIR__) ?: __DIR__;
    $fallback=__DIR__.'/.pz-data';
    $candidates=[dirname(__DIR__).'/.pizzafoodtrucks',dirname($root).'/pizza-beheer'];
    $home=function_exists('getenv')?getenv('HOME'):null;
    if ($home && str_starts_with($home,'/home/')) $candidates[]=rtrim($home,'/').'/.pizzafoodtrucks';
    // Gebruik een bestaande datamap altijd opnieuw, ook na een release.
    foreach (array_unique(array_merge($candidates,[$fallback])) as $dir) {
        if (@is_file($dir.'/.store')) {
            if (is_link($dir) || !is_writable($dir)) throw new RuntimeException('Opslag niet beschikbaar');
            if ($dir===$fallback) protectData($dir);
            return $path=$dir;
        }
    }
    foreach (array_unique($candidates) as $dir) {
        if (!@is_dir($dir) && !@mkdir($dir,0700) && !@is_dir($dir)) continue;
        if (@is_link($dir) || !@is_writable($dir) || !@realpath($dir)) continue;
        if (str_starts_with(realpath($dir).'/',rtrim($root,'/').'/')) continue;
        if (@file_put_contents($dir.'/.store','1',LOCK_EX)===1) return $path=$dir;
    }
    // Beperkte hostingpakketten laten alleen schrijven binnen de site toe.
    if (!is_dir($fallback) && !@mkdir($fallback,0700) && !is_dir($fallback)) throw new RuntimeException('Opslag niet beschikbaar');
    if (is_link($fallback)) throw new RuntimeException('Opslag niet beschikbaar');
    protectData($fallback);
    if (@file_put_contents($fallback.'/.store','1',LOCK_EX)!==1) throw new RuntimeException('Opslag niet beschikbaar');
    return $path=$fallback;
}
function protectData(string $dir): void {
    $guard="Require all denied\n";
    $file=$dir.'/.htaccess';
    if (@file_get_contents($file)!==$guard && @file_put_contents($file,$guard,LOCK_EX)!==strlen($guard)) throw new RuntimeException('Opslag niet afgeschermd');
}
function dataPath(string $file): string {
    if (str_starts_with($file,__DIR__.'/.pz-data/') && !str_ends_with($file,'.php')) return $file.'.php';
    return $file;
}
function dataPrefix(string $file): string {
    return str_starts_with($file,__DIR__.'/.pz-data/') ? "<?php http_response_code(404); exit; ?>\n" : '';
}
function withLock(string $dir, callable $work) {
    $fp = fopen($dir.'/data.lock','c+');
    if (!$fp || !flock($fp,LOCK_EX)) throw new RuntimeException('Lock mislukt');
    try {return $work();} finally {flock($fp,LOCK_UN);fclose($fp);}
}
function readData(string $path): array {
    $path=dataPath($path);
    if (!is_file($path)) return [];
    return json_decode(substr(file_get_contents($path),strlen(dataPrefix($path))),true,512,JSON_THROW_ON_ERROR);
}
function writeData(string $path,array $value): void {
    $path=dataPath($path);
    $tmp = $path.'.'.bin2hex(random_bytes(6)).'.tmp.php';
    $json = dataPrefix($path).json_encode($value,JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE);
    if (file_put_contents($tmp,$json)!==strlen($json) || !rename($tmp,$path)) {
        @unlink($tmp);
        throw new RuntimeException('Bewaren mislukt');
    }
}
function truckNames(): array {
    static $map = null;
    if ($map===null) {
        $raw=file_get_contents(__DIR__.'/aanbod.js');
        $items=json_decode(rtrim(substr($raw,strlen('const trucks = ')),";\n\r "),true,512,JSON_THROW_ON_ERROR);
        $map=array_column($items,'shortName','id');
    }
    if (function_exists('profilesAt')) {
        foreach(profilesAt(privateArea()) as $p) if(activeProfile($p)) $map[$p['id']]=$p['name'];
    }
    return $map;
}
function validAddress(string $address): bool {
    return filter_var($address,FILTER_VALIDATE_EMAIL)!==false && !preg_match('/[\s<>;,]/',$address);
}
function mailOut(string $to, string $subject, string $body, string $replyTo): bool {
    if (!validAddress($to) || !validAddress($replyTo) || !function_exists('mail')) return false;
    $headers = ['From'=>'Pizzafoodtrucks.be <'.CENTRAL.'>', 'Reply-To'=>$replyTo,
        'MIME-Version'=>'1.0','Content-Type'=>'text/plain; charset=UTF-8','Content-Transfer-Encoding'=>'base64'];
    $encoded = function_exists('mb_encode_mimeheader') ? mb_encode_mimeheader($subject,'UTF-8','B',"\r\n",9) : '=?UTF-8?B?'.base64_encode($subject).'?=';
    return @mail($to,$encoded,chunk_split(base64_encode($body)), $headers);
}
function recipient(array $fields,string $target,array $addresses): string {
    $type=$fields['type'];
    if ($target==='central' && in_array($type,['owner','contact','general'],true)) return CENTRAL;
    if ($type==='specific' && $target!==$fields['truckId']) throw new InvalidArgumentException();
    if (!in_array($type,['general','specific'],true) || !isset(truckNames()[$target])) throw new InvalidArgumentException();
    $address=$addresses[$target]??'';
    return validAddress($address) ? $address : '';
}
// Neem het verzoek eerst duurzaam op. Stuur alleen naar het serveradres van de gekozen truck.
function deliverLead(string $dir,string $ref,string $target,?callable $mail=null): string {
    if (!preg_match('/^PZ-[A-F0-9]{10}$/D',$ref)) throw new InvalidArgumentException();
    $file=$dir.'/'.$ref.'.json';
    $job=withLock($dir,static function()use($file,$dir,$target){
        $lead=readData($file);
        if (!$lead) throw new InvalidArgumentException();
        $dest=recipient($lead['fields'],$target,function_exists('liveAddresses')?liveAddresses($dir):readData($dir.'/addresses.json'));
        $current=$lead['deliveries'][$target]??[];
        if (in_array($current['state']??'',['sent','sending'],true)) return $current['state'];
        $state=$dest===''?'waiting':'sending';
        $lead['deliveries'][$target]=['state'=>$state,'at'=>time(),'email'=>$dest];
        writeData($file,$lead);
        return $dest===''?'waiting':[$lead,$dest];
    });
    if (is_string($job)) return $job;
    [$lead,$dest]=$job;
    $ok=false;
    try {
        [$subject,$body] = compose($lead['fields'],$lead['ref'],$lead['created']);
        $ok=($mail ?? 'mailOut')($dest,$subject,$body,$lead['fields']['email']);
    } catch (Throwable $e) { $ok=false; }
    $state=$ok?'sent':'failed';
    withLock($dir,static function()use($file,$target,$state){
        $lead=readData($file);
        $lead['deliveries'][$target]['state']=$state;
        $lead['deliveries'][$target]['at']=time();
        writeData($file,$lead);
    });
    return $state;
}
function compose(array $f, string $ref, int $created): array {
    $type = $f['type'];
    $label = $type === 'specific' ? 'Offerte voor '.truckNames()[$f['truckId']] : ($type === 'owner' ? 'Nieuwe pizzabakker' : ($type === 'contact' ? 'Contactbericht' : 'Algemene offerteaanvraag'));
    $parts = [$label, 'Referentie   '.$ref, 'Ontvangen    '.date('d/m/Y H:i',$created), '', 'CONTACT', $f['name'], $f['email'], $f['phone']];
    if (in_array($type,['general','specific'],true)) {
        $when = $f['date'] ? date('d/m/Y',strtotime($f['date'])) : 'Nog te bepalen';
        $overnight = $f['start'] && $f['end'] && $f['end'] < $f['start'];
        $hours = trim(($f['start'] ? 'vanaf '.$f['start'] : '').($f['end'] ? ' tot '.$f['end'] : '').($overnight ? ' (volgende dag)' : ''));
        $parts[] = '';
        $parts[] = 'FEEST';
        if ($type === 'specific') $parts[] = 'Trucknummer   '.$f['truckId'];
        if ($type === 'general') $parts[] = 'Gelegenheid   '.$f['event'];
        $parts[] = 'Datum         '.$when;
        $parts[] = 'Uren          '.($hours ?: 'Niet opgegeven');
        $parts[] = 'Gasten        '.$f['guests'];
        $parts[] = 'Locatie       '.implode(', ',array_filter([trim($f['street'].' '.$f['number']),trim($f['postcode'].' '.$f['city'])]));
        if ($f['preferences']) $parts[] = 'Wensen        '.$f['preferences'];
    }
    if ($f['message']) array_push($parts,'','BERICHT',$f['message']);
    return ["Pizzafoodtrucks.be | $label | $ref", implode("\n",$parts)];
}

