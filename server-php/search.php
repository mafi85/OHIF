<?php
/**
 * Studien-Suche gegen QXLinkDB (Tabelle STUDY) oder ORdicomDB (Tabelle DICOMSTUDYS).
 *
 * GET-Parameter:
 *   source        (required) "qx" | "or"
 *   q             Freitext, sucht in Patientenname/-ID und Studienbeschreibung
 *   patientId     exakte Patienten-ID
 *   patientName   Teilstring des Patientennamens
 *   dateFrom      Studiendatum von (YYYYMMDD für "or", YYYY-MM-DD für "qx")
 *   dateTo        Studiendatum bis
 *   modality      exakte Modalität, z.B. "CT"
 *
 * Antwort: JSON-Array normalisierter Studien-Objekte, kompatibel mit der
 * OHIF Custom-DataSource (siehe extensions/pacs-search).
 */

require_once __DIR__ . '/lib.php';

sendCorsHeaders();

$source = $_GET['source'] ?? '';
if (!in_array($source, ['qx', 'or'], true)) {
    jsonError("Parameter 'source' must be 'qx' or 'or'.");
}

$q = trim($_GET['q'] ?? '');
$patientId = trim($_GET['patientId'] ?? '');
$patientName = trim($_GET['patientName'] ?? '');
$dateFrom = trim($_GET['dateFrom'] ?? '');
$dateTo = trim($_GET['dateTo'] ?? '');
$modality = trim($_GET['modality'] ?? '');

$pdo = getPdo($source);

if ($source === 'or') {
    $select = 'SELECT AutoIncrement, PATID, PATNAME, PATBIRTHDATE, PATSEX, STUDYDATE, Modality, StudyDesc, INFO1, StudyInstanceUID FROM DICOMSTUDYS';
    $conditions = ["(status IS NULL OR status NOT LIKE '@')"];
    $params = [];

    if ($q !== '') {
        $conditions[] = '(PATNAME LIKE :q OR PATID LIKE :q OR StudyDesc LIKE :q)';
        $params['q'] = "%$q%";
    }
    if ($patientId !== '') {
        $conditions[] = 'PATID = :patientId';
        $params['patientId'] = $patientId;
    }
    if ($patientName !== '') {
        $conditions[] = 'PATNAME LIKE :patientName';
        $params['patientName'] = "%$patientName%";
    }
    if ($dateFrom !== '') {
        $conditions[] = 'STUDYDATE >= :dateFrom';
        $params['dateFrom'] = $dateFrom;
    }
    if ($dateTo !== '') {
        $conditions[] = 'STUDYDATE <= :dateTo';
        $params['dateTo'] = $dateTo;
    }
    if ($modality !== '') {
        $conditions[] = 'Modality = :modality';
        $params['modality'] = $modality;
    }

    $sql = $select . ' WHERE ' . implode(' AND ', $conditions) . ' ORDER BY STUDYDATE DESC';
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);

    $results = [];
    foreach ($stmt as $row) {
        $results[] = [
            'source' => 'or',
            'studyKey' => (string) $row['AutoIncrement'],
            'patientId' => $row['PATID'],
            'patientName' => $row['PATNAME'],
            'patientBirthDate' => $row['PATBIRTHDATE'],
            'patientSex' => $row['PATSEX'],
            'studyDate' => $row['STUDYDATE'],
            'modality' => $row['Modality'],
            'studyDescription' => $row['StudyDesc'],
            'info' => $row['INFO1'],
            'studyInstanceUid' => $row['StudyInstanceUID'],
        ];
    }
    jsonResponse($results);
}

// source === 'qx'
$select = 'SELECT PatientID, PatientName, PatientBirthDate, PatientSex, StudyDttm, Modality, StudyDescription, BodyPartExamined, FolderPath FROM STUDY';
$conditions = [];
$params = [];

if ($q !== '') {
    $conditions[] = '(PatientName LIKE :q OR PatientID LIKE :q OR StudyDescription LIKE :q)';
    $params['q'] = "%$q%";
}
if ($patientId !== '') {
    $conditions[] = 'PatientID = :patientId';
    $params['patientId'] = $patientId;
}
if ($patientName !== '') {
    $conditions[] = 'PatientName LIKE :patientName';
    $params['patientName'] = "%$patientName%";
}
if ($dateFrom !== '') {
    $conditions[] = 'StudyDttm >= :dateFrom';
    $params['dateFrom'] = $dateFrom;
}
if ($dateTo !== '') {
    $conditions[] = 'StudyDttm <= :dateTo';
    $params['dateTo'] = $dateTo;
}
if ($modality !== '') {
    $conditions[] = 'Modality = :modality';
    $params['modality'] = $modality;
}

$sql = $select . (count($conditions) ? ' WHERE ' . implode(' AND ', $conditions) : '') . ' ORDER BY StudyDttm DESC';
$stmt = $pdo->prepare($sql);
$stmt->execute($params);

$results = [];
foreach ($stmt as $row) {
    $results[] = [
        'source' => 'qx',
        'studyKey' => $row['FolderPath'],
        'patientId' => $row['PatientID'],
        'patientName' => $row['PatientName'],
        'patientBirthDate' => $row['PatientBirthDate'],
        'patientSex' => $row['PatientSex'],
        'studyDate' => $row['StudyDttm'],
        'modality' => $row['Modality'],
        'studyDescription' => $row['StudyDescription'],
        'info' => $row['BodyPartExamined'],
        'studyInstanceUid' => null,
    ];
}
jsonResponse($results);
