# PACS-Such-API (PHP, für XAMPP)

Eigenständiges PHP-Backend, das QXLinkDB und ORdicomDB (beide Microsoft SQL Server)
durchsucht und die zugehörigen DICOM-Dateien vom lokalen Dateisystem des
XAMPP-Servers ausliefert. Wird von der OHIF-Extension `@ohif/extension-pacs-search`
(`extensions/pacs-search`) als Datenquelle verwendet.

Dieses Verzeichnis ist bewusst unabhängig vom restlichen OHIF-Build gehalten
und kann jederzeit unverändert in ein eigenes Repository kopiert werden.

## Voraussetzungen

- XAMPP mit PHP 8.x auf Windows
- Microsoft ODBC Driver for SQL Server (`msodbcsql`)
- PHP-Erweiterungen `pdo_sqlsrv` und `sqlsrv` (Download: Microsoft Drivers for
  PHP for SQL Server). Nach dem Kopieren der `.dll`-Dateien nach
  `C:\xampp\php\ext` in `C:\xampp\php\php.ini` aktivieren:

  ```ini
  extension=php_pdo_sqlsrv_8.2_ts_x64.dll
  extension=php_sqlsrv_8.2_ts_x64.dll
  ```

  (Dateinamen an die konkrete PHP-Version/Thread-Safety anpassen.) Danach
  Apache neu starten und mit `phpinfo()` prüfen, dass beide Extensions geladen
  sind.

## Installation

1. Diesen Ordner nach `C:\xampp\htdocs\dicom-api` kopieren.
2. `config.php` anpassen:
   - `dsn`, `user`, `password` für beide Datenbanken (QXLinkDB, ORdicomDB)
   - `storageRoots`: Verzeichnis(se), unter denen die Studien-Ordner liegen
     (muss vom Apache-Prozess lesbar sein)
   - `CORS_ALLOWED_ORIGIN`: URL, unter der die OHIF-SPA erreichbar ist
3. Testen:
   - `http://localhost/dicom-api/search.php?source=or&q=test`
   - `http://localhost/dicom-api/search.php?source=qx&q=test`

## Endpunkte

| Endpoint | Parameter | Beschreibung |
|---|---|---|
| `search.php` | `source` (qx\|or, required), `q`, `patientId`, `patientName`, `dateFrom`, `dateTo`, `modality` | Studien-Suche, liefert JSON-Array |
| `study-files.php` | `source`, `studyKey` (required) | Listet die DICOM-Dateinamen einer Studie |
| `image.php` | `source`, `studyKey`, `file` (required) | Streamt eine einzelne DICOM-Datei roh (`Content-Type: application/dicom`) |

`studyKey` ist der Wert aus dem `studyKey`-Feld der `search.php`-Antwort
(bei ORdicomDB die `AutoIncrement`-ID, bei QXLinkDB der `FolderPath`).

## Sicherheitshinweise

- Diese API hat aktuell **keine Authentifizierung**. Vor produktivem Einsatz
  unbedingt eine Zugriffskontrolle ergänzen (z. B. HTTP Basic Auth via Apache,
  oder ein Token-Check in `lib.php`/`sendCorsHeaders()`).
- `image.php` validiert Dateinamen ausschließlich gegen die serverseitig
  berechnete, gefilterte Verzeichnisliste der jeweiligen Studie - dadurch ist
  kein Path-Traversal über den `file`-Parameter möglich.
- Die DB-Zugangsdaten liegen aktuell im Klartext in `config.php`. Für einen
  produktiven Einsatz ggf. über Umgebungsvariablen injizieren.
