<?php
/**
 * Streamt eine einzelne DICOM-Datei roh (Part10), damit sie von OHIF/Cornerstone
 * per "wadouri:"-Loader per HTTP GET geladen und geparst werden kann.
 *
 * GET-Parameter:
 *   source    (required) "qx" | "or"
 *   studyKey  (required) siehe study-files.php
 *   file      (required) einer der Dateinamen aus study-files.php ("files")
 */

require_once __DIR__ . '/lib.php';

sendCorsHeaders();

$source = $_GET['source'] ?? '';
$studyKey = $_GET['studyKey'] ?? '';
$file = $_GET['file'] ?? '';

if (!in_array($source, ['qx', 'or'], true) || $studyKey === '' || $file === '') {
    jsonError("Parameters 'source', 'studyKey' and 'file' are required.");
}

// Nur ein reiner Dateiname ohne Pfadanteile ist erlaubt.
$safeFile = basename($file);
if ($safeFile !== $file) {
    jsonError('Invalid file parameter.', 400);
}

$cfg = getSourceConfig($source);
$pdo = getPdo($source);

if ($source === 'or') {
    if (!ctype_digit($studyKey)) {
        jsonError('Invalid studyKey for source "or".');
    }
    $stmt = $pdo->prepare(
        "SELECT AutoIncrement, STUDYDATE FROM DICOMSTUDYS WHERE AutoIncrement = :ai AND (status IS NULL OR status NOT LIKE '@')"
    );
    $stmt->execute(['ai' => (int) $studyKey]);
    $row = $stmt->fetch();
    if (!$row) {
        jsonError('Study not found.', 404);
    }
    $path = resolveOrStudyPath((int) $row['AutoIncrement'], (string) $row['STUDYDATE'], $cfg);
} else {
    $stmt = $pdo->prepare('SELECT FolderPath FROM STUDY WHERE FolderPath = :folderPath');
    $stmt->execute(['folderPath' => $studyKey]);
    $row = $stmt->fetch();
    if (!$row) {
        jsonError('Study not found.', 404);
    }
    $path = resolveQxStudyPath((string) $row['FolderPath'], $cfg);
}

if ($path === null) {
    jsonError('Study folder not found on storage.', 404);
}

// Datei muss exakt in der (gefilterten) Verzeichnisliste dieser Studie auftauchen -
// verhindert Zugriff auf beliebige Dateien im Ordner oder außerhalb davon.
$allowedFiles = listDicomFiles($source, $path);
if (!in_array($safeFile, $allowedFiles, true)) {
    jsonError('File not found for this study.', 404);
}

$fullPath = $path . DIRECTORY_SEPARATOR . $safeFile;

header('Content-Type: application/dicom');
header('Content-Length: ' . filesize($fullPath));
header('Content-Disposition: inline; filename="' . $safeFile . '"');
header('Cache-Control: private, max-age=3600');
readfile($fullPath);
exit;
