<?php
if (!defined('PIZZA_OWNER')) exit;
$profile = $p + [
    'id'=>'', 'name'=>'', 'about'=>'', 'description'=>'', 'concept'=>'',
    'regions'=>[], 'tags'=>[], 'events'=>[], 'closedDates'=>[], 'closedDays'=>[],
    'minGuests'=>'', 'maxGuests'=>'', 'availability'=>'', 'receiver'=>$email,
    'verifiedReceiver'=>'', 'image'=>'', 'photos'=>[], 'status'=>'draft',
];
$state = $profile['status'];
$stateNames = ['draft'=>'Concept', 'pending'=>'Wacht op goedkeuring', 'live'=>'Gepubliceerd', 'paused'=>'Gepauzeerd'];
$publishLabels = [
    'draft'=>'Ter goedkeuring indienen', 'pending'=>'Wijzigingen bewaren',
    'live'=>'Wijzigingen publiceren', 'paused'=>'Opnieuw publiceren',
];
$stateHints = [
    'draft'=>'Bewaar je profiel als concept of dien het in zodra je klaar bent.',
    'pending'=>'Ons team kijkt je profiel na. Je kan je gegevens intussen nog aanpassen.',
    'live'=>'Je profiel is zichtbaar voor bezoekers. Publiceer je wijzigingen als alles klopt.',
    'paused'=>'Je profiel is tijdelijk verborgen. Publiceer het opnieuw zodra je er klaar voor bent.',
];
if ($state === 'paused' && ($profile['approved'] ?? false) !== true) {
    $publishLabels['paused'] = 'Ter goedkeuring indienen';
    $stateHints['paused'] = 'Je profiel is verborgen. Dien het opnieuw in voor goedkeuring om het te publiceren.';
}
$concepts = $ownerConcepts ?? ['Houtoven','Italiaanse pizza','Pizzahoorntjes','Pizza en pasta','Retrofoodtruck'];
$dayLabels = [1=>'Maandag','Dinsdag','Woensdag','Donderdag','Vrijdag','Zaterdag','Zondag'];
$eventLabels = ['Privé Feest'=>'Privéfeest of verjaardag','Communie'=>'Communie of lentefeest','Publiek feest'=>'Festival of publiek feest'];
$tokenField = '<input type="hidden" name="csrf" value="'.h($csrf).'">';
if (isset($revision)) $tokenField .= '<input type="hidden" name="revision" value="'.h($revision).'">';
$confirmedTarget = $ownerEmailBefore ?? ($p['receiver'] ?? '');
$unconfirmed = $confirmedTarget !== '' && $confirmedTarget !== $profile['verifiedReceiver'];
$ownerChecks = static function(string $key, array $items, array $labels=[]) use ($profile): void {
    $selected = array_map('strval',$profile[$key]);
    foreach ($items as $item) {
        $value = (string)$item;
        echo '<label class="choice"><input type="checkbox" name="'.$key.'[]" value="'.h($value).'"'.
            (in_array($value,$selected,true) ? ' checked' : '').'><span>'.h($labels[$item] ?? $value).'</span></label>';
    }
};
?>
<!doctype html>
<html lang="nl-BE">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width,initial-scale=1">
  <meta name="robots" content="noindex,nofollow">
  <title>Mijn foodtruck | Pizzafoodtrucks.be</title>
  <link rel="icon" href="/assets/pizza.svg">
  <link rel="preload" href="/assets/dm.woff2" as="font" type="font/woff2" crossorigin>
  <link rel="stylesheet" href="/stijl.css">
  <link rel="stylesheet" href="/pizza.css">
  <link rel="stylesheet" href="/uitbater/profiel.css">
  <script defer src="/uitbater/bewerken.js"></script>
</head>
<body class="owner">
<a href="#inhoud" class="skip">Naar mijn profiel</a>
<header class="site-head"><div class="wrap bar">
 <a class="wordmark" href="/" aria-label="Pizzafoodtrucks.be"><img class="pizzalogo" src="/assets/pizza.svg" width="44" height="44" alt=""><span>Pizza<span class="brand-accent">foodtrucks</span></span></a>
 <div class="head-actions">
  <span><?=h($email)?></span>
  <form method="post" action="/uitbater/"><?=$tokenField?><button class="btn outline" name="action" value="logout">Uitloggen</button></form>
 </div>
</div></header>
<main id="inhoud" class="wrap">
 <div class="owner-heading"><h1>Mijn foodtruck</h1><span class="state <?=h($state)?>"><?=h($stateNames[$state])?></span></div>
 <p class="intro"><?=h($stateHints[$state])?></p>
 <?php if (!empty($flash)): ?><div class="notice" role="status"><?=h($flash)?></div><?php endif; ?>
 <?php if ($unconfirmed): ?>
 <section id="bevestigen" class="notice verify">
  <h2>Bevestig je offerteadres</h2>
  <p>Vul de code in die we naar <strong><?=h($confirmedTarget)?></strong> stuurden. Pas na bevestiging kan je daar aanvragen ontvangen.</p>
  <?php if ($state==='pending'): ?><p>We kunnen je profiel goedkeuren zodra je dit adres bevestigd hebt.</p><?php endif; ?>
  <div class="verification-actions">
   <form method="post" action="/uitbater/">
    <?=$tokenField?><input type="hidden" name="action" value="verify-receiver">
    <label for="code">Code met acht cijfers</label>
    <div class="code-row"><input id="code" name="code" type="text" inputmode="numeric" pattern="[0-9]{8}" maxlength="8" autocomplete="one-time-code" required>
    <button class="btn primary">Bevestigen</button></div>
   </form>
   <form method="post" action="/uitbater/"><?=$tokenField?><button class="text-btn" name="action" value="resend-receiver">Nieuwe code aanvragen</button></form>
  </div>
 </section>
 <?php endif; ?>
 <div class="workspace">
  <aside class="preview">
   <h2>Voorbeeld</h2>
   <div class="preview-frame">
    <div id="preview-empty" <?=$profile['image'] !== '' ? 'hidden' : ''?>><img src="/assets/pizza.svg" alt="" width="58" height="58">Je omslagfoto</div>
    <img id="preview-image" <?=$profile['image'] !== '' ? 'src="'.h($profile['image']).'"' : 'hidden'?> alt="">
   </div>
   <h3 id="preview-name"><?=h($profile['name'] ?: 'Jouw pizzafoodtruck')?></h3>
   <p id="preview-concept"><?=h($profile['concept'])?></p>
   <p id="preview-intro"><?=h($profile['about'])?></p>
   <?php if ($state === 'live'): ?>
    <a class="text-btn" href="/truck.php?id=<?=rawurlencode((string)$profile['id'])?>" target="_blank" rel="noopener">Bekijk mijn openbare profiel</a>
   <?php endif; ?>
   <nav aria-label="Onderdelen van je profiel">
    <a href="#basis">Je foodtruck</a><a href="#beelden">Foto’s</a><a href="#aanbod">Aanbod en regio’s</a>
    <a href="#planning">Beschikbaarheid</a><a href="#offertes">Offerteaanvragen</a>
   </nav>
  </aside>
  <div class="editor">
   <form method="post" action="/uitbater/" enctype="multipart/form-data" id="owner-profile">
    <?=$tokenField?><input type="hidden" name="action" value="save">
    <section class="pane" id="basis">
     <h2>Je foodtruck</h2>
     <p>Velden met een sterretje zijn nodig om je profiel te publiceren.</p>
     <div class="pair">
      <label>Naam van je foodtruck *<input name="name" id="truck-name" maxlength="120" value="<?=h($profile['name'])?>" required autocomplete="organization"></label>
      <label>Pizzaformule *<select name="concept" id="concept" required>
       <option value="">Kies je formule</option>
       <?php foreach ($concepts as $concept): ?><option <?=$profile['concept']===$concept ? 'selected' : ''?>><?=h($concept)?></option><?php endforeach; ?>
      </select></label>
     </div>
     <label>Korte intro *<textarea name="about" rows="3" maxlength="320" id="about" required placeholder="Wat maakt jouw pizza’s bijzonder?"><?=h($profile['about'])?></textarea></label>
     <label>Omschrijving *<textarea name="description" rows="6" maxlength="5000" required placeholder="Vertel hoe je de pizza’s ter plaatse bereidt, wat je serveert en wat je op locatie nodig hebt."><?=h($profile['description'])?></textarea></label>
    </section>
    <section class="pane" id="beelden">
     <h2>Foto’s</h2>
     <p>Kies een liggende omslagfoto en maximaal zes extra foto’s. Gebruik JPG, PNG of WebP tot 4 MB per foto.</p>
     <label>Omslagfoto *<input type="file" id="hero" name="hero" accept="image/jpeg,image/png,image/webp" <?=$profile['image']==='' ? 'required' : ''?>></label>
     <button type="button" class="text-btn clear-photo" data-clear-file="hero" hidden>Nieuwe omslagfoto weghalen</button>
     <?php if ($profile['image']!==''): ?><p class="hint">Een nieuwe omslagfoto vervangt de huidige bij het opslaan.</p><?php endif; ?>
     <?php if ($profile['photos']): ?>
      <fieldset><legend>Bestaande foto’s</legend>
       <p>Vink de foto’s aan die je bij het opslaan wil verwijderen.</p>
       <div class="photo-grid">
       <?php foreach ($profile['photos'] as $index=>$photo): ?>
        <label><img src="<?=h($photo)?>" alt="Galerijfoto <?=(int)$index+1?>" loading="lazy"><span><input type="checkbox" name="remove[]" value="<?=(int)$index?>"> Verwijderen</span></label>
       <?php endforeach; ?>
       </div>
      </fieldset>
     <?php endif; ?>
     <label>Extra foto’s toevoegen<input type="file" id="gallery" name="gallery[]" accept="image/jpeg,image/png,image/webp" multiple></label>
     <button type="button" class="text-btn clear-photo" data-clear-file="gallery" hidden>Selectie wissen</button>
     <div class="photo-grid" id="new-photos" hidden></div>
     <p class="hint" id="photo-status" role="status"></p>
    </section>
    <section class="pane" id="aanbod">
     <h2>Aanbod en regio’s</h2>
     <fieldset data-min-one><legend>Voor welke feesten kan je komen? *</legend><div class="choices"><?php $ownerChecks('events',$events,$eventLabels); ?></div></fieldset>
     <fieldset><legend>Welke extra’s bied je aan?</legend><div class="choices"><?php $ownerChecks('tags',$tags); ?></div></fieldset>
     <fieldset data-min-one><legend>In welke regio’s werk je? *</legend><div class="choices regions"><?php $ownerChecks('regions',$regions); ?></div></fieldset>
     <div class="pair">
      <label>Minimumaantal gasten<input name="minGuests" id="minGuests" type="number" inputmode="numeric" min="1" max="9999999" value="<?=h((string)$profile['minGuests'])?>"></label>
      <label>Maximumaantal gasten<input name="maxGuests" id="maxGuests" type="number" inputmode="numeric" min="1" max="9999999" value="<?=h((string)$profile['maxGuests'])?>"></label>
     </div>
    </section>
    <section class="pane" id="planning">
     <h2>Beschikbaarheid</h2>
     <fieldset><legend>Vaste sluitingsdagen</legend><p>Kies alleen de dagen waarop je elke week gesloten bent.</p>
      <div class="choices days"><?php $ownerChecks('closedDays',array_keys($dayLabels),$dayLabels); ?></div>
     </fieldset>
     <fieldset><legend>Op welke andere datums ben je niet beschikbaar?</legend>
      <p>Voeg bijvoorbeeld een vakantiedag of een volgeboekte datum toe.</p>
      <div id="closed-dates">
       <?php foreach (array_merge($profile['closedDates'],['']) as $date): ?>
         <div class="date-row"><input name="closedDates[]" type="date" aria-label="Niet beschikbaar op" value="<?=h($date)?>"><button type="button" class="text-btn" data-remove-date hidden>Verwijderen</button></div>
       <?php endforeach; ?>
      </div>
      <button type="button" id="add-date" class="text-btn" hidden>Datum toevoegen</button>
     </fieldset>
     <label>Extra informatie over je beschikbaarheid<textarea name="availability" rows="3" maxlength="500" placeholder="Bv. Op vrijdag bedienen we alleen ’s avonds."><?=h($profile['availability'])?></textarea></label>
    </section>
    <section class="pane" id="offertes">
     <h2>Offerteaanvragen</h2>
     <p>Je logt in met <strong><?=h($email)?></strong>. Je kan je offerteaanvragen op een ander adres ontvangen.</p>
     <label>E-mailadres voor aanvragen *<input name="receiver" type="email" maxlength="254" required autocomplete="off" value="<?=h($profile['receiver'])?>"></label>
     <?php if ($profile['verifiedReceiver'] !== ''): ?><p class="hint">Bevestigd adres <strong><?=h($profile['verifiedReceiver'])?></strong></p><?php endif; ?>
     <p>Als je het adres wijzigt, sturen we na het opslaan een bevestigingscode naar het nieuwe adres.</p>
     <?php if ($unconfirmed): ?><a href="#bevestigen" class="text-btn">Bevestigingscode invullen</a><?php endif; ?>
    </section>
    <div class="save-bar">
     <?php if ($state!=='live'): ?><button type="submit" class="btn outline" name="mode" value="draft" formnovalidate><?=$state==='pending' ? 'Intrekken naar concept' : 'Bewaren als concept'?></button><?php endif; ?>
     <button type="submit" class="btn primary" name="mode" value="publish"><?=h($publishLabels[$state])?></button>
    </div>
   </form>
   <?php if ($state==='live'): ?>
    <details class="pause">
     <summary>Mijn profiel tijdelijk verbergen</summary>
     <p>Je profiel verdwijnt uit het aanbod tot je het opnieuw publiceert.</p>
     <form method="post" action="/uitbater/"><?=$tokenField?><button class="btn outline" name="action" value="pause">Profiel pauzeren</button></form>
    </details>
   <?php endif; ?>
   <p class="owner-help">Staat je foodtruck al op de site en kan je het profiel niet beheren? <a class="text-btn" href="/contact.html">Neem contact op</a></p>
  </div>
 </div>
</main>
</body>
</html>
