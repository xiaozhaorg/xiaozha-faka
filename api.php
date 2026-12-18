<?php
define('IN_FAKA', true);
require __DIR__ . '/includes/db.php';
require __DIR__ . '/includes/common.php';
require __DIR__ . '/includes/pay.php';
require __DIR__ . '/includes/deliver.php';

$act = $_GET['act'] ?? '';

if ($act === 'create') {
    $pid = (int)($_POST['pid'] ?? 0);
    $num = max(1, min(100, (int)($_POST['num'] ?? 1)));
    $input = trim($_POST['input'] ?? '');
    $contact = trim($_POST['contact'] ?? '');
    $email = trim($_POST['email'] ?? '');
    // 兼容旧习惯：联系方式填了邮箱且未单独填邮箱时，自动作为收件邮箱
    if ($email === '' && $contact !== '' && filter_var($contact, FILTER_VALIDATE_EMAIL)) $email = $contact;
    if ($email !== '' && !filter_var($email, FILTER_VALIDATE_EMAIL)) fail('邮箱格式不正确');
    if ($email !== '') $email = mb_substr($email, 0, 128);
    // 邮箱同时作为联系方式，便于按邮箱/联系方式查单
    if ($contact === '' && $email !== '') $contact = $email;
    $p = one('SELECT * FROM ' . T('product') . ' WHERE id=? AND status=1', [$pid]);
    if (!$p) fail('商品不存在');
    if ((int)($p['reusable'] ?? 0) === 1) {
        // 固定卡密：可重复售卖，只需至少配置一张卡
        if (!one('SELECT id FROM ' . T('card') . ' WHERE pid=? AND status=0 LIMIT 1', [$pid])) fail('商品尚未配置固定卡密');
    } elseif ($p['stock'] < $num) fail('库存不足，请联系客服');
    $money = round((float)$p['price'] * $num, 2);
    $orderno = tradeno();
    q('INSERT INTO ' . T('order') . ' (orderno,pid,pname,num,money,input,contact,email,status,addtime) VALUES (?,?,?,?,?,?,?,?,0,NOW())',
      [$orderno, $pid, $p['name'], $num, $money, $input, $contact, $email]);
    $channels = enabled_channels();
    foreach ($channels as &$c) { $c['mode'] = channel_mode($c); $c['types'] = implode(',', channel_types($c)); }
    ok(['orderno' => $orderno, 'money' => $money, 'channels' => $channels, 'typeNames' => ['epay'=>'易支付','alipay'=>'支付宝','wxpay'=>'微信支付','usdt'=>'USDT','paypal'=>'PayPal','qqpay'=>'QQ钱包','tenpay'=>'财付通','bank'=>'银行卡']]);
}

if ($act === 'channels') {
    $channels = enabled_channels();
    foreach ($channels as &$c) { $c['mode'] = channel_mode($c); $c['types'] = implode(',', channel_types($c)); }
    ok(['channels' => $channels, 'typeNames' => ['epay'=>'易支付','alipay'=>'支付宝','wxpay'=>'微信支付','usdt'=>'USDT','paypal'=>'PayPal','paypal_classic'=>'PayPal','qqpay'=>'QQ钱包','tenpay'=>'财付通','bank'=>'银行卡']]);
}

if ($act === 'pay') {
    $orderno = trim($_GET['orderno'] ?? '');
    $code = trim($_GET['code'] ?? '');
    $type = trim($_GET['type'] ?? 'alipay');
    $order = one('SELECT * FROM ' . T('order') . ' WHERE orderno=?', [$orderno]);
    if (!$order) fail('订单不存在');
    if ((int)$order['status'] !== 0) fail('订单状态异常');
    $ch = pay_channel($code);
    if (!$ch) fail('该支付方式不可用');
    $mode = channel_mode($ch);

    if ($mode === 'epay') {
        if (!in_array($type, channel_types($ch), true)) $type = 'alipay';
        $url = build_pay_url($ch, $order, $type);
        if (!$url) fail('支付渠道未配置API地址');
        q('UPDATE ' . T('order') . ' SET paycode=? WHERE id=?', [$code, $order['id']]);
        json_out(['ok' => true, 'mode' => 'epay', 'url' => $url]);
    }

    if ($mode === 'usdt') {
        require __DIR__ . '/includes/usdt.php';
        $addr = trim($ch['address'] ?? '');
        if ($addr === '') fail('USDT收款地址未配置');
        $amount = usdt_order_amount($order, $ch);
        if ($amount <= 0) fail('USDT汇率未配置');
        q('UPDATE ' . T('order') . ' SET paycode=?,pay_amount=?,pay_addr=? WHERE id=?', [$code, $amount, $addr, $order['id']]);
        json_out(['ok'=>true, 'mode'=>'usdt', 'address'=>$addr, 'network'=>usdt_network($ch),
                  'amount'=>number_format($amount, 6, '.', ''), 'contract'=>usdt_contract($ch)]);
    }

    if ($mode === 'paypal') {
        require __DIR__ . '/includes/paypal.php';
        $rate = (float)($ch['rate'] ?? 0);
        if ($rate <= 0) fail('PayPal汇率未配置');
        $usd = round((float)$order['money'] / $rate, 2);
        [$ok, $r] = paypal_create_order($ch, $order, $usd);
        if (!$ok) fail($r);
        q('UPDATE ' . T('order') . ' SET paycode=?,pay_amount=?,tradeno=? WHERE id=?', [$code, $usd, $r['id'], $order['id']]);
        json_out(['ok'=>true, 'mode'=>'paypal', 'url'=>$r['url']]);
    }

    if ($mode === 'paypal_classic') {
        require __DIR__ . '/includes/paypal.php';
        $rate = (float)($ch['rate'] ?? 0);
        if ($rate <= 0) fail('PayPal汇率未配置');
        $usd = round((float)$order['money'] / $rate, 2);
        if ($usd < 0.01) $usd = 0.01;
        [$ok, $r] = paypal_classic_set($ch, $order, $usd);
        if (!$ok) fail($r);
        q('UPDATE ' . T('order') . ' SET paycode=?,pay_amount=?,tradeno=? WHERE id=?', [$code, $usd, $r['token'], $order['id']]);
        json_out(['ok'=>true, 'mode'=>'paypal', 'url'=>$r['url']]);
    }

    if ($mode === 'alipay' || $mode === 'wxpay') {
        if ($mode === 'alipay') {
            require __DIR__ . '/includes/alipay.php';
            [$ok, $r] = alipay_create_qr($ch, $order);
        } else {
            require __DIR__ . '/includes/wxpay.php';
            [$ok, $r] = wxpay_create_qr($ch, $order);
        }
        if (!$ok) fail($r);
        q('UPDATE ' . T('order') . ' SET paycode=?,pay_amount=? WHERE id=?', [$code, $order['money'], $order['id']]);
        json_out(['ok'=>true, 'mode'=>'official', 'qr'=>$r['qr'], 'typeName'=>pay_type_name($mode),
                  'amount'=>number_format((float)$order['money'], 2, '.', ''), 'orderno'=>$order['orderno']]);
    }

    if ($mode === 'qrcode') {
        $qr = trim($ch['apiurl'] ?? '');
        if ($qr === '') fail('收款码图片未配置');
        $types = channel_types($ch);
        $type = in_array($type, $types, true) ? $type : $types[0];
        q('UPDATE ' . T('order') . ' SET paycode=?,pay_amount=? WHERE id=?', [$code, $order['money'], $order['id']]);
        json_out(['ok'=>true, 'mode'=>'qrcode', 'qr'=>$qr, 'account'=>trim($ch['address'] ?? ''),
                  'amount'=>number_format((float)$order['money'], 2, '.', ''), 'typeName'=>pay_type_name($type),
                  'orderno'=>$order['orderno']]);
    }

    fail('不支持的支付模式');
}

// 收款码：买家扫码付款后点击"我已完成付款"，订单进入待核单(1)
if ($act === 'markpaid') {
    $orderno = trim($_GET['orderno'] ?? '');
    $order = one('SELECT * FROM ' . T('order') . ' WHERE orderno=?', [$orderno]);
    if (!$order) fail('订单不存在');
    if ((int)$order['status'] !== 0) fail('订单状态异常');
    $ch = pay_channel($order['paycode']);
    if (!$ch || channel_mode($ch) !== 'qrcode') fail('该订单非收款码支付');
    q('UPDATE ' . T('order') . ' SET status=1 WHERE id=? AND status=0', [$order['id']]);
    ok(['status'=>1]);
}

// USDT到账检查：前端轮询/定时任务调用，到账则发货
if ($act === 'checkusdt') {
    require __DIR__ . '/includes/usdt.php';
    $orderno = trim($_GET['orderno'] ?? '');
    $order = one('SELECT * FROM ' . T('order') . ' WHERE orderno=?', [$orderno]);
    if (!$order) fail('订单不存在');
    if ((int)$order['status'] !== 0) {
        json_out(['ok'=>true, 'paid'=>true, 'status'=>(int)$order['status'],
                  'cards'=>(int)$order['status']===2 ? $order['cards'] : null]);
    }
    if (($order['pay_addr'] ?? '') === '' || (float)($order['pay_amount'] ?? 0) <= 0) fail('订单未初始化USDT支付信息');
    $ch = pay_channel($order['paycode']);
    if (!$ch) fail('支付渠道不可用');
    [$paid, $txid] = check_usdt_order($order, $ch);
    if ($paid) {
        $r = deliver_order($orderno, $txid);
        json_out(['ok'=>true, 'paid'=>(bool)($r['ok'] ?? false), 'status'=>2,
                  'cards'=>($r['ok'] ?? false) ? $r['cards'] : null, 'msg'=>$r['msg'] ?? '']);
    }
    json_out(['ok'=>true, 'paid'=>false, 'status'=>0]);
}

// 官方支付（微信/支付宝）前端轮询：本地未发货则主动向官方查单，确认到账即发货
// 解决回调验签失败/未到达时订单一直停在待支付、前端二维码不跳转的问题
if ($act === 'checkpay') {
    $orderno = trim($_GET['orderno'] ?? '');
    $order = one('SELECT * FROM ' . T('order') . ' WHERE orderno=?', [$orderno]);
    if (!$order) fail('订单不存在');
    if ((int)$order['status'] === 2) {
        json_out(['ok'=>true, 'paid'=>true, 'status'=>2, 'cards'=>$order['cards']]);
    }
    if ((int)$order['status'] !== 0) {
        json_out(['ok'=>true, 'paid'=>false, 'status'=>(int)$order['status']]);
    }
    $ch = pay_channel($order['paycode']);
    if (!$ch) json_out(['ok'=>true, 'paid'=>false, 'status'=>0]);
    $mode = channel_mode($ch);
    $paid = false; $tradeno = '';
    if ($mode === 'wxpay') {
        require __DIR__ . '/includes/wxpay.php';
        [$paid, $tradeno] = wxpay_query_order($ch, $order);
    } elseif ($mode === 'alipay') {
        require __DIR__ . '/includes/alipay.php';
        [$paid, $tradeno] = alipay_query_order($ch, $order);
    }
    if ($paid) {
        $r = deliver_order($orderno, $tradeno);
        json_out(['ok'=>true, 'paid'=>true, 'status'=>2,
                  'cards'=>($r['ok'] ?? false) ? $r['cards'] : '', 'msg'=>$r['msg'] ?? '']);
    }
    json_out(['ok'=>true, 'paid'=>false, 'status'=>0]);
}

if ($act === 'query') {
    // key 支持订单号 / 邮箱 / 联系方式 / 下单输入项；orderno 为旧参数保留兼容
    $key = trim($_GET['key'] ?? '');
    if ($key === '') $key = trim($_GET['orderno'] ?? '');
    if ($key === '') fail('请输入订单号、邮箱或联系方式');
    $key = mb_substr($key, 0, 128);

    $fmt = function ($o) {
        return [
            'orderno' => $o['orderno'],
            'pname' => $o['pname'],
            'num' => (int)$o['num'],
            'money' => number_format((float)$o['money'], 2),
            'status' => (int)$o['status'],
            'statusText' => [0=>'待支付',1=>'支付确认中',2=>'已发货',3=>'已退款'][(int)$o['status']] ?? '未知',
            'cards' => (int)$o['status'] === 2 ? $o['cards'] : null,
            'addtime' => $o['addtime'],
            'paytime' => $o['paytime'],
        ];
    };
    $cols = 'orderno,pname,num,money,status,cards,addtime,paytime';

    // 订单号精确匹配：唯一订单，直接返回
    $o = one('SELECT ' . $cols . ' FROM ' . T('order') . ' WHERE orderno=?', [$key]);
    if ($o) ok(['mode' => 'one', 'order' => $fmt($o)]);

    // 邮箱 / 联系方式 / 买家输入：模糊匹配，最多返回 20 条
    if (mb_strlen($key) < 3) fail('请输入至少 3 个字符');
    $like = '%' . $key . '%';
    $rows = all('SELECT ' . $cols . ' FROM ' . T('order')
        . ' WHERE email LIKE ? OR contact LIKE ? OR input LIKE ? ORDER BY id DESC LIMIT 20', [$like, $like, $like]);
    if (!$rows) fail('未找到相关订单，请确认邮箱或联系方式与下单时填写的一致');
    $orders = [];
    foreach ($rows as $r) $orders[] = $fmt($r);
    ok(['mode' => 'list', 'orders' => $orders, 'count' => count($orders)]);
}

fail('无效请求');
