<?php
define('IN_FAKA', true);
require __DIR__ . '/includes/db.php';
require __DIR__ . '/includes/common.php';
require __DIR__ . '/includes/pay.php';
require __DIR__ . '/includes/deliver.php';
require __DIR__ . '/includes/wxpay.php';

function wx_notify_log($msg) {
    @file_put_contents(__DIR__ . '/notify.log', date('Y-m-d H:i:s') . ' [wxpay] ' . $msg . PHP_EOL, FILE_APPEND);
}

function wx_headers() {
    $out = [];
    foreach ($_SERVER as $k => $v) {
        if (strpos($k, 'HTTP_') === 0) $out[str_replace('_', '-', substr($k, 5))] = $v;
    }
    if (function_exists('getallheaders')) foreach (getallheaders() as $k => $v) $out[$k] = $v;
    // 统一小写便于取值
    $lower = [];
    foreach ($out as $k => $v) $lower[strtolower($k)] = $v;
    return $lower;
}

$body = file_get_contents('php://input');
$j = json_decode($body, true);
if (!is_array($j) || empty($j['resource'])) { wx_notify_log('empty body/resource'); echo 'FAIL'; exit; }

// 微信 V3 回调的 resource 是加密的，明文订单号必须先解密才能拿到。
// 用所有启用的 wxpay 渠道逐一尝试验签+解密，命中后才查单发货。
$chs = all('SELECT * FROM ' . T('pay') . ' WHERE mode=? AND status=1 ORDER BY sort ASC,id ASC', ['wxpay']);
if (!$chs) { wx_notify_log('no wxpay channel'); echo 'FAIL'; exit; }

$data = null;
$matchedCh = null;
foreach ($chs as $ch) {
    $cfg = wxpay_cfg($ch);
    if (!wxpay_verify_notify($cfg, wx_headers(), $body)) continue;
    [$ok, $d] = wxpay_decrypt_resource($cfg, $j['resource']);
    if (!$ok) continue;
    $data = $d;
    $matchedCh = $ch;
    break;
}
if ($data === null) { wx_notify_log('verify/decrypt failed for all wxpay channels'); echo 'FAIL'; exit; }

$orderno = $data['out_trade_no'] ?? '';
if ($orderno === '') { wx_notify_log('no out_trade_no after decrypt'); echo 'FAIL'; exit; }
$o = one('SELECT * FROM ' . T('order') . ' WHERE orderno=?', [$orderno]);
if (!$o) { wx_notify_log('order not found ' . $orderno); echo 'FAIL'; exit; }
if (($data['trade_state'] ?? '') !== 'SUCCESS') { wx_notify_log('trade_state=' . ($data['trade_state'] ?? '') . ' ' . $orderno); echo 'FAIL'; exit; }

$paid = (int)($data['amount']['total'] ?? 0);
$expect = (int)round((float)$o['money'] * 100);
if ($paid !== $expect) { wx_notify_log('amount mismatch ' . $orderno . ' ' . $paid . '/' . $expect); echo 'FAIL'; exit; }

$r = deliver_order($orderno, $data['transaction_id'] ?? '');
if (!$r['ok']) { wx_notify_log('deliver failed ' . $orderno . ' ' . $r['msg']); echo 'FAIL'; exit; }
wx_notify_log('delivered ' . $orderno . ' via ch' . ($matchedCh['id'] ?? '?'));
http_response_code(200);
echo json_encode(['code' => 'SUCCESS', 'message' => '成功']);
