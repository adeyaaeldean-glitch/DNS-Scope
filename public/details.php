<?php
$id = is_string($_GET['id'] ?? null) ? $_GET['id'] : '';
header('Location: report.php?id=' . rawurlencode($id), true, 301);
