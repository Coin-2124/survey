<?php
/**
 * api/export.php
 * GET (admin-only) -> downloads all responses as a CSV, one row per
 * respondent, one column per question (b1..g7) — the wide format SPSS/
 * Excel expect for analysis, rather than the normalized DB layout.
 */

require __DIR__ . '/config.php';
require __DIR__ . '/questions.php';

if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    json_response(['error' => 'Method not allowed.'], 405);
}

require_admin();
$pdo = db();

$responses = $pdo->query('SELECT * FROM responses ORDER BY id ASC')->fetchAll();

// Pull every answer once, grouped by response_id, to avoid N+1 queries.
$answersByResponse = [];
$stmt = $pdo->query('SELECT response_id, question_key, score FROM answers');
foreach ($stmt->fetchAll() as $row) {
    $answersByResponse[$row['response_id']][$row['question_key']] = $row['score'];
}

$questionKeys = all_question_keys();

// ---- Stream as a CSV download ----------------------------------------
header('Content-Type: text/csv; charset=utf-8');
header('Content-Disposition: attachment; filename="thesis-survey-responses-' . date('Y-m-d') . '.csv"');

$out = fopen('php://output', 'w');

$headers = array_merge(
    ['response_id', 'submitted_at', 'firm_type', 'firm_type_other', 'employees', 'years_operation', 'respondent_position', 'years_in_position', 'industry_sector'],
    $questionKeys
);
fputcsv($out, $headers);

foreach ($responses as $r) {
    $row = [
        $r['id'],
        $r['submitted_at'],
        $r['firm_type'],
        $r['firm_type_other'],
        $r['employees'],
        $r['years_operation'],
        $r['respondent_position'],
        $r['years_in_position'],
        $r['industry_sector'],
    ];
    foreach ($questionKeys as $key) {
        $row[] = $answersByResponse[$r['id']][$key] ?? '';
    }
    fputcsv($out, $row);
}

fclose($out);
exit;
