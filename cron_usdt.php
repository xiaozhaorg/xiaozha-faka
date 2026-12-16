<?php
// USDT 到账定时检查：供 crontab 每分钟调用，或手动 PHP CLI 执行
define('IN_FAKA', true);
require __DIR__ . '/includes/db.php';
require __DIR__ . '/includes/common.php';
require __DIR__ . '/includes/pay.php';
require __DIR__ . '/includes/usdt.php';
require __DIR__ . '/includes/deliver.php';

$cli = (PHP_SAPI === 'cli');
$orders = all('SELECT * FROM ' . T('order') . ' WHERE status=0 AND paycode<>"" AND pay_addr<>"" AND pay_amount>0 ORDER BY id ASC');
$done = 0; $checked = 0; $err = [];
foreach ($orders as $o) {
    $ch = pay_channel($o['paycode']);
    if (!$ch || channel_mode($ch) !== 'usdt') continue;
    $checked++;
    [$paid, $txid] = check_usdt_order($o, $ch);
    if (!$paid) continue;
    $r = deliver_order($o['orderno'], $txid);
    if (!empty($r['ok'])) $done++;
    else $err[] = $o['orderno'] . ':' . ($r['msg'] ?? 'fail');
}
$out = date('Y-m-d H:i:s') . ' checked=' . $checked . ' delivered=' . $done . ($err ? ' err=' . implode(';', $err) : '');
if (defined('STDERR') && $err) fwrite(STDERR, $out . PHP_EOL);
echo $out . PHP_EOL;
