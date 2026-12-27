<?php
// Kiosk Manager 0.2.0 — shared helpers; no dependency on FPP internals.
const KM_PLUGIN = 'fpp-KioskManager';
const KM_VERSION = '0.2.0';
const KM_CONFIG = '/home/fpp/media/config/plugin.fpp-KioskManager.json';
const KM_DATA = '/home/fpp/media/plugindata/fpp-KioskManager';
const KM_LIMIT = 8 * 1024 * 1024;
function km_page(string $page, bool $plain = true): string {
    return '/plugin.php?plugin=' . KM_PLUGIN . '&page=' . $page . ($plain ? '&nopage=1' : '');
}
function km_h($v): string { return htmlspecialchars((string)$v, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); }
function km_defaults(): array {
    return ['primaryUrl'=>'', 'healthUrl'=>'', 'interval'=>5, 'timeout'=>3, 'failures'=>2, 'successes'=>2, 'fallback'=>''];
}
function km_url(string $url): string {
    $url = trim($url);
    if ($url === '') return '';
    if (strlen($url)>4096 || preg_match('/[\x00-\x20\x7f\x22\x27\\\\]/', $url) || !filter_var($url,FILTER_VALIDATE_URL)) {
        throw new RuntimeException('Enter a valid HTTP or HTTPS URL without spaces, quotes or credentials.');
    }
    $p = parse_url($url);
    if (!$p || !in_array(strtolower($p['scheme']??''), ['http','https'],true) || empty($p['host']) || isset($p['user']) || isset($p['pass'])) {
        throw new RuntimeException('Only HTTP and HTTPS URLs without embedded credentials are supported.');
    }
    $host = $p['host'];
    if (!preg_match('/\A[a-zA-Z0-9.-]+\z/D',$host) && !(str_starts_with($host,'[') && str_ends_with($host,']') && filter_var(substr($host,1,-1),FILTER_VALIDATE_IP,FILTER_FLAG_IPV6))) {
        throw new RuntimeException('Invalid URL hostname.');
    }
    return $url;
}
function km_origin(string $url): string {
    if ($url==='') return '';
    $p = parse_url($url);
    return strtolower($p['scheme']) . '://' . strtolower($p['host']) . (isset($p['port']) ? ':' . $p['port'] : '');
}
function km_int($value, int $min, int $max, string $name): int {
    if (!is_scalar($value) || !preg_match('/\A[0-9]+\z/D',(string)$value) || (int)$value<$min || (int)$value>$max)
        throw new RuntimeException($name . " must be between $min and $max.");
    return (int)$value;
}
function km_normalize(array $data): array {
    $c = array_replace(km_defaults(),array_intersect_key($data,km_defaults()));
    foreach (['primaryUrl','healthUrl','fallback'] as $k) if (!is_string($c[$k])) throw new RuntimeException('Invalid configuration.');
    $c['primaryUrl']=km_url($c['primaryUrl']);
    $c['healthUrl']=km_url($c['healthUrl']);
    $c['interval']=km_int($c['interval'],2,300,'Check interval');
    $c['timeout']=km_int($c['timeout'],1,15,'Request timeout');
    $c['failures']=km_int($c['failures'],1,10,'Failure threshold');
    $c['successes']=km_int($c['successes'],1,10,'Recovery threshold');
    if ($c['fallback']!=='' && !preg_match('/\Afallback-[a-f0-9]{64}\.(png|jpg|webp|gif|html)\z/D',$c['fallback']))
        throw new RuntimeException('Invalid fallback asset.');
    return $c;
}
function km_config(): array {
    if (!is_file(KM_CONFIG)) return km_defaults();
    $raw=file_get_contents(KM_CONFIG);
    if ($raw===false) throw new RuntimeException('Cannot read Kiosk Manager settings.');
    $data=json_decode($raw,true,32,JSON_THROW_ON_ERROR);
    if (!is_array($data)) throw new RuntimeException('Invalid Kiosk Manager settings.');
    return km_normalize($data);
}
function km_revision(array $c): string { return hash('sha256',json_encode($c,JSON_THROW_ON_ERROR)); }
function km_data_dir(): void {
    if (!is_dir(KM_DATA) && !mkdir(KM_DATA,0700,true) && !is_dir(KM_DATA)) throw new RuntimeException('Cannot create plugin data directory.');
}
function km_atomic(string $file,string $contents): void {
    $temp=tempnam(dirname($file),'.km-');
    if ($temp===false) throw new RuntimeException('Cannot create settings file.');
    try {
        if (file_put_contents($temp,$contents)!==strlen($contents) || !chmod($temp,0600) || !rename($temp,$file))
            throw new RuntimeException('Cannot save settings.');
    } finally { if (is_file($temp)) unlink($temp); }
}
function km_token(): string {
    km_data_dir();
    $f=fopen(KM_DATA.'/csrf-token','c+');
    if (!$f) throw new RuntimeException('Cannot open form token.');
    try {
        if (!flock($f,LOCK_EX)) throw new RuntimeException('Cannot lock form token.');
        $token=trim(stream_get_contents($f));
        if (!preg_match('/\A[a-f0-9]{64}\z/D',$token)) {
            $token=bin2hex(random_bytes(32));
            if (!ftruncate($f,0) || !rewind($f) || fwrite($f,$token)!==64 || !fflush($f)) throw new RuntimeException('Cannot write form token.');
        }
        chmod(KM_DATA.'/csrf-token',0600);
        return $token;
    } finally { fclose($f); }
}
function km_upload(array $f): string {
    if (($f['error']??UPLOAD_ERR_NO_FILE)!==UPLOAD_ERR_OK) throw new RuntimeException('Upload failed. Check file size and PHP upload limits.');
    $tmp=$f['tmp_name']??'';
    if (!is_string($tmp) || !is_uploaded_file($tmp)) throw new RuntimeException('Invalid upload.');
    $size=filesize($tmp);
    if ($size===false || $size<1 || $size>KM_LIMIT) throw new RuntimeException('Fallback must be between 1 byte and 8 MiB.');
    $name=(string)($f['name']??'');
    $ext=strtolower(pathinfo($name,PATHINFO_EXTENSION));
    if (in_array($ext,['html','htm'],true)) {
        $body=file_get_contents($tmp);
        if ($body===false || str_contains($body,"\0") || !preg_match('//u',$body)) throw new RuntimeException('Fallback HTML must be UTF-8 text.');
        $ext='html';
    } else {
        $img=@getimagesize($tmp);
        $types=['image/png'=>'png','image/jpeg'=>'jpg','image/webp'=>'webp','image/gif'=>'gif'];
        if (!$img || !isset($types[$img['mime']??'']) || $img[0]>8192 || $img[1]>8192 || $img[0]*$img[1]>40000000)
            throw new RuntimeException('Use a PNG, JPEG, WebP or GIF image (maximum 8192 pixels per side), or self-contained HTML.');
        $ext=$types[$img['mime']];
    }
    km_data_dir();
    $name='fallback-'.hash_file('sha256',$tmp).'.'.$ext;
    $dest=KM_DATA.'/'.$name;
    if (!is_file($dest)) {
        if (!move_uploaded_file($tmp,$dest)) throw new RuntimeException('Cannot store fallback file.');
        chmod($dest,0600);
    }
    return $name;
}
function km_save(array $post,array $files): array {
    $token=$post['km_token']??'';
    if (!is_string($token) || !hash_equals(km_token(),$token)) throw new RuntimeException('Invalid form token. Refresh this page and try again.');
    $c=km_config();
    foreach (['primaryUrl','healthUrl','interval','timeout','failures','successes'] as $k) {
        if (!isset($post[$k]) || !is_string($post[$k])) throw new RuntimeException('Missing or invalid settings.');
        $c[$k]=$post[$k];
    }
    $c=km_normalize($c);
    $f=$files['fallbackFile']??[];
    $hasUpload=($f['error']??UPLOAD_ERR_NO_FILE)!==UPLOAD_ERR_NO_FILE;
    if ($hasUpload && isset($post['removeFallback'])) throw new RuntimeException('Choose either a new fallback or removal, not both.');
    if ($hasUpload) $c['fallback']=km_upload($f);
    elseif (isset($post['removeFallback'])) $c['fallback']='';
    km_atomic(KM_CONFIG,json_encode($c,JSON_PRETTY_PRINT|JSON_UNESCAPED_SLASHES|JSON_THROW_ON_ERROR)."\n");
    return $c;
}
function km_no_cache(): void {
    header('Cache-Control: no-store, max-age=0');
    header('X-Content-Type-Options: nosniff');
    header('Referrer-Policy: no-referrer');
}
