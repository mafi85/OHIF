# Installationsanleitung: OHIF Viewer + PACS-Suche auf XAMPP

Diese Anleitung beschreibt die komplette Installation dieses Repos auf einem
Windows-Server mit XAMPP: den OHIF-Viewer-Build über Apache ausliefern und ihn
mit der PACS-Such-API (`server-php/`, Extension `extensions/pacs-search`) an
QXLinkDB/ORdicomDB (Microsoft SQL Server) anbinden.

Sie ist so geschrieben, dass sie ohne den bisherigen Gesprächsverlauf
nachvollziehbar ist — für den Fall, dass die Umsetzung auf einer anderen
Maschine/Session fortgesetzt wird.

## Überblick über die relevanten Repo-Teile

```
OHIF/
├── extensions/pacs-search/   OHIF-Extension: DataSource, die gegen server-php/ sucht
├── server-php/               PHP-API (QXLinkDB/ORdicomDB-Suche + Dateiauslieferung)
├── platform/app/public/config/xampp-pacs.js   OHIF-Konfiguration für dieses Setup
├── platform/app/pluginConfig.json             registriert die Extension im Build
└── XAMPP_DEPLOYMENT.md       diese Datei
```

Architektur: OHIF ist eine reine Browser-SPA und kann nicht selbst SQL Server
ansprechen. Deshalb liefert Apache/PHP (`server-php/`) eine kleine JSON-API,
die die beiden Datenbanken abfragt und die DICOM-Dateien vom Server-Dateisystem
streamt; die OHIF-Extension ruft diese API vom Browser aus auf.

```
Browser (OHIF SPA)  →  Apache/PHP (server-php/*.php)  →  MSSQL (QXLinkDB / ORdicomDB)
                                                       →  Dateisystem (.dcm-Dateien)
```

---

## 1. Voraussetzungen auf dem Zielsystem

| Komponente | Zweck | Hinweis |
|---|---|---|
| Windows Server | Zielsystem | XAMPP + Zugriff auf die DICOM-Ordner |
| [XAMPP](https://www.apachefriends.org/) | Apache + PHP 8.x | Aktuelle Version installieren |
| Microsoft ODBC Driver for SQL Server (`msodbcsql`) | DB-Zugriff aus PHP | [Microsoft-Download](https://learn.microsoft.com/sql/connect/odbc/download-odbc-driver-for-sql-server) |
| Microsoft Drivers for PHP for SQL Server (`pdo_sqlsrv`, `sqlsrv`) | DB-Zugriff aus PHP | [Microsoft-Download](https://learn.microsoft.com/sql/connect/php/download-drivers-php-sql-server); Version passend zur installierten PHP-Version (X.Y) und Thread-Safety (TS/NTS) von XAMPP wählen |
| [Node.js](https://nodejs.org/) >= 24 | zum Bauen des OHIF-Viewers | nur auf der **Build-Maschine** nötig, nicht zwingend auf dem XAMPP-Server selbst |
| [pnpm](https://pnpm.io/) >= 11 | Paketmanager/Build-Tool | `npm i -g pnpm` nach Node-Installation |
| Netzwerkzugriff der Build-Maschine auf den SQL Server | nur zum Testen | optional, Haupttest läuft direkt auf dem XAMPP-Server |

> Die Build-Maschine (auf der `pnpm install` / `pnpm build` läuft) muss nicht
> der XAMPP-Server selbst sein — es reicht, den fertigen `dist`-Ordner
> anschließend auf den XAMPP-Server zu kopieren.

---

## 2. Repository auf das Zielsystem übertragen

```bash
git clone <repo-url> OHIF
cd OHIF
git checkout claude/ohif-xampp-dicom-search-73twlv
```

(Branch-/Repo-URL entsprechend anpassen, falls das Repo bereits lokal
vorliegt reicht ein `git pull`.)

---

## 3. PHP-Treiber für Microsoft SQL Server installieren

1. Mit `phpinfo()` (z. B. via `http://localhost/dashboard/phpinfo.php` oder
   eigenes Test-Script) die exakte PHP-Version und Thread-Safety (TS/NTS) von
   XAMPP ermitteln.
2. Passende `php_pdo_sqlsrv_*.dll` und `php_sqlsrv_*.dll` von Microsoft
   herunterladen und nach `C:\xampp\php\ext` kopieren.
3. In `C:\xampp\php\php.ini` ergänzen (Dateinamen an Schritt 2 anpassen):

   ```ini
   extension=php_pdo_sqlsrv_8.3_ts_x64.dll
   extension=php_sqlsrv_8.3_ts_x64.dll
   ```

4. Falls noch nicht vorhanden: "Microsoft ODBC Driver for SQL Server"
   separat installieren (die PHP-Treiber setzen ihn voraus).
5. Apache über das XAMPP Control Panel neu starten.
6. Verifizieren: `phpinfo()` aufrufen und prüfen, dass die Abschnitte
   `pdo_sqlsrv` und `sqlsrv` erscheinen.

---

## 4. PACS-Such-API (`server-php/`) einrichten

1. Ordner `server-php/` nach `C:\xampp\htdocs\dicom-api` kopieren (oder
   direkt dort per `git clone`/`git pull` halten).
2. `C:\xampp\htdocs\dicom-api\config.php` öffnen und anpassen:
   - `dsn`, `user`, `password` je Datenbank (`qx` = QXLinkDB, `or` = ORdicomDB)
   - `storageRoots`: Verzeichnis(se) mit den Studien-Ordnern, vom
     Apache-Prozess lesbar
   - `CORS_ALLOWED_ORIGIN`: URL, unter der der OHIF-Viewer später erreichbar
     ist (z. B. `http://localhost` oder `http://pacs.klinik.local`)
3. Testen (Browser oder `curl`):

   ```
   http://localhost/dicom-api/search.php?source=or&q=
   http://localhost/dicom-api/search.php?source=qx&q=
   ```

   Beide sollten ein JSON-Array liefern (leer, falls kein Treffer, oder eine
   Fehlermeldung mit Klartext-Hinweis bei DB-Verbindungsproblemen).

Details, Endpunkt-Referenz und Sicherheitshinweise: siehe
[`server-php/README.md`](./server-php/README.md).

---

## 5. OHIF-Viewer bauen

Auf der Build-Maschine, im Repo-Root:

```bash
pnpm install --frozen-lockfile
APP_CONFIG=config/xampp-pacs.js pnpm build
```

Der fertige Build liegt danach in `platform/app/dist`.

Vor dem Build ggf. `platform/app/public/config/xampp-pacs.js` anpassen:
- `apiRoot` in beiden `dataSources`-Einträgen auf die tatsächliche URL von
  Schritt 4 setzen (z. B. `http://pacs.klinik.local/dicom-api`, falls nicht
  `localhost`).

---

## 6. Viewer-Build unter Apache/XAMPP ausliefern

1. Inhalt von `platform/app/dist` nach `C:\xampp\htdocs\ohif-viewer` kopieren.
2. `mod_rewrite` aktivieren: in `C:\xampp\apache\conf\httpd.conf` die Zeile

   ```apache
   LoadModule rewrite_module modules/mod_rewrite.so
   ```

   einkommentieren (falls noch nicht aktiv) und Apache neu starten.
3. Datei `C:\xampp\htdocs\ohif-viewer\.htaccess` anlegen (SPA-Routing, damit
   tief verlinkte URLs wie `/viewer?StudyInstanceUIDs=...` funktionieren):

   ```apache
   RewriteEngine On
   RewriteBase /ohif-viewer/
   RewriteCond %{REQUEST_FILENAME} !-f
   RewriteCond %{REQUEST_FILENAME} !-d
   RewriteRule . /ohif-viewer/index.html [L]
   ```

4. Falls der Viewer **nicht** im Apache-Root, sondern unter einem Unterpfad
   wie `/ohif-viewer/` läuft: in `platform/app/public/config/xampp-pacs.js`
   `routerBasename: '/ohif-viewer'` setzen und mit Schritt 5 neu bauen.

---

## 7. End-to-End-Test

1. `http://localhost/ohif-viewer/` öffnen.
2. In der Studienliste die Datenquelle wechseln zwischen "ORdicomDB (PACS)"
   und "QXLinkDB (PACS)" (Datenquellen-Umschalter der StudyList, alternativ
   über die URL-Parameter `?datasources=pacs-or` bzw. `?datasources=pacs-qx`).
3. Nach einem bekannten Patienten/einer bekannten Studie suchen.
4. Studie öffnen — die DICOM-Bilder sollten im Viewer erscheinen.

Bei Problemen: Browser-Konsole (Netzwerk-Tab) prüfen, ob `search.php`,
`study-files.php`, `image.php` erfolgreich (Status 200) antworten, und die
PHP-Fehlerlogs von Apache (`C:\xampp\apache\logs\error.log`) kontrollieren.

---

## 8. Troubleshooting

| Symptom | Wahrscheinliche Ursache |
|---|---|
| `search.php` liefert HTTP 502 / "Database connection failed" | DSN/Zugangsdaten in `config.php` falsch, oder `pdo_sqlsrv` nicht geladen (Schritt 3) |
| CORS-Fehler in der Browser-Konsole | `CORS_ALLOWED_ORIGIN` in `config.php` stimmt nicht mit der tatsächlichen Viewer-URL überein |
| Studie erscheint in der Suche, aber Viewer bleibt leer | `storageRoots` in `config.php` zeigt nicht auf den richtigen Ordner, oder Datei-/Ordner-Namensschema weicht vom erwarteten Muster ab (siehe unten) |
| `image.php` liefert 404 "File not found for this study" | Dateifilter in `lib.php::listDicomFiles()` passt nicht zur echten Namenskonvention (ORdicomDB: `*.dcm`; QXLinkDB: `i*.dcm`) |
| Tief verlinkte URLs (Reload im Viewer) zeigen 404 | `.htaccess`-SPA-Routing (Schritt 6.3) fehlt oder `mod_rewrite` nicht aktiv |

---

## Bekannte offene Punkte

- Die Umsetzung wurde anhand des mitgelieferten PacsDBBrowser-Java-Quellcodes
  (`de.in.pacs.db.qx.QXDatabase`, `de.in.pacs.db.or.ORdicomDB`) entworfen,
  aber **noch nicht gegen eine echte QXLinkDB-/ORdicomDB-Instanz getestet**.
  Vor dem produktiven Einsatz unbedingt verifizieren:
  - Datumsformat von `STUDYDATE` (ORdicomDB, erwartet `YYYYMMDD`) und
    `StudyDttm` (QXLinkDB, erwartet `YYYY-MM-DD[ HH:mm:ss]` oder `YYYYMMDD` —
    ggf. `normalizeDate()` in
    `extensions/pacs-search/src/PacsSearchDataSource/index.ts` anpassen)
  - tatsächliche Ordner-/Dateinamenskonventionen gegen `server-php/lib.php`
- Keine Authentifizierung auf der PHP-API — vor Produktivbetrieb ergänzen
  (siehe `server-php/README.md`).
- `pnpm install`/`pnpm build` wurden während der Entwicklung dieses Setups
  nicht in der Entwicklungsumgebung ausgeführt (Node/pnpm-Version dort zu
  alt) — Build und Extension sollten auf dem Zielsystem als erstes verifiziert
  werden (`pnpm install --frozen-lockfile && pnpm build`).
