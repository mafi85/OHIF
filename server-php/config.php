<?php
/**
 * Zentrale Konfiguration für die PACS-Such-API.
 *
 * Dieses Verzeichnis ist bewusst eigenständig gehalten (kein Bezug zu den
 * OHIF-JS-Build-Tools), damit es später 1:1 in ein eigenes Repository
 * kopiert werden kann.
 *
 * Vor dem produktiven Einsatz unbedingt anpassen:
 *  - DB-Zugangsdaten
 *  - Storage-Pfade (müssen vom Apache/PHP-Prozess lesbar sein)
 *  - CORS_ALLOWED_ORIGIN auf die tatsächliche OHIF-URL setzen
 */

// Herkunft, von der die OHIF-SPA die API aufrufen darf.
// Beispiel: 'http://localhost' oder 'http://pacs.klinik.local'
const CORS_ALLOWED_ORIGIN = 'http://localhost';

// Zwei Datenquellen, wie im PacsDBBrowser (de.in.pacs.db.qx.QXDatabase / de.in.pacs.db.or.ORdicomDB).
const PACS_SOURCES = [
    'qx' => [
        'label' => 'QXLinkDB',
        // SQL Server DSN für PDO_SQLSRV. Server/DB-Name anpassen.
        'dsn' => 'sqlsrv:Server=localhost;Database=QXLinkDB',
        'user' => 'sa',
        'password' => 'CHANGE_ME',
        // Ein oder mehrere Wurzelverzeichnisse, unter denen die Studien-Ordner
        // liegen (entspricht den <Storage url="..."/>-Einträgen der pdbbConfig.xml).
        // Der erste existierende Pfad gewinnt.
        'storageRoots' => [
            'C:\\PACS\\QXDatabase',
        ],
    ],
    'or' => [
        'label' => 'ORdicomDB',
        'dsn' => 'sqlsrv:Server=localhost;Database=ORdicomDB',
        'user' => 'sa',
        'password' => 'CHANGE_ME',
        'storageRoots' => [
            'C:\\PACS\\dicomDB',
        ],
    ],
];
