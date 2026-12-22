<?php
declare(strict_types=1);
define('PIZZA_SITE',true);
require __DIR__.'/platform.php';
require __DIR__.'/profielen.php';

header('Content-Type: text/html; charset=utf-8');
header('Cache-Control: no-store');
$id = is_string($_GET['id'] ?? null) ? $_GET['id'] : '';
$truck = publicProfile($id);
$h = static fn($s): string => htmlspecialchars((string)$s, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
$origin = 'https://www.pizzafoodtrucks.be';
if (!$truck || (string)$truck['id'] !== $id || !preg_match('/^[0-9]+$/D', $id)) {
    http_response_code(404);
    $truck = null;
    $title = 'Foodtruck niet gevonden | Pizzafoodtrucks.be';
    $quote = '/offerte.html';
} else {
    $name = trim($truck['name']);
    $about = trim($truck['about']);
    $description = trim($truck['description'] ?? '');
    $availability = trim($truck['availability'] ?? '');
    $quote = '/offerte-foodtruck.html?id='.$id;
    $canonical = $origin.'/truck.php?id='.$id;
    $title = $name.' | Pizzafoodtrucks.be';
    $meta = trim(preg_replace('/\s+/u', ' ', $about ?: $description));
    if (preg_match('/^(.{1,155})\s+.+$/u', $meta, $parts)) $meta = rtrim($parts[1], '., ').'…';
    if ($meta === '') $meta = 'Vraag een vrijblijvende offerte aan bij '.$name.' voor je feest.';
    $nameParts = preg_split('/\s+/u', $name);
    $lastWord = array_pop($nameParts);
    $longName = preg_match('/.{17}|\S{11}/u', $name);

    // Foto’s komen uitsluitend uit de eigen fotodienst, ook bij aangeleverde galerij-URL’s.
    $photos = [];
    foreach (array_merge([$truck['image'] ?? ''], $truck['photos'] ?? []) as $src) {
        if (!is_string($src) || !preg_match('~^/?foto\.php\?[^\s#]+$~D', $src)) continue;
        parse_str((string)parse_url($src, PHP_URL_QUERY), $params);
        if (($params['id'] ?? null) !== $id || !is_string($params['file'] ?? null) || $params['file'] === '') continue;
        $photos[] = '/'.ltrim($src, '/');
    }
    $photos = array_values(array_unique($photos));
    $count = count($photos);
    $alt = trim($truck['alt'] ?? '') ?: 'Foto van '.$name;
    $days = [1=>'maandag','dinsdag','woensdag','donderdag','vrijdag','zaterdag','zondag'];
    $months = [1=>'januari','februari','maart','april','mei','juni','juli','augustus','september','oktober','november','december'];
    $closedDays = array_intersect_key($days, array_flip($truck['closedDays'] ?? []));
    $today = date('Y-m-d');
    $closedDates = [];
    foreach ($truck['closedDates'] ?? [] as $iso) {
        if ($iso < $today || !preg_match('/^(\d{4})-(\d{2})-(\d{2})$/D', $iso, $ymd)) continue;
        if (!checkdate((int)$ymd[2], (int)$ymd[3], (int)$ymd[1])) continue;
        $closedDates[$iso] = (int)$ymd[3].' '.$months[(int)$ymd[2]].' '.$ymd[1];
    }
    ksort($closedDates);
    $min = (int)($truck['minGuests'] ?? 0);
    $max = (int)($truck['maxGuests'] ?? 0);
    $guests = $min && $max ? ($min === $max ? (string)$min : "$min tot $max") : ($min ? "Vanaf $min" : "Tot $max");
    $eventLabels = ['Privé Feest'=>'Privéfeest','Communie'=>'Communie of lentefeest','Publiek feest'=>'Festival of publiek feest'];
    $events = array_map(static fn($v) => $eventLabels[$v] ?? $v, $truck['events'] ?? []);
    $nl = ['Drenthe','Flevoland','Friesland','Gelderland','Groningen','Limburg (NL)','Noord-Brabant','Noord-Holland','Overijssel','Utrecht','Zeeland','Zuid-Holland'];
    $regions = $truck['regions'] ?? [];
    $countries = ['België'=>array_diff($regions,$nl), 'Nederland'=>array_intersect($regions,$nl)];
    $schema = [
        '@context'=>'https://schema.org', '@type'=>'WebPage', 'url'=>$canonical,
        'name'=>$title, 'description'=>$meta, 'inLanguage'=>'nl-BE',
        'isPartOf'=>['@type'=>'WebSite','url'=>$origin.'/','name'=>'Pizzafoodtrucks.be'],
        'mainEntity'=>['@type'=>'Service','name'=>$name,'serviceType'=>'Pizzacatering op locatie',
            'description'=>$about ?: $meta, 'url'=>$canonical, 'provider'=>['@type'=>'Organization','name'=>$name],
            'areaServed'=>array_values($regions)]
    ];
    if ($photos) {
        $schema['image'] = array_map(static fn($url) => $origin.$url, $photos);
        $schema['mainEntity']['image'] = $schema['image'][0];
    }
}
?>
<!doctype html>
<html lang="nl-BE">
<head>
 <meta charset="utf-8">
 <meta name="viewport" content="width=device-width,initial-scale=1">
 <title><?= $h($title) ?></title>
 <?php if (!$truck): ?>
 <meta name="robots" content="noindex">
 <?php else: ?>
 <meta name="description" content="<?= $h($meta) ?>">
 <link rel="canonical" href="<?= $h($canonical) ?>">
 <meta property="og:type" content="website">
 <meta property="og:locale" content="nl_BE">
 <meta property="og:site_name" content="Pizzafoodtrucks.be">
 <meta property="og:title" content="<?= $h($title) ?>">
 <meta property="og:description" content="<?= $h($meta) ?>">
 <meta property="og:url" content="<?= $h($canonical) ?>">
 <?php if ($photos): ?>
 <meta property="og:image" content="<?= $h($origin.$photos[0]) ?>">
 <meta property="og:image:alt" content="<?= $h($alt) ?>">
 <meta name="twitter:card" content="summary_large_image">
 <link rel="preload" href="<?= $h($photos[0]) ?>" as="image" fetchpriority="high">
 <?php endif; ?>
 <script type="application/ld+json"><?= json_encode($schema, JSON_HEX_TAG|JSON_HEX_AMP|JSON_HEX_QUOT|JSON_HEX_APOS|JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES|JSON_INVALID_UTF8_SUBSTITUTE) ?></script>
 <?php endif; ?>
 <link rel="icon" href="/assets/pizza.svg">
 <link rel="preload" href="/assets/dm.woff2" as="font" type="font/woff2" crossorigin>
 <link rel="stylesheet" href="/stijl.css">
 <link rel="stylesheet" href="/pizza.css">
 <link rel="stylesheet" href="/profiel.css">
 <link rel="stylesheet" href="/site.css">
 <link rel="stylesheet" href="/truck.css">
 <script defer src="/profiel.js"></script>
 <script defer src="/aanbod.php"></script>
 <script defer src="/gedeeld.js"></script>
 <script defer src="/directory.js"></script>
 <script defer src="/truck.js"></script>
</head>
<body class="profiel owner-truck">
<a class="skip" href="#inhoud">Naar de inhoud</a>
<header class="site-head pf-head"><div class="wrap bar">
 <a class="wordmark" href="/" aria-label="Pizzafoodtrucks.be"><img class="pizzalogo" src="/assets/pizza.svg" width="44" height="44" alt=""><span>Pizza<span class="brand-accent">foodtrucks</span></span></a>
 <nav class="desktop-nav" aria-label="Hoofdnavigatie">
  <a href="/pizzafoodtrucks/">Pizzafoodtrucks</a>
  <div class="drop"><button data-dropdown="feest-menu" aria-expanded="false" aria-controls="feest-menu">Feesten <i data-icon="down"></i></button>
  <div class="popover nav-dropdown" id="feest-menu" hidden><a href="/pizzafoodtrucks/?feest=bedrijfsfeest">Bedrijfsfeest</a><a href="/pizzafoodtrucks/?feest=trouwfeest">Trouwfeest</a><a href="/pizzafoodtrucks/?feest=verjaardag">Verjaardag</a><a href="/pizzafoodtrucks/?feest=privefeest">Privéfeest</a><a href="/pizzafoodtrucks/?feest=festival">Festival</a><a href="/pizzafoodtrucks/?feest=communie">Communiefeest</a><a href="/#feesten">Alle feesten</a></div></div>
  <a href="/inspiratie/">Inspiratie</a>
  <a href="/contact.html">Contact</a>
 </nav>
 <div class="head-actions">
  <button data-favorites class="heart-btn" aria-label="Mijn favorieten"><i data-icon="heart"></i><b hidden id="favorite-count"></b></button>
  <a class="btn primary" data-quote href="<?= $h($quote) ?>" aria-label="Offerte aanvragen"><span class="cta-full">Offerte aanvragen</span><span class="cta-short">Offerte</span></a>
  <button class="burger" aria-label="Menu" aria-expanded="false" aria-controls="mob-menu" data-dropdown="mob-menu"><i data-icon="menu"></i></button>
 </div>
</div>
<nav id="mob-menu" aria-label="Mobiel menu" class="popover" hidden>
 <a href="/pizzafoodtrucks/">Alle pizzafoodtrucks</a><a href="/#feesten">Feesten</a>
 <button data-favorites>Mijn favorieten</button><a href="/inspiratie/">Inspiratie</a>
 <a href="/#werkwijze">Hoe werkt het?</a><a href="/contact.html">Contact</a><a href="/aanmelden.html">Je foodtruck aanmelden</a><a href="/uitbater/">Inloggen als uitbater</a>
</nav></header>

<?php if (!$truck): ?>
<main class="wrap pf-text missing-truck" id="inhoud">
 <h1>Foodtruck niet gevonden</h1>
 <p>Dit profiel is niet beschikbaar. In het overzicht vind je de pizzafoodtrucks die je kan aanvragen.</p>
 <a class="btn primary" href="/pizzafoodtrucks/">Bekijk pizzafoodtrucks</a>
</main>
<?php else: ?>
<main id="inhoud" data-profile-id="<?= $h($id) ?>">
 <div class="wrap">
  <a class="top-mobile" href="/pizzafoodtrucks/">Alle foodtrucks</a>
  <section class="intro">
   <?php if ($photos): ?>
   <div role="group" aria-label="Foto’s van <?= $h($name) ?>" class="photos count-<?= $count ?>">
    <?php foreach ($photos as $i=>$src):
        $label = $i === 0 ? $alt : 'Foto '.($i+1).' van '.$name; ?>
    <a href="<?= $h($src) ?>" aria-label="Vergroot foto <?= $i+1 ?> van <?= $count ?>. <?= $h($label) ?>" <?= $i>3 ? 'hidden' : '' ?>>
     <img src="<?= $h($src) ?>" alt="<?= $h($label) ?>" <?= $i===0 ? 'fetchpriority="high"' : 'loading="lazy" decoding="async"' ?>>
     <?php if (!$i): ?>
     <span aria-hidden="true"><svg viewBox="0 0 24 24"><rect x="7" y="3" width="14" height="14" rx="2.6"/><path d="M17 20v1H5a2 2 0 0 1-2-2V7h1m4 8 4-4 3 3 3-3 3 3"/><circle cx="16" cy="7" r="1"/></svg><?= $count===1 ? 'Vergroot foto' : $count.' foto’s' ?></span>
     <?php elseif ($i===3 && $count>4): ?><span class="extra-number" aria-hidden="true">+<?= $count-4 ?></span><?php endif; ?>
    </a>
    <?php endforeach; ?>
   </div>
   <?php else: ?>
   <div class="no-photo"><img src="/assets/pizza.svg" width="94" height="94" alt=""></div>
   <?php endif; ?>
   <div class="intro-copy">
    <h1<?= $longName ? ' class="name-long"' : '' ?>><?= $h(implode(' ', $nameParts)) ?><?= $nameParts ? ' ' : '' ?><span class="swash"><?= $h($lastWord) ?><svg viewBox="0 0 360 22" preserveAspectRatio="none" aria-hidden="true"><path d="M1 17C86 2 249-6 347 8Q356 9 358 14C330 11 316 10 298 11L328 15C197 8 95 13 7 22Q1 21 1 17Z"/></svg></span></h1>
    <p class="lead"><?= $h($about) ?></p>
    <div class="profile-links">
     <a class="area-link" href="#werkgebied"><i data-icon="pin"></i>Werkgebied</a>
     <a class="area-link" href="#beschikbaarheid"><i data-icon="calendar"></i>Beschikbaarheid</a>
    </div>
    <a class="btn primary" data-quote href="<?= $h($quote) ?>">Vraag offerte aan</a>
    <p class="smallprint">Gratis en vrijblijvend. De uitbater bevestigt of je datum nog vrij is.</p>
   </div>
  </section>
 </div>
 <section class="info" aria-labelledby="praktisch">
  <div class="wrap info-inner">
   <div class="info-copy">
    <h2 id="praktisch">Wat biedt <?= $h($name) ?> aan?</h2>
    <?php if ($description !== '' && $description !== $about): ?>
    <p class="owner-copy"><?= $h($description) ?></p>
    <?php else: ?>
    <p>Wil je weten welke pizza’s er op het menu staan of hoe de bediening verloopt? Vermeld je wensen en het aantal gasten bij je aanvraag.</p>
    <?php endif; ?>
    <a class="text-btn" data-quote href="<?= $h($quote) ?>">Vraag een voorstel aan bij <?= $h($name) ?></a>
   </div>
   <dl>
    <div><dt>Formule</dt><dd><?= $h($truck['concept']) ?></dd></div>
    <?php if ($min || $max): ?><div><dt>Gasten</dt><dd><?= $h($guests) ?></dd></div><?php endif; ?>
    <div id="werkgebied"><dt>Werkgebied</dt><dd>
     <?php foreach ($countries as $country=>$areas): if (!$areas) continue; ?>
     <div class="gebied"><strong><?= $h($country) ?></strong><?= $h(implode(', ', str_replace(' (NL)', '', $areas))) ?></div>
     <?php endforeach; ?>
     <?php if (!$regions): ?>Vraag of de foodtruck naar je feestlocatie komt.<?php endif; ?>
    </dd></div>
    <?php if ($events): ?><div><dt>Feesten</dt><dd><?= $h(implode(', ', $events)) ?></dd></div><?php endif; ?>
    <?php if (!empty($truck['tags'])): ?><div><dt>Aanbod</dt><dd><?= $h(implode(', ', $truck['tags'])) ?></dd></div><?php endif; ?>
   </dl>
  </div>
 </section>
 <section class="wrap schedule" id="beschikbaarheid" aria-labelledby="agenda-title">
  <div>
   <h2 id="agenda-title">Beschikbaarheid</h2>
   <?php if ($availability !== ''): ?><p class="owner-copy"><?= $h($availability) ?></p><?php endif; ?>
   <?php if ($closedDays): ?>
   <h3>Elke week gesloten op</h3>
   <ul class="closed-week"><?php foreach ($closedDays as $nr=>$day): ?><li data-day="<?= $nr ?>"><?= $h($day) ?></li><?php endforeach; ?></ul>
   <?php endif; ?>
   <?php if ($closedDates): ?>
   <h3>Niet beschikbaar op</h3>
   <ul class="closed-dates" aria-label="Gesloten datums" <?= count($closedDates)>8 ? 'tabindex="0"' : '' ?>>
    <?php foreach ($closedDates as $iso=>$text): ?><li><time datetime="<?= $h($iso) ?>"><?= $h($text) ?></time></li><?php endforeach; ?>
   </ul>
   <?php endif; ?>
   <?php if (!$closedDays && !$closedDates): ?><p>De uitbater heeft geen sluitingsdagen opgegeven.</p><?php endif; ?>
   <p class="smallprint">De uitbater bevestigt de beschikbaarheid na je aanvraag. Met een offerteaanvraag reserveer je nog geen datum.</p>
  </div>
  <div class="check-date">
   <div id="date-picker" hidden>
    <label for="party-date">Wanneer is je feest?</label>
    <input id="party-date" type="date" min="<?= $today ?>" aria-describedby="date-message">
    <p role="status" id="date-message" aria-atomic="true"></p>
   </div>
   <a class="btn primary" data-quote href="<?= $h($quote) ?>">Vraag offerte aan</a>
  </div>
 </section>
 <section class="wrap related" aria-labelledby="vergelijken" hidden>
  <div class="section-head">
   <h2 id="vergelijken">Andere pizzafoodtrucks</h2>
   <a class="text-btn" href="/offerte.html">Vergelijk gratis offertes</a>
  </div>
  <div class="truck-list"></div>
 </section>
</main>
<?php if ($photos): ?>
<dialog id="photo-viewer" aria-label="Foto’s van <?= $h($name) ?>">
 <button class="photo-close" type="button" aria-label="Sluiten" autofocus><svg viewBox="0 0 24 24" aria-hidden="true"><path d="m6 6 12 12M18 6 6 18"/></svg></button>
 <div class="photo-slide">
  <img src="<?= $h($photos[0]) ?>" alt="<?= $h($alt) ?>">
  <p role="status" aria-atomic="true"></p>
 </div>
 <button class="photo-prev" <?= $count===1 ? 'hidden' : '' ?> type="button" aria-label="Vorige foto"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="m15 5-7 7 7 7"/></svg></button>
 <button class="photo-next" <?= $count===1 ? 'hidden' : '' ?> type="button" aria-label="Volgende foto"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="m9 5 7 7-7 7"/></svg></button>
</dialog>

<?php endif; ?>
<?php endif; ?>
<footer class="pf-footer">
 <div class="wrap pf-links">
  <div><a class="wordmark" href="/" aria-label="Pizzafoodtrucks.be"><img class="pizzalogo" src="/assets/pizza.svg" width="44" height="44" alt=""><span>Pizza<span class="brand-accent">foodtrucks</span></span></a><p>Van een mobiele houtoven in de tuin tot een pizzatruck op je festival. Vind een pizzabakker die naar je feest komt.</p><a class="text-btn" href="/offerte.html">Vraag gratis offertes aan</a></div>
  <nav aria-label="Aanbod"><h3>Pizzafoodtrucks</h3><a href="/pizzafoodtrucks/">Alle pizzatrucks</a><a href="/pizzafoodtrucks/?formule=houtoven">Houtovenpizza</a><a href="/#werkwijze">Hoe werkt het?</a><a href="/inspiratie/">Blog en inspiratie</a><a href="/#vragen">Veelgestelde vragen</a></nav>
  <nav aria-label="Feesten"><h3>Jouw feest</h3><a href="/pizzafoodtrucks/?feest=bedrijfsfeest">Bedrijfsfeest</a><a href="/pizzafoodtrucks/?feest=trouwfeest">Trouwfeest</a><a href="/pizzafoodtrucks/?feest=verjaardag">Verjaardag</a><a href="/pizzafoodtrucks/?feest=privefeest">Privéfeest</a><a href="/pizzafoodtrucks/?feest=festival">Festival</a><a href="/pizzafoodtrucks/?feest=communie">Communiefeest</a></nav>
  <nav aria-label="Platform"><h3>Voor uitbaters</h3><a href="/aanmelden.html">Sluit je aan</a><a href="/contact.html">Contacteer ons</a><a href="/uitbater/">Mijn pizzafoodtruck</a></nav>
 </div>
 <div class="wrap pf-bottom"><span>© Pizzafoodtrucks.be</span><a href="/privacy.html">Privacy</a><a href="/bronnen.txt">Beeldbronnen</a><a href="https://www.geonames.org/">Postcodes via GeoNames</a></div>
</footer>
<dialog id="modal" aria-labelledby="modal-title"></dialog>
</body>
</html>

