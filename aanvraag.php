<?php
declare(strict_types=1);
// Ontvang alle aanvragen op één privé ingesteld adres buiten public_html.
define('PIZZA_SITE',true);
require __DIR__.'/platform.php';
require __DIR__.'/profielen.php';
ini_set('display_errors', '0');
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');
header('X-Content-Type-Options: nosniff');
header('X-Robots-Tag: noindex');

function respond(int $status, array $body): void {
    http_response_code($status);
    echo json_encode($body, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}
function failRequest(int $status, string $reason): void {
    respond($status, ['ok' => false, 'error' => $reason]);
}
function unavailable(): void {
    failRequest(503, 'Versturen lukt momenteel niet. Je gegevens blijven in het formulier staan. Probeer het straks opnieuw.');
}

function cleanFields(array $data): array {
    $limits = ['type'=>12,'truckId'=>12,'name'=>120,'email'=>254,'phone'=>40,'date'=>10,'start'=>5,'end'=>5,
        'guests'=>7,'street'=>150,'number'=>24,'postcode'=>7,'city'=>100,'event'=>80,'preferences'=>600,'message'=>4000,'website'=>0];
    $clean = [];
    foreach ($limits as $key => $limit) {
        $value = $data[$key] ?? '';
        if (!is_string($value) || preg_match('/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]/u', $value)
            || ($key !== 'message' && preg_match('/[\r\n]/', $value))
            || preg_match_all('/./us', $value) > $limit) {
            failRequest(422, 'Controleer je invoer. Je bericht mag maximaal 4.000 tekens bevatten.');
        }
        $clean[$key] = trim($value);
    }
    $f = $clean;
    $required = ['name','email'];
    if ($f['type']!=='contact') $required[]='phone';
    if ($f['type'] === 'specific') {
        $required = array_merge($required,['truckId','date','start','end','guests','street','number','postcode','city','message']);
    } elseif ($f['type'] === 'general') {
        $required = array_merge($required,['event','guests']);
        if (!$f['postcode'] && !$f['city']) failRequest(422, 'Vul de gemeente of postcode van je feest in.');
    } elseif (in_array($f['type'],['owner','contact'],true)) {
        $required[] = 'message';
    } else {
        failRequest(422, 'Kies een geldig aanvraagformulier.');
    }
    foreach ($required as $key) {
        if ($f[$key] === '') failRequest(422, 'Vul alle verplichte velden in.');
    }
    if (!filter_var($f['email'], FILTER_VALIDATE_EMAIL) || preg_match('/[\s<>;,]/', $f['email'])) {
        failRequest(422, 'Controleer je e-mailadres.');
    }
    if ($f['phone']!=='' && (!preg_match('~^\+?[0-9() ./-]+$~D', $f['phone']) || !preg_match('/^\d{8,15}$/D', preg_replace('/\D/','',$f['phone'])))) {
        failRequest(422, 'Controleer je telefoonnummer.');
    }
    if (in_array($f['type'],['owner','contact'],true)) return $f;
    if (!ctype_digit($f['guests']) || (int)$f['guests'] < 1) failRequest(422, 'Vul het aantal gasten in.');
    if ($f['postcode'] && !preg_match('/^\d{4}(?: ?[A-Za-z]{2})?$/D', $f['postcode'])) failRequest(422, 'Controleer de postcode.');
    if ($f['date'] !== '') {
        $date = DateTimeImmutable::createFromFormat('!Y-m-d', $f['date']);
        if (!$date || $date->format('Y-m-d') !== $f['date'] || $date < new DateTimeImmutable('today')) {
            failRequest(422,'Kies een geldige datum vanaf vandaag.');
        }
    }
    foreach (['start','end'] as $k) {
        if ($f[$k] !== '' && !preg_match('/^(?:[01]\d|2[0-3]):[0-5]\d$/D',$f[$k])) failRequest(422, 'Controleer het tijdstip.');
    }
    if ($f['start'] !== '' && $f['start'] === $f['end']) failRequest(422, 'Kies een ander einduur dan het startuur.');
    return $f;
}

function submitForm(array $data,string $dir, ?callable $mail=null): void {
    $f=cleanFields($data);
    if ($f['type']==='specific' && strlen($f['truckId'])===4) {
        $replacement=profileLinks(profilesAt($dir))[$f['truckId']]??null;
        if ($replacement) $f['truckId']=$replacement['id'];
    }
    if ($f['type']==='specific' && !isset(truckNames()[$f['truckId']])) failRequest(422,'Kies een foodtruck uit het overzicht.');
    if ($f['type']==='specific' && strlen($f['truckId'])===8) {
        $profile=profileAt($dir,$f['truckId']);
        if (!activeProfile($profile)) failRequest(422,'Deze foodtruck is niet meer beschikbaar.');
        if (unavailableDay($profile,$f['date'])) failRequest(422,'Deze foodtruck is niet beschikbaar op die dag. Kies een andere datum.');
        if ((int)$f['guests']<(int)$profile['minGuests'] || ($profile['maxGuests']!=='' && (int)$f['guests']>(int)$profile['maxGuests'])) {
            failRequest(422,'Dit aantal gasten valt buiten het aanbod van deze foodtruck.');
        }
    }
    $to=$f['type']==='specific'?$f['truckId']:'central';
    $ref=withLock($dir,static function()use($f,$dir,$to) {
        $now=time();
        $recent=array_filter(readData($dir.'/throttle.json'),static function($item)use($now){return $item['at']>$now-900;});
        $address=hash('sha256',($_SERVER['REMOTE_ADDR']??'unknown').'|'.date('Ymd'));
        $signature=hash('sha256',json_encode($f));
        $count=0;
        foreach ($recent as $item) {
            if ($item['ip']===$address) {
                if ($item['key']===$signature) respond(200,['ok'=>true,'reference'=>$item['ref']]);
                $count++;
            }
        }
        if ($count>=5) failRequest(429,'Er zijn al meerdere aanvragen verstuurd. Probeer het over een kwartier opnieuw.');
        do {
            $ref='PZ-'.strtoupper(bin2hex(random_bytes(5)));
            $file=$dir.'/'.$ref.'.json';
        } while (file_exists(dataPath($file)));
        $record=['ref'=>$ref,'created'=>$now,'fields'=>$f,'status'=>'Nieuw','note'=>'',
            'deliveries'=>[$to=>['state'=>'waiting','at'=>$now,'email'=>'']]];
        writeData($file,$record);
        $recent[]=['at'=>$now,'ip'=>$address,'key'=>$signature,'ref'=>$ref];
        writeData($dir.'/throttle.json',array_values($recent));
        return $ref;
    });
    try {deliverLead($dir,$ref,$to,$mail);} catch (Throwable $e) {error_log('Pizzafoodtrucks: controleer verzending '.$ref);}
    respond(200,['ok'=>true,'reference'=>$ref]);
}

if (PHP_SAPI === 'cli') return;
try {
    if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
        header('Allow: POST');
        failRequest(405, 'Gebruik het aanvraagformulier.');
    }
    if (($_SERVER['HTTP_X_PIZZA_FORM'] ?? '') !== '1' ||
        (isset($_SERVER['HTTP_ORIGIN']) && $_SERVER['HTTP_ORIGIN'] !== 'https://'.($_SERVER['HTTP_HOST'] ?? ''))
        || strtolower(trim(explode(';', $_SERVER['CONTENT_TYPE'] ?? '')[0])) !== 'application/json') {
        failRequest(403, 'Open het formulier opnieuw op Pizzafoodtrucks.be.');
    }
    $raw = file_get_contents('php://input',false,null,0,24577);
    if (strlen($raw)>24576) failRequest(413, 'Kort je bericht in en probeer opnieuw.');
    $data = json_decode($raw,true);
    if (!is_array($data)) failRequest(400,'Controleer je invoer.');
    submitForm($data,privateArea());
} catch (Throwable $e) {
    unavailable();
}
