<?php
require __DIR__ . '/../src/layout.php';
require __DIR__ . '/../src/database.php';
require __DIR__ . '/../src/report_view.php';
$isSaved = isset($_GET['id']);
$report = null;
$problem = 'That report was not found.';
if ($isSaved) {
    $id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
    try {
        $report = $id ? load_report(connect_database(), $id) : null;
    } catch (Throwable $error) {
        error_log('DNS Scope report failed: ' . $error->getMessage());
        $problem = 'The report is unavailable. Check the database setup in README.md.';
        http_response_code(503);
    }
} else {
    // The latest scan from this browser, for when it could not be saved.
    session_start();
    $report = $_SESSION['report_v2'] ?? null;
}
if (!$report && http_response_code() !== 503) {
    http_response_code(404);
}
page_start('Full Report', $isSaved ? 'history' : 'report');
if ($report) {
    echo '<p class="banner">Full report. ', $isSaved ? 'Saved results from the date shown. ' : '',
        '<a href="index.php?domain=', rawurlencode($report['domain']), '#domain-form">Scan this domain again</a></p>';
    render_full($report);
} else {
    echo '<h1>Full Report</h1><p class="error">', escape($problem), '</p><p><a href="history.php">Back to History</a></p>';
}
page_end(); ?>
