<?php
define('IN_FAKA', true);
require __DIR__ . '/includes/db.php';
require __DIR__ . '/includes/common.php';
$orderno = trim($_GET['orderno'] ?? '');
if ($orderno !== '') { header('Location: /success.php?orderno=' . urlencode($orderno)); exit; }
header('Location: /query.php');
