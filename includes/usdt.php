<?php
if (!defined('IN_FAKA')) define('IN_FAKA', true);

define('USDT_CONTRACT', 'TR7NHqjeKQxGTCi8q8ZY4pL8otSzgjLj6t');

function usdt_units($amount) { return (int)round((float)$amount * 1000000); }

// 应付 USDT = 人民币金额/汇率 + 订单唯一尾数（6位小数），靠精确金额匹配订单
function usdt_order_amount($order, $ch) {
    $rate = (float)($ch['rate'] ?? 0);
    if ($rate <= 0) return 0;
    $base = round((float)$order['money'] / $rate, 6);
    $tail = 100 + ((int)$order['id'] % 800); // 0.000100 ~ 0.000899
    return round($base + $tail / 1000000, 6);
}

function trongrid_transfers($address, $minTs) {
    $qs = http_build_query([
        'only_confirmed'=>'true', 'limit'=>50,
        'contract_address'=>USDT_CONTRACT,
        'min_timestamp'=>(int)$minTs,
    ]);
    $url = 'https://api.trongrid.io/v1/accounts/'.rawurlencode($address).'/transactions/trc20?'.$qs;
    $c = curl_init($url);
    curl_setopt_array($c, [CURLOPT_RETURNTRANSFER=>true, CURLOPT_TIMEOUT=>20, CURLOPT_HTTPHEADER=>['Accept: application/json']]);
    $r = curl_exec($c); curl_close($c);
    if (!$r) return [];
    $j = json_decode($r, true);
    if (empty($j['success'])) return [];
    return $j['data'] ?? [];
}

// 检查单笔 USDT 订单是否到账，返回 [是否到账, 交易号]
function check_usdt_order($order, $ch) {
    $addr = $order['pay_addr'] ?: ($ch['address'] ?? '');
    if ($addr === '') return [false, ''];
    $expect = usdt_units($order['pay_amount']);
    if ($expect <= 0) return [false, ''];
    $minTs = strtotime($order['addtime']) * 1000 - 60000;
    $txs = trongrid_transfers($addr, $minTs);
    foreach ($txs as $tx) {
        if (($tx['type'] ?? '') !== 'Transfer') continue;
        if (strtoupper((string)($tx['to'] ?? '')) !== strtoupper($addr)) continue;
        if (usdt_units($tx['value'] ?? 0) !== $expect) continue;
        return [true, (string)($tx['transaction_id'] ?? '')];
    }
    return [false, ''];
}
