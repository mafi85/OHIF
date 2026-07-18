<?php
/**
 * Liefert die Liste der DICOM-Dateinamen einer Studie.
 *
 * GET-Parameter:
 *   source    (required) "qx" | "or"
 *   studyKey  (required) Wert aus dem "studyKey"-Feld von search.php
 *
 * Der Datei-Systempfad wird ausschließlich serverseitig aus vertrauenswürdigen
 * DB-Werten berechnet (siehe lib.php resolve*StudyPath) - der Client bekommt
 * nur die reinen Dateinamen zurück, die er anschließend über image.php abruft.
 */

require_once __DIR__ . '/lib.php';

sendCorsHeaders();

$source = $_GET['source'] ?? '';
$studyKey = $_GET['studyKey'] ?? '';

if (!in_array($source, ['qx', 'or'], true) || $studyKey === '') {
    jsonError("Parameters 'source' and 'studyKey' are required.");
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

$files = listDicomFiles($source, $path);

jsonResponse([
    'source' => $source,
    'studyKey' => $studyKey,
    'files' => $files,
]);
