# OHIF auf XAMPP betreiben

Kurzanleitung, um den OHIF-Viewer-Build über Apache/XAMPP auszuliefern und mit
der PACS-Such-Erweiterung (`server-php/`, `extensions/pacs-search`) zu
verbinden.

## 1. Voraussetzungen

- XAMPP (Apache + PHP 8.x) auf dem Windows-Server
- Node.js >=24 und pnpm >=11 zum Bauen des Viewers (auf einer Build-Maschine,
  nicht zwingend auf dem XAMPP-Server selbst)
- Microsoft ODBC Driver for SQL Server + PDO_SQLSRV/SQLSRV-PHP-Extensions
  (siehe `server-php/README.md`)

## 2. OHIF bauen

```bash
pnpm install --frozen-lockfile
APP_CONFIG=config/xampp-pacs.js pnpm build
```

Der Build landet in `platform/app/dist`.

## 3. Apache konfigurieren

1. `platform/app/dist` Inhalt nach `C:\xampp\htdocs\ohif-viewer` kopieren.
2. `mod_rewrite` in `httpd.conf` aktivieren (`LoadModule rewrite_module ...`
   auskommentieren).
3. In `C:\xampp\htdocs\ohif-viewer\.htaccess` SPA-Routing einrichten:

   ```apache
   RewriteEngine On
   RewriteBase /ohif-viewer/
   RewriteCond %{REQUEST_FILENAME} !-f
   RewriteCond %{REQUEST_FILENAME} !-d
   RewriteRule . /ohif-viewer/index.html [L]
   ```

4. Falls der Viewer nicht im Apache-Root liegt, `routerBasename:
   '/ohif-viewer'` in `platform/app/public/config/xampp-pacs.js` setzen und
   neu bauen.

## 4. PACS-API deployen

Siehe [`server-php/README.md`](./server-php/README.md) für die Installation
unter `C:\xampp\htdocs\dicom-api` inklusive DB-Treiber und Konfiguration.

## 5. Testen

1. `http://localhost/dicom-api/search.php?source=or&q=` sollte JSON liefern.
2. `http://localhost/ohif-viewer/` öffnen, Datenquelle "ORdicomDB (PACS)" bzw.
   "QXLinkDB (PACS)" wählen, Studie suchen und öffnen.

## Offene Punkte / nächste Schritte

- Diese Umsetzung wurde anhand des mitgelieferten PacsDBBrowser-Quellcodes
  (`de.in.pacs.db.qx.QXDatabase`, `de.in.pacs.db.or.ORdicomDB`) entworfen,
  aber **nicht gegen eine echte QXLinkDB/ORdicomDB-Instanz getestet** (die
  hochgeladenen `.bak`-Dateien sind SQL-Server-Backups, die sich in dieser
  Umgebung nicht einspielen ließen). Vor dem produktiven Einsatz unbedingt
  gegen die echte Datenbank/Verzeichnisstruktur verifizieren, insbesondere:
  - Datumsformat von `STUDYDATE` (ORdicomDB) und `StudyDttm` (QXLinkDB)
  - tatsächliche Inhalte von `storageRoots` in `server-php/config.php`
- Kein Authentifizierungsschutz auf der PHP-API (siehe Sicherheitshinweise in
  `server-php/README.md`).
- `pnpm install`/Build konnte in dieser Sandbox nicht ausgeführt werden
  (Node/pnpm-Version zu alt) - die Extension wurde daher nicht per `tsc`/Build
  gegenverifiziert, nur durch Code-Review gegen bestehende OHIF-Muster
  (`DicomLocalDataSource`, `platform/app/src/routes/Local`).
