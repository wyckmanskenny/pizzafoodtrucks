<?php
declare(strict_types=1);
if (!defined('PIZZA_SITE')) {http_response_code(404);exit;}

/** Zet een meervoudig fotoveld om zonder lege velden als fouten te behandelen. */
function splitPhotos(array $gallery): array {
    if (!$gallery) return [];
    $bad = 'De fotoselectie is onvolledig. Kies de foto’s opnieuw.';
    $errors = $gallery['error'] ?? null;
    if ($errors === UPLOAD_ERR_NO_FILE) return [];
    if (!is_array($errors)) throw new InvalidArgumentException($bad);
    $photos = [];
    foreach ($errors as $i=>$error) {
        if (!is_int($error)) throw new InvalidArgumentException($bad);
        if ($error === UPLOAD_ERR_NO_FILE) continue;
        $file = ['error'=>$error];
        foreach (['name','tmp_name','type','size'] as $key) {
            if (!is_array($gallery[$key] ?? null)) throw new InvalidArgumentException($bad);
            $value = $gallery[$key][$i] ?? null;
            if ($key==='size' ? !is_int($value) : !is_string($value)) throw new InvalidArgumentException($bad);
            $file[$key] = $value;
        }
        $photos[] = $file;
    }
    return $photos;
}

/** Schrijf uitsluitend opnieuw gecodeerde pixels naar de afgeschermde fotomap. */
function storePhoto(array $upload, string $dir): string {
    $tooLarge = 'Kies een foto van maximaal 4 MB.';
    $invalid = 'Kies een geldige foto in JPEG, PNG of WebP.';
    $storage = 'De foto kon niet worden bewaard. Probeer het later opnieuw.';
    $error = $upload['error'] ?? null;
    if ($error !== UPLOAD_ERR_OK) {
        throw new InvalidArgumentException(match ($error) {
            UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE => $tooLarge,
            UPLOAD_ERR_NO_FILE => 'Kies eerst een foto.',
            UPLOAD_ERR_PARTIAL => 'De foto is maar gedeeltelijk opgeladen. Kies ze opnieuw.',
            default => $storage,
        });
    }
    $src = $upload['tmp_name'] ?? null;
    if (!is_string($src) || $src==='' || str_contains($src,"\0") || !is_uploaded_file($src)) {
        throw new InvalidArgumentException($invalid);
    }
    $size = @filesize($src);
    if (!$size || $size !== ($upload['size'] ?? null)) throw new InvalidArgumentException($invalid);
    if ($size > 4*1024*1024) throw new InvalidArgumentException($tooLarge);
    $handle = null;
    $ok = false;
    try {
        $base = realpath($dir);
        $root = realpath(($_SERVER['DOCUMENT_ROOT'] ?? '') ?: __DIR__) ?: __DIR__;
        $protected = function_exists('privateArea') && $base===__DIR__.'/.pz-data/photos'
            && $base===privateArea().'/photos' && trim((string)@file_get_contents(dirname($base).'/.htaccess'))==='Require all denied';
        if ($dir==='' || !$base || is_link($dir) || !is_dir($base) || !is_writable($base)
            || (!$protected && (str_starts_with($base.'/',rtrim($root,'/').'/') || str_starts_with($base.'/',__DIR__.'/')))) {
            throw new InvalidArgumentException($storage);
        }
        // Vertrouw de originele bestandsnaam, extensie en browser-MIME nooit.
        $info = @getimagesize($src);
        if (!$info) throw new InvalidArgumentException($invalid);
        [$w,$h,$kind] = $info;
        $reader = match ($kind) {
            IMAGETYPE_JPEG => 'imagecreatefromjpeg',
            IMAGETYPE_PNG => 'imagecreatefrompng',
            IMAGETYPE_WEBP => 'imagecreatefromwebp',
            default => throw new InvalidArgumentException($invalid),
        };
        if (!function_exists($reader) || !function_exists('imagewebp')) {
            throw new InvalidArgumentException('Foto’s verwerken lukt momenteel niet. Probeer het later opnieuw.');
        }
        // Beperk ook het ongecomprimeerde beeld, zelfs als GD buiten de PHP-limiet rekent.
        if ($w<1 || $h<1 || $w>8192 || $h>8192 || $w*$h>16000000) {
            throw new InvalidArgumentException('Verklein de foto tot maximaal 16 megapixels en 8192 pixels per zijde.');
        }
        $scale = min(1, 1600/max($w,$h));
        $width = max(1,(int)round($w*$scale));
        $height = max(1,(int)round($h*$scale));
        $limit = trim((string)ini_get('memory_limit'));
        $budget = (int)$limit * match (strtolower(substr($limit,-1))) {
            'g'=>1073741824, 'm'=>1048576, 'k'=>1024, default=>1,
        };
        $peak = max(8*$w*$h, 4*$w*$h + 4*$width*$height, 16*$width*$height) + 24*1024*1024;
        if ($budget>0 && $peak+memory_get_usage(true)>$budget) {
            throw new InvalidArgumentException('Deze foto vraagt te veel geheugen. Verklein ze en probeer opnieuw.');
        }
        $orientation = 1;
        if ($kind===IMAGETYPE_JPEG && function_exists('exif_read_data')) {
            $orientation = (int)(@exif_read_data($src,'IFD0')['Orientation'] ?? 1);
        }
        $image = @$reader($src);
        if (!$image || imagesx($image)!==$w || imagesy($image)!==$h) throw new InvalidArgumentException($invalid);
        $out = @imagecreatetruecolor($width,$height);
        if (!$out) throw new InvalidArgumentException($storage);
        imagealphablending($out,false);
        imagesavealpha($out,true);
        if (!@imagecopyresampled($out,$image,0,0,0,0,$width,$height,$w,$h)) {
            throw new InvalidArgumentException($invalid);
        }
        unset($image);
        // Zet de oriëntatie van smartphonefoto’s om naar pixels, zonder de EXIF mee te nemen.
        if (in_array($orientation,[2,4,5,7],true)) {
            if (!imageflip($out,$orientation===4 ? IMG_FLIP_VERTICAL : IMG_FLIP_HORIZONTAL)) {
                throw new InvalidArgumentException($storage);
            }
        }
        $angle = match ($orientation) {3=>180, 5,8=>90, 6,7=>-90, default=>0};
        if ($angle) {
            $out = @imagerotate($out,$angle,0);
            if (!$out) throw new InvalidArgumentException($storage);
        }
        $filename = bin2hex(random_bytes(16)).'.webp';
        $path = $base.'/'.$filename;
        $handle = @fopen($path,'x+b');
        if (!$handle || !@chmod($path,0600) || !@imagewebp($out,$handle,84)) {
            throw new InvalidArgumentException($storage);
        }
        if (is_resource($handle) && !@fflush($handle)) throw new InvalidArgumentException($storage);
        // imagewebp kan ook bij een schrijffout true teruggeven.
        $header = @file_get_contents($path,false,null,0,12);
        $result = @getimagesize($path);
        if (!$header || strlen($header)!==12 || substr($header,0,4)!=='RIFF' || substr($header,8,4)!=='WEBP'
            || unpack('V',substr($header,4,4))[1]+8!==@filesize($path) || !$result || $result[2]!==IMAGETYPE_WEBP
            || $result[0]!==imagesx($out) || $result[1]!==imagesy($out)) {
            throw new InvalidArgumentException($storage);
        }
        $ok = true;
        return $filename;
    } catch (InvalidArgumentException $e) {
        throw $e;
    } catch (Throwable $e) {
        throw new InvalidArgumentException($storage);
    } finally {
        if (is_resource($handle)) fclose($handle);
        if (!$ok && $handle) @unlink($path);
    }
}
