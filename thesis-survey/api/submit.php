<?php
/**
 * api/submit.php
 * POST /api/submit.php — saves one completed questionnaire.
 *
 * Expected JSON body:
 * {
 *   "firm_type": "manufacturing", "firm_type_other": null,
 *   "employees": "11-49",
 *   "years_operation": "5-10",
 *   "respondent_position": "ceo",
 *   "years_in_position": "2-5",
 *   "industry_sector": "logistics",
 *   "answers": { "b1": 4, "b2": 5, ..., "g7": 3 }   // one entry per statement
 * }
 */

require __DIR__ . '/config.php';
require __DIR__ . '/questions.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    json_response(['error' => 'Method not allowed.'], 405);
}

$body = json_body();

// ---- Validate demographic fields ------------------------------------------
$checks = [
    'firm_type'           => VALID_FIRM_TYPES,
    'employees'           => VALID_EMPLOYEES,
    'years_operation'     => VALID_YEARS_OPERATION,
    'respondent_position' => VALID_POSITIONS,
    'years_in_position'   => VALID_YEARS_IN_POSITION,
    'industry_sector'     => VALID_INDUSTRY_SECTORS,
];
foreach ($checks as $field => $allowed) {
    if (empty($body[$field]) || !in_array($body[$field], $allowed, true)) {
        json_response(['error' => "Please answer '$field' with a valid option."], 422);
    }
}
if ($body['firm_type'] === 'other' && empty(trim($body['firm_type_other'] ?? ''))) {
    json_response(['error' => "Please specify the firm type when 'Other' is selected."], 422);
}

// ---- Validate Likert answers -----------------------------------------------
$requiredKeys = all_question_keys();
$answers = $body['answers'] ?? [];
if (!is_array($answers)) {
    json_response(['error' => 'Answers must be provided for every statement.'], 422);
}
foreach ($requiredKeys as $key) {
    if (!isset($answers[$key])) {
        json_response(['error' => "Missing answer for question '$key'."], 422);
    }
    $score = $answers[$key];
    if (!is_numeric($score) || (int) $score < 1 || (int) $score > 5) {
        json_response(['error' => "Answer for '$key' must be a score from 1 to 5."], 422);
    }
}

// ---- Save --------------------------------------------------------------
$pdo = db();
try {
    $pdo->beginTransaction();

    $stmt = $pdo->prepare(
        'INSERT INTO responses (firm_type, firm_type_other, employees, years_operation, respondent_position, years_in_position, industry_sector)
         VALUES (?, ?, ?, ?, ?, ?, ?)'
    );
    $stmt->execute([
        $body['firm_type'],
        $body['firm_type'] === 'other' ? trim($body['firm_type_other']) : null,
        $body['employees'],
        $body['years_operation'],
        $body['respondent_position'],
        $body['years_in_position'],
        $body['industry_sector'],
    ]);
    $responseId = (int) $pdo->lastInsertId();

    $answerStmt = $pdo->prepare('INSERT INTO answers (response_id, question_key, score) VALUES (?, ?, ?)');
    foreach ($requiredKeys as $key) {
        $answerStmt->execute([$responseId, $key, (int) $answers[$key]]);
    }

    $pdo->commit();
} catch (Exception $e) {
    $pdo->rollBack();
    json_response(['error' => 'Could not save your response. Please try again.'], 500);
}

json_response(['message' => 'Response saved. Thank you for participating!'], 201);
