<?php
if (!defined('IN_FAKA')) define('IN_FAKA', true);

function wxpay_cfg($ch) {
    $extra = json_decode($ch['extra'] ?? '', true);
    if (!is_array($extra)) $extra = [];
    return [
        'mchid' => trim($extra['mchid'] ?? ''),
        'appid' => trim($extra['appid'] ?? ''),
        'serial_no' => trim($extra['serial_no'] ?? ''),
        'private_key' => trim($extra['private_key'] ?? ''),
        'api_v3_key' => trim($extra['api_v3_key'] ?? ''),
        'public_key' => trim($extra['public_key'] ?? ''),
    ];
}

// 兼容完整 PEM / 裸 base64 / PKCS1 与 PKCS8 两种格式
function wxpay_load_key($key, $type) {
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

function wxpay_nonce() {
    $s = '';
    for ($i = 0; $i < 32; $i++) $s .= '0123456789abcdefghijklmnopqrstuvwxyzABCDEFGHIJKLMNOPQRSTUVWXYZ'[random_int(0, 61)];
    return $s;
}

// v3 签名串：METHOD\nURL\nTIMESTAMP\nNONCE\nBODY\n
function wxpay_sign($cfg, $method, $url, $timestamp, $nonce, $body) {
    $key = wxpay_load_key($cfg['private_key'], 'private');
    if (!$key) return [false, '微信商户私钥无效'];
    $msg = $method . "\n" . $url . "\n" . $timestamp . "\n" . $nonce . "\n" . $body . "\n";
    $sig = '';
    if (!openssl_sign($msg, $sig, $key, OPENSSL_ALGO_SHA256)) return [false, '微信签名失败'];
    return [true, base64_encode($sig)];
}

function wxpay_auth_header($cfg, $method, $url, $body) {
    $ts = (string)time();
    $nonce = wxpay_nonce();
    [$ok, $sig] = wxpay_sign($cfg, $method, $url, $ts, $nonce, $body);
    if (!$ok) return [false, $sig];
    $auth = 'WECHATPAY2-SHA256-RSA2048 mchid="' . $cfg['mchid'] . '",nonce_str="' . $nonce .
            '",signature="' . $sig . '",timestamp="' . $ts . '",serial_no="' . $cfg['serial_no'] . '"';
    return [true, $auth];
}

// Native 下单，返回二维码内容 code_url
function wxpay_create_qr($ch, $order) {
    $cfg = wxpay_cfg($ch);
    if ($cfg['mchid'] === '' || $cfg['appid'] === '' || $cfg['private_key'] === '' || $cfg['serial_no'] === '') {
        return [false, '微信商户号/AppID/商户私钥/证书序列号未配置'];
    }
    $url = '/v3/pay/transactions/native';
    $body = json_encode([
        'appid' => $cfg['appid'],
        'mchid' => $cfg['mchid'],
        'description' => mb_substr($order['pname'], 0, 120),
        'out_trade_no' => $order['orderno'],
        'notify_url' => site_url() . '/notify_wxpay.php',
        'amount' => ['total' => (int)round((float)$order['money'] * 100), 'currency' => 'CNY'],
    ], JSON_UNESCAPED_UNICODE);
    [$ok, $auth] = wxpay_auth_header($cfg, 'POST', $url, $body);
    if (!$ok) return [false, $auth];
    $c = curl_init('https://api.mch.weixin.qq.com' . $url);
    curl_setopt_array($c, [
        CURLOPT_POST => true, CURLOPT_RETURNTRANSFER => true, CURLOPT_TIMEOUT => 25,
        CURLOPT_HTTPHEADER => ['Content-Type: application/json', 'Accept: application/json', 'User-Agent: faka/1.0', 'Authorization: ' . $auth],
        CURLOPT_POSTFIELDS => $body,
    ]);
    $r = curl_exec($c); $code = (int)curl_getinfo($c, CURLINFO_HTTP_CODE); $err = curl_error($c); curl_close($c);
    if (!$r) return [false, '微信请求失败：' . $err];
    $j = json_decode($r, true);
    if ($code !== 200 || empty($j['code_url'])) {
        return [false, '微信建单失败(' . $code . ')：' . ($j['message'] ?? substr($r, 0, 200))];
    }
    return [true, ['qr' => $j['code_url'], 'out_trade_no' => $order['orderno']]];
}

// 回调验签：时间戳\n随机串\n报文主体\n，用微信支付公钥验证
function wxpay_verify_notify($cfg, $headers, $body) {
    $pub = trim($cfg['public_key'] ?? '');
    if ($pub === '') return false;
    // 兼容大小写两种 header 键名（PHP 不同 SAPI/服务器传法不一致）
    $get = function ($name) use ($headers) {
        if (isset($headers[$name])) return $headers[$name];
        foreach ($headers as $k => $v) {
            if (strtolower($k) === strtolower($name)) return $v;
        }
        return '';
    };
    $ts = $get('Wechatpay-Timestamp');
    $nonce = $get('Wechatpay-Nonce');
    $sign = $get('Wechatpay-Signature');
    $serial = $get('Wechatpay-Serial');
    if ($ts === '' || $nonce === '' || $sign === '') return false;
    if (abs(time() - (int)$ts) > 300) return false;
    $key = wxpay_load_key($pub, 'public');
    if (!$key) return false;
    $msg = $ts . "\n" . $nonce . "\n" . $body . "\n";
    return openssl_verify($msg, base64_decode($sign), $key, OPENSSL_ALGO_SHA256) === 1;
}

// 主动查单：回调失败/未到达时兜底。查已支付订单走 /v3/pay/transactions/out-trade-no/{no}
// 返回 [是否成功, 微信支付订单号]
function wxpay_query_order($ch, $order) {
    $cfg = wxpay_cfg($ch);
    if ($cfg['mchid'] === '' || $cfg['private_key'] === '' || $cfg['serial_no'] === '') return [false, ''];
    $url = '/v3/pay/transactions/out-trade-no/' . rawurlencode($order['orderno']) . '?mchid=' . rawurlencode($cfg['mchid']);
    [$ok, $auth] = wxpay_auth_header($cfg, 'GET', $url, '');
    if (!$ok) return [false, ''];
    $c = curl_init('https://api.mch.weixin.qq.com' . $url);
    curl_setopt_array($c, [
        CURLOPT_RETURNTRANSFER => true, CURLOPT_TIMEOUT => 20,
        CURLOPT_HTTPHEADER => ['Accept: application/json', 'User-Agent: faka/1.0', 'Authorization: ' . $auth],
    ]);
    $r = curl_exec($c); $code = (int)curl_getinfo($c, CURLINFO_HTTP_CODE); curl_close($c);
    if (!$r || $code !== 200) return [false, ''];
    $j = json_decode($r, true);
    if (!is_array($j) || ($j['trade_state'] ?? '') !== 'SUCCESS') return [false, ''];
    $paid = (int)($j['amount']['total'] ?? 0);
    $expect = (int)round((float)$order['money'] * 100);
    if ($paid !== $expect) return [false, ''];
    return [true, $j['transaction_id'] ?? ''];
}

// 回调资源解密：AEAD_AES_256_GCM，ciphertext 末 16 位为 auth tag
function wxpay_decrypt_resource($cfg, $resource) {
    $key = $cfg['api_v3_key'] ?? '';
    if (strlen($key) !== 32) return [false, 'APIv3 密钥必须为 32 位'];
    $ct = base64_decode($resource['ciphertext'] ?? '', true);
    if ($ct === false || strlen($ct) < 16) return [false, '密文无效'];
    $tag = substr($ct, -16);
    $data = substr($ct, 0, -16);
    $plain = openssl_decrypt($data, 'aes-256-gcm', $key, OPENSSL_RAW_DATA, $resource['nonce'] ?? '', $tag, $resource['associated_data'] ?? '');
    if ($plain === false) return [false, '解密失败'];
    $j = json_decode($plain, true);
    if (!is_array($j)) return [false, '解密结果不是JSON'];
    return [true, $j];
}
