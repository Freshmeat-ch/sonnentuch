# Sonnentuch – TYPO3

Neue Website der Sonnentuch AG (sonnentuch.ch) auf TYPO3 14 LTS mit Content
Blocks, Tailwind CSS v4 und Vite. Aufbau analog zum ZHAW-Projekt. Design und
HTML-Template: `~/WebstormProjects/variabel/sonnentuch` (Figma
`Kf3ldT73QrZxtaIqoZ4Poj`).

## Setup

```bash
ddev start
ddev composer install
ddev npm install
ddev exec vendor/bin/typo3 setup ...                 # nur bei neuer DB
ddev exec vendor/bin/typo3 sonnentuch:pagetree:create # Seitenbaum, Suche und Suchindex anlegen (nur auf leerer Root)
ddev exec vendor/bin/typo3 ke_search:indexing         # Suchindex aufbauen
ddev launch /typo3
```

- Frontend: https://sonnentuch.ddev.site
- Vite-Dev-Server: https://vite.sonnentuch.ddev.site (Add-on
  `s2b/ddev-vite-sidecar`; startet mit dem Projekt über
  `.ddev/config.vite-daemon.yaml`; Hot Reload für CSS/JS, Full Reload bei
  `.html`)
- Produktions-Build: `ddev npm run build` → `public/_assets/vite/` (wird
  verwendet, wenn `VITE_SERVER_URI` nicht gesetzt ist)
- Backend-Login lokal: siehe Kommentar am Ende von `.env.example`

| Was | Version |
|---|---|
| PHP | 8.4 |
| MariaDB | 10.11 |
| TYPO3 | 14.3 |
| friendsoftypo3/content-blocks | 2.4 |
| praetorius/vite-asset-collector | 2.0 |
| tpwd/ke_search | 7.5 |
| helhum/typo3-console | 9.0 |
| Tailwind / Vite | 4.3 / 8.3 |

## Struktur

```
config/sites/sonnentuch/      Site (Set «variabel/sonnentuch», Settings mit Seiten-IDs, 404)
config/additionalConfiguration/Development/DDEVContext.php   DB, Mailpit, Verbindung «Legacy»
packages/sonnentuch/          Sitepackage: Key «sonnentuch», Paket «variabel/sonnentuch», Namespace Variabel\Sonnentuch
  ContentBlocks/              Inhaltselemente (noch leer); `ddev exec vendor/bin/typo3 make:content-block` nimmt Vendor
                              und Extension aus `content-blocks.yaml`
  Configuration/Sets/         Site Set: TypoScript, Page-TSconfig, Settings-Definitionen
  Configuration/TCA/Overrides/pages.php   Navigationsfelder der Seiten (Tab «Navigation»)
  Resources/Private/Frontend/ CSS, JS, Fonts aus dem HTML-Template (Vite-Entry: js/main.js)
  Resources/Private/Templates/ PAGEVIEW: Layouts/, Pages/<Backend-Layout>.fluid.html, Partials/; ContentElements/ für Plugins
  Resources/Public/Images/    Logos, Piktogramme, Platzhalterfotos aus dem Template
```

### Seiten-Templates

`PAGEVIEW` wählt das Template nach Backend-Layout: `Start` →
`Pages/Start.fluid.html`, `Default` → `Pages/Default.fluid.html`. Die Startseite
hat `Start`, alle Unterseiten erben `Default` (backend_layout_next_level).

### Navigation

Header, Megamenü, mobile Navigation und Footer lesen den Seitenbaum
(MenuProcessor, 3 Ebenen). Was in `navigation.json` des Templates stand, sind
jetzt Seiteneigenschaften (Tab «Navigation»):

| navigation.json | TYPO3 |
|---|---|
| `icon` | Piktogramm (`tx_sonnentuch_nav_icon`) |
| `highlight` | «In Nebenspalte rechts» (`tx_sonnentuch_nav_secondary`) |
| `text` | Kurzfassung (`abstract`) – macht den Eintrag zum Teaser |
| `linkLabel` | Linktext Teaser (`tx_sonnentuch_nav_link_label`) |
| `overview` | Linktext Übersicht (`tx_sonnentuch_nav_overview_label`) |
| `footer: false` | «Nicht im Footer zeigen» (`tx_sonnentuch_nav_hide_in_footer`) |
| `service`, `legal` | Unterseiten der Ordner «Servicenavigation» und «Rechtliches» |
| `cta` | Site-Setting `sonnentuch.pages.dealerSearch` |

Links auf die Stoffgenerator-Seite (auch Shortcuts darauf) bekommen
`data-fabric-generator` und öffnen das Overlay; ohne JS führen sie auf die
Seite. Im Overlay steckt der bestehende Stoffgenerator unverändert als iframe
(`https://sonnentuch.ch/_stoffgenerator/index.php`).

### Site-Settings

`config/sites/sonnentuch/settings.yaml`, im Backend unter Sites → Settings:

- `sonnentuch.pages.*` – Seiten-IDs: Servicenavigation, Rechtliches,
  Fachhändlersuche, Stoffgenerator, Suche
- `sonnentuch.contact.*` – Footer: Firma, Strasse, PLZ/Ort, Telefon, E-Mail,
  Instagram-Profil, Link «Made in St.Gallen»
- `sonnentuch.typekitId` – Adobe Fonts Kit

### Suche (ke_search)

- Seite «Suche» enthält Suchbox (`ke_search_pi1`) und Resultatliste
  (`ke_search_pi2`).
- Der Index liegt im Ordner «Suchindex». Die Indexer-Konfiguration «Seiten»
  ist kein Datensatz, sondern versioniert im Sitepackage
  (`Configuration/KeSearch/IndexerConfigurations/pages.yaml`): normale Seiten,
  News- und Produktseiten mit den Content Blocks dieser Site.
- Suchdialog im Header und Suchfeld der mobilen Navigation senden
  `tx_kesearch_pi1[sword]` an die Seite «Suche».
- Index aufbauen: `ddev exec vendor/bin/typo3 ke_search:indexing`. Seiten ohne
  Inhaltselemente werden nicht indexiert.
- Ohne `fluid_styled_content` fehlt `lib.contentElement`, über das ke_search
  seine Plugins rendert. Es ist im Sitepackage definiert
  (`TypoScript/Extensions/KeSearch.typoscript`, Template
  `Templates/ContentElements/Generic.fluid.html`), wie im Content-Blocks-Guide
  «Installation without Fluid Styled Content» beschrieben.
- Eigene Templates in `Templates/KeSearch/` (Suchfeld als Pille, Trefferliste,
  Blätterung), das CSS von ke_search ist abgeschaltet. Nicht in Figma, aus
  Suchfeld und Download-Listen abgeleitet.

### Mails

Alle Mails (Formulare, «Passwort vergessen») nutzen das Layout
`Templates/Email/Layouts/SystemEmail.fluid.html`/`.txt` statt des Core-Layouts
mit TYPO3-Hinweis (eingetragen in `ext_localconf.php`). Basis ist
[Cerberus](https://github.com/TedGoas/Cerberus) (MIT, `Cerberus.LICENSE`):
Tabellen-Layout, Outlook-Weichen, Stile inline, Arial statt Vectora. Footer aus
den Site-Settings `sonnentuch.contact.*`.

### Fachhändlersuche (EXT:form)

- Ablauf gemäss Figma «Fachhändlersuche 1/4–4/4»: PLZ → Anzahl Fachhändler im
  Umkreis von 15 km → Kontaktdaten → Mail an info@sonnentuch.ch und Bestätigung
  an den Besucher. Händler werden nicht angezeigt, der Innendienst vermittelt.
- Formular versioniert im Sitepackage
  (`Resources/Private/Forms/DealerSearch.form.yaml`), auf der Seite
  «Fachhändlersuche» als Element «Formular» eingebunden. Feld-Stile,
  Element `DealerCount` und Validator `DealerPostcode`:
  `Configuration/Form/Sonnentuch/config.yaml`; Templates in `Templates/Form/`.
- Daten wie die Standortkarte `/_standorte/`: `fileadmin/standorte/fachhaendler.xml`
  (KML aus NAV) und `fileadmin/standorte/geoip_plz.json` (PLZ mit Koordinaten).
  Ersetzen über die Dateiliste, Dateinamen beibehalten.
- Mails als HTML mit Textteil: `Templates/Form/Email/` (Anfrage an info@
  schlicht als Tabelle, Bestätigung an den Besucher).
- Die KML enthält Kontaktdaten: `fileadmin/standorte/.htaccess` mit
  `Require all denied` muss auf jedem System liegen (fileadmin ist nicht in
  Git). Prüfen: `curl -I https://…/fileadmin/standorte/fachhaendler.xml` → 403.

### Interner Bereich (`/intern`)

- Ersetzt die HTTP-Basic-Auth von `/intern/` der alten Website. Eigene Benutzerbasis, getrennt von den Fachhändlern:
  Ordner «Interne Benutzer» mit der Gruppe «Intern». Benutzer im Backend in diesem Ordner anlegen und der Gruppe
  zuweisen.
- Seite «Intern» mit felogin wie der Fachhändlerbereich, Leiste «Interner Bereich», ohne die Links unter dem
  Formular und ohne «Angemeldet bleiben» (Kundendaten). Nicht im Menü, nicht in der Suche, `noindex`.
- Unter `/intern` sucht felogin die Benutzer nur im Ordner «Interne Benutzer» (TypoScript-Bedingung in
  `TypoScript/Extensions/Felogin.typoscript`). Ein Fachhändler kann sich dort nicht anmelden, ein interner Benutzer
  nicht im Fachhändlerbereich.
- Gewollt: Ist ein interner Benutzer angemeldet, sieht er auch die Downloads des Fachhändlerbereichs (Element und
  Download-Route verlangen nur ein Login). Umgekehrt sehen Fachhändler nichts von `/intern`, weil ihnen die Gruppe
  «Intern» fehlt.
- `/intern` und `/fachhaendlerbereich` sind nicht in der Suche und nicht in der Sitemap («Nicht durchsuchen»,
  `noindex`). Beim Fachhändlerbereich setzt das der Upgrade-Wizard `sonnentuchNoIndexPages`, ebenso bei den Seiten
  «Suche» und «Seite nicht gefunden».
- Neue Inhaltselemente und Unterseiten unter `/intern` sind vorbelegt mit «Zugriff: Intern» (`TCAdefaults` in
  `page.tsconfig`). Das Login-Element bleibt öffentlich.
- Seite, Ordner und Gruppe legt der Upgrade-Wizard `sonnentuchInternArea` mit den uids der Site-Settings
  `sonnentuch.pages.intern`, `sonnentuch.pages.internUsers` und `sonnentuch.internGroup` an.

#### Kundenkarte

- Ersetzt die Kundenkarte der alten Website (`/intern/` und `/_standorte/`). Element «Kundenkarte» auf der Seite
  `/intern`: Suche nach PLZ oder Ort im Umkreis, Kunden oder Fachhändler, Liste und Google-Karte mit den Pins der
  Kundenkategorien (Icons `Resources/Public/Icons/InternMap/st0–st7.png`).
- Daten: `fileadmin/standorte/kunden.xml` und `fachhaendler.xml` (KML aus NAV), Orte aus `geoip_plz.json`, gelesen
  von `DealerLocator`. Ersetzen über die Dateiliste, Dateinamen beibehalten.
- Die Karte holt die Treffer von `/api/intern-map` (`InternMap\InternMapRoute`). Die Route antwortet nur Benutzern der
  Gruppe `sonnentuch.internGroup`, sonst 403; die Daten stehen nie im HTML der Seite.
- Google Maps JavaScript API über `@googlemaps/js-api-loader` (v2) in `js/intern-map.js`, Karte als `<gmp-map>` mit
  Advanced Markers. Das Flyout zeichnet Google im Shadow DOM: Tailwind wirkt dort nicht, es wird im Template mit den
  Theme-Variablen gestylt.
- Site-Settings `sonnentuch.googleMaps.apiKey` und `sonnentuch.googleMaps.mapId` (Werte der alten Karte). Advanced
  Markers brauchen die Map ID. In der Google Cloud Console den Schlüssel auf die Maps JavaScript API und die HTTP-Referrer
  `www.sonnentuch.ch/*`, `sonnentuch.pixelarium.ch/*` und `sonnentuch.ddev.site/*` beschränken. Ein abgelehnter Schlüssel
  erscheint als Meldung über der Karte und in der Browser-Konsole.

## Code-Qualität

```bash
ddev exec vendor/bin/phpstan analyse                    # PHPStan, Stufe 8 (phpstan.neon)
ddev exec vendor/bin/php-cs-fixer fix --dry-run --diff  # TYPO3-Codestil (.php-cs-fixer.dist.php)
ddev exec vendor/bin/typo3 fluid:analyze                # Fluid-Templates (*.fluid.html)

# TypoScript/TSconfig: eigene Installation, weil typo3-typoscript-lint Symfony 8 (TYPO3 14) nicht unterstützt
ddev composer --working-dir=Build/typoscript-lint install
ddev exec Build/typoscript-lint/vendor/bin/typoscript-lint -c Build/typoscript-lint/TypoScriptLint.yml
```

Alle vier laufen ohne Befund. Geprüft wird nur das Sitepackage.

## Datenmigration

Quelle ist die bestehende sonnentuch.ch (TYPO3 im Nicht-Composer-Modus,
Extensions u. a. `siteconfig`, `powermail`). Die alte Datenbank liegt lokal in
einer eigenen Datenbank `legacy`, TYPO3 liest sie über die Verbindung `Legacy`.

```bash
cp .env.example .env                       # SSH- und DB-Zugang des alten Servers eintragen
ddev legacy-pull                           # Dump holen und in «legacy» importieren
# oder mit vorhandenem Dump:
ddev import-db --database=legacy --file=dump.sql.gz

ddev exec vendor/bin/typo3 sonnentuch:legacy:analyze
```

`sonnentuch:legacy:analyze` schreibt (nur lesend):
- `var/legacy/inventory.md` – Seitenbaum, Inhaltselemente nach CType, Plugins,
  Extension-Tabellen, Dateien und Referenzen
- `var/legacy/pages.csv` – Mapping-Vorlage alte Seite → neue Seite (`new_uid`
  von Hand ausfüllen)

`sonnentuch:legacy:import-content` (einmalig, `--dry-run` zeigt die Liste) übernimmt
Texte und Bilder der Inhaltsseiten (Antriebe, Sonnentuch AG, Chronik, Rechtliches
u. a.; Zuordnung wie bei den Downloads): Seitenkopf mit dem ersten Bannerbild, Text,
Galerie bzw. Text mit Bild, Google-Maps-Karten als HTML-Element. Die Platzhalter auf
«Überzeugung & Qualität» werden ersetzt. Bilder aus `fileadmin/user_upload` müssen
vorher von der alten Website kopiert sein; fehlende listet der Command auf.
`--page` importiert eine später zugeordnete neue Seite, `--old-page` hängt eine alte
Seite als Abschnitt ans Ende einer schon importierten Seite (so kam «Beschriftungen»
auf «Stoffkollektionen»). `sonnentuch:legacy:import-downloads --page` holt die
Downloads einer später zugeordneten Seite nach.

`sonnentuch:legacy:import-be-users` (einmalig) übernimmt die Backend-Benutzer
`sonnentuch` (Admin) und `editor` mit ihren Passwörtern; der alte `admin` bleibt
draussen. Die Gruppe «Redakteur» (uid 1) wird neu angelegt, mit den Content Blocks,
Seitentypen, Datensätzen und Modulen der neuen Website, den Dateimounts Uploads,
Downloads und Bilder, und bekommt alle Seiten (`TCEMAIN.permissions.groupid = 1`
für neue Seiten).

Nächste Schritte (noch nicht gebaut, hängen vom Inventar ab): Inhalte pro CType
in die Content Blocks übernehmen, `fileadmin` kopieren und FAL-Referenzen
übertragen. Die Redirects der alten URLs stehen unter Go-live › Redirects.

## Entscheide

Am 23.11.2026 durchgegangen.

| # | Thema | Entscheid |
|---|---|---|
| 1 | TYPO3 | 14.3 LTS (ZHAW: 13.4) – bewusste Abweichung von der ZHAW-Konvention, ebenso Content Blocks 2.x, Vite AssetCollector 2.x |
| 2 | Rendering | `PAGEVIEW` statt `FLUIDTEMPLATE` + vhs (ZHAW) |
| 3 | Datenbank | MariaDB 10.11 |
| 4 | Sitepackage | Key `sonnentuch`, Paket `variabel/sonnentuch`, Namespace `Variabel\Sonnentuch`, Site Set `variabel/sonnentuch` |
| 5 | Typekit | Als Site-Setting `sonnentuch.typekitId` |
| 6 | Vite-Proxy | Add-on `s2b/ddev-vite-sidecar` regulär installiert; Autostart des Dev-Servers in `.ddev/config.vite-daemon.yaml` |
| 7 | Startseite | Bleibt statisch bis zu den Content Blocks. Kacheln und «Produkte entdecken» verlinken nach Menüposition (`mainNavigation.0.children.0–4`); weitere Links auf `#` |
| 8 | Footer | Kontakt und Social-Links als Site-Settings `sonnentuch.contact.*` |
| 9 | Seitenbaum | Korbmarkisen/Rollos unter Sonderlösungen als Shortcuts; «Inspiration» ohne Klammern; Fachhändlerbereich, Suche, 404 und Ordner «Suchindex» unter der Startseite, nicht im Menü |
| 10 | Navigation | Fünf Seitenfelder im Tab «Navigation» plus `abstract` |
| 11 | Stoffgenerator | Eigene Seite als Fallback-URL; `fabric-generator.js` reagiert auf `a[data-fabric-generator]` |
| 12 | Suche | ke_search, eingebaut |
| 13 | Migration | Vorbereitung bleibt (DB `legacy`, `legacy-pull`, `sonnentuch:legacy:analyze`) |
| 14 | Sprache | Nur Deutsch (`de_CH`, Basis `/`) |
| 15 | Git | `composer.lock` im Repo; `CLAUDE.md` bleibt in `.gitignore` |
| 16 | E-Mail-Schutz | JS-Verschlüsselung (`spamProtectEmailAddresses = 2`), Anzeige mit «(at)» |
| 17 | Fluid-Templates | Endung `.fluid.html` (v14-Konvention, prüfbar mit `typo3 fluid:analyze`) – Abweichung von ZHAW |
| 18 | Sprachdateien | TYPO3-Konvention: `locallang*.xlf` englisch, `de.locallang*.xlf` deutsch, 2 Leerzeichen eingerückt |
| 19 | Code-Qualität | PHPStan Stufe 8 (Skill-Vorgabe wäre 10: verlangt Typprüfungen für jeden DB-Wert), PHP-CS-Fixer mit `typo3/coding-standards`, TypoScript-Lint mit 2 Leerzeichen (TYPO3-Standard) |
| 20 | Editorconfig | Vorlage aus `typo3/coding-standards` unverändert; Dateien angepasst (JSON/NEON mit Tabs, CSS 4 Leerzeichen, JS 2) |
| 21 | Produkte von sonnentuch.ch | 24 Produktseiten aus dem alten Menü unter den Produktgruppen, nicht im Menü (wie Fara); Seitennamen in der URL wie auf der alten Seite. Kassettenmarkisen zusammen mit den Gelenkarmmarkisen in einer Gruppe «Gelenkarm- & Kassettenmarkisen». Antriebe (Somfy, Somfy io-Homecontrol®, Elero) unter Smart Home |
| 22 | Kontext-Panel im Seitenmodul | Für alle Benutzer aus (`Configuration/user.tsconfig`: `setup.override.contextualRecordEdit = 0`, Schalter in den Benutzereinstellungen ausgeblendet) |

## Offene Punkte

- Link «Made in St.Gallen» fehlt (Site-Setting `sonnentuch.contact.madeInSg`,
  heute `#`).
- Produkte: Unklar, ob Seitenbeschattungen einem alten Produkt entspricht.
- Produkte: «Terrassen- & Wintergartenmarkisen» in zwei Seiten aufteilen
  (Piktogramme `pikto_terrassenmarkise` und `pikto_wintergartenmarkise`); bis
  dahin zeigt die Seite das Terrassenmarkisen-Piktogramm.
- Ungenutzte Bilder aus dem Template, z. B.
  `Resources/Public/Images/logo-negative.svg`.
- Datenmigration: Dump bzw. SSH-Zugang des alten Servers.

## Go-live

### Beim Umschalten

Aus `DOWNLOADCENTER-PLAN.md` (4.2, 4.3, 4.5) zusammengetragen:

- [ ] Frischen Dump der alten Website in `legacy` laden und die einmaligen Importe dagegen wiederholen:
  `sonnentuch:legacy:import-fe-users --pid=93` (läuft nur in leere Tabellen) und
  `sonnentuch:legacy:import-downloads`.
- [ ] Redirect `/login` → Fachhändlerbereich (`t3://page?uid=65`) im Redirect-Modul anlegen, er liegt nur in der DB.
- [ ] `sonnentuch:legacy:import-redirects` (siehe Redirects unten), die Vorschläge vorher mit dem Kunden klären.
- [ ] Die Redirects mit Host `sonnentuch.ddev.site` (automatisch beim Umbenennen von Slugs lokal entstanden) nicht übernehmen.
- [ ] Scheduler-Task «Tabellen-Müllabfuhr» für `tx_download_log` (1 Jahr Aufbewahrung), täglich 04:30.
- [ ] Scheduler-Task «Dateiindex aktualisieren» für `fileadmin`, alle 15 Minuten.
- [ ] `fileadmin/standorte/.htaccess` mit `Require all denied` liegt auf dem Server (fileadmin ist nicht in Git).

### Redirects

Am 01.12.2026 erhoben: alle Seiten der `legacy`-DB und alle 28 Redirects der alten Website gegen
www.sonnentuch.ch abgefragt und über `SEITENABGLEICH.html` den neuen Seiten zugeordnet.

- Quelle mit Host `*`, Status 301, Ziel `t3://page?uid=<uid>`, bei Abschnitten mit Anker
  (`t3://page?uid=61#c364`, lokal getestet). Ein Schrägstrich am Ende der alten URL braucht keinen eigenen
  Redirect, TYPO3 findet beide Varianten.
- `sonnentuch:legacy:import-redirects` (`--dry-run` zeigt die Liste) legt die Tabelle an. Abschnitte findet
  der Command über ihre Überschrift auf der Zielseite. Die Anker in der Tabelle sind die uids vom 01.12.2026.
  Redirects, deren Quelle es schon gibt, überspringt er; er kann also wiederholt laufen.
- Unter `/stoffgenerator/` läuft neu die App (Apache liefert sie vor TYPO3 aus). Dafür braucht es keinen Redirect.
- `/login` existiert schon (siehe oben).
- Kein Redirect für URLs, die live schon 404 liefern (14 Seiten, 12 alte Redirects, v. a. alte Stelleninserate
  und News), für technische Seiten (`/404`, `/abmeldung-erfolgt`, `/extern`, `/footer-content`, `/loginbox`)
  und für `/verkaufsdokumentation` (Link auf ein PDF, das live fehlt). Ebenso nicht für den alten Redirect
  `/sonnentuch.ch/`.
- «Vorschlag» heisst: keine Entsprechung auf der neuen Website, Ziel ist eine Annahme.

| Alte URL | Neue Seite | Bemerkung |
|---|---|---|
| `/ausschreibungstexte` | 50 `/service/infocenter/downloads` |  |
| `/fachhaendlersuche` | 45 `/service/fachhaendlersuche` |  |
| `/firma` | 61 `/ueber-uns/sonnentuch-ag` | Ordner, live Shortcut auf Sonnentuch AG |
| `/firma/sonnentuch-ag` | 61 `/ueber-uns/sonnentuch-ag` |  |
| `/firma/sonnentuch-ag/chronik` | 63 `/ueber-uns/sonnentuch-ag/chronik` |  |
| `/firma/sonnentuch-ag/fertigung` | 62 `/ueber-uns/sonnentuch-ag/ueberzeugung-qualitaet` |  |
| `/firma/sonnentuch-ag/kontakt-und-anfahrt` | 61 `/ueber-uns/sonnentuch-ag#c364` |  |
| `/firma/sonnentuch-ag/made-in-stgallen` | 61 `/ueber-uns/sonnentuch-ag#c331` |  |
| `/firma/sonnentuch-ag/ueber-uns` | 61 `/ueber-uns/sonnentuch-ag#c330` |  |
| `/kontakt` | 61 `/ueber-uns/sonnentuch-ag#c364` | live Shortcut auf «Kontakt und Anfahrt», Top-Navigation |
| `/offene-stellen` | 59 `/ueber-uns/wir-suchen` | Ordner, live Shortcut auf Stelleninserate |
| `/offene-stellen/news/getrieberoller` | 31 `/produkte/fenster-fassade/rollos/getrieberoller` | live Shortcut auf das Produkt |
| `/offene-stellen/news/matic-impulsschweissanlage` | 64 `/ueber-uns/sonnentuch-ag/news` | Vorschlag: alte News, nicht übernommen |
| `/offene-stellen/news/motorroller` | 32 `/produkte/fenster-fassade/rollos/motorroller` | live Shortcut auf das Produkt |
| `/offene-stellen/news/neue-kollektion` | 92 `/inspiration/stoffkollektionen#c374` | live Shortcut auf Sonnacryl |
| `/offene-stellen/news/releva` | 15 `/produkte/terrasse-balkon/gelenkarmmarkisen/releva` | live Shortcut auf das Produkt |
| `/offene-stellen/news/rocca-300400` | 64 `/ueber-uns/sonnentuch-ag/news` | Vorschlag: alte News, nicht übernommen |
| `/offene-stellen/stelleninserate` | 59 `/ueber-uns/wir-suchen` |  |
| `/offene-stellen/stelleninserate/produktionsmitarbeiter` | 59 `/ueber-uns/wir-suchen` |  |
| `/produkte-und-informationen` | 2 `/produkte` | Ordner, live Shortcut auf Gelenkarmmarkisen; neu die Produktübersicht |
| `/produkte-und-informationen/antriebe-und-steuerungen` | 40 `/produkte/smart-home` |  |
| `/produkte-und-informationen/antriebe-und-steuerungen/elero` | 43 `/produkte/smart-home/elero` |  |
| `/produkte-und-informationen/antriebe-und-steuerungen/somfy` | 41 `/produkte/smart-home/somfy` |  |
| `/produkte-und-informationen/antriebe-und-steuerungen/somfy-io-homecontrolr` | 42 `/produkte/smart-home/somfy-io-homecontrolr` |  |
| `/produkte-und-informationen/endverbraucher/bedienungsanleitung-fuer-endverbraucher` | 49 `/service/infocenter/gebrauchs-pflegehinweise` |  |
| `/produkte-und-informationen/fassadenmarkisen` | 22 `/produkte/fenster-fassade/fassadenmarkisen` |  |
| `/produkte-und-informationen/fassadenmarkisen/fara` | 23 `/produkte/fenster-fassade/fassadenmarkisen/fara` |  |
| `/produkte-und-informationen/fassadenmarkisen/lero` | 24 `/produkte/fenster-fassade/fassadenmarkisen/lero` |  |
| `/produkte-und-informationen/fassadenmarkisen/lero-zip-130-ii` | 25 `/produkte/fenster-fassade/fassadenmarkisen/lero-zip-130-ii` |  |
| `/produkte-und-informationen/fassadenmarkisen/lerotec` | 26 `/produkte/fenster-fassade/fassadenmarkisen/lerotec` |  |
| `/produkte-und-informationen/fassadenmarkisen/typ-f` | 28 `/produkte/fenster-fassade/fassadenmarkisen/typ-f` |  |
| `/produkte-und-informationen/fassadenmarkisen/typ-s` | 27 `/produkte/fenster-fassade/fassadenmarkisen/typ-s` |  |
| `/produkte-und-informationen/gelenkarmmarkisen` | 4 `/produkte/terrasse-balkon/gelenkarmmarkisen` |  |
| `/produkte-und-informationen/gelenkarmmarkisen/comfort` | 7 `/produkte/terrasse-balkon/gelenkarmmarkisen/comfort` |  |
| `/produkte-und-informationen/gelenkarmmarkisen/comfort-duo-sitzplatz` | 8 `/produkte/terrasse-balkon/gelenkarmmarkisen/comfort-duo-sitzplatz` |  |
| `/produkte-und-informationen/gelenkarmmarkisen/normara` | 5 `/produkte/terrasse-balkon/gelenkarmmarkisen/normara` |  |
| `/produkte-und-informationen/gelenkarmmarkisen/varietta` | 9 `/produkte/terrasse-balkon/gelenkarmmarkisen/varietta` |  |
| `/produkte-und-informationen/gelenkarmmarkisen/wandara` | 6 `/produkte/terrasse-balkon/gelenkarmmarkisen/wandara` |  |
| `/produkte-und-informationen/innenbeschattungen` | 49 `/service/infocenter/gebrauchs-pflegehinweise` |  |
| `/produkte-und-informationen/kassettenmarkisen` | 4 `/produkte/terrasse-balkon/gelenkarmmarkisen` | keine eigene Kategorie mehr |
| `/produkte-und-informationen/kassettenmarkisen/calmina-250` | 11 `/produkte/terrasse-balkon/gelenkarmmarkisen/calmina-250` |  |
| `/produkte-und-informationen/kassettenmarkisen/excellino` | 14 `/produkte/terrasse-balkon/gelenkarmmarkisen/excellino` |  |
| `/produkte-und-informationen/kassettenmarkisen/releva` | 15 `/produkte/terrasse-balkon/gelenkarmmarkisen/releva` |  |
| `/produkte-und-informationen/kassettenmarkisen/rocca-300` | 12 `/produkte/terrasse-balkon/gelenkarmmarkisen/rocca-300` |  |
| `/produkte-und-informationen/kassettenmarkisen/rocca-400` | 13 `/produkte/terrasse-balkon/gelenkarmmarkisen/rocca-400` |  |
| `/produkte-und-informationen/spezialprodukte` | 34 `/produkte/sonderloesungen` |  |
| `/produkte-und-informationen/spezialprodukte/alu-springrollo` | 30 `/produkte/fenster-fassade/rollos/alu-springrollo` |  |
| `/produkte-und-informationen/spezialprodukte/getrieberoller` | 31 `/produkte/fenster-fassade/rollos/getrieberoller` |  |
| `/produkte-und-informationen/spezialprodukte/korbmarkisen` | 85 `/produkte/fenster-fassade/korbmarkisen/korbmarkisen` |  |
| `/produkte-und-informationen/spezialprodukte/motorroller` | 32 `/produkte/fenster-fassade/rollos/motorroller` |  |
| `/produkte-und-informationen/spezialprodukte/sonn-roll` | 89 `/produkte/sonderloesungen/sicht-und-windwand/sonn-roll` |  |
| `/produkte-und-informationen/spezialprodukte/sonnenschirme` | 90 `/produkte/terrasse-balkon/sonnenschirme/sonnenschirme` |  |
| `/produkte-und-informationen/spezialprodukte/wandklappschirm` | 91 `/produkte/sonderloesungen/wandklappschirm/wandklappschirm` |  |
| `/produkte-und-informationen/stoffe-und-dessins` | 92 `/inspiration/stoffkollektionen` |  |
| `/produkte-und-informationen/stoffe-und-dessins/beschriftungen` | 92 `/inspiration/stoffkollektionen#c380` |  |
| `/produkte-und-informationen/stoffe-und-dessins/sonnacryl` | 92 `/inspiration/stoffkollektionen#c374` |  |
| `/produkte-und-informationen/stoffe-und-dessins/sonnplus` | 92 `/inspiration/stoffkollektionen#c375` |  |
| `/produkte-und-informationen/stoffe-und-dessins/stoffgenerator` | 46 `/service/stoffgenerator` |  |
| `/produkte-und-informationen/wintergaerten-und-terrassen` | 16 `/produkte/terrasse-balkon/terrassen-wintergartenmarkisen` |  |
| `/produkte-und-informationen/wintergaerten-und-terrassen/sonnara-2000` | 17 `/produkte/terrasse-balkon/terrassen-wintergartenmarkisen/sonnara-2000` |  |
| `/produkte-und-informationen/wintergaerten-und-terrassen/sonnara-2600` | 18 `/produkte/terrasse-balkon/terrassen-wintergartenmarkisen/sonnara-2600` |  |
| `/rechtlichesagb` | 75 `/agb` | Vorschlag: Seite ohne Gegenstück |
| `/rechtlichesagb/agb` | 75 `/agb` |  |
| `/rechtlichesagb/datenschutz` | 74 `/datenschutz` |  |
| `/rechtlichesagb/impressum` | 73 `/impressum` |  |
| `/sitemap` | 1 `/` | Vorschlag: keine HTML-Sitemap mehr |
| `/firma/sonnentuch-ag/ueber-uns-1` | 61 `/ueber-uns/sonnentuch-ag#c331` | alter Redirect, Ziel wie die alte Seite |
| `/news-und-stellen` | 59 `/ueber-uns/wir-suchen` | alter Redirect, Ziel wie die alte Seite |
| `/news-und-stellen/stelleninserate` | 59 `/ueber-uns/wir-suchen` | alter Redirect, Ziel wie die alte Seite |
| `/news-und-stellen/stelleninserate/produktionsmitarbeiter` | 59 `/ueber-uns/wir-suchen` | alter Redirect, Ziel wie die alte Seite |
| `/news-und-stellen/news/getrieberoller` | 31 `/produkte/fenster-fassade/rollos/getrieberoller` | alter Redirect, live Shortcut auf das Produkt |
| `/news-und-stellen/news/motorroller` | 32 `/produkte/fenster-fassade/rollos/motorroller` | alter Redirect, live Shortcut auf das Produkt |
| `/news-und-stellen/news/releva` | 15 `/produkte/terrasse-balkon/gelenkarmmarkisen/releva` | alter Redirect, live Shortcut auf das Produkt |
| `/news-und-stellen/news/neue-kollektion` | 92 `/inspiration/stoffkollektionen#c374` | alter Redirect, live Shortcut auf Sonnacryl |
| `/news-und-stellen/news/matic-impulsschweissanlage` | 64 `/ueber-uns/sonnentuch-ag/news` | alter Redirect, Vorschlag: alte News, nicht übernommen |
| `/news-und-stellen/news/rocca-300400` | 64 `/ueber-uns/sonnentuch-ag/news` | alter Redirect, Vorschlag: alte News, nicht übernommen |
| `/produkte-und-informationen/bedienungsanleitung-fuer-endverbraucher` | 49 `/service/infocenter/gebrauchs-pflegehinweise` | alter Redirect, Ziel wie die alte Seite |
| `/produkte-und-informationen/kassettenmarkisen/rocca-300-1` | 11 `/produkte/terrasse-balkon/gelenkarmmarkisen/calmina-250` | alter Redirect, Ziel wie die alte Seite |
| `/produkte/stoffe-und-dessins/stoffgenerator/` | 46 `/service/stoffgenerator` | alter Redirect, Ziel wie die alte Seite |

### Danach prüfen

- [ ] Redirects: Jede alte URL aus der Tabelle unter Redirects antwortet mit 301 auf die neue Seite
  (`curl -s -o /dev/null -w '%{http_code} %{redirect_url}' https://www.sonnentuch.ch/kontakt`).
- [ ] Upgrade-Wizards gelaufen: `vendor/bin/typo3 upgrade:list` zeigt `sonnentuchInternArea` und
  `sonnentuchNoIndexPages` nicht mehr.
- [ ] Sitemap: `curl -s https://www.sonnentuch.ch/sitemap-type/pages/sitemap.xml | grep -E 'intern|fachhaendlerbereich|suche|seite-nicht-gefunden'`
  liefert nichts.
- [ ] `/intern`, `/fachhaendlerbereich`, `/suche` und die 404-Seite haben
  `<meta name="robots" content="noindex,follow">`.
- [ ] Suche: Nach dem Indexieren (`vendor/bin/typo3 ke_search:indexing`) findet die Suche keine dieser vier Seiten.
- [ ] Interner Bereich: Ein Benutzer aus «Interne Benutzer» kann sich auf `/intern` anmelden und danach die Downloads
  im Fachhändlerbereich sehen. Ein Fachhändler kann sich auf `/intern` nicht anmelden.
- [ ] `curl -I https://www.sonnentuch.ch/fileadmin/standorte/fachhaendler.xml` → 403.
- [ ] `fileadmin/standorte/kunden.xml` von der alten Website (`_standorte/data/kunden.xml`) kopiert,
  `curl -I https://www.sonnentuch.ch/fileadmin/standorte/kunden.xml` → 403.
- [ ] Google Maps: Referrer des Schlüssels `sonnentuch.googleMaps.apiKey` lassen `www.sonnentuch.ch/*` zu. Auf `/intern`
  zeigt die Kundenkarte als interner Benutzer Pins und Liste, die Browser-Konsole meldet keinen Google-Fehler.
- [ ] Element «Kundenkarte» auf `/intern` angelegt, Zugriff «Intern».
- [ ] Die Scheduler-Tasks sind im Scheduler-Modul ohne Fehler gelaufen.
