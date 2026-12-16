<?php
if (!defined('IN_FAKA')) define('IN_FAKA', true);

function alipay_cfg($ch) {
    $extra = json_decode($ch['extra'] ?? '', true);
    if (!is_array($extra)) $extra = [];
    return [
        'app_id' => trim($extra['app_id'] ?? ''),
        'private_key' => trim($extra['private_key'] ?? ''),
        'public_key' => trim($extra['public_key'] ?? ''),
        'sandbox' => !empty($extra['sandbox']),
    ];
}

function alipay_gateway($cfg) {
    return !empty($cfg['sandbox']) ? 'https://openapi-sandbox.dl.alipaydev.com/gateway.do' : 'https://openapi.alipay.com/gateway.do';
}

// 兼容完整 PEM / 裸 base64 / PKCS1(PKCS#1) 与 PKCS8 两种格式
function alipay_load_key($key, $type) {
    $key = trim($key);
    $cands = [];
    if (strpos($key, '-----BEGIN') !== false) {
        $cands[] = $key;
    } else {
        $clean = preg_replace('/\s+/', '', $key);
        $wrapped = chunk_split($clean, 64, "\n");
        if ($type === 'private') {
            $cands[] = "-----BEGIN PRIVATE KEY-----\n{$wrapped}-----END PRIVATE KEY-----\n";
            $cands[] = "-----BEGIN RSA PRIVATE KEY-----\n{$wrapped}-----END RSA PRIVATE KEY-----\n";
        } else {
            $cands[] = "-----BEGIN PUBLIC KEY-----\n{$wrapped}-----END PUBLIC KEY-----\n";
            $cands[] = "-----BEGIN RSA PUBLIC KEY-----\n{$wrapped}-----END RSA PUBLIC KEY-----\n";
        }
    }
    foreach ($cands as $pem) {
        $res = $type === 'private' ? @openssl_pkey_get_private($pem) : @openssl_pkey_get_public($pem);
        if ($res) return $res;
    }
    return false;
}

// 支付宝签名/验签统一串：参数按 key 升序拼 k=v&...（不做 urlencode）
// 注意：sign_type 必须参与签名（支付宝网关验签串包含 sign_type），只排除 sign 与空值
function alipay_sign_string(array $params) {
    ksort($params);
    $parts = [];
    foreach ($params as $k => $v) {
        if ($v === '' || $v === null || $k === 'sign') continue;
        $parts[] = $k . '=' . $v;
    }
    return implode('&', $parts);
}

function alipay_sign($params, $privateKey) {
    $key = alipay_load_key($privateKey, 'private');
    if (!$key) return [false, '支付宝应用私钥无效'];
    $str = alipay_sign_string($params);
    $sig = '';
    if (!openssl_sign($str, $sig, $key, OPENSSL_ALGO_SHA256)) return [false, '支付宝签名失败'];
    return [true, base64_encode($sig)];
}

function alipay_verify($params, $publicKey) {
    if (empty($params['sign'])) return false;
    $sign = $params['sign'];
    $str = alipay_sign_string($params);
    $key = alipay_load_key($publicKey, 'public');
    if (!$key) return false;
    return openssl_verify($str, base64_decode($sign), $key, OPENSSL_ALGO_SHA256) === 1;
}

// 当面付预下单，返回二维码内容字符串
function alipay_create_qr($ch, $order) {
    $cfg = alipay_cfg($ch);
    if ($cfg['app_id'] === '' || $cfg['private_key'] === '') return [false, '支付宝 AppID 或应用私钥未配置'];
    $biz = [
        'out_trade_no' => $order['orderno'],
        'total_amount' => number_format((float)$order['money'], 2, '.', ''),
        'subject' => mb_substr($order['pname'], 0, 120),
    ];
    $params = [
        'app_id' => $cfg['app_id'],
        'method' => 'alipay.trade.precreate',
        'format' => 'JSON',
        'charset' => 'utf-8',
        'sign_type' => 'RSA2',
        'timestamp' => date('Y-m-d H:i:s'),
        'version' => '1.0',
        'notify_url' => site_url() . '/notify_alipay.php',
        'biz_content' => json_encode($biz, JSON_UNESCAPED_UNICODE),
    ];
    [$ok, $sign] = alipay_sign($params, $cfg['private_key']);
    if (!$ok) return [false, $sign];
    $params['sign'] = $sign;
    $c = curl_init(alipay_gateway($cfg));
    curl_setopt_array($c, [
        CURLOPT_POST => true, CURLOPT_RETURNTRANSFER => true, CURLOPT_TIMEOUT => 25,
        CURLOPT_HTTPHEADER => ['Content-Type: application/x-www-form-urlencoded;charset=utf-8'],
        CURLOPT_POSTFIELDS => http_build_query($params),
    ]);
    $r = curl_exec($c); $err = curl_error($c); curl_close($c);
    if (!$r) return [false, '支付宝请求失败：' . $err];
    $j = json_decode($r, true);
    $resp = $j['alipay_trade_precreate_response'] ?? [];
    if (empty($resp['qr_code'])) {
        // 优先展示 sub_msg（真正原因），再附 sub_code，便于定位签约/权限问题
        $reason = $resp['sub_msg'] ?? $resp['msg'] ?? substr($r, 0, 200);
        $code = $resp['sub_code'] ?? $resp['code'] ?? '';
        return [false, '支付宝建单失败' . ($code ? '(' . $code . ')' : '') . '：' . $reason];
    }
    return [true, ['qr' => $resp['qr_code'], 'out_trade_no' => $order['orderno']]];
}

// 主动查单：回调失败/未到达时兜底，确认已付款则发货
// 返回 [是否成功, 支付宝交易号]
function alipay_query_order($ch, $order) {
    $cfg = alipay_cfg($ch);
    if ($cfg['app_id'] === '' || $cfg['private_key'] === '') return [false, ''];
    $params = [
        'app_id' => $cfg['app_id'],
        'method' => 'alipay.trade.query',
        'format' => 'JSON',
        'charset' => 'utf-8',
        'sign_type' => 'RSA2',
        'timestamp' => date('Y-m-d H:i:s'),
        'version' => '1.0',
        'biz_content' => json_encode(['out_trade_no' => $order['orderno']], JSON_UNESCAPED_UNICODE),
    ];
    [$ok, $sign] = alipay_sign($params, $cfg['private_key']);
    if (!$ok) return [false, ''];
    $params['sign'] = $sign;
    $c = curl_init(alipay_gateway($cfg));
    curl_setopt_array($c, [
        CURLOPT_POST => true, CURLOPT_RETURNTRANSFER => true, CURLOPT_TIMEOUT => 20,
        CURLOPT_HTTPHEADER => ['Content-Type: application/x-www-form-urlencoded;charset=utf-8'],
        CURLOPT_POSTFIELDS => http_build_query($params),
    ]);
    $r = curl_exec($c); curl_close($c);
    if (!$r) return [false, ''];
    $j = json_decode($r, true);
    $resp = $j['alipay_trade_query_response'] ?? [];
    $st = strtoupper($resp['trade_status'] ?? '');
    if ($st !== 'TRADE_SUCCESS' && $st !== 'TRADE_FINISHED') return [false, ''];
    $paid = isset($resp['total_amount']) ? (float)$resp['total_amount'] : 0;
    if ($paid <= 0 || abs($paid - (float)$order['money']) > 0.01) return [false, ''];
    return [true, $resp['trade_no'] ?? ''];
}
