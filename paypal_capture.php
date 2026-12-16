<?php
define('IN_FAKA', true);
require __DIR__ . '/includes/db.php';
require __DIR__ . '/includes/common.php';
require __DIR__ . '/includes/pay.php';
require __DIR__ . '/includes/paypal.php';
require __DIR__ . '/includes/deliver.php';

$orderno = trim($_GET['orderno'] ?? '');
$token = trim($_GET['token'] ?? '');
if ($orderno === '') { http_response_code(400); echo '订单号缺失'; exit; }

$order = one('SELECT * FROM ' . T('order') . ' WHERE orderno=?', [$orderno]);
if (!$order || $order['paycode'] === '') { http_response_code(404); echo '订单不存在'; exit; }
$ch = pay_channel($order['paycode']);
if (!$ch || !in_array(channel_mode($ch), ['paypal','paypal_classic'], true)) { http_response_code(400); echo '支付方式异常'; exit; }

if ($token === '') $token = $order['tradeno'];
$msg = '';
if ((int)$order['status'] === 0 && $token !== '') {
    $mode = channel_mode($ch);
    if ($mode === 'paypal_classic') {
        // Classic：用户从 PayPal 授权返回，先取 PayerID 再扣款
        [$ok, $d] = paypal_classic_details($ch, $token);
        if (!$ok) {
            $msg = $d;
        } elseif (($d['payerid'] ?? '') === '') {
            $msg = '未获取到 PayPal PayerID';
        } else {
            [$ok2, $r] = paypal_classic_do($ch, $token, $d['payerid'], (float)$order['pay_amount']);
            if (!$ok2) {
                $msg = $r;
            } elseif ($r['amount'] > 0 && abs($r['amount'] - (float)$order['pay_amount']) > 0.02) {
                $msg = '支付金额与订单不符';
            } else {
                deliver_order($orderno, $r['txid'] ?: $token);
            }
        }
    } else {
        [$ok, $r] = paypal_capture_order($ch, $token);
        if (!$ok) {
            $msg = $r;
        } elseif ($r['amount'] > 0 && abs($r['amount'] - (float)$order['pay_amount']) > 0.02) {
            $msg = '支付金额与订单不符';
        } else {
            deliver_order($orderno, $token);
        }
    }
}
header('Location: /success.php?orderno=' . urlencode($orderno) . (empty($msg) ? '' : '&errmsg=' . urlencode($msg)));
exit;
