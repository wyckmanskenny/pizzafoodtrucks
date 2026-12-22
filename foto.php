<?php
declare(strict_types=1);
define('PIZZA_SITE',true);
require __DIR__.'/platform.php';
require __DIR__.'/profielen.php';
header('X-Content-Type-Options: nosniff');
header('Cross-Origin-Resource-Policy: same-origin');
header('Cache-Control: private, no-store');
header('X-LiteSpeed-Cache-Control: no-cache');
function noPhoto(): void {http_response_code(404);exit;}
try {
    $id=$_GET['id']??null;
    $name=$_GET['file']??null;
    if (!is_string($id)||!is_string($name)|| !preg_match('/^[a-f0-9]{32}\.webp$/D',$name)) noPhoto();
    $dir=privateArea();
    $p=profileAt($dir,$id);
    if (!$p || !in_array($name,array_merge([$p['image']],$p['photos']),true)) noPhoto();
    if (defined('PZ_PREVIEW')) {
        $admin=PZ_PREVIEW==='admin';
        session_name($admin?'PZbeheer':'PZuitbater');
        if (empty($_COOKIE[session_name()])) noPhoto();
        session_start(['read_and_close'=>true,'use_only_cookies'=>true,'use_strict_mode'=>true]);
        if (($_SESSION['active']??0)<time()-1800 || ($_SESSION['auth']??0)<time()-28800) noPhoto();
        if (!$admin && ($_SESSION['user']??null)!==$p['owner']) noPhoto();
        if ($admin && ($_SESSION['user']??null)!==((function_exists('getenv')?getenv('PIZZA_ADMIN_EMAIL'):false)?:CENTRAL)) noPhoto();
    } elseif (!activeProfile($p)) noPhoto();
    $file=$dir.'/photos/'.$name;
    if (!is_file($file)||is_link($file)) noPhoto();
    header('Content-Type: image/webp');
    readfile($file);
} catch(Throwable $e){noPhoto();}
