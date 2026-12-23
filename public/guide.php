<?php
require __DIR__ . '/../src/layout.php';
require __DIR__ . '/../src/check_info.php';
page_start('Security Guide', 'guide');
?>
  <h1>Security Guide</h1>
  <p class="lead">Nine checks, worth 100 points in total.</p>
  <div class="card">
    <h2>How the score works</h2>
    <p>Score = points earned ÷ applicable points × 100, rounded. For example, 75 of 90 shows as 83.</p>
    <p><b>Not applicable</b> means a check does not fit the domain, such as mail servers for a domain without email.
      <b>Unable to check</b> means a DNS lookup failed; it says nothing about whether the setting is good.
      Both are left out, which gives the other checks more weight and can raise or lower the score.
      Compare two scores only when the same checks were counted.</p>
  </div>
<?php foreach (CHECK_INFO as $name => [$points, $meaning, $rule, $improve]): ?>
  <div class="card">
    <h2><?= escape($name) ?> <span class="points"><?= $points ?> points</span></h2>
    <p><?= escape($meaning) ?></p>
    <p><b>Passes when:</b> <?= escape($rule) ?></p>
    <p><b>To improve:</b> <?= escape($improve) ?></p>
  </div>
<?php endforeach;
page_end(); ?>
