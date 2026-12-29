<?php
declare(strict_types=1);
define('PIZZA_SITE',true);
require dirname(__DIR__,2).'/platform.php';
require dirname(__DIR__,2).'/profielen.php';
require dirname(__DIR__).'/regio-aanbod.php';
header('Cache-Control: no-cache');
header('X-LiteSpeed-Cache-Control: no-cache');
$province = 'West-Vlaanderen';
function regionEscape($v): string {return htmlspecialchars((string)$v,ENT_QUOTES|ENT_SUBSTITUTE,'UTF-8');}
try {
    $inventory=regionalInventory(originals(),profilesAt(privateArea()));
    $regional=regionalTrucks($inventory,$province);
    $indexable=regionalIndexable($inventory,$province);
} catch (Throwable $e) {
    error_log('Regionaal pizza-aanbod niet beschikbaar');
    $regional=[];
    $indexable=false;
}
?>
<!doctype html>
<html lang="nl-BE">
<head>
  <meta charset="utf-8">
  <base href="/">
  <meta name="viewport" content="width=device-width,initial-scale=1">
  <title>Pizza foodtruck huren in West-Vlaanderen | Pizzafoodtrucks.be</title>
  <meta name="description" content="Zoek een pizzakraam of pizza foodtruck in West-Vlaanderen, van Brugge tot Kortrijk en de kust. Vergelijk formules en vraag offertes aan.">
  <link rel="canonical" href="https://www.pizzafoodtrucks.be/pizzafoodtrucks/west-vlaanderen/">
  <meta property="og:title" content="Pizza foodtruck huren in West-Vlaanderen | Pizzafoodtrucks.be">
  <meta property="og:description" content="Zoek een pizzakraam of pizza foodtruck in West-Vlaanderen, van Brugge tot Kortrijk en de kust. Vergelijk formules en vraag offertes aan.">
  <meta property="og:image" content="https://www.pizzafoodtrucks.be/assets/ft-9305.webp">
  <meta property="og:url" content="https://www.pizzafoodtrucks.be/pizzafoodtrucks/west-vlaanderen/">
  <meta property="og:type" content="website">
  <meta property="og:locale" content="nl_BE">
  <link rel="preload" href="assets/dm.woff2" as="font" type="font/woff2" crossorigin>
  <link rel="stylesheet" href="stijl.css">
  <link rel="stylesheet" href="pizza.css">
  <link rel="stylesheet" href="pizzafoodtrucks/overzicht.css">
  <script defer src="/aanbod.php"></script>
  <script defer src="gemeenten.js"></script>
  <script defer src="gedeeld.js"></script>
  <script defer src="directory.js"></script>
  <script defer src="filters.js"></script>
<link rel="stylesheet" href="/site.css">
<link rel="stylesheet" href="/pizzafoodtrucks/regio.css">
<?php if (!$indexable): ?><meta name="robots" content="noindex,follow"><?php endif; ?>
<script type="application/ld+json">{"@context":"https://schema.org","@type":"BreadcrumbList","itemListElement":[{"@type":"ListItem","position":1,"name":"Home","item":"https://www.pizzafoodtrucks.be/"},{"@type":"ListItem","position":2,"name":"Pizzafoodtrucks","item":"https://www.pizzafoodtrucks.be/pizzafoodtrucks/"},{"@type":"ListItem","position":3,"name":"West-Vlaanderen","item":"https://www.pizzafoodtrucks.be/pizzafoodtrucks/west-vlaanderen/"}]}</script>
</head>
<body class="catalogue regional" data-region="West-Vlaanderen">
<a href="/pizzafoodtrucks/west-vlaanderen/#inhoud" class="skip">Naar de inhoud</a>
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
  <a class="btn primary" href="/offerte.html" aria-label="Offerte aanvragen"><span class="cta-full">Offerte aanvragen</span><span class="cta-short">Offerte</span></a>
  <button class="burger" aria-label="Menu" aria-expanded="false" aria-controls="mob-menu" data-dropdown="mob-menu"><i data-icon="menu"></i></button>
 </div>
</div>
<nav id="mob-menu" aria-label="Mobiel menu" class="popover" hidden>
 <a href="/pizzafoodtrucks/">Alle pizzafoodtrucks</a><a href="/#feesten">Feesten</a>
 <button data-favorites>Mijn favorieten</button><a href="/inspiratie/">Inspiratie</a>
 <a href="/#werkwijze">Hoe werkt het?</a><a href="/contact.html">Contact</a><a href="/aanmelden.html">Je foodtruck aanmelden</a><a href="/uitbater/">Inloggen als uitbater</a>
</nav></header>
<main id="inhoud">
 <section class="catalogue-search" aria-labelledby="catalogue-title">
  <div class="wrap">
   <nav class="regional-breadcrumb" aria-label="Broodkruimel"><a href="/">Home</a><span aria-hidden="true">/</span><a href="/pizzafoodtrucks/">Pizzafoodtrucks</a><span aria-hidden="true">/</span><span aria-current="page">West-Vlaanderen</span></nav>
   <div class="catalogue-intro">
    <h1 id="catalogue-title">Pizzafoodtruck huren in West-Vlaanderen</h1>
    <button type="button" data-favorites class="my-saved" aria-label="Mijn favorieten"><i data-icon="heart"></i><span>Mijn favorieten</span></button>
   </div>
   <p class="regional-lead">Een pizzakraam voor je feest aan de kust, in Brugge, Kortrijk of de Westhoek? Vind pizzafoodtrucks die in West-Vlaanderen rijden en kies de pizzaformule die bij je feest past.</p>
   <form id="searchbar" data-region="West-Vlaanderen" data-catalogue role="search" aria-label="Zoek pizzafoodtrucks" autocomplete="off">
    <label class="catalogue-name"><i data-icon="search"></i><input id="truck-name" type="search" maxlength="80" placeholder="Zoek op naam" aria-label="Zoek een pizzafoodtruck op naam"></label>
    <div class="filter-field" data-field="loc">
     <button type="button" class="filter-toggle" data-dropdown="loc-panel" aria-controls="loc-panel" aria-expanded="false"><i data-icon="pin"></i><span>Alle regio’s</span><i data-icon="down"></i></button>
     <div class="popover filter-panel" id="loc-panel" role="group" aria-label="Regio’s" hidden></div>
    </div>
    <div class="filter-field" data-field="food">
     <button type="button" class="filter-toggle" data-dropdown="food-panel" aria-controls="food-panel" aria-expanded="false"><i data-icon="fork"></i><span>Voorkeuren</span><i data-icon="down"></i></button>
     <div class="popover filter-panel" id="food-panel" role="group" aria-label="Pizzavoorkeuren" hidden></div>
    </div>
    <div class="filter-field" data-field="event">
     <button type="button" class="filter-toggle" data-dropdown="event-panel" aria-controls="event-panel" aria-expanded="false"><i data-icon="calendar"></i><span>Elk feest</span><i data-icon="down"></i></button>
     <div class="popover filter-panel" id="event-panel" role="group" aria-label="Feesten" hidden></div>
    </div>
    <button type="submit" class="btn primary search-now">Toon resultaten</button>
   </form>
   <p class="regional-region-note">Je bekijkt het werkgebied West-Vlaanderen. <a href="/pizzafoodtrucks/">Zoek in alle regio’s</a>.</p>
  </div>
 </section>
 <div class="wrap">
  <div class="formula-bar" role="group" aria-label="Pizzaformule">
    <button type="button" data-formula="" aria-pressed="true"><svg width="32" height="32" viewBox="0 0 32 32" aria-hidden="true"><circle cx="16" cy="16" r="13"/><path d="M7.5 11a10 10 0 0 1 11-4.6M24.5 21a10 10 0 0 1-10 4.7"/><circle cx="13" cy="13" r="2"/><circle cx="21" cy="15" r="2"/><circle cx="14" cy="21" r="2"/></svg>Alle formules</button>
    <button type="button" data-formula="Houtoven" aria-pressed="false"><svg width="32" height="32" viewBox="0 0 32 32" aria-hidden="true"><path d="M3 23v-3a13 13 0 0 1 26 0v3H3Zm5 0v-3a8 8 0 0 1 16 0v3M2 27h28M11 8V3h5v4"/><path d="M15 23c-4-3 1-5 1-8 3 3 5 6 1 8"/></svg>Houtoven</button>
    <button type="button" data-formula="Italiaanse pizza" aria-pressed="false"><svg width="32" height="32" viewBox="0 0 32 32" aria-hidden="true"><path d="m5 7 11 22L27 7Q16 0 5 7Zm2 4q9-6 18 0"/><circle cx="14" cy="14" r="2"/><path d="M21 15q-6 0-5 5 4 0 5-5Z"/></svg>Italiaanse pizza</button>
    <button type="button" data-formula="Pizzahoorntjes" aria-pressed="false"><svg width="32" height="32" viewBox="0 0 32 32" aria-hidden="true"><path d="M7 10q8-5 18 0L16 29 7 10Zm0 0q8 6 18 0m-15-1Q7 1 15 6q4-6 7 2m-11 10 10-3m-8 8 5-2"/></svg>Pizzahoorntjes</button>
    <button type="button" data-formula="Pizza en pasta" aria-pressed="false"><svg width="32" height="32" viewBox="0 0 32 32" aria-hidden="true"><path d="M3 18h26q-1 7-10 9h-6Q5 25 3 18Zm7 10h12M7 18q-1-8 8-7t7 7m-12 0c0-6 9-5 9 0m-2-7q8-3 9 7M14 11Q12 6 16 4m0 7 4-8m3 1-4 6"/></svg>Pizza en pasta</button>
    <button type="button" data-formula="Retrofoodtruck" aria-pressed="false"><svg width="32" height="32" viewBox="0 0 32 32" aria-hidden="true"><path d="M3 23V9q0-3 3-3h14v17H10m10-13h5l4 7v6h-2m-7 0h1M5 23H3M7 10h9v7H7zm15 7h6"/><circle cx="8" cy="24" r="3"/><circle cx="24" cy="24" r="3"/></svg>Retrofoodtruck</button>
  </div>
  <section id="trucks" aria-labelledby="trucks-title">
   <div class="section-head">
    <h2 id="trucks-title" aria-live="polite" tabindex="-1"><?= count($regional) ?> pizzafoodtruck<?= count($regional)===1?'':'s' ?> in West-Vlaanderen</h2>
    <button id="see-all" class="text-btn" hidden>Bekijk alle pizzafoodtrucks</button>
    <label class="catalogue-sort"><select id="sort-trucks" aria-label="Sorteer pizzafoodtrucks"><option value="">Standaard</option><option value="az">Naam A tot Z</option><option value="za">Naam Z tot A</option></select><i data-icon="down"></i></label>
   </div>
   <div id="found">
    <p id="result-info" class="muted"></p>
    <div id="filter-row"></div>
   </div>
   <div class="truck-list" id="truck-list">
    <?php foreach($regional as $truck): ?>
     <article class="truck"><a class="truck-body" href="<?= regionEscape('/'.ltrim($truck['url'],'/')) ?>" data-truck="<?= regionEscape($truck['id']) ?>"><div class="truck-img"><img loading="lazy" decoding="async" src="<?= regionEscape('/'.ltrim($truck['image'],'/')) ?>" alt="<?= regionEscape($truck['alt']) ?>"></div><div class="truck-title"><h3><?= regionEscape($truck['shortName']) ?></h3></div><p class="meta"><?= regionEscape($truck['concept']) ?></p></a></article>
    <?php endforeach; ?>
   </div>
   <div id="empty"<?= $regional ? ' hidden' : '' ?>><h3>Geen pizzafoodtruck gevonden</h3><p>Laat een voorkeur weg of bekijk het aanbod buiten West-Vlaanderen.</p><div class="modal-actions"><button class="btn primary" data-reset>Wis filters voor West-Vlaanderen</button><a class="text-btn" href="offerte.html">Vraag een offerte aan</a></div></div>
   <noscript><p>Schakel JavaScript in om de foodtrucks te filteren en je favorieten te bewaren.</p></noscript>
  </section>
  <aside class="catalogue-offer">
   <div><h2>Wie bakt de pizza’s op jouw feest in West-Vlaanderen?</h2><p>Vertel ons wat je zoekt. We vragen een voorstel aan de pizzabakkers die bij je feest passen.</p></div>
   <a class="btn primary" href="offerte.html">Vraag gratis offertes aan</a>
  </aside>
<section class="regional-copy" aria-label="Pizzafoodtruck huren in West-Vlaanderen">
 <h2>Pizzafoodtrucks voor kustfeesten en feesten in het binnenland</h2><p>Een familiefeest aan zee, een trouwfeest in de Westhoek of een personeelsdag in Roeselare: met een pizzawagen eet je op je eigen locatie. Aan de kust vraagt een buitenopstelling extra aandacht voor wind, beschutting en bereikbaarheid. Bij een feest in Brugge of Kortrijk informeer je vooraf waar de wagen mag staan en hoe de aanvoer geregeld kan worden. Bespreek ook een alternatief bij regen.</p>
 <h2>Een mobiele pizzaoven of een pizzakraam?</h2><p>Met een mobiele oven worden pizza&#x27;s ter plaatse afgewerkt en gebakken. Een grotere foodtruck kan een opvallend onderdeel van je feest zijn, terwijl een compacte opstelling soms makkelijker op een kleinere locatie past. Niet elke uitbater heeft dezelfde wagen of dezelfde keuken. Kijk daarom naar de foto&#x27;s in de profielen en vraag expliciet naar de afmetingen en de benodigde aansluitingen.</p>
 <h2>Pizzacatering vergelijken in West-Vlaanderen</h2><p>Geef de plaats van het feest en de datum door, zeker wanneer je in een drukke vakantieperiode aan de kust organiseert. Vermeld daarnaast het aantal volwassenen en kinderen, het soort feest en de gewenste bediening. Vraag naar de inbegrepen pizza&#x27;s, de duur van het buffet en eventuele kilometerkosten. Een voorstel met verschillende smaken kan interessant zijn voor een gemengd gezelschap; laat dieetvragen afzonderlijk bevestigen.</p>
<p>Lees ook <a href="/inspiratie/prijs-pizzafoodtruck/">Wat kost een pizzafoodtruck?</a> en <a href="/inspiratie/pizzafoodtruck-in-de-tuin/">hoe je een pizzafoodtruck in de tuin organiseert</a>.</p>
<h2>Veelgestelde vragen over pizzafoodtrucks in West-Vlaanderen</h2>
<h3>Kan een pizzakraam komen bakken aan de Belgische kust?</h3><p>De aanbieders op deze pagina geven West-Vlaanderen op als werkgebied. Vermeld je kustgemeente en de exacte locatie zodat de uitbater de opstelling en bereikbaarheid kan beoordelen.</p>
<h3>Wat kost een pizzafoodtruck in West-Vlaanderen?</h3><p>Dat hangt af van het aantal gasten, de gekozen formule, de bediening en de rit. Vraag een prijsvoorstel op maat en controleer wat inbegrepen is.</p>
</section>
<section class="regional-links"><h2>Pizzafoodtrucks in andere provincies</h2><nav aria-label="Provincies"><a href="/pizzafoodtrucks/antwerpen/">Antwerpen</a><a href="/pizzafoodtrucks/limburg/">Limburg</a><a href="/pizzafoodtrucks/oost-vlaanderen/">Oost-Vlaanderen</a><a href="/pizzafoodtrucks/west-vlaanderen/" aria-current="page">West-Vlaanderen</a><a href="/pizzafoodtrucks/vlaams-brabant/">Vlaams-Brabant</a><a href="/pizzafoodtrucks/">Alle pizzafoodtrucks</a></nav></section>

 </div>
</main>
<footer class="pf-footer">
 <div class="wrap pf-links">
  <div><a class="wordmark" href="/" aria-label="Pizzafoodtrucks.be"><img class="pizzalogo" src="/assets/pizza.svg" width="44" height="44" alt=""><span>Pizza<span class="brand-accent">foodtrucks</span></span></a><p>Van een mobiele houtoven in de tuin tot een pizzatruck op je festival. Vind een pizzabakker die naar je feest komt.</p><a class="text-btn" href="/offerte.html">Vraag gratis offertes aan</a></div>
  <nav aria-label="Aanbod"><h3>Pizzafoodtrucks</h3><a href="/pizzafoodtrucks/">Alle pizzatrucks</a><a href="/pizzafoodtrucks/?formule=houtoven">Houtovenpizza</a><a href="/#werkwijze">Hoe werkt het?</a><a href="/inspiratie/">Blog en inspiratie</a><a href="/#vragen">Veelgestelde vragen</a><a href="/pizzafoodtrucks/antwerpen/">Pizzafoodtrucks Antwerpen</a><a href="/pizzafoodtrucks/limburg/">Pizzafoodtrucks Limburg</a><a href="/pizzafoodtrucks/oost-vlaanderen/">Pizzafoodtrucks Oost-Vlaanderen</a><a href="/pizzafoodtrucks/west-vlaanderen/">Pizzafoodtrucks West-Vlaanderen</a><a href="/pizzafoodtrucks/vlaams-brabant/">Pizzafoodtrucks Vlaams-Brabant</a></nav>
  <nav aria-label="Feesten"><h3>Jouw feest</h3><a href="/pizzafoodtrucks/?feest=bedrijfsfeest">Bedrijfsfeest</a><a href="/pizzafoodtrucks/?feest=trouwfeest">Trouwfeest</a><a href="/pizzafoodtrucks/?feest=verjaardag">Verjaardag</a><a href="/pizzafoodtrucks/?feest=privefeest">Privéfeest</a><a href="/pizzafoodtrucks/?feest=festival">Festival</a><a href="/pizzafoodtrucks/?feest=communie">Communiefeest</a></nav>
  <nav aria-label="Platform"><h3>Voor uitbaters</h3><a href="/aanmelden.html">Sluit je aan</a><a href="/contact.html">Contacteer ons</a><a href="/uitbater/">Mijn pizzafoodtruck</a></nav>
 </div>
 <div class="wrap pf-bottom"><span>© Pizzafoodtrucks.be</span><a href="/privacy.html">Privacy</a><a href="/bronnen.txt">Beeldbronnen</a><a href="https://www.geonames.org/">Postcodes via GeoNames</a></div>
</footer>
<dialog id="modal" aria-labelledby="modal-title"></dialog>
</body>
</html>

