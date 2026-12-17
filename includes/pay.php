<?php
if (!defined('IN_FAKA')) define('IN_FAKA', true);

// 易支付 MD5 签名：参数按 key 升序拼接 k=v&... 再拼商户密钥
function epay_sign(array $params, $key) {
    ksort($params);
    $parts = [];
    foreach ($params as $k => $v) {
        if ($v === '' || $v === null || $k === 'sign' || $k === 'sign_type') continue;
        $parts[] = $k . '=' . $v;
    }
    return md5(implode('&', $parts) . $key);
}

function pay_channel($code) {
    return one('SELECT * FROM ' . T('pay') . ' WHERE code=? AND status=1', [$code]);
}

function enabled_channels() {
    return all('SELECT id,name,code,mode,types,network,address,sort FROM ' . T('pay') . ' WHERE status=1 ORDER BY sort ASC,id ASC');
}

function channel_mode($ch) {
    $m = isset($ch['mode']) ? $ch['mode'] : 'epay';
    return in_array($m, ['epay','usdt','paypal','paypal_classic','qrcode','alipay','wxpay'], true) ? $m : 'epay';
}

// 渠道支持的支付方式列表：原生渠道固定单类型，聚合渠道按 types
function channel_types($ch) {
    $mode = channel_mode($ch);
    if ($mode === 'usdt') return ['usdt'];
    if ($mode === 'paypal' || $mode === 'paypal_classic') return ['paypal'];
    if ($mode === 'alipay') return ['alipay'];
    if ($mode === 'wxpay') return ['wxpay'];
    // 收款码渠道按 types 配置（alipay/wxpay），默认支付宝
    $types = isset($ch['types']) ? trim($ch['types']) : '';
    if ($types === '') $types = 'alipay';
    $list = array_filter(array_map('trim', explode(',', $types)));
    return $list ? array_values($list) : ['alipay'];
}

function pay_type_name($type) {
    $map = ['epay'=>'易支付', 'alipay'=>'支付宝', 'wxpay'=>'微信支付', 'usdt'=>'USDT', 'paypal'=>'PayPal', 'paypal_classic'=>'PayPal', 'qqpay'=>'QQ钱包', 'tenpay'=>'财付通', 'bank'=>'银行卡'];
    return isset($map[$type]) ? $map[$type] : $type;
}

// 按彩虹模式：一个账号一个渠道，支付方式由 type 参数决定
function build_pay_url($ch, $order, $type) {
    $root = rtrim($ch['apiurl'], '/');
    if (preg_match('#/submit\.php$#i', $root)) $root = preg_replace('#/submit\.php$#i', '', $root);
    if (!$root) return '';
    if (!in_array($type, channel_types($ch), true)) $type = 'alipay';
    $params = [
        'pid' => $ch['pid'],
        'type' => $type,
        'notify_url' => site_url() . '/notify.php',
        'return_url' => site_url() . '/return.php?orderno=' . urlencode($order['orderno']),
        'out_trade_no' => $order['orderno'],
        'name' => $order['pname'],
        'money' => number_format((float)$order['money'], 2, '.', ''),
        'sign_type' => 'MD5',
    ];
    $params['sign'] = epay_sign($params, $ch['key']);
    return $root . '/submit.php?' . http_build_query($params);
}

// 校验回调签名，成功返回参数数组，失败返回 false
function verify_notify($key) {
    $src = $_POST ? $_POST : $_GET;
    if (empty($src['sign'])) return false;
    $sign = $src['sign'];
    $check = epay_sign($src, $key);
    if (!hash_equals($check, strtolower($sign))) return false;
    return $src;
}
