<?php
if (!defined('IN_FAKA')) define('IN_FAKA', true);

function paypal_base($ch) {
    return (int)($ch['sandbox'] ?? 1) ? 'https://api-m.sandbox.paypal.com' : 'https://api-m.paypal.com';
}

function paypal_token($ch) {
    $cid = trim($ch['client_id'] ?? '');
    $sec = trim($ch['client_secret'] ?? '');
    if ($cid === '' || $sec === '') return [false, 'PayPal 客户号或密钥未配置'];
    $c = curl_init(paypal_base($ch) . '/v1/oauth2/token');
    curl_setopt_array($c, [
        CURLOPT_POST=>true, CURLOPT_RETURNTRANSFER=>true, CURLOPT_TIMEOUT=>20,
        CURLOPT_USERPWD=>$cid . ':' . $sec,
        CURLOPT_HTTPHEADER=>['Accept: application/json','Content-Type: application/x-www-form-urlencoded'],
        CURLOPT_POSTFIELDS=>'grant_type=client_credentials',
    ]);
    $r = curl_exec($c); $err = curl_error($c); curl_close($c);
    if (!$r) return [false, 'PayPal 令牌请求失败：' . $err];
    $j = json_decode($r, true);
    if (empty($j['access_token'])) return [false, 'PayPal 令牌获取失败：' . substr($r, 0, 200)];
    return [true, $j['access_token']];
}

function paypal_http($url, $token, $post = null) {
    $c = curl_init($url);
    $opt = [CURLOPT_RETURNTRANSFER=>true, CURLOPT_TIMEOUT=>25,
        CURLOPT_HTTPHEADER=>['Accept: application/json','Content-Type: application/json','Authorization: Bearer '.$token]];
    if ($post !== null) { $opt[CURLOPT_POST]=true; $opt[CURLOPT_POSTFIELDS]=is_string($post)?$post:json_encode($post); }
    curl_setopt_array($c, $opt);
    $r = curl_exec($c); $code = (int)curl_getinfo($c, CURLINFO_HTTP_CODE); $err = curl_error($c); curl_close($c);
    return [$code, (string)$r, $err];
}

function paypal_create_order($ch, $order, $usd) {
    [$ok, $token] = paypal_token($ch);
    if (!$ok) return [false, $token];
    $ret  = site_url() . '/paypal_capture.php?orderno=' . urlencode($order['orderno']);
    $back = site_url() . '/order.php?id=' . $order['pid'];
    $body = [
        'intent' => 'CAPTURE',
        'purchase_units' => [['reference_id'=>$order['orderno'], 'amount'=>['currency_code'=>'USD','value'=>number_format($usd,2,'.','')]]],
        'application_context' => ['return_url'=>$ret, 'cancel_url'=>$back],
    ];
    [$code, $r, $err] = paypal_http(paypal_base($ch).'/v2/checkout/orders', $token, $body);
    if ($code !== 201 && $code !== 200) return [false, 'PayPal 建单失败('.$code.")：".substr($r,0,300)];
    $j = json_decode($r, true);
    $approve = '';
    foreach (($j['links'] ?? []) as $l) { if (($l['rel'] ?? '') === 'approve') { $approve = $l['href']; break; } }
    if ($approve === '') return [false, 'PayPal 未返回支付链接'];
    return [true, ['id'=>$j['id'], 'url'=>$approve]];
}

function paypal_capture_order($ch, $paypal_order_id) {
    [$ok, $token] = paypal_token($ch);
    if (!$ok) return [false, $token];
    [$code, $r, $err] = paypal_http(paypal_base($ch).'/v2/checkout/orders/'.rawurlencode($paypal_order_id).'/capture', $token, '{}');
    if ($code !== 201 && $code !== 200) return [false, 'PayPal 捕获失败('.$code.")：".substr($r,0,300)];
    $j = json_decode($r, true);
    if (($j['status'] ?? '') !== 'COMPLETED') return [false, 'PayPal 支付未完成：'.($j['status'] ?? '?')];
    $amount = 0;
    foreach (($j['purchase_units'] ?? []) as $pu) {
        foreach (($pu['payments']['captures'] ?? []) as $cap) {
            if (isset($cap['amount']['value'])) $amount = (float)$cap['amount']['value'];
        }
    }
    return [true, ['amount'=>$amount, 'id'=>$paypal_order_id]];
}

// ===== PayPal Classic NVP/SOAP（API用户名/密码/签名，个人账户可用）=====
function paypal_classic_cfg($ch) {
    $extra = json_decode($ch['extra'] ?? '', true);
    if (!is_array($extra)) $extra = [];
    return [
        'user' => trim($extra['api_user'] ?? ''),
        'pass' => trim($extra['api_pass'] ?? ''),
        'sig'  => trim($extra['api_sig'] ?? ''),
    ];
}

function paypal_classic_base($ch) {
    return (int)($ch['sandbox'] ?? 1)
        ? 'https://api-3t.sandbox.paypal.com/nvp'
        : 'https://api-3t.paypal.com/nvp';
}

function paypal_classic_url($ch) {
    return (int)($ch['sandbox'] ?? 1)
        ? 'https://www.sandbox.paypal.com/cgi-bin/webscr?cmd=_express-checkout&token='
        : 'https://www.paypal.com/cgi-bin/webscr?cmd=_express-checkout&token=';
}

// NVP 请求：把公共凭据拼进参数，curl POST，返回解析后的 key=>value
function paypal_classic_nvp($ch, array $params) {
    $cfg = paypal_classic_cfg($ch);
    if ($cfg['user'] === '' || $cfg['pass'] === '' || $cfg['sig'] === '') {
        return [false, 'PayPal 经典接口需填写 API用户名/密码/签名'];
    }
    $params = array_merge([
        'USER' => $cfg['user'],
        'PWD'  => $cfg['pass'],
        'SIGNATURE' => $cfg['sig'],
        'VERSION' => '204',
    ], $params);
    $c = curl_init(paypal_classic_base($ch));
    curl_setopt_array($c, [
        CURLOPT_POST => true,
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_TIMEOUT => 25,
        CURLOPT_POSTFIELDS => http_build_query($params),
    ]);
    $r = curl_exec($c);
    $err = curl_error($c);
    curl_close($c);
    if (!$r) return [false, 'PayPal 请求失败：' . $err];
    $out = [];
    parse_str($r, $out);
    if (strtoupper($out['ACK'] ?? '') !== 'SUCCESS' && strtoupper($out['ACK'] ?? '') !== 'SUCCESSWITHWARNING') {
        return [false, 'PayPal 返回错误：' . ($out['L_ERRORMSG0'] ?? ($out['ACK'] ?? substr($r, 0, 200)))];
    }
    return [true, $out];
}

// 建单：SetExpressCheckout，返回跳转地址（token 存订单 tradeno）
function paypal_classic_set($ch, $order, $usd) {
    [$ok, $r] = paypal_classic_nvp($ch, [
        'METHOD' => 'SetExpressCheckout',
        'PAYMENTREQUEST_0_PAYMENTACTION' => 'Sale',
        'PAYMENTREQUEST_0_AMT' => number_format($usd, 2, '.', ''),
        'PAYMENTREQUEST_0_CURRENCYCODE' => 'USD',
        'PAYMENTREQUEST_0_ITEMAMT' => number_format($usd, 2, '.', ''),
        'L_ITEMTOKEN0' => $order['orderno'],
        'L_PAYMENTREQUEST_0_NAME0' => mb_substr($order['pname'], 0, 120),
        'L_PAYMENTREQUEST_0_AMT0' => number_format($usd, 2, '.', ''),
        'L_PAYMENTREQUEST_0_QTY0' => 1,
        'RETURNURL' => site_url() . '/paypal_capture.php?orderno=' . urlencode($order['orderno']),
        'CANCELURL' => site_url() . '/order.php?id=' . $order['pid'],
        'NOSHIPPING' => 1,
        'LOCALECODE' => 'US',
    ]);
    if (!$ok) return [false, $r];
    $token = $r['TOKEN'] ?? '';
    if ($token === '') return [false, 'PayPal 未返回 TOKEN'];
    return [true, ['token' => $token, 'url' => paypal_classic_url($ch) . rawurlencode($token)]];
}

// 取买家 PayerID：GetExpressCheckoutDetails
function paypal_classic_details($ch, $token) {
    [$ok, $r] = paypal_classic_nvp($ch, [
        'METHOD' => 'GetExpressCheckoutDetails',
        'TOKEN' => $token,
    ]);
    if (!$ok) return [false, $r];
    return [true, ['payerid' => $r['PAYERID'] ?? '', 'amount' => (float)($r['PAYMENTREQUEST_0_AMT'] ?? 0)]];
}

// 完成扣款：DoExpressCheckoutPayment
function paypal_classic_do($ch, $token, $payerid, $usd) {
    [$ok, $r] = paypal_classic_nvp($ch, [
        'METHOD' => 'DoExpressCheckoutPayment',
        'TOKEN' => $token,
        'PAYERID' => $payerid,
        'PAYMENTREQUEST_0_PAYMENTACTION' => 'Sale',
        'PAYMENTREQUEST_0_AMT' => number_format($usd, 2, '.', ''),
        'PAYMENTREQUEST_0_CURRENCYCODE' => 'USD',
    ]);
    if (!$ok) return [false, $r];
    $state = strtoupper($r['PAYMENTINFO_0_PAYMENTSTATUS'] ?? '');
    if (!in_array($state, ['COMPLETED', 'PROCESSED'], true)) {
        return [false, 'PayPal 支付未完成：' . ($r['PAYMENTINFO_0_PAYMENTSTATUS'] ?? '?')];
    }
    $amount = (float)($r['PAYMENTINFO_0_AMT'] ?? 0);
    return [true, ['amount' => $amount, 'txid' => $r['PAYMENTINFO_0_TRANSACTIONID'] ?? $token]];
}
