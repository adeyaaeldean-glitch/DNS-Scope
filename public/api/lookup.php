<?php
require __DIR__ . '/../../src/validate.php';
require __DIR__ . '/../../src/dns.php';
require __DIR__ . '/../../src/score.php';
require __DIR__ . '/../../src/database.php';

function respond(int $code, array $body): void {
    http_response_code($code);
    header('Content-Type: application/json');
    echo json_encode($body);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    respond(405, ['error' => 'Use POST.']);
}
$request = json_decode(file_get_contents('php://input'), true);
$input = $request['domain'] ?? null;
$domain = is_string($input) ? normalize_domain($input) : null;
if ($domain === null) {
    respond(422, ['error' => 'Enter a public domain such as example.com.']);
}
set_time_limit(90);

$dns = [];
foreach (['A', 'AAAA', 'MX', 'TXT', 'CNAME', 'SOA'] as $type) {
    $dns[$type] = query_dns($domain, $type);
}
$answered = array_filter($dns, fn($result) => $result['ok']);
if (!$answered) {
    respond(502, ['error' => 'The DNS lookups failed or timed out. Try again.']);
}
// A name is missing only if every answer says so. Having no A record is normal.
if (!array_filter($answered, fn($result) => $result['exists'] || $result['records'])) {
    respond(404, ['error' => 'That domain name does not exist.']);
}
$dns['NS'] = query_inherited($domain, 'NS');
$dns['CAA'] = query_inherited($domain, 'CAA');
$dns['DMARC'] = query_dns("_dmarc.$domain", 'TXT');
$address = $dns['A']['records'][0]['value'] ?? null;
$dns['PTR'] = $address ? query_dns(implode('.', array_reverse(explode('.', $address))) . '.in-addr.arpa', 'PTR') : null;
if (!$dns['A']['ok']) {
    // Without the A answer PTR is unknown, not "not applicable".
    $dns['PTR'] = $dns['A'];
}

$checks = run_checks($dns);
$report = [
    'domain' => $domain,
    'date' => gmdate('Y-m-d H:i') . ' UTC',
    'score' => total_score($checks),
    'applicable' => applicable_points($checks),
    'checks' => $checks,
    'dns' => $dns,
    'id' => null,
];
try {
    $report['id'] = save_report(connect_database(), $report);
} catch (Throwable $error) {
    // The scan is still shown; Results says that it was not saved.
    error_log('DNS Scope save failed: ' . $error->getMessage());
}
session_start();
$_SESSION['report_v2'] = $report;
respond(200, ['redirect' => 'results.php']);
