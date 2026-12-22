<?php
if (!defined('PIZZA_ADMIN')) exit;
// Alle HTML-waarden, ook de inhoud van attributen, lopen via de beheerhelper.
$readQuery = static fn(string $key): string => is_string($_GET[$key] ?? null) ? trim($_GET[$key]) : '';
$want = $readQuery('ref');
$addressesTab = $readQuery('tab') === 'trucks' && $want === '';
$search = $readQuery('q');
$filterState = $readQuery('status');
$filterType = $readQuery('type');
$filterTruck = $readQuery('truck');
$types = ['general'=>'Algemene offerte','specific'=>'Specifieke offerte','owner'=>'Aanmelding','contact'=>'Contact'];
$states = ['Nieuw'=>'fresh','In behandeling'=>'busy','Afgehandeld'=>'done'];
$mailNames = ['sent'=>'Aangenomen voor verzending','failed'=>'Verzenden mislukt','waiting'=>'Wacht op verzending','sending'=>'Bezig met verzenden'];
$totals = array_fill_keys(array_keys($states), 0);
$byTruck = array_fill_keys(array_keys($trucks), 0);
$nSent = $byTruck;
$matches = [];
$focus = null;
$countReady = 0;
foreach ($trucks as $tid=>$title) if (!empty($addresses[$tid])) $countReady++;
$formatDate = static function(string $date): string {
    $day = DateTimeImmutable::createFromFormat('!Y-m-d', $date);
    return $day ? $day->format('d/m/Y') : 'Nog te bepalen';
};
$targetName = static function(array $fields) use ($types, $trucks): string {
    $kind = $fields['type'] ?? '';
    return $kind === 'specific' ? ($trucks[$fields['truckId'] ?? ''] ?? 'Specifieke offerte') : ($types[$kind] ?? 'Aanvraag');
};
foreach ($leads as $record) {
    $f = $record['fields'];
    $id = ($f['type'] ?? '') === 'specific' ? ($f['truckId'] ?? '') : '';
    $state = $record['status'] ?? 'Nieuw';
    if (isset($totals[$state])) $totals[$state]++;
    if (isset($byTruck[$id])) $byTruck[$id]++;
    foreach ($record['deliveries'] ?? [] as $to=>$mail) {
        if (isset($nSent[$to]) && ($mail['state'] ?? '') === 'sent') $nSent[$to]++;
    }
    if ($want !== '' && $record['ref'] === $want) $focus = $record;
    if ($filterState !== '' && $state !== $filterState) continue;
    if ($filterType !== '' && ($f['type'] ?? '') !== $filterType) continue;
    if ($filterTruck !== '' && $id !== $filterTruck) continue;
    if ($search !== '' && stripos(implode(' ', [$record['ref'], $f['name'] ?? '', $f['city'] ?? '', $f['postcode'] ?? '', $targetName($f), $f['email'] ?? '', $f['phone'] ?? '']), $search) === false) continue;
    $matches[] = $record;
}
$formFields = static function(string $action, string $ref='') use ($csrf): void { ?>
<input type="hidden" name="csrf" value="<?= h($csrf) ?>"><input type="hidden" name="action" value="<?= h($action) ?>"><?php
if ($ref !== '') { ?><input type="hidden" name="ref" value="<?= h($ref) ?>"><?php }
};
$when = static fn($stamp): string => date('d/m/Y H:i', (int)$stamp);
$isList = !$addressesTab && $want === '';
?>
<!doctype html>
<html lang="nl-BE">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="robots" content="noindex,nofollow">
<meta name="referrer" content="no-referrer">
<title>Beheer | Pizzafoodtrucks.be</title>
<link rel="icon" href="/assets/pizza.svg">
<link rel="stylesheet" href="/stijl.css">
<link rel="stylesheet" href="/pizza.css">
<link rel="stylesheet" href="/admin/admin.css">
</head>
<body class="beheer">
<a class="skip" href="#inhoud">Naar de inhoud</a>
<header><div class="wrap beheerbalk">
<a class="wordmark" href="/" aria-label="Pizzafoodtrucks.be"><img class="pizzalogo" src="/assets/pizza.svg" width="44" height="44" alt=""><span>Pizza<span class="brand-accent">foodtrucks</span></span></a>
<nav aria-label="Beheer"><a href="/admin/" <?= !$addressesTab ? 'aria-current="page"' : '' ?>>Aanvragen</a><a href="/admin/?tab=trucks" <?= $addressesTab ? 'aria-current="page"' : '' ?>>Foodtrucks</a><a href="/admin/?tab=profielen">Profielen</a></nav>
<form method="post" action="/admin/"><?php $formFields('logout'); ?><button class="text-btn">Uitloggen</button></form>
</div></header>
<main id="inhoud" class="wrap">
<?php if (!empty($flash)): ?><p class="feedback" role="status"><?= h($flash) ?></p><?php endif ?>
<?php if ($isList): ?>
<h1>Aanvragen</h1>
<?php $pendingCount=count(array_filter($profiles??[],static fn($p)=>$p['status']==='pending')); if($pendingCount): ?>
<p class="hint"><a class="text-btn" href="/admin/?tab=profielen&amp;status=pending"><?=h($pendingCount)?> <?= $pendingCount===1?'profiel wacht':'profielen wachten' ?> op je goedkeuring</a></p>
<?php endif ?>
<div class="cijfers">
<a href="/admin/"><span>Alle aanvragen</span><strong><?= h((string)count($leads)) ?></strong></a>
<?php foreach ($totals as $state=>$number): ?>
<a href="/admin/?status=<?= h(rawurlencode($state)) ?>"><span><?= h($state) ?></span><strong><?= h((string)$number) ?></strong></a>
<?php endforeach ?>
</div>
<?php if ($countReady < count($trucks)): ?>
<p class="hint">Voor <?= h((string)(count($trucks)-$countReady)) ?> foodtrucks ontbreekt nog een e-mailadres. <a class="text-btn" href="/admin/?tab=trucks">Beheer ontvangers</a></p>
<?php endif ?>
<section class="paneel" aria-label="Alle aanvragen">
<form method="get" action="/admin/" class="filters">
<label>Zoeken<input type="search" name="q" value="<?= h($search) ?>" placeholder="Naam, plaats of referentie" maxlength="160" autocomplete="off"></label>
<label>Status<select name="status"><option value="">Elke status</option><?php foreach ($states as $state=>$tone): ?><option <?= $filterState === $state ? 'selected' : '' ?>><?= h($state) ?></option><?php endforeach ?></select></label>
<label>Type<select name="type"><option value="">Elk type</option><?php foreach ($types as $kind=>$title): ?><option value="<?= h($kind) ?>" <?= $filterType === $kind ? 'selected' : '' ?>><?= h($title) ?></option><?php endforeach ?></select></label>
<label>Aangevraagde truck<select name="truck"><option value="">Alle trucks</option><?php foreach ($trucks as $tid=>$title): ?><option value="<?= h((string)$tid) ?>" <?= $filterTruck === (string)$tid ? 'selected' : '' ?>><?= h($title) ?></option><?php endforeach ?></select></label>
<button class="btn primary">Zoek</button><a class="text-btn" href="/admin/">Wis filters</a>
</form>
<p class="hint"><?= h((string)count($matches)) ?> <?= count($matches)===1 ? 'resultaat' : 'resultaten' ?></p>
<?php if (!$matches): ?>
<p><?= $leads ? 'Geen aanvragen met deze filters.' : 'Nieuwe aanvragen verschijnen hier zodra ze binnenkomen.' ?></p>
<?php else: ?>
<div class="rijen">
<?php foreach ($matches as $record):
$f=$record['fields']; $state=$record['status'] ?? 'Nieuw';
$place=trim(($f['postcode'] ?? '').' '.($f['city'] ?? ''));
$waiting=false; foreach ($record['deliveries']??[] as $delivery) if (($delivery['state']??'')==='waiting') $waiting=true;
$failed=false;
foreach ($record['deliveries'] ?? [] as $delivery) if (($delivery['state'] ?? '')==='failed') $failed=true;
?>
<a class="aanvraag" href="/admin/?ref=<?= h(rawurlencode($record['ref'])) ?>">
<span><strong><?= h($f['name'] ?? '') ?></strong><small><?= h($record['ref']) ?></small></span>
<span><?= h($targetName($f)) ?><small><?= h($place) ?></small></span>
<span><small>Ontvangen</small><?= h($when($record['created'])) ?></span>
<span><?php if (in_array($f['type'] ?? '',['specific','general'],true)): ?><small>Feestdatum</small><?= h($formatDate($f['date'] ?? '')) ?><?php endif ?></span>
<span><span class="status <?= h($states[$state] ?? '') ?>"><?= h($state) ?></span><?php if ($failed): ?><small class="failed">Verzenden mislukt</small><?php elseif ($waiting): ?><small class="failed">Wacht op ontvanger</small><?php endif ?></span>
<span class="text-btn">Bekijk</span></a>
<?php endforeach ?>
</div>
<?php endif ?>
</section>
<?php elseif ($addressesTab): ?>
<h1>Foodtrucks</h1>
<p class="hint">Bij <?= h((string)$countReady) ?> van de <?= h((string)count($trucks)) ?> trucks is een ontvanger ingesteld. Vul enkel een adres in dat je bij de uitbater hebt geverifieerd. Bewaar elke wijziging afzonderlijk.</p>
<section class="paneel" aria-label="Ontvangers">
<?php foreach ($trucks as $tid=>$title): ?>
<form class="adres" action="/admin/" method="post">
<?php $formFields('address'); ?>
<input type="hidden" name="truckId" value="<?= h((string)$tid) ?>">
<div><h2><?= h($title) ?></h2><a class="text-btn" href="/admin/?truck=<?= h(rawurlencode((string)$tid)) ?>">Specifieke aanvragen (<?= h((string)$byTruck[$tid]) ?>)</a><small>Voor verzending aangenomen, inclusief algemene aanvragen (<?= h((string)$nSent[$tid]) ?>)</small></div>
<?php if(isset($profiles[$tid]) || isset($linked[$tid])): ?><div><strong>Ingesteld door uitbater</strong><small><?=h($addresses[$tid]??'Niet actief')?></small></div><a class="text-btn" href="/admin/?tab=profielen&amp;id=<?=h($linked[$tid]['id']??$tid)?>">Beheer profiel</a><?php else: ?>
<label>Ontvanger voor <?= h($title) ?><input type="email" name="email" autocomplete="off" placeholder="Nog geen ontvanger" maxlength="254" value="<?= h($addresses[$tid] ?? '') ?>"></label>
<button class="btn primary" aria-label="Bewaar adres voor <?= h($title) ?>">Bewaar</button><?php endif ?>
</form>
<?php endforeach ?>
</section>
<?php elseif (!$focus): ?>
<h1>Aanvraag niet gevonden</h1>
<a class="text-btn" href="/admin/">Terug naar alle aanvragen</a>
<?php else:
$f = $focus['fields'];
$kind = $f['type'] ?? '';
$tid = $f['truckId'] ?? '';
$log = $focus['deliveries'] ?? [];
$state = $focus['status'] ?? 'Nieuw';
$hours = trim((!empty($f['start'])?'Vanaf '.$f['start']:'').(!empty($f['end'])?' tot '.$f['end']:''));
if (!empty($f['start']) && !empty($f['end']) && $f['end']<$f['start']) $hours.=' (volgende dag)';
$details = ['Naam'=>$f['name'] ?? '', 'E-mailadres'=>$f['email'] ?? '', 'Telefoon'=>$f['phone'] ?? ''];
if ($kind==='specific' || $kind==='general') {
    $details+=['Gelegenheid'=>$f['event'] ?? '', 'Datum'=>$formatDate($f['date'] ?? ''),'Tijdstip'=>$hours,'Gasten'=>$f['guests'] ?? '','Straat en nummer'=>trim(($f['street'] ?? '').' '.($f['number'] ?? '')),'Plaats'=>trim(($f['postcode'] ?? '').' '.($f['city'] ?? '')),'Voorkeuren'=>$f['preferences'] ?? ''];
}
?>
<a class="text-btn" href="/admin/">Alle aanvragen</a>
<h1><?= h($targetName($f)) ?></h1>
<p class="hint"><?= h($focus['ref']) ?> · Ontvangen op <?= h($when($focus['created'])) ?></p>
<div class="detail">
<section class="paneel"><h2>Gegevens</h2>
<dl><?php foreach ($details as $term=>$value): if ($value==='') continue; ?><dt><?= h($term) ?></dt><dd><?= h((string)$value) ?></dd><?php endforeach ?></dl>
<?php if (!empty($f['message'])): ?><h3>Bericht</h3><p class="bericht"><?= h($f['message']) ?></p><?php endif ?>
</section>
<section class="paneel"><h2>Opvolging</h2><form method="post" action="/admin/" class="opvolging">
<?php $formFields('status',$focus['ref']); ?>
<label>Status<select name="status"><?php foreach ($states as $s=>$tone): ?><option <?= $state===$s ? 'selected':'' ?>><?= h($s) ?></option><?php endforeach ?></select></label>
<label>Interne notitie<textarea name="note" rows="6"><?= h($focus['note'] ?? '') ?></textarea></label>
<button class="btn primary">Bewaar wijzigingen</button></form>
</section>
</div>
<section class="paneel">
<h2>Verzending</h2>
<p class="hint">Aangenomen voor verzending betekent dat de mailserver het bericht heeft aanvaard. De aflevering in de mailbox is daarmee nog niet bevestigd.</p>
<?php
$possible = $kind==='specific' ? [$tid=>($trucks[$tid] ?? 'Gekozen foodtruck')] : ['central'=>'Centrale mailbox'];
if ($kind==='general') $possible += $trucks;
foreach ($possible as $to=>$title):
$sent = $log[$to] ?? [];
$code = $sent['state'] ?? 'waiting';
$isCentral = $to==='central';
$dest = $isCentral ? ($sent['email'] ?? '') : ($addresses[$to] ?? '');
$canSend = !in_array($code,['sent','sending'],true) && ($isCentral || ($dest!=='' && isset($trucks[$to])));
if ($kind==='general' && !$isCentral && !$sent && !$canSend) continue;
?>
<div class="zending">
<div><strong><?= h($title) ?></strong><small><?= h($sent['email'] ?? $dest) ?></small></div>
<div class="<?= h($code==='failed'?'failed':($code==='sent'?'gelukt':'')) ?>"><?= h($mailNames[$code] ?? 'Onbekende status') ?><?php if (!empty($sent['at'])): ?><small><?= h($when($sent['at'])) ?></small><?php endif ?></div>
<?php if ($canSend): ?>
<details><summary class="text-btn"><?= $code==='failed' ? 'Opnieuw versturen' : 'Versturen' ?></summary>
<form method="post" action="/admin/">
<?php $formFields('deliver',$focus['ref']); ?>
<input type="hidden" name="truckId" value="<?= h((string)$to) ?>">
<p>Je deelt deze aanvraag met <?= h($isCentral ? 'de centrale mailbox' : $dest) ?>.</p>
<button class="btn primary">Bevestig verzending</button>
</form></details>
<?php elseif (!$isCentral && !$dest && !in_array($code,['sent','sending'],true)): ?><a class="text-btn" href="/admin/?tab=trucks">Stel ontvanger in</a><?php endif ?>
</div>
<?php endforeach ?>
<?php if ($kind==='general'): ?><p class="hint">Je kan een aanvraag delen met foodtrucks waarvoor een ontvanger is ingesteld. <a class="text-btn" href="/admin/?tab=trucks">Beheer ontvangers</a></p><?php endif ?>
</section>
<?php endif ?>
</main>
</body></html>
