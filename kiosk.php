<?php
require_once __DIR__.'/km-common.php';
km_no_cache();
try { $c=km_config(); } catch (Throwable $e) { $c=km_defaults(); }
$origin=km_origin($c['primaryUrl']);
$hasFallback=$c['fallback']!=='' && is_file(KM_DATA.'/'.$c['fallback']);
$kind=$hasFallback?(str_ends_with($c['fallback'],'.html')?'html':'image'):'default';
header("Content-Security-Policy: default-src 'none'; script-src 'unsafe-inline'; style-src 'unsafe-inline'; connect-src 'self'; img-src 'self'; frame-src 'self'".($origin?' '.$origin:'')."; object-src 'none'; base-uri 'none'; form-action 'none'; frame-ancestors 'self'");
$client=['url'=>$c['primaryUrl'],'interval'=>$c['interval'],'timeout'=>$c['timeout'],'failures'=>$c['failures'],'successes'=>$c['successes'],'revision'=>km_revision($c),'health'=>km_page('health.php')];
?>
<!doctype html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<title>Kiosk Manager</title>
<style>
html,body{margin:0;width:100%;height:100%;overflow:hidden;background:#000;color:#fff;cursor:none}
#fallback,#primary{position:absolute;inset:0;width:100%;height:100%;border:0;overflow:hidden;background:#000;pointer-events:none}
#fallback{display:flex;align-items:center;justify-content:center}
#fallback img{width:100%;height:100%;object-fit:contain}
#fallback iframe{width:100%;height:100%;border:0;pointer-events:none}
#primary{visibility:hidden}
#primary.visible{visibility:visible}
.welcome{font:600 clamp(2rem,8vw,7rem) system-ui,sans-serif;text-align:center}
</style>
</head>
<body>
<div id="fallback">
<?php if ($kind==='image'): ?>
<img src="<?= km_h(km_page('fallback.php')) ?>" alt="">
<?php elseif ($kind==='html'): ?>
<iframe src="<?= km_h(km_page('fallback.php')) ?>" sandbox title="Local fallback"></iframe>
<?php else: ?>
<div class="welcome">Welcome</div>
<?php endif; ?>
</div>
<script>
'use strict';
const cfg=<?= json_encode($client,JSON_HEX_TAG|JSON_HEX_AMP|JSON_HEX_APOS|JSON_HEX_QUOT|JSON_UNESCAPED_SLASHES|JSON_THROW_ON_ERROR) ?>;
let phase='fallback', up=0, down=0, frame=null, loadTimer=null;
const fallback=document.getElementById('fallback');
function toFallback(){
  clearTimeout(loadTimer);
  if(frame){frame.remove();frame=null;}
  fallback.style.visibility='visible';
  phase='fallback';up=0;down=0;
}
function launch(){
  if(!cfg.url || phase!=='fallback')return;
  phase='loading';
  const el=document.createElement('iframe');
  el.id='primary';el.title='Primary display';
  el.referrerPolicy='no-referrer';
  // Scripts need their remote origin for application APIs. Never combine
  // allow-scripts and allow-same-origin for a URL on this FPP origin.
  el.setAttribute('sandbox',new URL(cfg.url).origin===location.origin?'allow-scripts':'allow-scripts allow-same-origin');
  frame=el;
  el.addEventListener('load',()=>{
    if(frame!==el||phase!=='loading')return;
    clearTimeout(loadTimer);
    // A load event is not proof of successful cross-origin rendering.
    el.classList.add('visible');
    fallback.style.visibility='hidden';
    phase='primary';
  });
  loadTimer=setTimeout(()=>{if(frame===el&&phase==='loading')toFallback();},15000);
  el.src=cfg.url;
  document.body.appendChild(el);
}
function update(healthy){
  if(healthy){
    down=0;up=Math.min(up+1,cfg.successes);
    if(phase==='fallback'&&up>=cfg.successes)launch();
  }else{
    up=0;down=Math.min(down+1,cfg.failures);
    if(phase!=='fallback'&&down>=cfg.failures)toFallback();
  }
}
async function poll(){
  const abort=new AbortController();
  const timer=setTimeout(()=>abort.abort(),(cfg.timeout+3)*1000);
  try{
    const res=await fetch(cfg.health,{cache:'no-store',credentials:'same-origin',signal:abort.signal});
    if(!res.ok)throw new Error('local check failed');
    const state=await res.json();
    if(state.revision&&state.revision!==cfg.revision){location.reload();return;}
    update(state.healthy===true);
  }catch(e){update(false);}
  finally{clearTimeout(timer);}
  setTimeout(poll,cfg.interval*1000);
}
poll();
</script>
</body>
</html>
