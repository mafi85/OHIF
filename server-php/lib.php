<?php
/**
 * Gemeinsame Hilfsfunktionen für search.php / study-files.php / image.php.
 *
 * Die Pfad-Logik in resolveOrStudyPath()/resolveQxStudyPath() bildet exakt
 * den Algorithmus aus ORdicomDB.java#createPathForStudy() bzw.
 * QXDatabase.java#createPathForStudy() nach, damit dieselben Studien-Ordner
 * gefunden werden wie im PacsDBBrowser.
 */

require_once __DIR__ . '/config.php';

function sendCorsHeaders(): void
{
    header('Access-Control-Allow-Origin: ' . CORS_ALLOWED_ORIGIN);
    header('Access-Control-Allow-Methods: GET, OPTIONS');
    header('Access-Control-Allow-Headers: Content-Type');
    if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
        http_response_code(204);
        exit;
    }
}

function jsonResponse($data, int $status = 200): void
{
    http_response_code($status);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

function jsonError(string $message, int $status = 400): void
{
    jsonResponse(['error' => $message], $status);
}

/**
 * @return array{0:string,1:array} label of the source config + config array
 */
function getSourceConfig(string $source): array
{
    if (!isset(PACS_SOURCES[$source])) {
        jsonError("Unknown source '$source'. Expected 'qx' or 'or'.", 404);
    }
    return PACS_SOURCES[$source];
}

function getPdo(string $source): PDO
{
    static $connections = [];
    if (isset($connections[$source])) {
        return $connections[$source];
    }

    $cfg = getSourceConfig($source);
    try {
        $pdo = new PDO($cfg['dsn'], $cfg['user'], $cfg['password'], [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        ]);
    } catch (PDOException $e) {
        error_log('DB connection failed for source ' . $source . ': ' . $e->getMessage());
        jsonError('Database connection failed.', 502);
    }

    $connections[$source] = $pdo;
    return $pdo;
}

/**
 * Findet das erste existierende Storage-Root-Verzeichnis für eine Quelle.
 */
function findStorageRoot(array $cfg): ?string
{
    foreach ($cfg['storageRoots'] as $root) {
        if (is_dir($root)) {
            return $root;
        }
    }
    return null;
}

/**
 * Nachbau von ORdicomDB.java#createPathForStudy().
 */
function resolveOrStudyPath(int $autoIncrement, string $studyDate, array $cfg): ?string
{
    $root = findStorageRoot($cfg);
    if ($root === null) {
        return null;
    }
    $volNumber = intdiv($autoIncrement, 1000);
    $vol = 'VOL' . str_pad((string) $volNumber, 5, '0', STR_PAD_LEFT);
    $prefix = str_pad((string) ($autoIncrement % 1000), 3, '0', STR_PAD_LEFT);
    $path = $root . DIRECTORY_SEPARATOR . $vol . DIRECTORY_SEPARATOR . $prefix . '_' . $studyDate;
    return is_dir($path) ? $path : null;
}

/**
 * Nachbau von QXDatabase.java#createPathForStudy().
 */
function resolveQxStudyPath(string $folderPath, array $cfg): ?string
{
    $root = findStorageRoot($cfg);
    if ($root === null) {
        return null;
    }
    $folder = str_replace('\\', '/', $folderPath);
    $path = $root . DIRECTORY_SEPARATOR . $folder;
    return is_dir($path) ? $path : null;
}

/**
 * Listet die DICOM-Dateien eines Studien-Ordners, mit demselben Filter wie
 * im jeweiligen findDicomFilesForStudy().
 */
function listDicomFiles(string $source, string $path): array
{
    $entries = scandir($path);
    if ($entries === false) {
        return [];
    }
    $files = [];
    foreach ($entries as $entry) {
        if ($entry === '.' || $entry === '..') {
            continue;
        }
        if (!is_file($path . DIRECTORY_SEPARATOR . $entry)) {
            continue;
        }
        $lower = strtolower($entry);
        if (!str_ends_with($lower, '.dcm')) {
            continue;
        }
        if ($source === 'qx' && !str_starts_with($lower, 'i')) {
            continue;
        }
        $files[] = $entry;
    }
    sort($files);
    return $files;
}
