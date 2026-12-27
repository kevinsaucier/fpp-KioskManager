<?php
require_once __DIR__.'/km-common.php';
km_no_cache();
try { $c=km_config(); } catch (Throwable $e) { $c=km_defaults(); }
$name=$c['fallback'];
$path=KM_DATA.'/'.$name;
$ext=pathinfo($name,PATHINFO_EXTENSION);
$types=['png'=>'image/png','jpg'=>'image/jpeg','webp'=>'image/webp','gif'=>'image/gif','html'=>'text/html; charset=utf-8'];
if ($name==='' || !isset($types[$ext]) || !is_file($path)) {
    http_response_code(404);
    header('Content-Type: text/plain; charset=utf-8');
    echo 'No fallback file configured.';
    exit;
}
header('Content-Type: '.$types[$ext]);
header("Content-Security-Policy: default-src 'none'; style-src 'unsafe-inline'; img-src data:; font-src data:; base-uri 'none'; form-action 'none'; frame-ancestors 'self'; sandbox");
if (($_GET['download']??'')==='1') header('Content-Disposition: attachment; filename="fallback.'.$ext.'"');
readfile($path);
