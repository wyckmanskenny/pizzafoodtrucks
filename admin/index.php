<?php
declare(strict_types=1);
define('PIZZA_SITE', true);
define('PIZZA_ADMIN', true);
require dirname(__DIR__).'/platform.php';
require dirname(__DIR__).'/profielen.php';

header('Cache-Control: no-store, private, max-age=0');
header('X-LiteSpeed-Cache-Control: no-cache');
header('X-Frame-Options: DENY');
header('X-Robots-Tag: noindex, nofollow');
header('Referrer-Policy: no-referrer');
header("Content-Security-Policy: default-src 'self'; base-uri 'none'; script-src 'none'; frame-ancestors 'none'; form-action 'self'; object-src 'none'");
ini_set('session.use_strict_mode','1');
ini_set('session.use_only_cookies','1');
session_name('PZbeheer');
session_set_cookie_params(['lifetime'=>0,'path'=>'/admin/','secure'=>true,'httponly'=>true,'samesite'=>'Strict']);
session_start();
function h($value): string {return htmlspecialchars((string)$value,ENT_QUOTES | ENT_SUBSTITUTE,'UTF-8');}
function post(string $key): string {return is_string($_POST[$key]??null)?trim($_POST[$key]):'';}
function redirectAdmin(string $message, string $query=''): void {
    $_SESSION['flash']=$message;
    header('Location: /admin/'.$query,true,303);
    exit;
}
function loginPage(string $csrf, string $flash, bool $pending): void {
    ?>
<!doctype html>
<html lang="nl-BE"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>Beheer | Pizzafoodtrucks.be</title><link rel="icon" href="/assets/pizza.svg">
<link rel="stylesheet" href="/stijl.css"><link rel="stylesheet" href="/pizza.css"><link rel="stylesheet" href="/admin/login.css"></head>
<body><main><a href="/" class="wordmark"><img class="pizzalogo" src="/assets/pizza.svg" width="44" height="44" alt=""><span>Pizza<span class="brand-accent">foodtrucks</span></span></a>
<h1>Inloggen bij beheer</h1>
<?php if ($flash!==''): ?><p role="status"><?=h($flash)?></p><?php endif ?>
<?php if ($pending): ?>
<form method="post" action="/admin/"><input type="hidden" name="csrf" value="<?=h($csrf)?>">
<input type="hidden" name="action" value="verify">
<label>Eenmalige code<input required type="text" name="code" inputmode="numeric" pattern="[0-9]{8}" autocomplete="one-time-code" maxlength="8" autofocus></label>
<button class="btn primary">Inloggen</button></form>
<a href="/admin/?nieuw=1" class="text-btn">Een nieuwe code aanvragen</a>
<?php else: ?>
<p>Vul het e-mailadres van de beheerder in. Je ontvangt een eenmalige code om je aan te melden.</p>
<form method="post" action="/admin/"><input type="hidden" name="csrf" value="<?=h($csrf)?>">
<input type="hidden" name="action" value="login">
<label>E-mailadres<input type="email" name="email" autocomplete="username" required maxlength="254"></label>
<button class="btn primary">Stuur mijn inlogcode</button></form>
<?php endif ?>
</main></body></html>
    <?php
    exit;
}
try {
    $dir=privateArea();
    if (!function_exists('mail') || !function_exists('imagewebp')) {
        header('X-Platform-Setup: '.(!function_exists('mail')?'mail ':'').(!function_exists('imagewebp')?'images':''));
    }
    header('X-Platform-Data: '.substr(hash('sha256','pz-store-'.filemtime($dir.'/.store')),0,12));
    $admin=(function_exists('getenv')?getenv('PIZZA_ADMIN_EMAIL'):false) ?: CENTRAL;
    if (!validAddress($admin)) throw new RuntimeException();
    $now=time();
    if (isset($_SESSION['auth']) && (($_SESSION['active']??0)<$now-1800 || $_SESSION['auth']<$now-28800 || ($_SESSION['user']??'')!==$admin)) {
        $_SESSION=['flash'=>'Je sessie is verlopen. Log opnieuw in.'];
        session_regenerate_id(true);
    }
    $csrf=$_SESSION['csrf']??=bin2hex(random_bytes(32));
    $flash=$_SESSION['flash']??'';
    unset($_SESSION['flash']);
    $isPost=($_SERVER['REQUEST_METHOD']??'GET')==='POST';
    $action=$isPost?post('action'):'';
    if ($isPost && !hash_equals($csrf,post('csrf'))) {http_response_code(403);exit('Deze sessie is verlopen. Open het beheer opnieuw.');}
    if ($action==='logout') {
        $_SESSION=[];
        session_destroy();
        header('Location: /admin/',true,303);
        exit;
    }
    if (!isset($_SESSION['auth'])) {
        if ($action==='login') {
            $matches=hash_equals(strtolower($admin),strtolower(post('email')));
            $permitted=$matches && withLock($dir,static function()use($dir,$now){
                $log=$dir.'/mail-login.json';
                $list=array_filter(readData($log),static fn($ts)=>$ts>$now-3600);
                if (count($list)>=6 || ($list && max($list)>$now-60)) return false;
                $list[]=$now;
                writeData($log,array_values($list));
                return true;
            });
            $code=(string)random_int(10000000,99999999);
            unset($_SESSION['pin']);
            if ($permitted) {
                $_SESSION['pin']=password_hash($code,PASSWORD_DEFAULT);
                $_SESSION['expiry']=$now+600;
                $_SESSION['tries']=0;
                $_SESSION['pinFor']=$admin;
                if (!mailOut($admin,'Je inlogcode voor Pizzafoodtrucks.be',"Je eenmalige code is ".$code.".\nDe code vervalt na tien minuten. Deel deze code met niemand.\nHeb je geen code gevraagd? Negeer dan deze mail.",CENTRAL)) {
                    unset($_SESSION['pin']);
                    redirectAdmin('De mailserver kon de code niet verzenden. Probeer het later opnieuw.');
                }
            }
            redirectAdmin('Voor een gekend beheeradres is een code aangevraagd. De code is tien minuten geldig. Wacht minstens één minuut voor je een nieuwe code aanvraagt.','?code=1');
        }
        if ($action==='verify') {
            if (!isset($_SESSION['pin']) || $now>$_SESSION['expiry'] || $_SESSION['tries']>=5 || $_SESSION['pinFor']!==$admin) {
                unset($_SESSION['pin']);
                redirectAdmin('Deze code is niet geldig of verlopen. Vraag een nieuwe code aan.');
            }
            $_SESSION['tries']++;
            if (!preg_match('/^\d{8}$/D',post('code')) || !password_verify(post('code'),$_SESSION['pin'])) {
                redirectAdmin('Controleer je code.','?code=1');
            }
            session_regenerate_id(true);
            $_SESSION=['auth'=>$now,'active'=>$now,'user'=>$admin,'csrf'=>bin2hex(random_bytes(32))];
            redirectAdmin('');
        }
        loginPage($csrf,$flash,isset($_GET['code']));
    }
    $_SESSION['active']=$now;
    $profiles=profilesAt($dir);
    $trucks=truckNames();
    $tid=post('truckId');
    if ($action==='moderate') {
        if (!isset($profiles[$tid])) redirectAdmin('Dit profiel is niet gevonden.','?tab=profielen');
        $q='?tab=profielen&id='.$tid;
        $mode=post('mode');
        $answer=withLock($dir,static function()use($dir,$tid,$mode){
            $p=profileAt($dir,$tid);
            if (!$p || !hash_equals(hash('sha256',json_encode($p)),post('version'))) return 'Het profiel werd intussen gewijzigd. Kijk de laatste versie na.';
            if ($mode==='approve' && $p['status']==='pending' && $p['receiver']===$p['verifiedReceiver'] && validAddress($p['receiver']) && $p['image'] && $p['name']) {
                $replaces=post('replaces');
                if ($replaces!=='') {
                    if (!in_array($replaces,array_column(originals(),'id'),true)) return 'Kies een bestaande vermelding.';
                    $taken=profileLinks(profilesAt($dir))[$replaces]??null;
                    if ($taken && $taken['id']!==$tid) return 'Dit profiel is al gekoppeld aan een ander account.';
                }
                $p['replaces']=$replaces;
                $p['approved']=true; $p['status']='live'; $msg='Het profiel staat online.';
            } elseif ($mode==='pause' && $p['status']==='live') {
                $p['approved']=false; $p['status']='paused'; $msg='Het profiel is verborgen. Nieuwe publicatie vereist goedkeuring.';
            } elseif ($mode==='reject') {
                $p['approved']=false; $p['status']='draft'; $msg='Het profiel staat opnieuw in concept.';
            } else return 'Controleer de status en het bevestigde offerteadres.';
            writeData($dir.'/profiles/'.$tid.'.json',$p);
            return $msg;
        });
        redirectAdmin($answer,$q);
    }
    if (!$isPost && ($_GET['tab']??'')==='profielen') {require __DIR__.'/profielen.php'; exit;}

    $ref=post('ref');
    if ($action==='address' && isset($trucks[$tid]) && !isset($profiles[$tid])) {
        $email=post('email');
        if ($email!=='' && !validAddress($email)) redirectAdmin('Vul een geldig e-mailadres in.','?tab=trucks');
        withLock($dir,static function() use($dir,$tid,$email){
            $file=$dir.'/addresses.json';
            $addresses=readData($file);
            if ($email==='') unset($addresses[$tid]); else $addresses[$tid]=$email;
            writeData($file,$addresses);
        });
        redirectAdmin('Ontvanger bijgewerkt voor '.$trucks[$tid].'. Eerdere aanvragen kan je apart versturen.','?tab=trucks');
    }
    if (in_array($action,['deliver','status'],true) && preg_match('/^PZ-[A-F0-9]{10}$/D',$ref) && is_file(dataPath($dir.'/'.$ref.'.json'))) {
        $q='?ref='.$ref;
        if ($action==='deliver') {
            $sent=deliverLead($dir,$ref,$tid);
            $messages=['sent'=>'De mail is aangenomen voor verzending.','waiting'=>'Vul het e-mailadres van de foodtruck in.','failed'=>'De mail is niet verzonden. Controleer het adres en probeer opnieuw.','sending'=>'Deze aanvraag wordt al verzonden.'];
            redirectAdmin($messages[$sent],$q);
        }
        $status=post('status');
        if (!in_array($status,['Nieuw','In behandeling','Afgehandeld'],true) || strlen(post('note'))>16000) redirectAdmin('Controleer de status of kort de notitie in.',$q);
        withLock($dir,static function()use($dir,$ref,$status){
            $file=$dir.'/'.$ref.'.json';
            $record=readData($file);
            $record['status']=$status;
            $record['note']=post('note');
            writeData($file,$record);
        });
        redirectAdmin('Je wijzigingen zijn bewaard.',$q);
    }
    if ($isPost) {http_response_code(400);exit('Ongeldige actie.');}
    $linked=profileLinks($profiles);
    $leads=[];
    foreach (glob(dataPath($dir.'/PZ-*.json'))?:[] as $file) {
        $record=readData($file);
        if (!empty($record['ref'])) $leads[]=$record;
    }
    usort($leads,static fn($a,$b)=>$b['created']<=>$a['created']);
    $addresses=liveAddresses($dir);
    foreach($linked as $old=>$managed) unset($trucks[$old]);
    foreach($leads as &$record) {
        $old=$record['fields']['truckId']??'';
        if (isset($linked[$old])) $trucks[$old]=$linked[$old]['name'].' (vroegere vermelding)';
        if (isset($profiles[$old])) $trucks[$old]=$profiles[$old]['name'];
    }
    unset($record);
    foreach($profiles as $id=>$p) if(activeProfile($p)) $trucks[$id]=$p['name'];
    require __DIR__.'/view.php';
} catch (Throwable $exception) {
    http_response_code(503);
    $ref = (basename($exception->getFile())==='platform.php'?'P':'A').$exception->getLine();
    error_log('Pizzafoodtrucks beheer '.$ref.' '.get_class($exception));
    echo 'Het beheer is tijdelijk niet beschikbaar. Probeer het later opnieuw. Referentie '.h($ref).'.';
}
