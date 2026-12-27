# Kiosk Manager for Falcon Player

Private development checkpoint 0.2.0, targeted at FPP 10.6 and later. Uses FPP's existing kiosk browser; does not manage display resolution, mirroring, rotation, HDMI hotplug, or X11.

## Configure

1. Open Status/Control > Kiosk Manager in FPP.
2. Set the primary display URL. It must permit framing from the exact kiosk origin.
3. Optionally set a health URL. It must return HTTP 2xx when healthy. Redirects are not followed. A separate application endpoint is preferable to a static page.
4. Upload a fallback image (PNG, JPEG, GIF, WebP) or UTF-8 self-contained HTML. Maximum 8 MiB, subject to PHP limits. Use data URIs for embedded assets in HTML; scripts and external resources are blocked. Image content is contained, not cropped. The default fallback is a black welcome screen.
5. Save, use Test Health and Open Kiosk Preview, and verify the display before enabling native FPP kiosk mode.
6. Use Open Native FPP Settings to access the Services settings directly. Use the native settings panel to set FPP's kiosk URL to localhost with the following path:
   `/plugin.php?plugin=fpp-KioskManager&page=kiosk.php&nopage=1`
   The origin must match the remote site's allowlist. Do not append parameters or change the order of the query string.

## Recovery behavior

The wrapper starts with the local fallback. By default it checks every five seconds after the prior check finishes, times out after three seconds, switches to fallback after two consecutive failures and restores the remote frame after two consecutive successes. It recreates the frame on recovery. The iframe has a 15-second load deadline. A configuration change triggers a wrapper reload during polling.

The HTTP check verifies reachability/status, not whether JavaScript rendered correctly, whether show data is fresh, or whether framing is permitted. The iframe load event itself does not establish that the content is valid. A service outage may expose remote errors until the configured failure threshold is reached. A true application heartbeat would require cooperation from the embedded page. If Apache or the kiosk browser itself is unavailable, the local wrapper cannot display.

## Configuration and data

- Settings: `/home/fpp/media/config/plugin.fpp-KioskManager.json`
- Uploaded assets: `/home/fpp/media/plugindata/fpp-KioskManager/`
- Upload and download the current fallback from the plugin UI. Previous content-addressed uploads are retained; unreferenced files may be cleaned manually.
- Do not commit your private display URL/key or config file to Git.
- Install/uninstall hooks manage only `/etc/apache2/conf-available/fpp-kioskmanager-display.conf`; they leave user data intact. The exact fullscreen wrapper URL receives its own CSP, restricting frames to the configured origin and local content. FPP's regular pages retain their native policy.
- The remote site must separately allow the kiosk origin using its own rules (for example CSP frame-ancestors); this plugin cannot override them. Same-origin primary pages may need a different architecture because the primary iframe is sandboxed.
- The beta assumes a trusted FPP administrator and local FPP authentication/network access policy. The health endpoint probes only the saved URL, not caller-supplied URLs. Use TLS verification for HTTPS; only trusted endpoints should be configured.
- No dependencies are installed. Requires FPP's PHP with cURL, Apache mod_headers and native kiosk mode.

## Development

This is a private development checkpoint, not a public release. Tested on FPP 10.6: HTTP and HTTPS display sources, image and HTML fallback, automatic failover and recovery, cold boot during remote outage, native URL save/restore, and previews. Native plugin installation, upgrade and uninstall lifecycle testing remains pending. The plugin does not modify the FPP repository.

Before uninstalling, restore the previous native startup URL or select another valid URL in FPP settings, then restart the kiosk. The uninstall hook does not restore the URL automatically. The installer refuses to overwrite a differing Apache configuration; future configuration migrations require explicit handling. Automatic plugin updates remain disabled.

Native URL changes use the FPP settings API; previous URL is captured when switching to the manager. No automatic reboot. If already configured before installation, no prior URL can be inferred. A short browser error during boot is possible before Apache/PHP start.
