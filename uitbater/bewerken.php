<?php
declare(strict_types=1);
if (!defined('PIZZA_OWNER')) exit;

// De aanmeldpagina controleert de sessie en CSRF vóór het laden van deze controller.
$ownerId = (string)($p['id'] ?? '');
if (!preg_match('/^[A-Za-z0-9_-]+$/D',$ownerId) || empty($email) || ($p['owner'] ?? '') !== $email) {
    http_response_code(403);
    exit;
}
$profileFile = $dir.'/profiles/'.$ownerId.'.json';
$photoDir = $dir.'/photos';
$revision = hash('sha256',serialize($p));
$ownerConcepts = ['Houtoven','Italiaanse pizza','Pizzahoorntjes','Pizza en pasta','Retrofoodtruck'];
$ownerEmailBefore = (string)($p['receiver'] ?? '');

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
    $original = $p;
    $newFiles = [];
    $done = '';
    $sendReceiverCode = false;
    $action = post('action');

    $readText = static function(string $key, int $max, bool $multiline=false): string {
        $raw = $_POST[$key] ?? '';
        if (!is_string($raw)) throw new InvalidArgumentException('Controleer de ingevulde tekstvelden.');
        $raw = str_replace(["\r\n","\r"],"\n",$raw);
        $length = preg_match_all('/./us',$raw);
        if ($length === false || $length > $max || preg_match('/[\x00-\x08\x0B-\x1F\x7F]/',$raw)
            || (!$multiline && preg_match('/[\n\t]/',$raw))) {
            throw new InvalidArgumentException('Controleer de lengte en de tekens van je invoer.');
        }
        return trim($raw);
    };
    $readChoices = static function(string $key, ?array $allowed=null): array {
        $items = $_POST[$key] ?? [];
        if (!is_array($items)) throw new InvalidArgumentException('Controleer je selectie.');
        $values = [];
        foreach ($items as $item) {
            if ($item === '') continue;
            if (!is_string($item) || ($allowed !== null && !in_array($item,$allowed,true))) {
                throw new InvalidArgumentException('Kies alleen waarden uit de lijst.');
            }
            $values[] = $item;
        }
        return array_values(array_unique($values));
    };
    $persist = static function(array $next) use ($dir,$profileFile,$original): void {
        withLock($dir,static function() use ($profileFile,$original,$next): void {
            if (readData($profileFile) !== $original) {
                throw new UnexpectedValueException('Je profiel is intussen gewijzigd. Controleer de nieuwste gegevens voor je opnieuw opslaat.');
            }
            writeData($profileFile,$next);
        });
    };
    $upload = static function(array $file) use ($photoDir,&$newFiles): string {
        $filename = storePhoto($file,$photoDir);
        if (!preg_match('/^[a-f0-9]{32}\.webp$/iD',$filename)) throw new RuntimeException('Ongeldige opgeslagen foto');
        $newFiles[] = $filename;
        return $filename;
    };

    try {
        if (isset($_POST['revision']) && !hash_equals($revision,post('revision'))) {
            throw new UnexpectedValueException('Je profiel is intussen gewijzigd. Controleer de nieuwste gegevens voor je opnieuw opslaat.');
        }
        $next = $original;
        $state = $original['status'] ?? 'draft';
        if ($action === 'save') {
            $mode = post('mode');
            if (!in_array($mode,['draft','publish'],true) || !in_array($state,['draft','pending','live','paused'],true)
                || ($state === 'live' && $mode !== 'publish')) {
                throw new InvalidArgumentException('Kies een geldige manier om je profiel op te slaan.');
            }
            $publish = $mode === 'publish';
            $next['name'] = $readText('name',120);
            $next['about'] = $readText('about',320,true);
            $next['description'] = $readText('description',5000,true);
            $next['availability'] = $readText('availability',500,true);
            $next['concept'] = $readText('concept',50);
            if ($next['concept'] !== '' && !in_array($next['concept'],$ownerConcepts,true)) {
                throw new InvalidArgumentException('Kies een pizzaformule uit de lijst.');
            }
            $next['regions'] = $readChoices('regions',$regions);
            $next['events'] = $readChoices('events',$events);
            $next['tags'] = $readChoices('tags',$tags);
            $next['closedDays'] = $readChoices('closedDays',['1','2','3','4','5','6','7']);
            $dates = $readChoices('closedDates');
            foreach ($dates as $date) {
                if (!preg_match('/^(\d{4})-(\d{2})-(\d{2})$/D',$date,$m) || !checkdate((int)$m[2],(int)$m[3],(int)$m[1])) {
                    throw new InvalidArgumentException('Controleer de datums waarop je niet beschikbaar bent.');
                }
            }
            sort($dates,SORT_STRING);
            $next['closedDates'] = $dates;
            foreach (['minGuests','maxGuests'] as $guests) {
                $count = $readText($guests,7);
                if ($count !== '' && (!ctype_digit($count) || (int)$count < 1)) {
                    throw new InvalidArgumentException('Vul voor het aantal gasten een positief geheel getal in.');
                }
                $next[$guests] = $count === '' ? '' : (string)(int)$count;
            }
            if ($next['minGuests'] !== '' && $next['maxGuests'] !== '' && (int)$next['minGuests'] > (int)$next['maxGuests']) {
                throw new InvalidArgumentException('Het minimumaantal gasten mag niet hoger zijn dan het maximum.');
            }
            $next['receiver'] = strtolower($readText('receiver',254));
            if (($publish || $next['receiver'] !== '') && !validAddress($next['receiver'])) {
                throw new InvalidArgumentException('Vul een geldig e-mailadres voor offerteaanvragen in.');
            }
            if ($next['receiver'] === $email) $next['verifiedReceiver'] = $email;

            $hero = $_FILES['hero'] ?? ['error'=>UPLOAD_ERR_NO_FILE];
            if (!is_array($hero) || !is_int($hero['error'] ?? null)) {
                throw new InvalidArgumentException('Kies een geldige omslagfoto.');
            }
            $hasHero = $hero['error'] !== UPLOAD_ERR_NO_FILE;
            if ($publish) {
                foreach (['name','about','description','concept'] as $field) {
                    if ($next[$field] === '') throw new InvalidArgumentException('Vul de naam, formule, korte intro en omschrijving in om je profiel te publiceren.');
                }
                if (!$next['events'] || !$next['regions']) throw new InvalidArgumentException('Kies minstens één gelegenheid en één regio.');
                if (empty($original['image']) && !$hasHero) throw new InvalidArgumentException('Voeg een omslagfoto toe.');
            }
            $existing = $original['photos'] ?? [];
            $removed = $readChoices('remove',array_map('strval',array_keys($existing)));
            foreach ($removed as $index) unset($existing[(int)$index]);
            $gallery = $_FILES['gallery'] ?? [];
            if (!is_array($gallery)) throw new InvalidArgumentException('Kies geldige foto’s.');
            $additions = [];
            foreach ($gallery ? splitPhotos($gallery) : [] as $entry) {
                if (($entry['error'] ?? null) !== UPLOAD_ERR_NO_FILE) $additions[] = $entry;
            }
            if (count($existing) + count($additions) > 6) throw new InvalidArgumentException('Je kan maximaal zes extra foto’s bewaren.');
            if ($hasHero) $next['image'] = $upload($hero);
            $next['photos'] = array_values($existing);
            foreach ($additions as $entry) $next['photos'][] = $upload($entry);

            if (!$publish) {
                $next['status'] = $state === 'paused' ? 'paused' : 'draft';
                $done = $state === 'pending' ? 'Je aanvraag is ingetrokken en als concept bewaard.' : 'Je wijzigingen zijn als concept bewaard.';
            } elseif ($state === 'live' || ($state === 'paused' && ($original['approved'] ?? false) === true)) {
                $next['status'] = 'live';
                $done = 'Je wijzigingen zijn gepubliceerd.';
            } else {
                $next['status'] = 'pending';
                $done = $state === 'pending' ? 'Je wijzigingen zijn bewaard. Je profiel wacht op goedkeuring.' : 'Je profiel is ter goedkeuring ingediend.';
            }
            $persist($next);
            $newFiles = [];
            $sendReceiverCode = $next['receiver'] !== '' && $next['receiver'] !== $ownerEmailBefore
                && $next['receiver'] !== ($next['verifiedReceiver'] ?? '');
        } elseif ($action === 'pause') {
            if ($state !== 'live') throw new InvalidArgumentException('Je kan alleen een gepubliceerd profiel pauzeren.');
            $next['status'] = 'paused';
            $persist($next);
            $done = 'Je profiel is gepauzeerd.';
        } elseif ($action === 'verify-receiver' || $action === 'resend-receiver') {
            if (!validAddress($ownerEmailBefore) || $ownerEmailBefore === ($original['verifiedReceiver'] ?? '')) {
                throw new InvalidArgumentException('Er is geen nieuw offerteadres om te bevestigen.');
            }
            if ($action === 'verify-receiver') {
                $code = post('code');
                if (!preg_match('/^\d{8}$/D',$code) || !checkOwnerCode($ownerEmailBefore,'receiver',$code)) {
                    throw new InvalidArgumentException('De code is onjuist of verlopen. Probeer opnieuw of vraag een nieuwe code aan.');
                }
                $next['verifiedReceiver'] = $ownerEmailBefore;
                $persist($next);
                $done = 'Je offerteadres is bevestigd.';
            } else {
                $sendReceiverCode = true;
            }
        } else {
            throw new InvalidArgumentException('Deze actie is niet beschikbaar.');
        }
    } catch (Throwable $failure) {
        // Alleen bestanden uit deze mislukte upload opruimen. Eerdere versies kunnen ze nog gebruiken.
        foreach ($newFiles as $filename) @unlink($photoDir.'/'.$filename);
        if ($failure instanceof UnexpectedValueException) {
            redirectOwner('Je profiel is intussen gewijzigd. Controleer de nieuwste gegevens voor je opnieuw opslaat.');
            exit;
        }
        $flash = $failure instanceof InvalidArgumentException ? $failure->getMessage() :
            'Je profiel kon niet worden opgeslagen. Probeer het later opnieuw.';
        if ($action === 'save') {
            // Bewaar de invoer in de weergave, zonder status of bestaande afbeeldingen te vervangen.
            foreach (['name','about','description','concept','regions','events','tags','minGuests','maxGuests',
                       'availability','closedDates','closedDays','receiver'] as $key) {
                if (isset($next[$key])) $p[$key] = $next[$key];
            }
            if (!empty($_FILES['hero']['name']) || !empty($_FILES['gallery']['name'][0])) $flash .= ' Selecteer je nieuwe foto’s opnieuw.';
        }
        $sendReceiverCode = false;
        $done = '';
    }
    if ($sendReceiverCode) {
        try {
            $sent = sendOwnerCode($next['receiver'],'receiver');
        } catch (Throwable $failure) {
            $sent = false;
        }
        $done = trim($done.' '.($sent ? 'We hebben een code naar je nieuwe offerteadres gestuurd.' :
            'De bevestigingscode kon niet worden verstuurd. Vraag straks een nieuwe code aan.'));
    }
    if ($done !== '') {
        redirectOwner($done);
        exit;
    }
}

if (!empty($p['image'])) $p['image'] = photoURL($ownerId,$p['image']);
$p['photos'] = array_map(static fn(string $file): string => photoURL($ownerId,$file),$p['photos'] ?? []);
require __DIR__.'/view.php';
