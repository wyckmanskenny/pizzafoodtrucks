<?php
declare(strict_types=1);
if (!defined('PIZZA_SITE')) {http_response_code(404); exit;}
date_default_timezone_set('Europe/Brussels');
ini_set('display_errors','0');
umask(0077);
const CENTRAL = 'hallo@pizzafoodtrucks.be';

function privateArea(): string {
    $dir = dirname(__DIR__).'/.pizzafoodtrucks';
    if (!is_dir($dir) && !@mkdir($dir,0700) && !is_dir($dir)) throw new RuntimeException('Opslag niet beschikbaar');
    if (is_link($dir) || !is_writable($dir)) throw new RuntimeException('Geen private opslag');
    $root = realpath($_SERVER['DOCUMENT_ROOT'] ?? __DIR__) ?: __DIR__;
    if (strpos(realpath($dir).'/',rtrim($root,'/').'/')===0) throw new RuntimeException('Geen private opslag');
    return $dir;
}
function withLock(string $dir, callable $work) {
    $fp = fopen($dir.'/data.lock','c+');
    if (!$fp || !flock($fp,LOCK_EX)) throw new RuntimeException('Lock mislukt');
    try {return $work();} finally {flock($fp,LOCK_UN);fclose($fp);}
}
function readData(string $path): array {
    if (!is_file($path)) return [];
    return json_decode(file_get_contents($path),true,512,JSON_THROW_ON_ERROR);
}
function writeData(string $path,array $value): void {
    $tmp = $path.'.'.bin2hex(random_bytes(6)).'.tmp';
    $json = json_encode($value,JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE);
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
        $dest=recipient($lead['fields'],$target,readData($dir.'/addresses.json'));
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

