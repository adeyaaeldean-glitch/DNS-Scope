<?php
require __DIR__ . '/../src/layout.php';
require __DIR__ . '/../src/database.php';
$lookups = null;
try {
    $lookups = list_lookups(connect_database());
} catch (Throwable $error) {
    error_log('DNS Scope history failed: ' . $error->getMessage());
    http_response_code(503);
}
page_start('History', 'history');
?>
  <h1>Lookup history</h1>
<?php if ($lookups === null): ?>
  <p class="error">History is unavailable. Check the database setup in README.md.</p>
<?php elseif (!$lookups): ?>
  <p>No saved lookups yet. <a href="index.php">Scan a domain</a> to add one.</p>
<?php else: ?>
  <p class="lead">Scores count applicable checks only, rescaled to 100. This history is shared by everyone using this app.</p>
  <ul class="history-list">
  <?php foreach ($lookups as $lookup):
      [$band, $verdict] = score_band($lookup['score'] === null ? null : (int) $lookup['score']); ?>
    <li class="card <?= $band ?>">
      <span class="badge"><?= $lookup['score'] ?? '–' ?></span>
      <div class="info">
        <strong class="domain-name"><?= escape($lookup['domain']) ?></strong>
        <span><?= $verdict ?>. <?= $lookup['points'] ?> of <?= $lookup['applicable'] ?> points; <?= $lookup['excluded'] ?> checks not counted</span>
        <span class="muted"><?= escape($lookup['date']) ?><?= $lookup['status'] === 'partial' ? ' · Partial lookup' : '' ?></span>
      </div>
      <a class="button" href="report.php?id=<?= (int) $lookup['id'] ?>">Full report</a>
    </li>
  <?php endforeach; ?>
  </ul>
<?php endif;
page_end(); ?>
