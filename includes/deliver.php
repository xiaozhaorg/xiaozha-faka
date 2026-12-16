<?php
if (!defined('IN_FAKA')) define('IN_FAKA', true);

// 公共发货：事务 + FOR UPDATE 原子取卡，三种支付方式共用
function deliver_order($orderno, $tradeno = '') {
    global $DB;
    $DB->beginTransaction();
    try {
        $o = one('SELECT * FROM ' . T('order') . ' WHERE orderno=? FOR UPDATE', [$orderno]);
        if (!$o) { $DB->rollBack(); return ['ok'=>false,'msg'=>'订单不存在']; }
        // 0=待支付(易支付/USDT/PayPal回调) 1=买家已确认付款待核单(收款码)，均可发货
        if (!in_array((int)$o['status'], [0,1], true)) {
            $DB->rollBack();
            return ['ok'=>true,'repeat'=>true,'status'=>(int)$o['status'],'cards'=>$o['cards'],'msg'=>'订单已处理'];
        }
        $need = max(1, (int)$o['num']);
        $p = one('SELECT reusable FROM ' . T('product') . ' WHERE id=?', [$o['pid']]);
        $reusable = $p && (int)($p['reusable'] ?? 0) === 1;
        if ($reusable) {
            // 固定卡密模式：同一张卡可重复售卖，不标记已售、不扣库存
            $card = one('SELECT km FROM ' . T('card') . ' WHERE pid=? AND status=0 ORDER BY id ASC LIMIT 1', [$o['pid']]);
            if (!$card) { $DB->rollBack(); return ['ok'=>false,'msg'=>'固定卡密未配置，请先为商品导入卡密']; }
            $cardText = $card['km'];
        } else {
            $cards = all('SELECT id,km FROM ' . T('card') . ' WHERE pid=? AND status=0 ORDER BY id ASC LIMIT ' . $need . ' FOR UPDATE', [$o['pid']]);
            if (count($cards) < $need) { $DB->rollBack(); return ['ok'=>false,'msg'=>'卡密库存不足']; }
            $lines = [];
            foreach ($cards as $c) {
                q('UPDATE ' . T('card') . ' SET status=1,orderno=?,usetime=NOW() WHERE id=? AND status=0', [$orderno, $c['id']]);
                $lines[] = $c['km'];
            }
            $cardText = implode("\n", $lines);
        }
        if ($tradeno === '') $tradeno = $o['tradeno'];
        q('UPDATE ' . T('order') . ' SET status=2,tradeno=?,cards=?,paytime=NOW() WHERE id=?', [$tradeno, $cardText, $o['id']]);
        if ($reusable) {
            // 固定卡密不消耗库存，仅累计销量
            q('UPDATE ' . T('product') . ' SET sales=sales+? WHERE id=?', [$need, $o['pid']]);
        } else {
            q('UPDATE ' . T('product') . ' SET stock=GREATEST(stock-?,0),sales=sales+? WHERE id=?', [$need, $need, $o['pid']]);
        }
        $DB->commit();
        // 发货事务完成后再发邮件，失败不影响买家查单
        $mail = ['ok'=>false,'skip'=>true,'msg'=>'未发送'];
        try {
            require_once __DIR__ . '/mail.php';
            $mail = send_order_mail($orderno, $cardText);
        } catch (Throwable $e) {
            if (function_exists('mail_log')) mail_log('deliver mail error: ' . $e->getMessage());
            $mail = ['ok'=>false,'skip'=>false,'msg'=>$e->getMessage()];
        }
        return ['ok'=>true,'status'=>2,'cards'=>$cardText,'msg'=>'发货成功','mail'=>$mail];
    } catch (Throwable $e) {
        if ($DB->inTransaction()) $DB->rollBack();
        return ['ok'=>false,'msg'=>$e->getMessage()];
    }
}
