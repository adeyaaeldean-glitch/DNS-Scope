<?php
require __DIR__ . '/../src/layout.php';
require __DIR__ . '/../src/report_view.php';
session_start();
$report = $_SESSION['report_v2'] ?? null;
page_start('Results', 'results');
if ($report === null): ?>
  <h1>No results yet</h1>
  <p><a class="button" href="index.php#domain-form">Scan a domain</a></p>
<?php else:
    if (empty($report['id'])): ?>
  <p class="notice">This report was not saved to History. Check the database setup in README.md.</p>
<?php endif;
    render_summary($report);
    $link = empty($report['id']) ? 'report.php' : 'report.php?id=' . (int) $report['id']; ?>
  <p><a class="button" href="<?= $link ?>">View full report</a> <a href="index.php#domain-form">New scan</a></p>
<?php endif;
page_end(); ?>
