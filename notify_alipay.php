<?php
define('IN_FAKA', true);
require __DIR__ . '/includes/db.php';
require __DIR__ . '/includes/common.php';
require __DIR__ . '/includes/pay.php';
require __DIR__ . '/includes/deliver.php';
require __DIR__ . '/includes/alipay.php';

function ali_notify_log($msg) {
    @file_put_contents(__DIR__ . '/notify.log', date('Y-m-d H:i:s') . ' [alipay] ' . $msg . PHP_EOL, FILE_APPEND);
}

$src = $_POST ?: $_GET;
$orderno = $src['out_trade_no'] ?? '';
$o = one('SELECT * FROM ' . T('order') . ' WHERE orderno=?', [$orderno]);
if (!$o) { ali_notify_log('order not found ' . $orderno); echo 'fail'; exit; }
$ch = pay_channel($o['paycode']);
if (!$ch || channel_mode($ch) !== 'alipay') { ali_notify_log('channel mismatch ' . $orderno); echo 'fail'; exit; }
$cfg = alipay_cfg($ch);
if ($cfg['public_key'] === '' || !alipay_verify($src, $cfg['public_key'])) { ali_notify_log('verify failed ' . $orderno); echo 'fail'; exit; }

$status = strtoupper($src['trade_status'] ?? '');
if ($status !== 'TRADE_SUCCESS' && $status !== 'TRADE_FINISHED') { ali_notify_log('status=' . $status . ' ' . $orderno); echo 'fail'; exit; }
$paid = isset($src['total_amount']) ? (float)$src['total_amount'] : 0;
if ($paid <= 0 || abs($paid - (float)$o['money']) > 0.01) { ali_notify_log('amount mismatch ' . $orderno . ' ' . $paid . '/' . $o['money']); echo 'fail'; exit; }

$r = deliver_order($orderno, $src['trade_no'] ?? '');
if (!$r['ok']) { ali_notify_log('deliver failed ' . $orderno . ' ' . $r['msg']); echo 'fail'; exit; }
ali_notify_log('delivered ' . $orderno);
echo 'success';
