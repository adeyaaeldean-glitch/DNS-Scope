<?php
$domain = is_string($_GET['domain'] ?? null) ? $_GET['domain'] : '';
header('Location: index.php' . ($domain === '' ? '' : '?domain=' . rawurlencode($domain)), true, 301);
