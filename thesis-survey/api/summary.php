<?php
/**
 * api/summary.php
 * GET (admin-only) -> counts + demographic breakdowns, for the admin dashboard.
 */

require __DIR__ . '/config.php';

if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    json_response(['error' => 'Method not allowed.'], 405);
}

require_admin();
$pdo = db();

$total = (int) $pdo->query('SELECT COUNT(*) AS c FROM responses')->fetch()['c'];

function breakdown(PDO $pdo, string $column): array
{
    $stmt = $pdo->query("SELECT $column AS label, COUNT(*) AS n FROM responses GROUP BY $column ORDER BY n DESC");
    return $stmt->fetchAll();
}

json_response([
    'total'            => $total,
    'by_firm_type'     => breakdown($pdo, 'firm_type'),
    'by_employees'     => breakdown($pdo, 'employees'),
    'by_industry'      => breakdown($pdo, 'industry_sector'),
    'by_position'      => breakdown($pdo, 'respondent_position'),
    'latest_submitted' => $pdo->query('SELECT submitted_at FROM responses ORDER BY submitted_at DESC LIMIT 1')->fetchColumn() ?: null,
]);
