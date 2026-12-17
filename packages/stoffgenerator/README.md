# Stoffgenerator

The Stoffgenerator of the old website (`public/_stoffgenerator`), shows a fabric on an awning in front of a
chosen facade. It must not be developed further: `app/` is the old code, changed only where security or the new
location require it. Every change is listed below; `git log -- packages/stoffgenerator/app` starts with the
unchanged import.

## How it is served

- `public/stoffgenerator` is a committed symlink to `app/`, so Apache runs the old PHP directly at `/stoffgenerator/`,
  outside TYPO3. Needs PHP with GD and Imagick.
- `public/.htaccess` redirects the old URL `/_stoffgenerator/…` (301, query string kept, e.g. `?oem=true`, `?language=fr`).
- `app/temp/` is the image cache. It must be writable by the web server, is not committed (but for
  `G_5001_final.png`) and is rebuilt on demand, also after each deploy.
- The sitepackage opens it in an overlay (partial `FabricGenerator`) from every link to the Stoffgenerator page.
- Fabric data comes from `app/data/stoffe.xls`, fabric images from `app/stoffe/<name with _>.png`.

## Changes to the old code

| File | Change | Why |
|---|---|---|
| `classes/translate.php` | `tr()` no longer calls `addTranslation()` | It wrote page content (session values included) into the PHP include `translation_*.inc.php`: remote code execution |
| `ug_vars.php` | Only the keys `js/core.js` sets, values checked by pattern | Any request could put anything into the session, which pages print unescaped |
| `small.img.php` | `seo` must be `stoffe/<name>.png`, else 404 | It read back any file below the document root, `config/system/settings.php` included |
| `zoom.php` | `language` is `de` or `fr` only, as in `index.php` | The language becomes part of `require_once` paths |
| `rename.php` | Removed | Renamed fabric files for any visitor |
| `classes/translate.php`, `small.img.php`, `.htaccess` | Paths relative to the code instead of `DOCUMENT_ROOT/_stoffgenerator` | Served at `/stoffgenerator/` now |
| `index.php` | Link «Zum Menu …» points to `/inspiration/stoffkollektionen` | The old page `/produkte-und-informationen/stoffe-und-dessins/` is gone |
| `functions.php` | `?source=` (a fabric image only) chooses the fabric to render | It was read only if `$_SESSION["source"]` was set, which nothing does, so `rendermarkise.php` rendered the previous fabric and a fabric without a cached image showed none. The old site hid this with its full image cache |
| `css/style.css`, `css/zoom.css`, `fonts/` | Rajdhani 400 and 700 (Latin subset, OFL) served locally instead of the `@import` from Google Fonts | Every visit sent the visitor's IP address to Google; only these two weights are used |

`stoffe/G_5001.png`, the fabric of a new session, is missing (already on the old site); its cached image
`temp/G_5001_final.png` is committed so the generator still starts with an awning. PHP 8.2+ logs deprecations for
`utf8_encode()`.
