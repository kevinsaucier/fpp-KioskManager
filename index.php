<?php
require_once __DIR__.'/km-common.php';
$kmError=''; $kmSaved=false; $kmToken=''; $nativeMessage='';
require_once __DIR__.'/native-settings.php';
try {
    $kmConfig=km_config();
    if (($_SERVER['REQUEST_METHOD']??'GET')==='POST') {
        if (isset($_POST['nativeAction'])) {
            $nativeMessage=km_native_action($_POST);
        } else {
            $kmConfig=km_save($_POST,$_FILES);
            $kmSaved=true;
        }
    }
    $kmToken=km_token();
} catch (Throwable $kmException) {
    $kmError=$kmException->getMessage();
    try { $kmConfig=km_config(); $kmToken=km_token(); }
    catch (Throwable $ignored) { $kmConfig=km_defaults(); }
}
$nativeError=''; $nativeUrl=''; $nativeEnabled=''; $previous=null;
try { $nativeUrl=km_native_get('KioskUrl'); $nativeEnabled=km_native_get('Kiosk'); $previous=km_previous(); }
catch (Throwable $e) { $nativeError=$e->getMessage(); }
$kmFallback=$kmConfig['fallback']!=='' && is_file(KM_DATA.'/'.$kmConfig['fallback']);
?>
<div class="container-fluid px-0">
  <h3>Kiosk Manager <small class="text-muted">v<?= km_h(KM_VERSION) ?></small></h3>
  <?php if ($kmSaved): ?><div class="alert alert-success">Settings saved. Open or refresh the kiosk display to preview.</div><?php endif; ?>
  <?php if ($kmError): ?><div class="alert alert-danger"><?= km_h($kmError) ?></div><?php endif; ?>
  <?php if ($nativeMessage): ?><div class="alert alert-success"><?= km_h($nativeMessage) ?></div><?php endif; ?>
  <form action="<?= km_h(km_page('index.php',false)) ?>" method="post" enctype="multipart/form-data">
    <input type="hidden" name="km_token" value="<?= km_h($kmToken) ?>">
    <div class="card mb-3">
      <div class="card-header">Primary display</div>
      <div class="card-body">
        <label for="kmp" class="form-label">Display URL</label>
        <input class="form-control mb-2" id="kmp" type="url" name="primaryUrl" maxlength="4096" value="<?= km_h($kmConfig['primaryUrl']) ?>" placeholder="https://example.com/display">
        <div class="form-text mb-3">Set the final URL of a webpage that permits embedding in an iframe. Leave blank to show only the fallback.</div>
        <label for="kmh" class="form-label">Health check URL (optional)</label>
        <input class="form-control mb-2" id="kmh" type="url" name="healthUrl" maxlength="4096" value="<?= km_h($kmConfig['healthUrl']) ?>" placeholder="https://example.com/api/status">
        <div class="form-text">Defaults to the display URL. A separate application status endpoint is recommended. Only HTTP 2xx is treated as healthy; redirects are not followed.</div>
      </div>
    </div>
    <div class="card mb-3">
      <div class="card-header">Local fallback</div>
      <div class="card-body">
        <p><?= $kmFallback ? 'Current fallback: '.km_h(strtoupper(pathinfo($kmConfig['fallback'],PATHINFO_EXTENSION))).' file' : 'No custom fallback selected. The built-in welcome screen will be used.' ?></p>
        <?php if ($kmFallback): ?>
          <p><a href="<?= km_h(km_page('fallback.php').'&download=1') ?>">Download current fallback</a></p>
        <?php endif; ?>
        <label class="form-label" for="kmfile">Upload replacement</label>
        <input class="form-control mb-2" type="file" id="kmfile" name="fallbackFile" accept=".png,.jpg,.jpeg,.webp,.gif,.html,.htm">
        <p class="form-text">PNG, JPEG, WebP, GIF or self-contained UTF-8 HTML. Images fit the display without cropping; HTML should include its own responsive styling and embedded assets. No external resources or scripts are permitted. Max 8 MiB, subject to PHP's upload limit (<?= km_h(ini_get('upload_max_filesize')) ?>).</p>
        <?php if ($kmConfig['fallback']!==''): ?><label><input type="checkbox" name="removeFallback" value="1"> Remove custom fallback</label><?php endif; ?>
      </div>
    </div>
    <div class="card mb-3">
      <div class="card-header">Automatic recovery</div>
      <div class="card-body">
        <div class="row">
        <?php foreach ([
          'interval'=>['Check interval (seconds)',2,300],
          'timeout'=>['Request timeout (seconds)',1,15],
          'failures'=>['Consecutive failures before fallback',1,10],
          'successes'=>['Consecutive successes before recovery',1,10]
        ] as $kmKey=>$kmField): ?>
          <div class="col-md-6 mb-3">
            <label for="km-<?= km_h($kmKey) ?>" class="form-label"><?= km_h($kmField[0]) ?></label>
            <input class="form-control" id="km-<?= km_h($kmKey) ?>" name="<?= km_h($kmKey) ?>" type="number" min="<?= $kmField[1] ?>" max="<?= $kmField[2] ?>" required value="<?= km_h($kmConfig[$kmKey]) ?>">
          </div>
        <?php endforeach; ?>
        </div>
        <div class="form-text">The kiosk starts with the fallback, waits for successful checks, and returns automatically after an outage. Checks run from this FPP device. They do not prove that the remote page rendered correctly.</div>
      </div>
    </div>
    <button class="btn btn-primary" type="submit" <?= $kmToken==='' ? 'disabled' : '' ?>>Save Settings</button>
    <a class="btn btn-secondary" href="<?= km_h(km_page('kiosk.php')) ?>" target="_blank" rel="noopener noreferrer">Open Kiosk Preview</a>
    <a class="btn btn-secondary" href="<?= km_h(km_page('health.php')) ?>" target="_blank" rel="noopener noreferrer">Test Health</a>
  </form>
  <div class="card mt-3 mb-3">
    <div class="card-header">Native FPP kiosk settings</div>
    <div class="card-body">
      <p><a class="btn btn-secondary" href="/settings.php#settings-services" target="_blank" rel="noopener noreferrer">Open Native FPP Settings</a></p>
      <?php if ($nativeError): ?><div class="alert alert-warning"><?= km_h($nativeError) ?></div><?php else: ?>
      <p>Kiosk mode: <strong><?= $nativeEnabled==='1' ? 'Enabled' : 'Disabled' ?></strong></p>
      <form method="post" action="<?= km_h(km_page('index.php',false)) ?>">
        <input type="hidden" name="km_token" value="<?= km_h($kmToken) ?>">
        <label for="nativeUrl">Native startup URL</label>
        <input class="form-control mb-2" id="nativeUrl" name="nativeUrl" maxlength="256" value="<?= km_h($nativeUrl) ?>">
        <button class="btn btn-primary" name="nativeAction" value="save">Save Kiosk Start URL</button>
        <button class="btn btn-secondary" name="nativeAction" value="use">Use Kiosk Manager URL</button>
        <button class="btn btn-secondary" name="nativeAction" value="restore" <?= $previous===null ? 'disabled' : '' ?>>Restore Previous URL</button>
      </form>
      <p class="mt-2">Manager URL: <code><?= km_h(km_native_target()) ?></code></p>
      <p>Previous URL: <?= $previous===null ? 'Not captured' : km_h($previous) ?></p>
      <p>Changes require a kiosk restart or reboot. No automatic reboot. Existing kiosk enablement is unchanged.</p>
      <?php endif; ?>
      <?php if ($kmConfig['primaryUrl']!==''): ?><a class="btn btn-secondary" href="<?= km_h($kmConfig['primaryUrl']) ?>" target="_blank" rel="noopener noreferrer">Open Primary URL</a><?php endif; ?>
      <a class="btn btn-secondary" href="<?= km_h(km_page('fallback-preview.php')) ?>" target="_blank" rel="noopener noreferrer">Preview Local Fallback</a>
      <p class="form-text">Remote preview may be blocked by the remote site's origin policy; the actual kiosk uses localhost.</p>
    </div>
  </div>
</div>
