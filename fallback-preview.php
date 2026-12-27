<?php
require_once __DIR__.'/km-common.php';
km_no_cache();
$c=km_config();
?><!doctype html><html><head><meta name="viewport" content="width=device-width,initial-scale=1"><style>html,body{margin:0;width:100%;height:100%;background:#000;color:white;font: bold 8vw sans-serif;display:grid;place-items:center}img,iframe{width:100%;height:100%;border:0;object-fit:contain}</style></head><body><?php if ($c['fallback']==='' || !is_file(KM_DATA.'/'.$c['fallback'])): ?>Welcome<?php elseif (str_ends_with($c['fallback'],'.html')): ?><iframe sandbox src="<?= km_h(km_page('fallback.php')) ?>"></iframe><?php else: ?><img alt="Fallback" src="<?= km_h(km_page('fallback.php')) ?>"><?php endif; ?></body></html>
