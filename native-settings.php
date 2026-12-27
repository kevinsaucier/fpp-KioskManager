<?php
require_once __DIR__.'/km-common.php';
function km_native_target(): string { return 'http://localhost'.km_page('kiosk.php'); }
function km_native_api(string $key, ?string $value=null): array {
    if (!in_array($key,['Kiosk','KioskUrl'],true)) throw new RuntimeException('Invalid native setting.');
    $ch=curl_init('http://localhost/api/settings/'.$key);
    curl_setopt_array($ch,[CURLOPT_RETURNTRANSFER=>true,CURLOPT_CONNECTTIMEOUT=>2,CURLOPT_TIMEOUT=>5,CURLOPT_FOLLOWLOCATION=>false,CURLOPT_PROXY=>'']);
    if ($value!==null) curl_setopt_array($ch,[CURLOPT_CUSTOMREQUEST=>'PUT',CURLOPT_POSTFIELDS=>$value,CURLOPT_HTTPHEADER=>['Content-Type: text/plain']]);
    try { $body=curl_exec($ch); $status=curl_getinfo($ch,CURLINFO_HTTP_CODE); }
    finally { curl_close($ch); }
    if ($status!==200 || !is_string($body)) throw new RuntimeException('Native FPP settings API unavailable (HTTP '.$status.'). Use FPP native settings if authentication is required.');
    $data=json_decode($body,true);
    if (!is_array($data)) throw new RuntimeException('Invalid native API response.');
    return $data;
}
function km_native_get(string $key): string {
    $r=km_native_api($key);
    if (!isset($r['value']) || !is_scalar($r['value'])) throw new RuntimeException('Native setting unavailable.');
    return (string)$r['value'];
}
function km_previous(): ?string {
    $path=KM_DATA.'/previous-kiosk-url.json';
    if (!is_file($path)) return null;
    $v=json_decode(file_get_contents($path),true,8,JSON_THROW_ON_ERROR);
    if (!is_string($v)) throw new RuntimeException('Invalid saved previous URL.');
    return $v;
}
function km_native_action(array $post): string {
    if (!is_string($post['km_token']??null) || !hash_equals(km_token(),$post['km_token'])) throw new RuntimeException('Invalid form token.');
    km_data_dir();
    $lock=fopen(KM_DATA.'/native.lock','c');
    if (!$lock) throw new RuntimeException('Cannot open native settings lock.');
    try {
        if (!flock($lock,LOCK_EX)) throw new RuntimeException('Cannot lock native settings.');
        $current=km_native_get('KioskUrl'); $target=km_native_target();
        switch ($post['nativeAction']) {
            case 'use': $next=$target; break;
            case 'restore': $next=km_previous(); if ($next===null) throw new RuntimeException('No previous URL captured.'); break;
            case 'save': if (!is_string($post['nativeUrl']??null)) throw new RuntimeException('Invalid URL.'); $next=km_url($post['nativeUrl']); break;
            default: throw new RuntimeException('Unknown native action.');
        }
        if (strlen($next)>256 || preg_match('/[\x00-\x1f\x7f]/',$next)) throw new RuntimeException('Invalid native startup URL.');
        if ($current===$next) return 'Native startup URL is already set.';
        if ($next===$target && $current!==$target) km_atomic(KM_DATA.'/previous-kiosk-url.json',json_encode($current,JSON_THROW_ON_ERROR));
        $r=km_native_api('KioskUrl',$next);
        if (($r['status']??'')!=='OK' || km_native_get('KioskUrl')!==$next) throw new RuntimeException('Native URL update could not be verified. Check FPP settings.');
        return 'Native startup URL saved and verified. Restart the kiosk or reboot to apply.';
    } finally { fclose($lock); }
}
