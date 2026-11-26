# Downloadcenter – Analyse und Plan

Quelle: Live-Installation `sonnentuch-old-2` (TYPO3 11.5, Composer, Server-Verzeichnis `typo3c/`, geklont
2026-11-25), Dump vom 2026-11-25, in die lokale DB `legacy` importiert. `sonnentuch-old` ist eine veraltete Kopie
aus `/httpdocs` (Stand ca. Februar 2026) und wird nicht mehr verwendet.

Pfade in diesem Dokument: Webroot = `public/`, Extensions unter `packages/` (`sonnentuch_downloads`, `siteconfig`).

## 1. Kurzfassung

Das alte «Download Center» ist **keine echte Extension**, sondern eine leere Extbase-Hülle
(`typo3conf/ext/sonnentuch_downloads`), die nur einen Ordnerpfad ins HTML schreibt. Die eigentliche Arbeit
machen **freistehende PHP-Skripte** im Webroot (`/_downloadmanager/*.php`, `/download.php`), die per jQuery-AJAX
nachgeladen werden, direkt das Dateisystem lesen und HTML zusammensetzen. Je nach Ordnername gibt es vier
verschiedene Darstellungen.

Das Prinzip «Redaktion legt Dateien in Ordner, die Website zeigt sie automatisch» ist richtig und soll bleiben.
Die Umsetzung ist unsicher (mehrere kritische Lücken, siehe 3.1), der Login schützt die Dateien nicht, und die
Statistik liegt öffentlich lesbar im `fileadmin`.

**Plan:** Ein Content Block mit Ordner-Auswahl, der über FAL rendert (kein AJAX, kein Skript im Webroot).
`fileadmin/downloads/` bleibt der Pflegeort, wird aber für Direktaufrufe gesperrt; alle Downloads laufen über
eine Route, die für den Downloadcenter den Login prüft und jeden Download in der Datenbank zählt.

## 2. Ist-Zustand

### 2.1 Bausteine

| Teil | Ort | Was es tut |
|---|---|---|
| Plugin `sonnentuchdownloads_sonnentuchdownloads` | `typo3conf/ext/sonnentuch_downloads` | FlexForm mit **einer Datei** (sys_file_reference). Der Controller nimmt deren **Elternordner** und gibt `<div class="downloadmanager" data="/fileadmin/…">…loading…</div>` aus. Mit `select_key = datei` (Feld «Layout/Key» im Element) wird stattdessen der Pfad der Datei selbst ausgegeben. Model, Repository, Tabelle `tx_sonnentuchdownloads_domain_model_download` sind Extension-Builder-Reste ohne Funktion. |
| `custom.js` | `ext/siteconfig/Resources/Public/js/custom.js:64` | Lädt per `$.load('/_downloadmanager/downloadcollection.php?data=…')` das HTML nach, baut Akkordeons (`.sectiontitle` → `.sectioncontainer`) und schickt bei jedem Klick auf eine Datei `GET /_downloadmanager/stats.php?d=<pfad>`. |
| `downloadcollection.php` | `/_downloadmanager/` | Entscheidet anhand des Pfads, welche Darstellung (2.2). Liest Ordner mit `dir()`/`glob()`, gibt HTML aus. |
| `downloadcenter.php` | `/_downloadmanager/` | Rekursiver Ordnerbaum (Darstellung A/B). |
| `stats.php` | `/_downloadmanager/` | Hängt eine Zeile an `fileadmin/downloads/STATISTIKEN/downloadstatistic_JJJJ_MM.csv` an (Username, Name, Datei, Datum, IP). |
| `class.t3.php` | `/_downloadmanager/` | Eigene mysqli-Verbindung mit **fest eingetragenen Zugangsdaten**, liest den FE-User über das Session-Cookie. |
| `download.php` | Webroot | Erzwingt Download einer beliebigen Datei per `?file=`. |
| CSS | `ext/siteconfig/Resources/Public/sass/style-downloadcenter.css` | 240 Zeilen Styling. |
| Rewrites | `public/.htaccess` (Block «MIRKO») | Kurz-URLs `/bf.zip`, `/transportschaden.zip`, `/etpl.pdf`, `/pl.pdf` → `fileadmin/downloads/6_KUNDENDOKUMENTE/…`; jede URL auf `…R.pdf` → `download.php?file=…`. |
| CSP | `public/fileadmin/.htaccess` (Core-Vorlage) | Setzt für alles ausser PDF/SVG `script-src 'none'` – blockiert damit die 3D-Viewer (3.2). |

### 2.2 Die vier Darstellungen

Gesteuert allein über den Ordnerpfad der ausgewählten Datei:

| | Bedingung | Darstellung | Einsätze* |
|---|---|---|---|
| **A Ordnerbaum** | Pfad enthält `_DOWNLOADCENTER` oder `_AUSSCHREIBUNGSTEXTE` | Kompletter Baum, jeder Unterordner ein Akkordeon (beliebig tief), Dateien natürlich sortiert, mit Grösse in MB und Endung. Ordnerpräfix `NN_` wird abgeschnitten. | 2 (Downloadcenter, Ausschreibungstexte) |
| **B Einzeldatei** | wie A, aber `select_key = datei` | Ein einzelner Link auf genau diese Datei. | 18 (Ausschreibungstext auf Produktseiten) |
| **C Technische Zeichnungen** | Pfad enthält `5_DRAWS` | Dateien werden nach Basisname gruppiert (`Z 9201-00046_Lero IV.pdf/.dwg/.dxf/.png/ 3d.html`). Pro Gruppe: PNG-Vorschau (Klick = gross), Buttons PDF / DWG / DXF / 3D. Titel = Teil nach dem ersten `_`. Liegt die gewählte Datei eine Ebene tiefer (z.B. `5_DRAWS/Lero/Lero I_10.0901`), werden alle Geschwisterordner als Akkordeon gezeigt (Titel = Teil vor dem `_`, also «Lero I», «Lero II» …). | 24 |
| **D PDF-Liste** | alles andere (`2_PRODUKTE`, `1_HOMEPAGE`) | Nur **PDFs** des Ordners, rekursiv. Titel = Dateiname ohne Endung, Teil vor dem ersten `_` entfernt. Unterordner → Akkordeons. Die Produktordner enthalten auch Galerie-Bilder, deshalb der PDF-Filter. | 50 |

\* tt_content-Zeilen auf nicht gelöschten Seiten, insgesamt 94, davon 13 versteckt.

### 2.3 Einsatzorte (legacy DB)

- **Downloadcenter** (Seite 5, Slug `/login`): Plugin mit `fe_group = -2` («bei jedem Login anzeigen»). Daneben DCE-Elemente «Kein Zugang zum Download-Center» (`-1`) / «Willkommen im Download-Center» (`-2`). Login über `felogin` auf Seite 73 «Loginbox». Details in 2.6.
- **Ausschreibungstexte** (Seite 104): öffentlicher Ordnerbaum `10_AUSSCHREIBUNGSTEXTE` (19 RTF).
- **Produktseiten**: meist drei Plugins pro Produkt – «Downloads» (D), «Technische Zeichnungen» (C), «Ausschreibungstext» (B).
- **Firma / Stellen / AGB / Corona**: einzelne PDF-Listen (D).

Abfrage, um die Liste neu zu erzeugen: siehe Anhang.

### 2.4 Dateien

`fileadmin/downloads/` (Stand Live), **5.9 GB, 1289 Dateien** ohne `STATISTIKEN` und Systemdateien
(42 `.DS_Store`, 1 `.htaccess`):

| Ordner | Dateien | Grösse | genutzt von |
|---|---|---|---|
| `3_DOWNLOADCENTER` | 390 | 2.9 GB | A (Login-Bereich), 9 Hauptordner: Preisliste 1 · Einzelteilpreisliste 1 · Stoffe/Kollektionen/Korbmarkisen 25 · Bestellformulare 43 · Prospekte 32 · Produktebilder 234 · Montageanleitungen und Infos 49 · Transportschadenformular 2 · Logo 3 |
| `5_DRAWS` | 508 | 2.2 GB | C: png 165, pdf 90, dwg 87, dxf 87, html 77 (3D-Viewer, davon 2 leere Platzhalter), 2 SolidWorks-Dateien (`.sldasm`, `.slddrw`, ohne Button → nicht sichtbar) |
| `2_PRODUKTE` | 284 | 490 MB | D (gemischt mit Galeriebildern, siehe 2.8) |
| `1_HOMEPAGE` | 74 | 245 MB | D, Bilder in Inhalten (2.8) |
| `10_AUSSCHREIBUNGSTEXTE` | 19 | 632 KB | A, B |
| `STATISTIKEN` | 128 CSV | 12 MB | Statistik 2016-05 bis 2026-11 |
| `4_GALERIEN` | 9 | 5 MB | nicht vom Plugin; 5 Bilder in Inhalten/Seiten-Medien (2.8) |
| `6_KUNDENDOKUMENTE` | 4 | 78 MB | nur über die Kurz-URLs (2.1); `/transportschaden.zip` ist auf der AGB-Seite verlinkt, die anderen drei vermutlich extern (Mails, Drucksachen) |
| `7_EXTRANET` | 1 | 8 KB | nur ein `index.html` (+ `.htaccess` mit PHP-Handler) → weglassen |

Ordner und Dateinamen tragen Bedeutung (`NN_`-Präfix = Sortierung, `Name_Artikelnr` bei Zeichnungen).
Die Redaktion pflegt also über die Ordnerstruktur – das ist der Teil, den wir erhalten müssen.

### 2.5 Login und Statistik

- 535 FE-User, 297 davon im letzten Jahr eingeloggt, letzter Login heute. Gruppen: «Sonnentuch Users», «Sonnentuch Fachhändlersuche».
- 2025: 8413 Statistikzeilen, 4720 davon mit Username (der Rest sind öffentliche Downloads ohne Login).

### 2.6 Login-Bereich `/login` im Detail

- Seite 5 «Downloadcenter» hat **keine Unterseiten** und ist selbst nicht geschützt. Zugriff wird nur pro Element
  über `fe_group` gesteuert:

  | Spalte | ohne Login (`-1`) | mit Login (`-2`) |
  |---|---|---|
  | 3 Banner | Banner Images (uid 66) | Banner Images (uid 67) |
  | 4 Titel | «Kein Zugang zum Download-Center» (uid 19) | «Willkommen im Download-Center» (uid 20) |
  | 5 Spaltentitel | – | «Dokumente-Download» (uid 27) |
  | 0 Inhalt | – | Plugin Ordnerbaum `3_DOWNLOADCENTER` (uid 75) |

- **Das Login-Formular steht nicht im Inhalt**, sondern ersetzt per TypoScript die Breadcrumb-Leiste
  (`siteconfig/…/menu/breadcrumb.ts`, Bedingung `[5 in tree.rootLineIds]` → rendert tt_content 24 von der
  Speicherseite 73). Template `siteconfig/Resources/Private/Templates/Login/Login.html`: nur Benutzername,
  Passwort, Anmelden; **kein «Passwort vergessen»**, kein «angemeldet bleiben»; nach Login/Logout/Fehler zurück auf Seite 5.
- FE-User liegen im Ordner 71 «Website Users». Es wird **keine Gruppe geprüft**: jeder eingeloggte User sieht alles.
  534 User in Gruppe 1 «Sonnentuch Users», 1 User zusätzlich in Gruppe 2.
- Passwörter: 397 argon2i, 80 pbkdf2 (laufen in v14), 12 phpass (`$P$`, v14-Unterstützung prüfen) und
  **46 im Klartext** gespeichert (im Backend gesetzt ohne Hashing). Die Klartext-User müssen beim Import
  gehasht oder zurückgesetzt werden.
- **Zweiter Login-Bereich `/extern`** (Seite 129): gleiches Muster mit Login-Element 603, nach Login → Seite 129.
  Inhalt: HTML-Element «Fachhändlersuche» nur für Gruppe 2, ein `<iframe src="/_standorte/index.php">`.
  Gehört nicht zum Downloadcenter, muss aber beim Login-Konzept mitbedacht werden (5.8).
  `/_standorte/` ist live bereits überarbeitet: öffentlich nur noch Fachhändler, die Kundenkarte liegt unter
  `/intern/` hinter HTTP-Basic-Auth, die Rohdaten (`_standorte/data/`) sind per `.htaccess` gesperrt.

### 2.7 Abgleich mit der Live-Site (2026-11-25)

- Der Klon `sonnentuch-old-2` entspricht dem, was www.sonnentuch.ch ausliefert: 9 Hauptordner im
  Downloadcenter mit denselben Dateizahlen, Preisliste 2026, `07_MONTAGEANLEITUNGEN …`.
- **Code live = Analyse**: `download.php`, `stats.php`, `__downloadcollection.php` sind identisch mit der alten
  Kopie; `downloadcenter.php` und `downloadcollection.php` haben nur zusätzlich das `download`-Attribut an den
  Links; `class.t3.php` unterscheidet sich nur in Kommentaren. Controller, FlexForm, Template, Login-Template
  und Breadcrumb-TypoScript sind bis auf Formatierung und v11-Syntax gleich. Die Befunde in 3.1 (1–7) gelten live.
- `custom.js` live = alte Kopie (nur Formatierung, `escape` → `encodeURIComponent`).
- Bestätigt: `NN_`-Präfix bleibt bei einstelligen Nummern stehen (`1_Sonnacryl …`), Dateinamen werden mit Endung angezeigt.
- **Bug**: Ein globales Skript schreibt jeden Link mit «Stoffgenerator» im Text auf die Stoffgenerator-Seite um.
  Dadurch lassen sich die beiden `Info_Stoffgenerator.pdf` im Downloadcenter nicht herunterladen.
- Produktseite Lero bestätigt die Darstellungen: «Downloads» (D, 1 PDF), «Technische Zeichnungen» (C,
  Akkordeon Lero I–IV, je Zeichnung Vorschau + Buttons pdf/dwg/dxf, 3D-Ansichten als eigene Einträge mit Button «3d»),
  «Ausschreibungstext» (B, 1 RTF). Die Blöcke 2 und 3 sind per JS eingeklappt (`custom.js`, `frame-default` Index 1/2).

### 2.8 Dateien aus `downloads/` als Bilder in Inhalten

`downloads/` ist nicht nur Download-Ablage. In der legacy DB zeigen ausserhalb des Plugins 308
FAL-Referenzen auf Dateien darin, vor allem Galerie- und Kopfbilder:

| Ordner | `tt_content` images/image | `pages` media |
|---|---|---|
| `2_PRODUKTE` | 219 | 39 |
| `1_HOMEPAGE` | 30 | 13 |
| `4_GALERIEN` | 4 | 2 |
| `10_AUSSCHREIBUNGSTEXTE` | 1 | – |

Die Redaktion arbeitet bewusst mit diesen Bildern in `downloads/`, sie werden nicht kopiert. Deshalb bleiben
Web-Bilder direkt abrufbar, ausser im Login-Bereich (4.2, Entscheidung 5.1).

## 3. Probleme

### 3.1 Sicherheit (betrifft die **laufende** Live-Site)

1. **`/download.php?file=…` liest jede Datei**, die PHP lesen kann – z.B. `typo3conf/LocalConfiguration.php` mit DB-Passwort und encryptionKey. Kritisch.
   Zusätzlich leitet die Rewrite-Regel `^(.*)R\.pdf` jede URL auf `…R.pdf` an `download.php` weiter.
2. **SQL-Injection ohne Login**: `downloadcollection.php` übergibt das Cookie `fe_typo_user` ungeprüft an `t3_UserFromCookie()`, das es in den SQL-String klebt.
3. **Path Traversal**: `?data=` wird an `DOCUMENT_ROOT` gehängt, `..` ist erlaubt → Verzeichnislisten beliebiger Ordner.
4. **DB-Zugangsdaten im Klartext** in `/_downloadmanager/class.t3.php` (im Webroot).
5. **Kein echter Zugriffsschutz**: der Login blendet nur das Element ein. `downloadcollection.php?data=/fileadmin/downloads/3_DOWNLOADCENTER/` liefert die komplette Liste ohne Login, alle Dateien sind per Direkt-URL abrufbar.
6. **Statistik öffentlich**: `/fileadmin/downloads/STATISTIKEN/*.csv` enthält Usernamen, Namen und IP-Adressen seit 2016 und ist per URL abrufbar (DSG/DSGVO). `stats.php` nimmt beliebige Werte entgegen (CSV-Injection, Datei wächst unkontrolliert).
7. XSS über Datei-/Ordnernamen und Parameter (alles unescaped), `eval()` im Code.
8. ~~`/_standorte/` ist nicht geschützt~~ – betraf nur die alte Kopie. Live ist das behoben (2.6): Kundendaten
   nur unter `/intern/` mit Basic-Auth, `data/` gesperrt (geprüft: `kunden.xml` → 403).

→ Unabhängig vom Relaunch: `download.php`, `/_downloadmanager/` und die `…R.pdf`-Regel auf der Live-Site sperren
und das DB-Passwort wechseln. `sym.php` (bricht sofort mit «DEAKTIVIERT» ab) kann bei der Gelegenheit weg.

### 3.2 Funktion

- Inhalte kommen per AJAX → für Suchmaschinen und `ke_search` unsichtbar, «…loading…» ohne JS.
- Plugin ist `non-cacheable`, jeder Seitenaufruf liest das Dateisystem.
- Ordnerauswahl über «irgendeine Datei im Ordner wählen» – wird die Datei gelöscht/umbenannt, ist das Element kaputt (2 Fälle in der DB mit gelöschter Referenz). Der Modus hängt am Ordnernamen und am versteckten Feld `select_key`.
- `target="_blank"` für `… R.pdf` wirkt nie (Argumente von `stristr` vertauscht).
- `NN_`-Präfix wird nur bei zweistelligen Nummern entfernt (`1_MONTAGE…` bleibt stehen).
- `.DS_Store` (42 Stück) und andere Systemdateien landen in Darstellung A in der Liste.
- **3D-Viewer funktionieren live nicht**: `fileadmin/.htaccess` schickt für `.html` `script-src 'none'`
  (geprüft am Rocca-400-Viewer), der eDrawings-Viewer besteht aber aus Inline-Skripten.
- Statistik zählt nur Klicks mit JS, nicht den Download selbst.

### 3.3 Wartbarkeit

- Zwei fast identische Skripte (`downloadcollection.php`, `__downloadcollection.php`), toter Extension-Builder-Code, globale Variablen per `${"artno_".$md5}`.
- Logik in drei Orten verteilt (Extension, Webroot-Skripte, Site-JS).

## 4. Zielbild

### 4.1 Ein Content Block «Ordner-Downloads»

> **Später zusammengeführt (2026-11-26):** «Ordner-Downloads» ist im Element «Downloads» aufgegangen. Eine Gruppe
> zeigt Dateien oder einen Ordner; mit dem Schalter «Ohne eigenen Eintrag» erscheint ihr Inhalt direkt, die
> Unterordner werden zu den obersten Einträgen (Downloadcenter, Ausschreibungstexte). Die 12 Elemente wurden
> umgewandelt (Links und Struktur vorher/nachher identisch), die alten Spalten heissen jetzt `zzz_deleted_…`.
> Was unten zu «Ordner-Downloads» steht, gilt für diese Ordner-Gruppen.

Alles rund um Downloads liegt in der eigenen Extension **`download`** (`packages/download`, `variabel/download`,
Namespace `Variabel\Download`): Route, ViewHelper, Namensregel und die Content Blocks «Ordner-Downloads»
(`variabel/folder-downloads`) und «Downloads» (`variabel/downloads`, aus dem Sitepackage umgezogen).

- Feld **Ordner** (`type: Folder`, ein Ordner) statt «irgendeine Datei».
- Feld **Darstellung** (Select): `list` (Dateiliste, Unterordner als Akkordeon) / `drawings` (technische
  Zeichnungen, 4.4). Ersetzt die Pfad-Magie. Bei `drawings` ist das Feld Dateitypen ausgeblendet.
- Feld **Dateitypen** (Text, Default `pdf`): Filter für die gemischten Produktordner. Leer = alle Dateien.
- Rendering serverseitig über FAL (`Folder::getSubfolders()` / `getFiles()`), Unterordner rekursiv.
  Gecacht mit kurzer Lebensdauer (15 Minuten), damit per SFTP hochgeladene Dateien nach der Indexierung (4.5) erscheinen.
- Darstellung im bestehenden Design: das Akkordeon (`details[data-accordion]`) und die Dateizeilen aus
  `variabel_downloads` übernommen; die Dateizeile ist ein gemeinsames Partial (`Download/File`) der Extension,
  registriert über ihr Site Set `variabel/download`.
- Anzeigename (`DownloadName`): Datei-Titel aus den Metadaten, sonst Name ohne Sortierpräfix
  (1–2 Ziffern mit `_` oder Leerzeichen, ein Grossbuchstabe mit `_`) und `_` → Leerzeichen. Gilt für Dateien und
  Ordner. Die alte Regel «alles vor dem ersten `_` weg» zerstörte Namen wie `TYP_S` oder `Columbus_B92`.
- Reihenfolge wie live: Dateien natürlich (`natsort`), Ordner Zeichen für Zeichen, Grossbuchstaben zuerst
  (über alle 193 Ordner gegen den alten Code geprüft: keine Abweichung).
- Systemdateien (`.*`, `Thumbs.db`) ausblenden.
- Alle Links zeigen auf die Download-Route (4.2), nie direkt auf `/fileadmin/downloads/…`.

Darstellung B (Einzeldatei, Ausschreibungstext auf Produktseiten): der vorhandene Content Block
`variabel_downloads` mit einer Datei, Link ebenfalls über die Route.

Produktseiten nutzen den Ordner-Modus wie bisher (Entscheidung 5.2): Block «Downloads» = Produktordner mit
Filter `pdf`, Block «Technische Zeichnungen» = Zeichnungsordner im Modus `drawings`.

### 4.2 Zugriffsschutz und Download-Route

Die Redaktion pflegt weiter alles im normalen `fileadmin` (Dateiliste oder SFTP). Geschützt wird über den Webserver:

- **Direktaufrufe in `fileadmin/downloads/` sperren, ausser Web-Bilder** (versioniert; der Live-Server läuft mit
  Apache, beim Deployment prüfen, dass `AllowOverride` die Regeln zulässt). Die Dateiliste im Backend funktioniert weiter, sie liest über PHP.
  - Die Regeln stehen in der versionierten `public/.htaccess` (bei den Core-Sperren), nicht in `fileadmin`:
    dort könnte ein SFTP-Abgleich sie unbemerkt löschen. Pfade und Endungen gross/klein egal.
  - `downloads/`: alles gesperrt ausser `jpg|jpeg|png|gif|webp|svg`.
    Grund: Galerie- und Kopfbilder in Inhalten zeigen direkt auf diese Dateien (2.8), ebenso die PNG-Vorschauen
    der Zeichnungen. `tif`/`eps` sind keine Web-Bilder und bleiben gesperrt.
  - `downloads/3_DOWNLOADCENTER/`: **alles** gesperrt, auch Bilder (`06_PRODUKTEBILDER` ist Login-Inhalt).
  - Lokal (ddev, Apache + PHP-FPM) fehlt in allen PHP-Antworten der `Content-Length`-Header, auch ohne TYPO3.
    Beim Deployment auf dem Live-Server mit `curl -I` auf eine Download-URL prüfen.
  - Download-Links in den Listen zeigen auch bei Bildern auf die Route, damit sie gezählt werden.
- **Download-Route** (PSR-15-Middleware in der Extension `download`, z.B. `/download/{fileUid}/{dateiname}`):
  1. Datei per UID laden, prüfen, dass sie unter `fileadmin/downloads/` liegt (sonst 404).
  2. Liegt sie unter `3_DOWNLOADCENTER/`: eingeloggter FE-User nötig, sonst 303 auf die Login-Seite (Site-Setting
     `download.loginPage`). Die Prüfung kommt vor allem anderen, auch vor der 3D-Ansicht.
  3. Statistik-Zeile schreiben (4.3).
  4. Datei streamen (`Content-Disposition: attachment`, ausser bei 3D-HTML, 4.4), mit korrektem
     `Content-Type` und `Content-Length`; Caching-Header: privat für geschützte Dateien.
- Lesbarer Dateiname in der URL nur für Nutzer und Suchmaschinen, massgebend ist die UID.
- Die vier Kurz-URLs auf `6_KUNDENDOKUMENTE` (`/bf.zip`, `/transportschaden.zip`, `/etpl.pdf`, `/pl.pdf`) bleiben
  öffentlich erreichbar, als Redirect auf die Route (Schritt 11).
- **Alte Datei-URLs** (Schritt 11): `public/.htaccess` gibt `/fileadmin/downloads/…` (ausser den öffentlichen
  Bildern) an TYPO3 statt 403; die Route löst den Pfad auf und leitet mit 301 auf `/download/{uid}/{name}` um
  (dort gilt die Login-Prüfung). Unbekannte Pfade und `..` → 404. Die Kurz-URLs leiten in der `.htaccess` per 301
  auf ihren alten Pfad (also zwei Sprünge bis zur Datei). Die `…R.pdf`-Regel entfällt.
- `/login` → Fachhändlerbereich als Eintrag im Redirect-Modul (Ziel `t3://page?uid=65`, übersteht Umbenennen);
  liegt nur in der DB.
- Lokal (macOS-Mount, Gross-/Kleinschreibung egal) findet die Route auch `…Prospekt.PDF` und legt dafür einen
  zweiten `sys_file`-Eintrag an; auf dem Linux-Server gibt es dort 404.
- Login über Core-`felogin` auf der Seite «Fachhändlerbereich» (`/fachhaendlerbereich`), mit «Passwort vergessen» (5.8):
  ausgeloggt das Formular, eingeloggt Begrüssung und Abmelden, darunter der Downloadcenter (Schritt 7).
  Templates im Sitepackage (`Templates/Felogin/`), Mails von noreply@sonnentuch.ch.
- FE-User und -Gruppen im Ordner «Website-Benutzer», übernommen mit `sonnentuch:legacy:import-fe-users --pid=<Ordner>`
  (gleiche uids, nur in leere Tabellen, Klartext-Passwörter werden mit argon2i gehasht; phpass und pbkdf2 laufen
  in v14 und werden beim nächsten Login auf argon2i umgestellt). Beim Go-live gegen den frischen Dump wiederholen.
- Weiterhin keine Gruppenprüfung (alle eingeloggten User dürfen alles, wie bisher). Die Gruppe ist trotzdem
  im Log, falls das später nötig wird.

### 4.3 Statistik

- Tabelle `tx_download_log` (Extension `download`): Zeit, Datei-UID, Pfad zum Zeitpunkt des Downloads, FE-User-UID
  (oder 0), Seite als Pfad aus dem `Referer` (nur vom eigenen Host, sonst leer). **Alle** Downloads, öffentliche
  und geschützte (Entscheidung 5.4); `HEAD`-Anfragen und Weiterleitungen auf den Login zählen nicht.
- Keine IP-Adresse.
- Auswertung: CSV-Export per Konsolenbefehl `download:export --from=JJJJ-MM-TT --to=JJJJ-MM-TT > datei.csv`
  (Spalten wie die alten Monatsdateien: Datum; Datei; Username; Benutzer; Firma; Seite – UTF-8 mit BOM für Excel),
  Im Backend-Modul **Medien › Download-Statistik**: Liste der Downloads (neueste zuerst, 50 pro Seite) mit Zeitraum
  und Suche (Datei, Seite, Username, Name, Firma); «CSV herunterladen» exportiert genau diese Auswahl;
  für Redakteure über die Modul-Berechtigung ihrer Backend-Gruppe freischalten.
- **Aufbewahrung 1 Jahr**, gelöst über den Core-Scheduler-Task «Tabellen-Müllabfuhr» (Table garbage collection):
  Tabelle in `Configuration/TCA/Overrides/tx_scheduler_task.php` mit `dateField: crdate` und `expirePeriod: 365`
  registriert (v14: `taskOptions` im TCA statt `SC_OPTIONS`). Die Tage lassen sich im Scheduler-Backend am Task
  ändern, eigener Code ist nicht nötig. Task täglich 04:30; er liegt nur in der DB und muss beim Go-live angelegt werden.
- Die alten CSVs (2016–2026) werden nicht übernommen, sondern dem Kunden übergeben/archiviert.

### 4.4 Technische Zeichnungen und 3D

- Modus `drawings`: Gruppierung nach Basisname (`Z 9201-00046_Lero IV.{pdf,dwg,dxf,png}`), PNG als Vorschau
  (Klick → Lightbox), Buttons für die vorhandenen Formate. Unterordner (Lero I–IV) als Akkordeon.
  Gestaltung leite ich aus dem bestehenden Downloads-Akkordeon ab (5.3).
  - Regeln wie live: nur Dateien mit `_` gehören zu einer Zeichnung (blendet die `index.html`-Platzhalter aus),
    Titel = Teil nach dem ersten `_`, Ordnertitel = Teil vor dem ersten `_`, sortiert nach dem angezeigten Namen.
  - Gegen das alte Skript über alle 25 Ordner in `5_DRAWS` geprüft. Bewusste Abweichungen: Endungen in
    Grossbuchstaben (`.DWG`, `.DXF`, `.PDF`, 10 Dateien) bekommen ihren Button, live fehlte er; `… 3D.html` heisst
    wie `… 3d.html` mit «3D» im Titel (Kettzug), live wurde das «3D» abgeschnitten.
  - `WKS_10.1603/Z 9201-00025-Wandklappschirm.*` hat kein `_` und fehlt deshalb, wie live. Umbenennen in
    `Z 9201-00025_Wandklappschirm.*` zeigt die Zeichnung.
- **3D-Ansichten** (`… 3d.html`, eDrawings-Export, eigenständige HTML-Dateien bis 53 MB mit Inline-Skripten):
  - Öffnen in einer **Lightbox mit iframe**, statt im neuen Tab.
  - Ausgeliefert über die Download-Route mit `Content-Disposition: inline`, eigener, gelockerter CSP nur für
    diese Antwort (Inline-Skripte des Viewers) und `sandbox="allow-scripts"` am iframe, damit der Viewer nicht auf die Seite zugreift.
    Die CSP enthält selbst `sandbox allow-scripts`, so bleibt der Viewer auch beim direkten Öffnen der Route abgeschottet.
  - Das `… 3d.png` ist die Vorschau des 3D-Eintrags.
  - Leere Platzhalter (`5_DRAWS/Lerotec/index.html`, `5_DRAWS/Fara/index.html`) nicht anzeigen.

### 4.5 Upload per SFTP und Backend

- Scheduler-Task «Dateiindex aktualisieren» (Core, `FileStorageIndexingTask`) alle 15 Minuten. Er indexiert
  den ganzen Speicher `fileadmin` (ein Ordner lässt sich nicht wählen), dauert aber nur rund 1 s. Neue Dateien
  bekommen einen `sys_file`-Eintrag (das macht FAL auch selbst beim Auflisten des Ordners), gelöschte werden als
  «missing» markiert (die Route liefert dann 404); dafür ist der Task nötig.
  Der Task liegt nur in der DB und muss beim Go-live angelegt werden.
- Seiten mit einem Ordner-Element werden höchstens 15 Minuten gecacht (`FolderDownloadsViewHelper`,
  `restrictMaximumLifetime(900)`), andere Seiten behalten die normale Cache-Dauer. Eine neue Datei erscheint
  also spätestens nach rund 30 Minuten ohne Cache leeren.

### 4.6 Inhalte (Schritt 10)

- **Produktseiten** bekommen wie in Figma (`fara.html`) **ein** Element «Downloads» nach «Technische Daten», mit
  den Gruppen der alten Plugins: «Prospekt» (bzw. «Prospekte»/«Dokumente», wenn der Ordner mehr als Prospekte
  enthält; Ordner wie D, nur PDF), «Technische Zeichnungen» (Ordner `5_DRAWS/<Produkt>/`, Unterordner wie
  «Lero I» als verschachteltes Akkordeon) und «Ausschreibungstext» (die eine RTF als Dateireferenz).
  Eine Gruppe kann dafür Dateien **oder** einen Ordner zeigen (Darstellung wie «Ordner-Downloads»);
  ein Ordner ohne passende Dateien blendet seine Gruppe aus (Getrieberoller: Ordner zurzeit leer).
- **Andere Seiten** bekommen je ein Element «Downloads» mit einer Ordner-Gruppe ohne eigenen Eintrag.
- Fara und Lerotec zeigen neu ihre Zeichnungen (Fara I–IV …): alt war nur der leere Platzhalter gewählt.
- Import per `sonnentuch:legacy:import-downloads` (läuft nur einmal, `--dry-run` zeigt die Liste). Zuordnung
  mit dem Kunden geklärt (2026-11-26): Stoff-Seiten gestrichen, Firmen-PDFs auf Sonnentuch AG / Überzeugung &
  Qualität / Chronik, Stelleninserat auf «Wir suchen», Bedienungsanleitung auf «Gebrauchs- & Pflegehinweise».
  Ergebnis: Anhang «Übernahme der Plugins».
- Die Elemente liegen nur in der DB und werden mit ihr deployt.

## 5. Entscheidungen (geklärt 2026-11-25)

| # | Frage | Entscheidung |
|---|---|---|
| 5.1 | Downloadcenter echt schützen? | **Ja**, Pflege bleibt im `fileadmin`; Direktaufrufe auf `fileadmin/downloads/` werden gesperrt, **ausser Web-Bilder** (die Redaktion nutzt sie in Inhalten, kein Kopieren); in `3_DOWNLOADCENTER` alles gesperrt. Auslieferung nur über die Route, Login nur für `3_DOWNLOADCENTER` (4.2). |
| 5.2 | Produktseiten: Dateien wählen oder Ordner? | **Ordner automatisch** wie bisher, mit Feld Dateitypen (Default `pdf`). |
| 5.3 | Technische Zeichnungen | **Beibehalten**, Gestaltung aus dem bestehenden Design ableiten (kein Figma). |
| 5.4 | Statistik | **DB-Log für alle Downloads**, ohne IP, CSV-Export; alte CSVs archivieren. |
| 5.5 | Upload-Weg | **SFTP und Backend** → Indexierungs-Task (4.5). |
| 5.6 | Ordnerstruktur | **1:1 aus `sonnentuch-old-2`** (= Live), ohne Systemdateien, `STATISTIKEN` und `7_EXTRANET`. `4_GALERIEN` und `6_KUNDENDOKUMENTE` werden noch verwendet (2.4, 2.8). |
| 5.7 | 3D-HTML | **Übernehmen**, in einer Lightbox, ausgeliefert über die Route (4.4). |
| 5.8 | Login | **Eigene Seite mit Core-`felogin` inkl. «Passwort vergessen»**, `/login` als URL/Redirect. `/extern` (Fachhändlersuche) wird **später separat umgebaut**, nicht Teil dieses Plans. |
| 5.9 | 46 Klartext-Passwörter | **Beim Import mit argon2 hashen.** phpass-Hashes (12) auf v14-Unterstützung prüfen; falls nicht unterstützt, lassen sie sich nicht umrechnen → diese User setzen ihr Passwort per «Passwort vergessen» neu. |

## 6. Umsetzung

Schritte jeweils einzeln committen. «Fertig» heisst: die Prüfung in der Spalte rechts ist gelaufen.

| # | Schritt | Prüfung |
|---|---|---|
| 1 | Dateien aus `sonnentuch-old-2/public/fileadmin/downloads` übernehmen: 1:1 ohne `STATISTIKEN`, `7_EXTRANET` und Systemdateien, per Script (rsync mit Excludes), danach Dateiindex aktualisieren. Die 9 Beispieldateien, die heute direkt in `downloads/` liegen (`fara-*.pdf` …, nicht referenziert), entfernen. Die Dateien kommen nicht ins Git (5.9 GB). | 1288 Dateien, je Ordner gleich viele wie in 2.4; `sys_file` enthält alle |
| 2 | Sperrregeln in `public/.htaccess` (4.2) + Download-Middleware (ohne Login-Prüfung, ohne Log) | Direktaufruf PDF/DWG/HTML → 403; Galeriebild in `2_PRODUKTE` (auch `.JPG`) → 200; Bild in `3_DOWNLOADCENTER/06_PRODUKTEBILDER` → 403; über die Route → Datei mit richtigem Typ/Grösse; UID ausserhalb von `downloads/` → 404 |
| 3 | Content Block «Ordner-Downloads», Modus `list` mit Dateitypen-Filter und Anzeigename-Regeln | Ausschreibungstexte zeigen dieselben Dateien wie live; Produktordner Lero zeigt nur das PDF; Test für die Namensregeln (`1_Sonnacryl`, `07_MONTAGE…`, `Z 9201-00046_Lero IV`) |
| 4 | Modus `drawings` mit Vorschau-Lightbox und Format-Buttons | Lero (I–IV), Rocca 400, Comfort inhaltlich gleich wie live |
| 5 | 3D-Viewer in Lightbox über die Route mit eigener CSP | Rocca 400 3D lädt und lässt sich drehen; Direktaufruf der HTML → 403; Platzhalter-`index.html` erscheinen nicht |
| 6 | `felogin` installieren, Login-Seite mit «Passwort vergessen», FE-User/-Gruppen aus `legacy` importieren (Klartext-Passwörter hashen) | Login mit einem argon2-, einem pbkdf2- und einem vormals Klartext-User klappt; «Passwort vergessen» schickt Mail (Mailpit) |
| 7 | Login-Prüfung in der Route für `3_DOWNLOADCENTER`, Downloadcenter-Seite mit Element | Ohne Login: Datei-URL → Login-Seite, Liste nicht sichtbar; mit Login: Liste und Download |
| 8 | Statistik-Tabelle, Schreiben in der Route, Export-Befehl, Tabelle für die Core-Müllabfuhr registrieren (365 Tage) und Task anlegen | Je ein öffentlicher und ein geschützter Download erzeugen eine Zeile mit richtiger User-UID; Export enthält beide; eine Zeile mit `crdate` vor 366 Tagen ist nach einem Task-Lauf weg, eine von gestern nicht |
| 9 | Indexierungs-Task + Cache-Lebensdauer | Datei per SFTP (bzw. `cp` im Container) ablegen → erscheint nach Task-Lauf ohne Cache leeren |
| 10 | Inhalte anlegen: Produktseiten (Downloads, Zeichnungen, Ausschreibungstext), Firmenseiten, Downloadcenter, Ausschreibungstexte – per Import aus `legacy` (Seitenmapping aus `sonnentuch:legacy:analyze`) oder von Hand | Für jede der 81 sichtbaren Plugin-Zeilen (Anhang) gibt es ein Gegenstück oder eine bewusste Streichung (Liste) |
| 11 | Redirects: alte Datei-URLs `/fileadmin/downloads/…` → Route (Middleware kann Pfad → UID auflösen), die vier Kurz-URLs (4.2) → Route, `/login` → Downloadcenter-Seite. Die `…R.pdf`-Regel wird nicht übernommen. | Stichprobe der meistgeladenen Dateien aus der Statistik 2025; `/transportschaden.zip` lädt |
| 12 | Aufräumen: kein Verweis mehr auf `_downloadmanager`, `download.php`, `sonnentuch_downloads` im neuen Projekt | `grep` leer |

**Schritt 12 erledigt (2026-11-26):** `grep` nach `_downloadmanager`, `download.php`, `sonnentuch_downloads` und der
`R.pdf`-Regel findet nur noch diesen Plan (Beschreibung der alten Lösung) und `sonnentuch:legacy:import-downloads`
(liest die alten Plugins aus `legacy`). Beide bleiben bewusst: der Plan als Doku, die Import-Befehle bis zum Go-live
(Wiederholung gegen den frischen Dump). Kein `_downloadmanager/`, kein `download.php` im Webroot; in der neuen DB keine
Verweise in Inhalten, TypoScript, TSconfig oder Redirects.

**Migration:** Die neue Seite ist ein Neuaufbau, die Plugin-Zeilen gibt es in der neuen DB nicht. Ein
TYPO3-Upgrade-Wizard ist deshalb nicht nötig; die Übernahme aus `legacy` (Schritt 10) ist ein einmaliger Import.

## 7. Offene Punkte

| # | Punkt |
|---|---|
| 7.1 | ~~Bilder aus `downloads/` in Inhalten~~ – geklärt: nicht kopieren, Web-Bilder bleiben ausserhalb von `3_DOWNLOADCENTER` direkt abrufbar (5.1). |
| 7.2 | ~~Webserver~~ – geklärt: Apache, `.htaccess` (4.2). |
| 7.3 | ~~`/extern`~~ – geklärt: Fachhändlersuche wird später separat umgebaut. |
| 7.4 | ~~Aufbewahrung Statistik~~ – geklärt: 1 Jahr, im Scheduler-Task einstellbar (4.3). |

Keine offenen Punkte mehr.

## Anhang: Abfrage Plugin-Einsätze

```sql
-- ddev mysql legacy
SELECT c.uid, c.pid, p.title, c.header, c.select_key, c.fe_group, c.hidden, f.identifier
FROM tt_content c
JOIN pages p ON p.uid = c.pid AND p.deleted = 0
LEFT JOIN sys_file_reference r
  ON r.uid = ExtractValue(c.pi_flexform, '//field[@index="settings.directory"]/value')
LEFT JOIN sys_file f ON f.uid = r.uid_local
WHERE c.list_type LIKE 'sonnentuchdownloads%' AND c.deleted = 0
ORDER BY c.pid, c.sorting;
```

## Anhang: Übernahme der Plugins (Schritt 10)

Ausgabe von `sonnentuch:legacy:import-downloads --dry-run`: 94 Plugins, davon 81 sichtbar. 65 → Produkt-Downloads,
10 → Ordner-Downloads (heute: «Downloads» mit Ordner-Gruppe ohne eigenen Eintrag), 2 schon vorhanden, 1 doppelt, 3 gestrichen (Stoffe), 13 versteckt.

| Alt uid | Alte Seite | Titel | Neu |
|---|---|---|---|
| 75 | Downloadcenter |  | schon vorhanden: Downloadcenter auf Fachhändlerbereich (65) |
| 389 | Beschriftungen | Downloads | gestrichen: Stoff-Seiten gibt es neu nicht |
| 423 | Kettzugroller | Technische Zeichnungen (für Fachpersonen) | gestrichen: auf der alten Seite versteckt |
| 390 | Kettzugroller | Downloads | gestrichen: auf der alten Seite versteckt |
| 395 | SONNFLEX Vertikallamellen | Downloads | gestrichen: auf der alten Seite versteckt |
| 400 | Plissée | Downloads | gestrichen: auf der alten Seite versteckt |
| 274 | Somfy | Downloads | Ordner-Downloads auf Seite 41: /downloads/2_PRODUKTE/7_Antriebe und Steuerungen/SOMFY/ |
| 421 | Somfy | Anschlussschemata (für Fachpersonen) | gestrichen: auf der alten Seite versteckt |
| 278 | Somfy io-Homecontrol® | Downloads | Ordner-Downloads auf Seite 42: /downloads/2_PRODUKTE/7_Antriebe und Steuerungen/SOMFYIO/ |
| 313 | Elero | Downloads | Ordner-Downloads auf Seite 43: /downloads/2_PRODUKTE/7_Antriebe und Steuerungen/ELERO/ |
| 482 | Typ F | Ausschreibungstext | gestrichen: auf der alten Seite versteckt |
| 242 | Outdoorvorhänge | Downloads | gestrichen: auf der alten Seite versteckt |
| 372 | Sonnacryl | Downloads | gestrichen: Stoff-Seiten gibt es neu nicht |
| 377 | Sonnplus | Downloads | gestrichen: Stoff-Seiten gibt es neu nicht |
| 383 | UV-Schutz | Downloads | gestrichen: auf der alten Seite versteckt |
| 625 | Über uns | Downloads | Ordner-Downloads auf Seite 61: /downloads/1_HOMEPAGE/2_Firma/3_Ueber uns/ |
| 648 | Kontakt und Anfahrt | Download Anfahrt beide Standorte | Ordner-Downloads auf Seite 61: /downloads/1_HOMEPAGE/2_Firma/1_Kontakt und Anfahrt/ |
| 454 | Fertigung | Downloads | Ordner-Downloads auf Seite 62: /downloads/1_HOMEPAGE/2_Firma/2_Fertigung/ |
| 649 | Chronik | Downloads | Ordner-Downloads auf Seite 63: /downloads/1_HOMEPAGE/2_Firma/2_Fertigung/ |
| 463 | Ausschreibungstexte |  | schon vorhanden: Ausschreibungstexte auf Service › Infocenter › Downloads (50) |
| 511 | Näherin Industrie oder Konfektion | Inserat Download | gestrichen: auf der alten Seite versteckt |
| 520 | Sachbearbeiter m/w 80-100% | Inserat Download | gestrichen: auf der alten Seite versteckt |
| 524 | Maschinenführer oder Maschinenmechaniker | Inserat Download | gestrichen: auf der alten Seite versteckt |
| 551 | AGB | Downloads | Ordner-Downloads auf Seite 75: /downloads/1_HOMEPAGE/4_Metanavigation/4_DisclaimerAGB/ |
| 557 | Handwerker/Allrounder m/w 80–100% | Inserat Download | gestrichen: auf der alten Seite versteckt |
| 563 | Aktuelle Infos Covid-19 | Downloads | gestrichen: auf der alten Seite versteckt |
| 579 | Betriebsmitarbeiter 80–100% | Inserat Download | Ordner-Downloads auf Seite 59: /downloads/1_HOMEPAGE/3_NewsStellen/Stelle Produktionsmitarbeiter/ |
| 585 | Bitte lesen | Downloads | Ordner-Downloads auf Seite 49: /downloads/2_PRODUKTE/5_Stoffe Dessins Zubehoer/Bedienungsanleitung/ |
| 644 | Made in St.Gallen | Downloads | gleicher Ordner wie «Über uns», schon auf Sonnentuch AG (61) |
| 43 | Comfort | Downloads | Downloads auf Seite 7, Gruppe «Prospekt»: /downloads/2_PRODUKTE/1_Gelenkarmmarkisen/COMFORT/ |
| 40 | Comfort | Technische Zeichnungen | Downloads auf Seite 7, Gruppe «Technische Zeichnungen»: /downloads/5_DRAWS/Comfort_10.0501/ |
| 456 | Comfort | Ausschreibungstext | Downloads auf Seite 7, Gruppe «Ausschreibungstext»: /downloads/10_AUSSCHREIBUNGSTEXTE/02 GELENKARMMARKISEN MIT TRAGROHR/Comfort_Ausschreibung.rtf |
| 103 | Varietta | Downloads | Downloads auf Seite 9, Gruppe «Prospekt»: /downloads/2_PRODUKTE/1_Gelenkarmmarkisen/VARIETTA/ |
| 104 | Varietta | Technische Zeichnungen | Downloads auf Seite 9, Gruppe «Technische Zeichnungen»: /downloads/5_DRAWS/Varietta_10.0503/ |
| 468 | Varietta | Ausschreibungstext | Downloads auf Seite 9, Gruppe «Ausschreibungstext»: /downloads/10_AUSSCHREIBUNGSTEXTE/02 GELENKARMMARKISEN MIT TRAGROHR/Varietta_Ausschreibung.rtf |
| 122 | Excellino | Downloads | Downloads auf Seite 14, Gruppe «Prospekt»: /downloads/2_PRODUKTE/2_Huelsen-Kassettenmarkisen/EXCELLINO/ |
| 123 | Excellino | Technische Zeichnungen | Downloads auf Seite 14, Gruppe «Technische Zeichnungen»: /downloads/5_DRAWS/Excellino_10.0700/ |
| 474 | Excellino | Ausschreibungstext | Downloads auf Seite 14, Gruppe «Ausschreibungstext»: /downloads/10_AUSSCHREIBUNGSTEXTE/03 KASSETTEN- UND HUELSENMARKISEN/Excellino_Ausschreibung.rtf |
| 161 | Fara | Downloads | Downloads auf Seite 23, Gruppe «Prospekt»: /downloads/2_PRODUKTE/3_Fassadenmarkisen/FARA/ |
| 162 | Fara | Technische Zeichnungen | Downloads auf Seite 23, Gruppe «Technische Zeichnungen»: /downloads/5_DRAWS/Fara/ |
| 477 | Fara | Ausschreibungstext | Downloads auf Seite 23, Gruppe «Ausschreibungstext»: /downloads/10_AUSSCHREIBUNGSTEXTE/04 FASSADENMARKISEN/Fara_Ausschreibung.rtf |
| 172 | Lero | Downloads | Downloads auf Seite 24, Gruppe «Prospekt»: /downloads/2_PRODUKTE/3_Fassadenmarkisen/LERO/ |
| 173 | Lero | Technische Zeichnungen | Downloads auf Seite 24, Gruppe «Technische Zeichnungen»: /downloads/5_DRAWS/Lero/ |
| 478 | Lero | Ausschreibungstext | Downloads auf Seite 24, Gruppe «Ausschreibungstext»: /downloads/10_AUSSCHREIBUNGSTEXTE/04 FASSADENMARKISEN/Lero_Ausschreibung.rtf |
| 175 | Lero Zip 130 II | Downloads | Downloads auf Seite 25, Gruppe «Prospekt»: /downloads/2_PRODUKTE/3_Fassadenmarkisen/LERO_ZIP/ |
| 176 | Lero Zip 130 II | Technische Zeichnungen | Downloads auf Seite 25, Gruppe «Technische Zeichnungen»: /downloads/5_DRAWS/Lero Zip 130_10.0907/ |
| 479 | Lero Zip 130 II | Ausschreibungstext | Downloads auf Seite 25, Gruppe «Ausschreibungstext»: /downloads/10_AUSSCHREIBUNGSTEXTE/04 FASSADENMARKISEN/Lero_Zip_130_II_Ausschreibung.rtf |
| 45 | Lerotec | DOWNLOADS | Downloads auf Seite 26, Gruppe «Prospekt»: /downloads/2_PRODUKTE/3_Fassadenmarkisen/LEROTEC/ |
| 47 | Lerotec | Technische Zeichnungen | Downloads auf Seite 26, Gruppe «Technische Zeichnungen»: /downloads/5_DRAWS/Lerotec/ |
| 480 | Lerotec | Ausschreibungstext | Downloads auf Seite 26, Gruppe «Ausschreibungstext»: /downloads/10_AUSSCHREIBUNGSTEXTE/04 FASSADENMARKISEN/Lerotec_Ausschreibung.rtf |
| 48 | Typ S | Downloads | Downloads auf Seite 27, Gruppe «Prospekt»: /downloads/2_PRODUKTE/3_Fassadenmarkisen/TYP S/ |
| 49 | Typ S | Technische Zeichnungen | Downloads auf Seite 27, Gruppe «Technische Zeichnungen»: /downloads/5_DRAWS/Typ S/ |
| 481 | Typ S | Ausschreibungstext | Downloads auf Seite 27, Gruppe «Ausschreibungstext»: /downloads/10_AUSSCHREIBUNGSTEXTE/04 FASSADENMARKISEN/Typ_S_Ausschreibung.rtf |
| 52 | Typ F | Downloads | Downloads auf Seite 28, Gruppe «Prospekt»: /downloads/2_PRODUKTE/3_Fassadenmarkisen/TYP F/ |
| 53 | Typ F | Technische Zeichnungen | Downloads auf Seite 28, Gruppe «Technische Zeichnungen»: /downloads/5_DRAWS/Typ F/ |
| 255 | Sonnara 2000 | Downloads | Downloads auf Seite 17, Gruppe «Prospekt»: /downloads/2_PRODUKTE/4_Wintergaerten und Terrassen/SONNARA 2000 Wintergartenmarkise/ |
| 256 | Sonnara 2000 | Technische Zeichnungen | Downloads auf Seite 17, Gruppe «Technische Zeichnungen»: /downloads/5_DRAWS/Sonn 2000_10.1402.1/ |
| 483 | Sonnara 2000 | Ausschreibungstext | Downloads auf Seite 17, Gruppe «Ausschreibungstext»: /downloads/10_AUSSCHREIBUNGSTEXTE/05 WINTERGARTEN - UND TERRASSEN/Sonnara_2000_Ausschreibung.rtf |
| 261 | Sonnara 2600 | Downloads | Downloads auf Seite 18, Gruppe «Prospekt»: /downloads/2_PRODUKTE/4_Wintergaerten und Terrassen/SONNARA 2600 Terrassenmarkise/ |
| 262 | Sonnara 2600 | Technische Zeichnungen | Downloads auf Seite 18, Gruppe «Technische Zeichnungen»: /downloads/5_DRAWS/Sonn 2600_10.1406/ |
| 484 | Sonnara 2600 | Ausschreibungstext | Downloads auf Seite 18, Gruppe «Ausschreibungstext»: /downloads/10_AUSSCHREIBUNGSTEXTE/05 WINTERGARTEN - UND TERRASSEN/Sonnara_2600_Ausschreibung.rtf |
| 240 | Sonn-Roll | Downloads | Downloads auf Seite 89, Gruppe «Prospekt»: /downloads/2_PRODUKTE/6_Spezialprodukte Schirme/SONN-ROLL Sicht- und Windwand/ |
| 241 | Sonn-Roll | Technische Zeichnungen | Downloads auf Seite 89, Gruppe «Technische Zeichnungen»: /downloads/5_DRAWS/Sonnroll_10.16002/ |
| 290 | Korbmarkisen | Downloads | Downloads auf Seite 85, Gruppe «Dokumente»: /downloads/2_PRODUKTE/6_Spezialprodukte Schirme/Korbmarkisen/ |
| 294 | Sonnenschirme | Downloads | Downloads auf Seite 90, Gruppe «Prospekte»: /downloads/2_PRODUKTE/6_Spezialprodukte Schirme/GLATZ Sonnenschirme/ |
| 298 | Wandklappschirm | Downloads | Downloads auf Seite 91, Gruppe «Prospekt»: /downloads/2_PRODUKTE/6_Spezialprodukte Schirme/WKS Wandklappschirme/ |
| 567 | Wandklappschirm | Technische Zeichnungen | Downloads auf Seite 91, Gruppe «Technische Zeichnungen»: /downloads/5_DRAWS/WKS_10.1603/ |
| 302 | Alu-Springrollo | Downloads | Downloads auf Seite 30, Gruppe «Dokumente»: /downloads/2_PRODUKTE/6_Spezialprodukte Schirme/Alu-Spring-Rollo/ |
| 303 | Alu-Springrollo | Technische Zeichnungen | Downloads auf Seite 30, Gruppe «Technische Zeichnungen»: /downloads/5_DRAWS/Alu-Spring_10.1001/ |
| 451 | Getrieberoller | Downloads | Downloads auf Seite 31, Gruppe «Dokumente»: /downloads/2_PRODUKTE/6_Spezialprodukte Schirme/Getrieberoller/ (zurzeit leer, ausgeblendet) |
| 564 | Getrieberoller | Technische Zeichnungen | Downloads auf Seite 31, Gruppe «Technische Zeichnungen»: /downloads/5_DRAWS/Getrieberoll_10.1003/ |
| 307 | Motorroller | Downloads | Downloads auf Seite 32, Gruppe «Dokumente»: /downloads/2_PRODUKTE/6_Spezialprodukte Schirme/Motorroller/ |
| 566 | Motorroller | Technische Zeichnungen | Downloads auf Seite 32, Gruppe «Technische Zeichnungen»: /downloads/5_DRAWS/Motorroller_10.1005/ |
| 105 | Normara | Downloads | Downloads auf Seite 5, Gruppe «Prospekt»: /downloads/2_PRODUKTE/1_Gelenkarmmarkisen/NORMARA/ |
| 106 | Normara | Technische Zeichnungen | Downloads auf Seite 5, Gruppe «Technische Zeichnungen»: /downloads/5_DRAWS/Normara_10.0401/ |
| 466 | Normara | Ausschreibungstext | Downloads auf Seite 5, Gruppe «Ausschreibungstext»: /downloads/10_AUSSCHREIBUNGSTEXTE/01 GELENKARMMARKISEN OHNE TRAGROHR/Normara_Ausschreibung.rtf |
| 107 | Comfort Duo (Sitzplatz) | Downloads | Downloads auf Seite 8, Gruppe «Prospekt»: /downloads/2_PRODUKTE/1_Gelenkarmmarkisen/COMFORT DUO/ |
| 108 | Comfort Duo (Sitzplatz) | Technische Zeichnungen | Downloads auf Seite 8, Gruppe «Technische Zeichnungen»: /downloads/5_DRAWS/Comfort DUO_10.0501/ |
| 465 | Comfort Duo (Sitzplatz) | Ausschreibungstext | Downloads auf Seite 8, Gruppe «Ausschreibungstext»: /downloads/10_AUSSCHREIBUNGSTEXTE/02 GELENKARMMARKISEN MIT TRAGROHR/Comfort_Duo_Ausschreibung.rtf |
| 440 | Rocca 300 | Downloads | Downloads auf Seite 12, Gruppe «Prospekt»: /downloads/2_PRODUKTE/2_Huelsen-Kassettenmarkisen/ROCCA 300/ |
| 442 | Rocca 300 | Technische Zeichnungen | Downloads auf Seite 12, Gruppe «Technische Zeichnungen»: /downloads/5_DRAWS/Rocca 300_10.0706/ |
| 470 | Rocca 300 | Ausschreibungstext | Downloads auf Seite 12, Gruppe «Ausschreibungstext»: /downloads/10_AUSSCHREIBUNGSTEXTE/03 KASSETTEN- UND HUELSENMARKISEN/Rocca_300_Ausschreibung.rtf |
| 441 | Rocca 400 | Downloads | Downloads auf Seite 13, Gruppe «Prospekt»: /downloads/2_PRODUKTE/2_Huelsen-Kassettenmarkisen/ROCCA 400/ |
| 444 | Rocca 400 | Technische Zeichnungen | Downloads auf Seite 13, Gruppe «Technische Zeichnungen»: /downloads/5_DRAWS/Rocca 400_10.0707/ |
| 471 | Rocca 400 | Ausschreibungstext | Downloads auf Seite 13, Gruppe «Ausschreibungstext»: /downloads/10_AUSSCHREIBUNGSTEXTE/03 KASSETTEN- UND HUELSENMARKISEN/Rocca_400_Ausschreibung.rtf |
| 572 | Releva | Downloads | Downloads auf Seite 15, Gruppe «Prospekt»: /downloads/2_PRODUKTE/2_Huelsen-Kassettenmarkisen/RELEVA/ |
| 571 | Releva | Technische Zeichnungen | Downloads auf Seite 15, Gruppe «Technische Zeichnungen»: /downloads/5_DRAWS/Releva_10.0602/ |
| 570 | Releva | Ausschreibungstext | Downloads auf Seite 15, Gruppe «Ausschreibungstext»: /downloads/10_AUSSCHREIBUNGSTEXTE/03 KASSETTEN- UND HUELSENMARKISEN/Releva_Ausschreibung.rtf |
| 614 | Wandara | Downloads | Downloads auf Seite 6, Gruppe «Prospekt»: /downloads/2_PRODUKTE/1_Gelenkarmmarkisen/WANDARA/ |
| 613 | Wandara | Technische Zeichnungen | Downloads auf Seite 6, Gruppe «Technische Zeichnungen»: /downloads/5_DRAWS/Wandara_10.0401/ |
| 612 | Wandara | Ausschreibungstext | Downloads auf Seite 6, Gruppe «Ausschreibungstext»: /downloads/10_AUSSCHREIBUNGSTEXTE/01 GELENKARMMARKISEN OHNE TRAGROHR/Wandara_Ausschreibung.rtf |
| 631 | Calmina 250 | Downloads | Downloads auf Seite 11, Gruppe «Prospekt»: /downloads/2_PRODUKTE/2_Huelsen-Kassettenmarkisen/CALMINA 250/ |
| 633 | Calmina 250 | Technische Zeichnungen | Downloads auf Seite 11, Gruppe «Technische Zeichnungen»: /downloads/5_DRAWS/Calmina 250_10.0703/ |
| 632 | Calmina 250 | Ausschreibungstext | Downloads auf Seite 11, Gruppe «Ausschreibungstext»: /downloads/10_AUSSCHREIBUNGSTEXTE/03 KASSETTEN- UND HUELSENMARKISEN/Calmina_250_Ausschreibung.rtf |
