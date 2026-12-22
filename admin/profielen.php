<?php
if (!defined('PIZZA_ADMIN')) exit;

$labels = ['draft'=>'Concept','pending'=>'Te beoordelen','paused'=>'Gepauzeerd','live'=>'Gepubliceerd'];
$colours = ['draft'=>'draft','pending'=>'fresh','paused'=>'busy','live'=>'done'];
$selected = is_string($_GET['id'] ?? null) ? trim($_GET['id']) : '';
$filter = is_string($_GET['status'] ?? null) && isset($labels[$_GET['status']]) ? $_GET['status'] : '';
$ready = static fn(array $p): bool => ($p['receiver'] ?? '')!=='' && $p['receiver']===($p['verifiedReceiver'] ?? null);
$profileName = static fn(array $p): string => trim($p['name'] ?? '') ?: 'Naam nog niet ingevuld';
$grouped = array_fill_keys(['pending','live','paused','draft'], []);
foreach ($profiles as $tid=>$item) {
    $stage = $item['status'] ?? 'draft';
    if (isset($grouped[$stage])) $grouped[$stage][$tid] = $item;
}
$focus = $profiles[$selected] ?? null;
$badge = static function(string $stage) use ($labels,$colours): void { ?>
<span class="status <?= h($colours[$stage] ?? 'draft') ?>"><?= h($labels[$stage] ?? 'Onbekend') ?></span>
<?php };
?>
<!doctype html>
<html lang="nl-BE">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="robots" content="noindex,nofollow">
<meta name="referrer" content="no-referrer">
<title>Profielen beheren | Pizzafoodtrucks.be</title>
<link rel="icon" href="/assets/pizza.svg">
<link rel="stylesheet" href="/stijl.css">
<link rel="stylesheet" href="/pizza.css">
<link rel="stylesheet" href="/admin/admin.css">
<link rel="stylesheet" href="/admin/profielen.css">
</head>
<body class="beheer profielbeheer">
<a class="skip" href="#inhoud">Naar de inhoud</a>
<header><div class="wrap beheerbalk">
<a class="wordmark" href="/" aria-label="Pizzafoodtrucks.be"><img class="pizzalogo" src="/assets/pizza.svg" width="44" height="44" alt=""><span>Pizza<span class="brand-accent">foodtrucks</span></span></a>
<nav aria-label="Beheer"><a href="/admin/">Aanvragen</a><a href="/admin/?tab=trucks">Foodtrucks</a><a href="/admin/?tab=profielen" aria-current="page">Profielen</a></nav>
<form method="post" action="/admin/"><input type="hidden" name="csrf" value="<?= h($csrf) ?>"><input type="hidden" name="action" value="logout"><button class="text-btn">Uitloggen</button></form>
</div></header>
<main id="inhoud" class="wrap">
<?php if (!empty($flash)): ?><p class="feedback" role="status"><?= h($flash) ?></p><?php endif ?>
<?php if ($selected===''): ?>
<h1>Profielen van uitbaters</h1>
<p class="hint">Bekijk de foodtrucks die uitbaters zelf hebben toegevoegd. Controleer de tekst, foto’s en het e-mailadres voor aanvragen voor je een profiel publiceert.</p>
<nav class="cijfers" aria-label="Filter profielen op status">
<?php foreach ($labels as $key=>$label): ?>
<a href="/admin/?tab=profielen&amp;status=<?= h($key) ?>" <?= $filter===$key ? 'aria-current="page"' : '' ?>><span><?= h($label) ?></span><strong><?= h((string)count($grouped[$key])) ?></strong></a>
<?php endforeach ?>
</nav>
<?php if ($filter!==''): ?><a href="/admin/?tab=profielen" class="text-btn">Toon alle profielen</a><?php endif ?>
<?php if (!$profiles || ($filter!=='' && !$grouped[$filter])): ?>
<p class="paneel"><?= $profiles ? 'Er zijn geen profielen met deze status.' : 'Er zijn nog geen profielen aangemaakt door uitbaters.' ?></p>
<?php endif ?>
<?php foreach ($grouped as $stage=>$items): if (!$items || ($filter!=='' && $stage!==$filter)) continue; ?>
<section class="paneel">
<h2><?= h($labels[$stage]) ?></h2>
<?php foreach ($items as $tid=>$item): ?>
<a class="profielrij" href="/admin/?tab=profielen&amp;id=<?= h(rawurlencode((string)$tid)) ?>">
<span><strong><?= h($profileName($item)) ?></strong><small>Profiel <?= h((string)$tid) ?></small></span>
<span><small>Uitbater</small><?= h($item['owner'] ?? '') ?></span>
<span><small>Ontvanger van aanvragen</small><span class="<?= $ready($item) ? 'gelukt' : 'failed' ?>"><?= $ready($item) ? 'Bevestigd' : 'Nog niet bevestigd' ?></span></span>
<span class="text-btn">Bekijk profiel</span>
</a>
<?php endforeach ?>
</section>
<?php endforeach ?>
<?php elseif (!$focus): ?>
<h1>Profiel niet gevonden</h1>
<a class="text-btn" href="/admin/?tab=profielen">Terug naar alle profielen</a>
<?php else:
$p = $focus;
$stage = $p['status'] ?? 'draft';
$confirmed = $ready($p);
$days = [1=>'maandag','dinsdag','woensdag','donderdag','vrijdag','zaterdag','zondag'];
$weekly = array_intersect_key($days, array_flip($p['closedDays'] ?? []));
$dates = $p['closedDates'] ?? [];
sort($dates);
$formatDay = static fn(string $iso): string => preg_replace('/^(\d{4})-(\d{2})-(\d{2})$/D','$3/$2/$1',$iso);
$attributes = [
    'Formule'=>$p['concept'] ?? '',
    'Werkgebied'=>implode(', ',$p['regions'] ?? []),
    'Gelegenheden'=>implode(', ',$p['events'] ?? []),
    'Aanbod'=>implode(', ',$p['tags'] ?? []),
    'Minimum gasten'=>!empty($p['minGuests']) ? (string)$p['minGuests'] : '',
    'Maximum gasten'=>!empty($p['maxGuests']) ? (string)$p['maxGuests'] : '',
    'Vaste sluitingsdagen'=>implode(', ',$weekly),
    'Andere sluitingsdagen'=>implode(', ',array_map($formatDay,$dates)),
    'Beschikbaarheid'=>$p['availability'] ?? '',
];
$files = array_unique(array_filter(array_merge([$p['image'] ?? ''],$p['photos'] ?? [])));
$controls = static function(string $mode,string $button) use ($selected,$csrf,$p): void { ?>
<form action="/admin/" method="post">
<input type="hidden" name="csrf" value="<?= h($csrf) ?>">
<input type="hidden" name="action" value="moderate">
<input type="hidden" name="truckId" value="<?= h($selected) ?>">
<input type="hidden" name="mode" value="<?= h($mode) ?>">
<input type="hidden" name="version" value="<?= h(hash('sha256',json_encode($p))) ?>">
<?php if($mode==='approve'): ?>
<label>Vervangt deze uitbater een bestaande vermelding?
<select name="replaces"><option value="">Nee, dit is een nieuwe foodtruck</option>
<?php foreach(originals() as $seed): ?><option value="<?=h($seed['id'])?>" <?= ($p['replaces']??'')===$seed['id']?'selected':'' ?>><?=h($seed['shortName'])?></option><?php endforeach ?>
</select></label>
<p class="hint">Koppel alleen na controle van de eigenaar. De oude profielpagina verwijst daarna naar dit profiel en nieuwe aanvragen gaan naar het bevestigde offerteadres.</p>
<?php endif ?>
<button class="btn primary"><?= h($button) ?></button>
</form>
<?php };
?>
<a class="text-btn" href="/admin/?tab=profielen">Alle profielen</a>
<h1><?= h($profileName($p)) ?></h1>
<div class="profielkop"><?php $badge($stage); ?><span>Profiel <?= h($selected) ?></span>
<?php if ($stage==='live'): ?><a class="text-btn" href="/truck.php?id=<?= h(rawurlencode($selected)) ?>">Bekijk het publieke profiel</a><?php endif ?>
</div>
<div class="detail">
<div>
<section class="paneel">
<h2>Profieltekst</h2>
<p class="bericht"><strong><?= h($p['about'] ?? '') ?></strong></p>
<p class="bericht"><?= h($p['description'] ?? '') ?></p>
<?php if (empty($p['about']) && empty($p['description'])): ?><p class="hint">Er is nog geen tekst ingevuld.</p><?php endif ?>
<dl><?php foreach ($attributes as $label=>$value): ?><dt><?= h($label) ?></dt><dd><?= h($value!=='' ? $value : 'Niet opgegeven') ?></dd><?php endforeach ?></dl>
</section>
<section class="paneel">
<h2>Foto’s</h2>
<?php if (!$files): ?><p>Er zijn nog geen foto’s toegevoegd.</p><?php else: ?>
<p class="hint">Open een foto om ze op volledige grootte te bekijken.</p>
<div class="fotolijst">
<?php foreach ($files as $file):
$src = photoURL($selected,$file);
$photoLabel = $file===($p['image'] ?? '') ? 'Hoofdfoto' : 'Galerijfoto';
?>
<a href="<?= h($src) ?>" target="_blank" rel="noopener noreferrer"><img loading="lazy" src="<?= h($src) ?>" alt="<?= h($photoLabel.' van '.$profileName($p)) ?>"><small><?= h($photoLabel) ?></small></a>
<?php endforeach ?>
</div>
<?php endif ?>
</section>
</div>
<div>
<section class="paneel">
<h2>Uitbater en aanvragen</h2>
<dl>
<dt>Inlogadres</dt><dd><?= h($p['owner'] ?? '') ?></dd>
<dt>Ontvanger</dt><dd><?= h(($p['receiver'] ?? '') ?: 'Nog niet ingevuld') ?></dd>
<dt>Bevestiging</dt><dd class="<?= $confirmed ? 'gelukt' : 'failed' ?>"><?= $confirmed ? 'E-mailadres bevestigd' : 'Nog niet bevestigd' ?></dd>
</dl>
</section>
<section class="paneel beslissen">
<h2>Publicatie</h2>
<?php if ($stage==='pending' && $confirmed): ?>
<p>Na goedkeuring kunnen bezoekers dit profiel bekijken en aanvragen sturen naar <?= h($p['receiver']) ?>.</p>
<?php $controls('approve','Goedkeuren en publiceren'); ?>
<?php elseif ($stage==='pending'): ?>
<p>De uitbater moet eerst het e-mailadres voor aanvragen bevestigen. Daarna kan je dit profiel goedkeuren.</p>
<?php elseif ($stage==='live'): ?>
<p>Dit profiel is zichtbaar voor bezoekers. Je kan het tijdelijk uit het aanbod halen.</p>
<details><summary class="text-btn">Profiel pauzeren</summary><p>Het profiel verdwijnt uit het publieke aanbod. De profielgegevens blijven bewaard.</p>
<?php $controls('pause','Bevestig pauze'); ?>
</details>
<?php elseif ($stage==='paused'): ?>
<p>Dit profiel is gepauzeerd en is niet zichtbaar voor bezoekers.</p>
<?php else: ?>
<p>De uitbater werkt nog aan dit profiel. Je kan het beoordelen zodra het ingediend is.</p>
<?php endif ?>
<?php if (in_array($stage,['pending','live','paused'],true) || !empty($p['approved'])): ?>
<details>
<summary class="text-btn"><?= $stage==='pending' ? 'Afwijzen en terug naar concept' : 'Goedkeuring intrekken' ?></summary>
<p>Het profiel wordt een concept. Een eerdere goedkeuring vervalt en de uitbater moet het profiel opnieuw indienen.</p>
<?php $controls('reject','Zet terug naar concept'); ?>
</details>
<?php endif ?>
</section>
</div>
</div>
<?php endif ?>
</main>
</body>
</html>
