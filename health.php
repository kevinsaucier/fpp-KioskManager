<?php
require_once __DIR__.'/km-common.php';
km_no_cache();
header('Content-Type: application/json; charset=utf-8');
$r=['healthy'=>false,'status'=>0,'reason'=>'configuration_error','revision'=>''];
try {
    $c=km_config();
    $r['revision']=km_revision($c);
    if ($c['primaryUrl']==='') {
        $r['reason']='no_display_url';
    } elseif (!function_exists('curl_init')) {
        $r['reason']='curl_unavailable';
    } else {
        // Only the saved administrator-configured URL is probed. Never accept a URL from the request.
        $ch=curl_init($c['healthUrl']!==''?$c['healthUrl']:$c['primaryUrl']);
        if (!$ch) throw new RuntimeException('Cannot initialize health check.');
        $bytes=0; $limited=false;
        try {
            curl_setopt_array($ch,[
                CURLOPT_PROTOCOLS=>CURLPROTO_HTTP|CURLPROTO_HTTPS,
                CURLOPT_FOLLOWLOCATION=>false,
                CURLOPT_CONNECTTIMEOUT=>$c['timeout'],
                CURLOPT_TIMEOUT=>$c['timeout'],
                CURLOPT_SSL_VERIFYPEER=>true,
                CURLOPT_SSL_VERIFYHOST=>2,
                CURLOPT_USERAGENT=>'FPP-KioskManager/'.KM_VERSION,
                CURLOPT_HTTPHEADER=>['Cache-Control: no-cache'],
                CURLOPT_WRITEFUNCTION=>function($h,$chunk) use (&$bytes,&$limited) {
                    $bytes+=strlen($chunk);
                    if ($bytes>262144) { $limited=true; return 0; }
                    return strlen($chunk);
                }
            ]);
            $ok=curl_exec($ch);
            $r['status']=(int)curl_getinfo($ch,CURLINFO_RESPONSE_CODE);
            $r['healthy']=($ok!==false || $limited) && $r['status']>=200 && $r['status']<300;
            $r['reason']=$r['healthy']?'ok':($r['status']!==0?'http_or_transfer_error':'connection_error');
        } finally { curl_close($ch); }
    }
} catch (Throwable $e) { $r['reason']='configuration_or_probe_error'; }
echo json_encode($r,JSON_UNESCAPED_SLASHES);
