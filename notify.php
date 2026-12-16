<?php
define('IN_FAKA', true);
require __DIR__ . '/includes/db.php';
require __DIR__ . '/includes/common.php';
require __DIR__ . '/includes/pay.php';
require __DIR__ . '/includes/deliver.php';

function notify_log($msg) {
    @file_put_contents(__DIR__ . '/notify.log', date('Y-m-d H:i:s') . ' ' . $msg . PHP_EOL, FILE_APPEND);
}

$channel_code = trim($_GET['channel'] ?? '');
$ch = $channel_code ? pay_channel($channel_code) : null;
if (!$ch) {
    $all = all('SELECT * FROM ' . T('pay') . ' WHERE status=1');
    $src = $_POST ? $_POST : $_GET;
    foreach ($all as $c) {
        if (!empty($src['sign']) && hash_equals(epay_sign($src, $c['key']), strtolower($src['sign']))) { $ch = $c; break; }
    }
}
if (!$ch) { notify_log('no channel matched'); echo 'fail'; exit; }

$data = verify_notify($ch['key']);
if (!$data) { notify_log('sign verify failed'); echo 'fail'; exit; }

$tradeStatus = strtoupper($data['trade_status'] ?? '');
if ($tradeStatus !== 'TRADE_SUCCESS' && $tradeStatus !== 'TRADE_ACCEPT') { notify_log('trade_status=' . $tradeStatus); echo 'fail'; exit; }

$orderno = $data['out_trade_no'] ?? '';
$tradeno = $data['trade_no'] ?? '';
$money = isset($data['money']) ? (float)$data['money'] : 0;

$o = one('SELECT * FROM ' . T('order') . ' WHERE orderno=?', [$orderno]);
if (!$o) { notify_log('order not found ' . $orderno); echo 'fail'; exit; }
if ($money > 0 && abs($money - (float)$o['money']) > 0.01) { notify_log('money mismatch ' . $orderno . ' ' . $money . ' vs ' . $o['money']); echo 'fail'; exit; }

$r = deliver_order($orderno, $tradeno);
if (!$r['ok']) { notify_log('deliver failed ' . $orderno . ' ' . $r['msg']); echo 'fail'; exit; }
if (!empty($r['repeat'])) { notify_log('already processed ' . $orderno); echo 'success'; exit; }
notify_log('delivered ' . $orderno);
echo 'success';
