<?php
declare(strict_types=1);
define('PIZZA_SITE',true);
define('PIZZA_OWNER',true);
require dirname(__DIR__).'/platform.php';
require dirname(__DIR__).'/profielen.php';
require dirname(__DIR__).'/upload.php';
header('Cache-Control: private, no-store, max-age=0');
header('X-LiteSpeed-Cache-Control: no-cache');
header('X-Robots-Tag: noindex, nofollow');
header('X-Frame-Options: DENY');
header('Referrer-Policy: no-referrer');
header("Content-Security-Policy: default-src 'self'; img-src 'self' blob: data:; object-src 'none'; base-uri 'none'; form-action 'self'; frame-ancestors 'none'");
ini_set('session.use_strict_mode','1');
ini_set('session.use_only_cookies','1');
session_name('PZuitbater');
session_set_cookie_params(['lifetime'=>0,'path'=>'/uitbater/','secure'=>true,'httponly'=>true,'samesite'=>'Strict']);
session_start();
function h($value): string {return htmlspecialchars((string)$value,ENT_QUOTES | ENT_SUBSTITUTE,'UTF-8');}
function post(string $key): string {return is_string($_POST[$key]??null)?trim($_POST[$key]):'';}
function redirectOwner(string $flash): void {
    $_SESSION['flash']=$flash;
    header('Location: /uitbater/',true,303);
    exit;
}
function sendOwnerCode(string $to, string $kind): bool {
    if (!validAddress($to) || !in_array($kind,['login','receiver'],true)) return false;
    $dir=privateArea();
    $permitted=withLock($dir,static function()use($to,$dir) {
        $now=time();
        $path=$dir.'/verification.json';
        $log=array_filter(readData($path),static fn($e)=>$e['at']>$now-3600);
        $target=hash('sha256',strtolower($to));
        $origin=hash('sha256',($_SERVER['REMOTE_ADDR']??'unknown').'|'.date('Ymd'));
        $ipCount=0;$userCount=0;
        foreach ($log as $row){
            if ($row['target']===$target){
                if($row['at']>$now-60) return false;
                $userCount++;
            }
            if ($row['ip']===$origin) $ipCount++;
        }
        if ($userCount>=6 || $ipCount>=12 || count($log)>=60) return false;
        $log[]=['target'=>$target,'ip'=>$origin,'at'=>$now];
        writeData($path,array_values($log));return true;
    });
    if (!$permitted) return false;
    $code=(string)random_int(10000000,99999999);
    $what=$kind==='login'?'Inloggen als uitbater':'Je offerteadres bevestigen';
    $body=$what." op Pizzafoodtrucks.be\n\nJe eenmalige code is ".$code.". Ze is tien minuten geldig.\n";
    $body.=$kind==='receiver'?'Bevestig alleen als je op dit adres aanvragen voor deze foodtruck wil ontvangen.':'Vul deze code in op het toestel waarop je de code hebt aangevraagd.';
    $body.="\n\nHeb je dit niet aangevraagd? Negeer deze e-mail.";
    if(!mailOut($to,$what.' | Pizzafoodtrucks.be',$body,CENTRAL)) return false;
    $_SESSION['otp'][$kind]=['target'=>$to,'hash'=>password_hash($code,PASSWORD_DEFAULT),'until'=>time()+600,'tries'=>0];
    return true;
}
function checkOwnerCode(string $to,string $kind,string $code):bool {
    $otp=$_SESSION['otp'][$kind]??null;
    if (!$otp || $otp['until']<time() || $otp['tries']>=5 || $otp['target']!==$to) return false;
    $_SESSION['otp'][$kind]['tries']++;
    if (!preg_match('/^\d{8}$/D',$code) || !password_verify($code,$otp['hash'])) return false;
    unset($_SESSION['otp'][$kind]);
    return true;
}
try {
    $dir=privateArea();
    if (isset($_SESSION['auth']) && (($_SESSION['active']??0)<time()-1800 || $_SESSION['auth']<time()-28800)) {
        $_SESSION=['flash'=>'Log opnieuw in om verder te werken.']; session_regenerate_id(true);
    }
    $csrf=$_SESSION['csrf']??=bin2hex(random_bytes(32));
    $flash=$_SESSION['flash']??''; unset($_SESSION['flash']);
    $isPost=($_SERVER['REQUEST_METHOD']??'GET')==='POST';
    if ($isPost && !hash_equals($csrf,post('csrf'))) {http_response_code(403); exit('Je sessie is verlopen of de upload is te groot. Open je profiel opnieuw.');}
    $action=$isPost?post('action'):'';
    if ($action==='logout') {$_SESSION=[];session_destroy();header('Location: /uitbater/',true,303);exit;}
    if (isset($_SESSION['auth'])) {
        $_SESSION['active']=time();
        $email=$_SESSION['user'];
        $p=ownerProfile($dir,$email);
        $events=['Trouwfeest','Bedrijfsfeest','Privé Feest','Communie','Publiek feest'];
        $regions=['Antwerpen','Brussel','Henegouwen','Limburg','Luik','Luxemburg','Namen','Oost-Vlaanderen','Vlaams-Brabant','Waals-Brabant','West-Vlaanderen','Drenthe','Flevoland','Friesland','Gelderland','Groningen','Limburg (NL)','Noord-Brabant','Noord-Holland','Overijssel','Utrecht','Zeeland','Zuid-Holland'];
        $tags=['Vegetarisch','Vegan','Glutenvrij','Halal','Tapas'];
        require __DIR__.'/bewerken.php';exit;
    }
    if ($action==='restart') {unset($_SESSION['otp']);redirectOwner('');}
    if ($action==='login') {
        $who=strtolower(post('email'));
        if(!validAddress($who) || post('website')!=='' || strlen($who)>254) redirectOwner('Controleer je e-mailadres.');
        if(!sendOwnerCode($who,'login')) redirectOwner('Er kon geen code verzonden worden. Wacht minstens één minuut voor je opnieuw probeert.');
        redirectOwner('We hebben een code verstuurd naar '.$who.'.');
    }
    if ($action==='verify') {
        $who=$_SESSION['otp']['login']['target']??'';
        if (!$who || !checkOwnerCode($who,'login',post('code'))) {
            if (($_SESSION['otp']['login']['tries']??0)>=5 || ($_SESSION['otp']['login']['until']??0)<time()) unset($_SESSION['otp']);
            redirectOwner('Ongeldige of verlopen code. Controleer je mail of vraag een nieuwe code aan.');
        }
        session_regenerate_id(true);
        $_SESSION=['user'=>$who,'auth'=>time(),'active'=>time(),'csrf'=>bin2hex(random_bytes(32))];
        redirectOwner('');
    }
    $pending=isset($_SESSION['otp']['login']);
} catch (Throwable $e) {
    http_response_code(503); error_log('Pizzafoodtrucks uitbatersportaal '.basename($e->getFile()).' '.$e->getLine());
    exit('Het beheer van je profiel is tijdelijk niet beschikbaar. Probeer het straks opnieuw.');
}
?>
<!doctype html><html lang="nl-BE"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<title>Mijn pizzafoodtruck | Pizzafoodtrucks.be</title><link rel="icon" href="/assets/pizza.svg">
<link rel="stylesheet" href="/stijl.css"><link rel="stylesheet" href="/pizza.css"><link rel="stylesheet" href="/admin/login.css"><link rel="stylesheet" href="/uitbater/login.css"></head>
<body><main><div class="login-pane">
<a href="/" class="wordmark"><img class="pizzalogo" src="/assets/pizza.svg" width="44" height="44" alt=""><span>Pizza<span class="brand-accent">foodtrucks</span></span></a>
<h1><?= $pending?'Controleer je mailbox':'Mijn pizzafoodtruck' ?></h1>
<p><?= $pending?'Vul de acht cijfers uit de e-mail in. De code is tien minuten geldig.':'Maak je profiel aan of log in met je e-mailadres. Je krijgt een eenmalige code en hebt geen wachtwoord nodig.' ?></p>
<?php if ($flash!==''): ?><p role="status"><?=h($flash)?></p><?php endif ?>
<form method="post" action="/uitbater/"><input type="hidden" name="csrf" value="<?=h($csrf)?>">
<?php if($pending): ?><input type="hidden" name="action" value="verify">
<label>Eenmalige code<input required name="code" inputmode="numeric" pattern="[0-9]{8}" maxlength="8" autocomplete="one-time-code" autofocus></label>
<button class="btn primary">Naar mijn profiel</button>
<?php else: ?><input type="hidden" name="action" value="login">
<input type="text" name="website" autocomplete="off" tabindex="-1" hidden>
<label>Je e-mailadres<input required name="email" type="email" autocomplete="email" maxlength="254" placeholder="naam@jebedrijf.be"></label>
<button class="btn primary">Stuur mijn inlogcode</button>
<?php endif ?></form>
<?php if($pending): ?><form action="/uitbater/" method="post"><input type="hidden" name="csrf" value="<?=h($csrf)?>"><button class="text-btn" name="action" value="restart">Gebruik een ander adres of vraag een nieuwe code aan</button></form>
<?php else: ?><p class="fine">Nieuw? Je kiest zelf je foto’s, werkgebied, beschikbaarheid en het adres voor je offertes. We kijken je profiel na voor het online komt.</p><?php endif ?>
<a class="text-btn" href="/contact.html">Hulp bij je profiel</a></div>
<img src="/assets/gallery/9305-3.webp" class="scene" alt="Een verse punt pizza van Pizza Florentino"></main></body></html>
