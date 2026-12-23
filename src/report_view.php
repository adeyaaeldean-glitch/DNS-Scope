<?php
// Results shows a summary; Full Report shows the technical detail. Both start with the score card.
require_once __DIR__ . '/check_info.php';
const STATUS_LABELS = ['pass' => 'Passed', 'warn' => 'Partly passed', 'fail' => 'Failed',
    'na' => 'Not applicable', 'unknown' => 'Unable to check'];

function checks_with_status(array $report, array $statuses): array {
    return array_values(array_filter($report['checks'], fn($check) => in_array($check['status'], $statuses, true)));
}

function failed_lookups(array $report): array {
    return array_keys(array_filter($report['dns'], fn($result) => $result !== null && !$result['ok']));
}

function render_score(array $report): void {
    [$band, $verdict] = score_band($report['score']); ?>
  <h1 class="domain-name"><?= escape($report['domain']) ?></h1>
  <p class="muted">Checked <?= escape($report['date']) ?></p>
  <div class="card summary <?= $band ?>">
    <p class="score"><?= $report['score'] ?? '–' ?><span> / 100</span></p>
    <p class="verdict"><?= $verdict ?></p>
    <p><?= array_sum(array_column($report['checks'], 'points')) ?> of <?= $report['applicable'] ?> applicable points, rescaled to 100.
      It measures the checked settings only and does not prove a domain is secure.</p>
  </div>
  <?php if (failed_lookups($report)): ?>
    <p class="notice">Partial lookup. Could not retrieve: <?= escape(implode(', ', failed_lookups($report))) ?>.</p>
  <?php endif;
}

function render_summary(array $report): void {
    render_score($report);
    $toFix = checks_with_status($report, ['fail', 'warn']);
    usort($toFix, fn($a, $b) => ($b['max'] - $b['points']) <=> ($a['max'] - $a['points']));
    $passed = checks_with_status($report, ['pass']);
    $skipped = checks_with_status($report, ['na', 'unknown']); ?>
  <h2>Key findings</h2>
  <ul class="counts">
    <li class="card group-passed"><strong><?= count($passed) ?></strong> Passed</li>
    <li class="card group-fix"><strong><?= count($toFix) ?></strong> Failed or partly passed</li>
    <li class="card group-unavailable"><strong><?= count($skipped) ?></strong> Not counted</li>
  </ul>
  <?php if ($passed): ?><p>In place: <?= escape(implode(', ', array_column($passed, 'name'))) ?>.</p><?php endif; ?>
  <?php if ($skipped): ?><p>Left out of the score: <?= escape(implode(', ', array_column($skipped, 'name'))) ?>.</p><?php endif; ?>
  <h2>Do these next</h2>
  <?php if (!$toFix): ?>
    <p class="card">No recommendations for the checks that were counted.</p>
  <?php else: ?>
    <ol class="fixes">
    <?php foreach (array_slice($toFix, 0, 3) as $check): ?>
      <li class="card"><strong><?= escape($check['name']) ?></strong> (+<?= $check['max'] - $check['points'] ?> points)
        <span><?= escape($check['advice']) ?></span></li>
    <?php endforeach; ?>
    </ol>
  <?php endif;
}

function render_full(array $report): void {
    render_score($report); ?>
  <p class="jump"><a href="#checks">All checks</a> <a href="#records">DNS records</a> <a href="guide.php">What do these mean?</a></p>
  <h2 id="checks">All security checks</h2>
  <ul class="checks">
  <?php foreach ($report['checks'] as $check): ?>
    <li class="card <?= $check['status'] ?>">
      <strong><?= escape($check['name']) ?></strong> <em><?= STATUS_LABELS[$check['status']] ?></em>
      <span><?= escape(CHECK_INFO[$check['name']][1] ?? '') ?></span>
      <span class="muted"><?= $check['counted'] ? $check['points'] . ' of ' . $check['max'] . ' points'
          : 'Worth ' . $check['max'] . ' points, not counted' ?></span>
      <?php if ($check['advice'] !== ''): ?>
        <span><b><?= $check['counted'] ? 'Recommendation' : 'Note' ?>:</b> <?= escape($check['advice']) ?></span>
      <?php endif; ?>
    </li>
  <?php endforeach; ?>
  </ul>
  <h2 id="records">DNS records</h2>
  <?php foreach ($report['dns'] as $type => $result): if ($result === null) continue; ?>
    <div class="card">
      <h3><?= escape($type === 'DMARC' ? 'DMARC (TXT at _dmarc)' : ($type === 'PTR' ? 'PTR (reverse DNS)' : $type)) ?></h3>
      <?php if (!$result['ok']): ?><p class="error">Could not be retrieved.</p>
      <?php elseif (!$result['records']): ?><p class="muted">No records.</p>
      <?php else: ?>
        <ul class="records">
        <?php foreach ($result['records'] as $record): ?>
          <li><?= escape($record['value']) ?> <span class="muted">TTL <?= $record['ttl'] ?></span></li>
        <?php endforeach; ?>
        </ul>
      <?php endif; ?>
    </div>
  <?php endforeach;
}
