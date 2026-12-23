<?php
require __DIR__ . '/../src/layout.php';
$domain = is_string($_GET['domain'] ?? null) ? $_GET['domain'] : '';
page_start('Home', 'home');
?>
  <h1>See what your domain tells the internet</h1>
  <p class="lead">DNS Scope reads public DNS records and explains how well a domain is set up, with a score out of 100.</p>
  <form id="domain-form" action="index.php" method="get">
    <div class="card">
      <label for="domain">Domain name</label>
      <input type="text" id="domain" name="domain" maxlength="254" value="<?= escape($domain) ?>" />
      <input type="submit" value="Scan domain" />
      <span class="hint">For example: example.com (no http:// or path)</span>
    </div>
  </form>
  <div id="message-box" class="hidden">
    <strong id="message-title"></strong>
    <p id="message"></p>
  </div>
  <div id="progress" class="card hidden">
    <div class="bar"><span></span></div>
    <p>Checking address, mail, name server and security records. Keep this page open.</p>
  </div>
  <noscript><p class="notice">Turn on JavaScript to run a scan.</p></noscript>
  <p>New to these terms? Read the <a href="guide.php">Security Guide</a>.</p>
<?php page_end(); ?>
