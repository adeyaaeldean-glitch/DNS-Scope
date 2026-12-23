<?php
function escape(string $text): string {
    return htmlspecialchars($text, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

/** Presentation labels only; they do not affect the score. */
function score_band(?int $score): array {
    if ($score === null) return ['none', 'Not scored'];
    if ($score >= 80) return ['good', 'Strong setup'];
    return $score >= 50 ? ['mid', 'Room to improve'] : ['low', 'Needs attention'];
}

function page_start(string $title, string $section): void {
    // Results and Full Report belong to one scan, so they are not in the menu.
    $menu = ['home' => ['index.php', 'Home'], 'history' => ['history.php', 'History'], 'guide' => ['guide.php', 'Security Guide']];
    $current = $section;
    echo '<!DOCTYPE html PUBLIC "-//W3C//DTD XHTML 1.0 Strict//EN" "http://www.w3.org/TR/xhtml1/DTD/xhtml1-strict.dtd">', "\n";
    ?>
<html xmlns="http://www.w3.org/1999/xhtml" xml:lang="en" lang="en">
<head>
  <meta http-equiv="Content-Type" content="text/html; charset=utf-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1" />
  <title><?= escape($title) ?> | DNS Scope</title>
  <link rel="stylesheet" type="text/css" href="css/style.css" />
</head>
<body class="<?= $section ?>">
<p class="skip"><a href="#content">Skip to content</a></p>
<div id="header">
  <div class="wrap">
    <a class="brand" href="index.php">DNS Scope</a>
    <ul class="menu">
    <?php foreach ($menu as $key => [$href, $label]): ?>
      <li><a<?= $key === $current ? ' class="current"' : '' ?> href="<?= $href ?>"><?= $label ?></a></li>
    <?php endforeach; ?>
    </ul>
  </div>
</div>
<div id="content" class="wrap">
<?php }

function page_end(): void { ?>
</div>
<script type="text/javascript" src="js/app.js"></script>
</body>
</html>
<?php }
