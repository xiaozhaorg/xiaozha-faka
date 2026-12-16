<?php
if (!defined('IN_FAKA')) define('IN_FAKA', true);

// 两条网络的官方 USDT 合约地址
define('USDT_CONTRACT', 'TR7NHqjeKQxGTCi8q8ZY4pL8otSzgjLj6t');                 // TRC20（波场）
define('USDT_ERC20_CONTRACT', '0xdAC17F958D2ee523a2206206994597C13D831ec7');   // ERC20（以太坊）

function usdt_units($amount) { return (int)round((float)$amount * 1000000); }

// 当前渠道使用的网络：TRC20 / ERC20
function usdt_network($ch) {
    $net = strtoupper(trim((string)($ch['network'] ?? '')));
    return $net === 'ERC20' ? 'ERC20' : 'TRC20';
}

function usdt_contract($ch) {
    return usdt_network($ch) === 'ERC20' ? USDT_ERC20_CONTRACT : USDT_CONTRACT;
}

// 应付 USDT = 人民币金额/汇率 + 订单唯一尾数（6位小数），靠精确金额匹配订单
function usdt_order_amount($order, $ch) {
    $rate = (float)($ch['rate'] ?? 0);
    if ($rate <= 0) return 0;
    $base = round((float)$order['money'] / $rate, 6);
    $tail = 100 + ((int)$order['id'] % 800); // 0.000100 ~ 0.000899
    return round($base + $tail / 1000000, 6);
}

// TRC20：TronGrid 查合约转账，value 是十进制 USDT（如 1.234567）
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

// ERC20：Etherscan V2 (chainid=1) 查 USDT 合约转账，value 是最小单位整数（微单位，如 1234567）
function etherscan_transfers($address, $ch) {
    $extra = json_decode((string)($ch['extra'] ?? ''), true);
    if (!is_array($extra)) $extra = [];
    $apikey = trim((string)($extra['eth_apikey'] ?? ''));
    $qs = http_build_query([
        'chainid' => 1,
        'module' => 'account',
        'action' => 'tokentx',
        'contractaddress' => USDT_ERC20_CONTRACT,
        'address' => $address,
        'startblock' => 0,
        'endblock' => 99999999999,
        'page' => 1,
        'offset' => 100,
        'sort' => 'desc',
        'apikey' => $apikey,
    ]);
    $url = 'https://api.etherscan.io/v2/api?' . $qs;
    $c = curl_init($url);
    curl_setopt_array($c, [CURLOPT_RETURNTRANSFER=>true, CURLOPT_TIMEOUT=>25, CURLOPT_HTTPHEADER=>['Accept: application/json']]);
    $r = curl_exec($c); curl_close($c);
    if (!$r) return [];
    $j = json_decode($r, true);
    // Etherscan：status=1 才有数据；status=0 + "No transactions found" 属正常空结果，不当错误
    if (!is_array($j) || (string)($j['status'] ?? '0') !== '1') return [];
    return is_array($j['result'] ?? null) ? $j['result'] : [];
}

// 检查单笔 USDT 订单是否到账，返回 [是否到账, 交易号]
function check_usdt_order($order, $ch) {
    $addr = $order['pay_addr'] ?: ($ch['address'] ?? '');
    if ($addr === '') return [false, ''];
    $expect = usdt_units($order['pay_amount']);
    if ($expect <= 0) return [false, ''];
    $minTs = strtotime($order['addtime']) * 1000 - 60000; // 毫秒

    if (usdt_network($ch) === 'ERC20') {
        // ERC20：value 本身已是微单位整数，直接比对；按 to 地址 + 合约 + 时间戳过滤
        $txs = etherscan_transfers($addr, $ch);
        $minSec = (int)($minTs / 1000);
        foreach ($txs as $tx) {
            if (strtolower((string)($tx['to'] ?? '')) !== strtolower($addr)) continue;
            if (strtolower((string)($tx['contractAddress'] ?? '')) !== strtolower(USDT_ERC20_CONTRACT)) continue;
            if ((int)($tx['timeStamp'] ?? 0) < $minSec) continue;
            if ((int)($tx['value'] ?? 0) !== $expect) continue;
            return [true, (string)($tx['hash'] ?? '')];
        }
        return [false, ''];
    }

    // TRC20：value 是十进制小数，需 *1e6 转微单位后比对
    $txs = trongrid_transfers($addr, $minTs);
    foreach ($txs as $tx) {
        if (($tx['type'] ?? '') !== 'Transfer') continue;
        if (strtoupper((string)($tx['to'] ?? '')) !== strtoupper($addr)) continue;
        if (usdt_units($tx['value'] ?? 0) !== $expect) continue;
        return [true, (string)($tx['transaction_id'] ?? '')];
    }
    return [false, ''];
}
