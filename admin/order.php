<?php
require __DIR__ . '/_init.php';
require_admin();
require dirname(__DIR__) . '/includes/pay.php';
require dirname(__DIR__) . '/includes/deliver.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $act = $_POST['act'] ?? '';
    if ($act === 'status') {
        $id = (int)($_POST['id'] ?? 0);
        $status = (int)($_POST['status'] ?? 0);
        q('UPDATE ' . T('order') . ' SET status=? WHERE id=?', [$status, $id]);
        ok();
    }
    if ($act === 'confirm') {
        $id = (int)($_POST['id'] ?? 0);
        $o = one('SELECT * FROM ' . T('order') . ' WHERE id=?', [$id]);
        if (!$o) fail('订单不存在');
        if ((int)$o['status'] !== 1) fail('订单非待核单状态，无法确认发货');
        $r = deliver_order($o['orderno'], 'manual-confirm');
        if (!$r['ok']) fail($r['msg']);
        ok(['cards'=>$r['cards'] ?? '']);
    }
    if ($act === 'redeliver') {
        $id = (int)($_POST['id'] ?? 0);
        $o = one('SELECT * FROM ' . T('order') . ' WHERE id=?', [$id]);
        if (!$o) fail('订单不存在');
        $DB->beginTransaction();
        $p = one('SELECT reusable FROM ' . T('product') . ' WHERE id=?', [$o['pid']]);
        $reusable = $p && (int)($p['reusable'] ?? 0) === 1;
        $need = max(1,(int)$o['num']);
        $lines = []; $used = 0;
        if ($reusable) {
            // 固定卡密补发：取同一张卡，不标记已售、不减库存
            $card = one('SELECT km FROM ' . T('card') . ' WHERE pid=? AND status=0 ORDER BY id ASC LIMIT 1', [$o['pid']]);
            if (!$card) { $DB->rollBack(); fail('固定卡密未配置，无法补发'); }
            $lines[] = $card['km'];
        } else {
            $cards = q('SELECT id,km FROM ' . T('card') . ' WHERE pid=? AND status=0 ORDER BY id ASC LIMIT ' . $need . ' FOR UPDATE', [$o['pid']])->fetchAll();
            if (count($cards) < $need) { $DB->rollBack(); fail('库存不足，无法补发'); }
            foreach ($cards as $c) {
                q('UPDATE ' . T('card') . ' SET status=1,orderno=?,usetime=NOW() WHERE id=?', [$o['orderno'], $c['id']]);
                $lines[] = $c['km'];
            }
            $used = count($cards);
        }
        $old = $o['cards'] ? $o['cards'] . "\n" : '';
        q('UPDATE ' . T('order') . ' SET status=2,cards=? WHERE id=?', [$old . implode("\n",$lines), $id]);
        if ($reusable) q('UPDATE ' . T('product') . ' SET sales=sales+? WHERE id=?', [$need, $o['pid']]);
        else q('UPDATE ' . T('product') . ' SET stock=GREATEST(stock-?,0),sales=sales+? WHERE id=?', [$used, $used, $o['pid']]);
        $DB->commit();
        // 补发也同步发一份到买家邮箱（失败不影响补发结果）
        try {
            require_once dirname(__DIR__) . '/includes/mail.php';
            $finalCards = (string)val('SELECT cards FROM ' . T('order') . ' WHERE id=?', [$o['id']]);
            send_order_mail($o['orderno'], $finalCards);
        } catch (Throwable $e) { /* 邮件失败由 mail.log 记录 */ }
        ok();
    }
    if ($act === 'preview_clean' || $act === 'cleanorders') {
        // 仅清理「待支付(status=0)」且超过指定小时的订单；未支付订单不占用卡密
        $hours = max(1, min(8760, (int)($_POST['hours'] ?? 24)));
        $where = 'status=0 AND addtime < DATE_SUB(NOW(), INTERVAL ? HOUR)';
        $cnt = (int)val('SELECT COUNT(*) FROM ' . T('order') . ' WHERE ' . $where, [$hours]);
        if ($act === 'preview_clean') ok(['count' => $cnt, 'hours' => $hours]);
        if ($cnt === 0) ok(['count' => 0, 'hours' => $hours]);
        $n = execsql('DELETE FROM ' . T('order') . ' WHERE ' . $where, [$hours]);
        ok(['count' => $n, 'hours' => $hours]);
    }
    if ($act === 'delete') { q('DELETE FROM ' . T('order') . ' WHERE id=?', [(int)($_POST['id'] ?? 0)]); ok(); }
}

$status = $_GET['status'] ?? '';
$kw = trim($_GET['kw'] ?? '');
$where = []; $args = [];
if ($status !== '') { $where[] = 'o.status=?'; $args[] = (int)$status; }
if ($kw !== '') { $where[] = '(o.orderno LIKE ? OR o.contact LIKE ? OR o.input LIKE ?)'; $args[]="%$kw%"; $args[]="%$kw%"; $args[]="%$kw%"; }
$wsql = $where ? ('WHERE ' . implode(' AND ', $where)) : '';
$orders = all('SELECT o.* FROM ' . T('order') . ' o ' . $wsql . ' ORDER BY o.id DESC LIMIT 200', $args);
include __DIR__ . '/header.php';
?>
<div class="page-title"><h1>订单管理</h1></div>
<div class="panel">
  <div class="filter-bar"><form id="cleanForm" class="inline-form" onsubmit="return false">
    <span class="muted">一键清空未支付订单：</span>
    <span>超过</span><input type="number" id="cleanHours" value="24" min="1" max="8760" style="width:80px"><span>小时</span>
    <button type="button" class="ghost-btn sm" id="previewCleanBtn">预览数量</button>
    <button type="button" class="primary-btn sm" id="cleanOrdersBtn">一键清空</button>
    <span class="muted" id="cleanTip">仅清理待支付订单，不影响已付款/已发货订单</span>
  </form></div>
  <div class="filter-bar"><form method="get" class="inline-form">
    <select name="status"><option value="">全部状态</option><option value="0" <?= $status==='0'?'selected':'' ?>>待支付</option><option value="1" <?= $status==='1'?'selected':'' ?>>确认中</option><option value="2" <?= $status==='2'?'selected':'' ?>>已发货</option><option value="3" <?= $status==='3'?'selected':'' ?>>已退款</option></select>
    <input type="text" name="kw" value="<?= h($kw) ?>" placeholder="订单号/联系方式">
    <button type="submit" class="ghost-btn sm">筛选</button>
  </form><span class="muted">最多显示 200 条</span></div>
  <div class="table-wrap"><table>
  <thead><tr><th>ID</th><th>订单号</th><th>商品</th><th>数量</th><th>金额</th><th>买家输入</th><th>状态</th><th>时间</th><th>操作</th></tr></thead>
  <tbody>
  <?php if (!$orders): ?><tr><td colspan="9" class="empty-cell">暂无订单</td></tr><?php endif; ?>
  <?php foreach ($orders as $o): ?>
  <tr><td><?= $o['id'] ?></td><td><code><?= h($o['orderno']) ?></code></td><td><?= h($o['pname']) ?></td><td><?= $o['num'] ?></td>
  <td>¥<?= number_format((float)$o['money'],2) ?></td><td><?= h($o['input'] ?: ($o['contact'] ?: '-')) ?></td>
  <td><span class="badge <?= $o['status'] ?>"><?= [0=>'待支付',1=>'确认中',2=>'已发货',3=>'已退款'][(int)$o['status']] ?? '?' ?></span></td>
  <td><?= h($o['addtime']) ?></td>
  <td class="ops"><a href="javascript:;" class="op view" data-o="<?= h(json_encode(['no'=>$o['orderno'],'cards'=>$o['cards'],'status'=>(int)$o['status'],'paycode'=>$o['paycode'],'pay_amount'=>$o['pay_amount'],'money'=>$o['money'],'contact'=>$o['contact']], JSON_UNESCAPED_UNICODE)) ?>">详情</a>
  <?php if ((int)$o['status'] === 1): ?><a href="javascript:;" class="op confirm" data-id="<?= $o['id'] ?>">确认发货</a><?php endif; ?>
  <?php if ((int)$o['status'] >= 1): ?><a href="javascript:;" class="op re" data-id="<?= $o['id'] ?>">补发</a><?php endif; ?>
  <a href="javascript:;" class="op del" data-id="<?= $o['id'] ?>">删除</a></td></tr>
  <?php endforeach; ?>
  </tbody></table></div>
</div>
<div class="modal" id="modal" hidden><div class="modal-box"><h3>订单详情</h3><div id="detail"></div>
<div class="modal-actions"><button type="button" class="ghost-btn" id="closeBtn">关闭</button></div></div></div>
<script>
var modal=document.getElementById('modal');
document.querySelectorAll('.view').forEach(function(b){b.onclick=function(){var o=JSON.parse(b.dataset.o);
  var st={0:'待支付',1:'待核单',2:'已发货',3:'已退款'}[o.status]||o.status;
  var html='<div class="detail-row"><span>订单号</span><code>'+esc(o.no)+'</code></div><div class="detail-row"><span>状态</span>'+st+'</div>';
  html+='<div class="detail-row"><span>金额</span>¥'+esc(o.money)+'</div>';
  if(o.paycode)html+='<div class="detail-row"><span>支付方式</span><code>'+esc(o.paycode)+'</code></div>';
  if(o.contact)html+='<div class="detail-row"><span>买家联系</span>'+esc(o.contact)+'</div>';
  html+='<div class="detail-row"><span>卡密</span></div><pre class="detail-cards">'+(o.cards?esc(o.cards).split('\n').map(esc).join('\n'):'尚未发货')+'</pre>';
  document.getElementById('detail').innerHTML=html;modal.hidden=false;};});
document.getElementById('closeBtn').onclick=function(){modal.hidden=true;};
document.querySelectorAll('.confirm').forEach(function(b){b.onclick=function(){if(!confirm('确认已收到该订单付款并发放卡密？'))return;post({act:'confirm',id:b.dataset.id});};});
document.querySelectorAll('.re').forEach(function(b){b.onclick=function(){if(!confirm('确认补发卡密？将重新从库存取卡追加到该订单。'))return;post({act:'redeliver',id:b.dataset.id});};});
document.querySelectorAll('.del').forEach(function(b){b.onclick=function(){if(!confirm('确认删除该订单？'))return;post({act:'delete',id:b.dataset.id});};});
function esc(s){return String(s==null?'':s).replace(/[&<>"']/g,function(c){return {'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c];});}
function post(data){if(!(data instanceof FormData)&&!(data instanceof URLSearchParams))data=new URLSearchParams(data);fetch(location.href,{method:'POST',body:data}).then(r=>r.json()).then(function(d){if(d.ok)location.reload();else alert(d.msg);}).catch(function(){alert('操作失败，请检查网络或登录状态');});}
var cleanHours=document.getElementById('cleanHours'),cleanTip=document.getElementById('cleanTip');
function cleanReq(act,cb){var fd=new URLSearchParams();fd.append('act',act);fd.append('hours',cleanHours.value);
  fetch(location.href,{method:'POST',body:fd}).then(r=>r.json()).then(cb).catch(function(){cleanTip.textContent='操作失败，请检查网络';});}
document.getElementById('previewCleanBtn').onclick=function(){
  if(!/^\d+$/.test(cleanHours.value)||+cleanHours.value<1){cleanTip.textContent='请填写有效小时数';return;}
  cleanTip.textContent='查询中...';
  cleanReq('preview_clean',function(d){if(d.ok)cleanTip.textContent='共 '+d.count+' 笔超过 '+d.hours+' 小时仍未支付的订单';else cleanTip.textContent=d.msg||'查询失败';});};
document.getElementById('cleanOrdersBtn').onclick=function(){
  if(!/^\d+$/.test(cleanHours.value)||+cleanHours.value<1){cleanTip.textContent='请填写有效小时数';return;}
  cleanReq('preview_clean',function(d){
    if(!d.ok){cleanTip.textContent=d.msg||'查询失败';return;}
    if(d.count<=0){cleanTip.textContent='没有需要清理的订单';return;}
    if(!confirm('确认清空 '+d.count+' 笔超过 '+d.hours+' 小时仍未支付的订单？此操作不可恢复。'))return;
    cleanReq('cleanorders',function(r){if(r.ok){alert('已清空 '+r.count+' 笔无效订单');location.reload();}else cleanTip.textContent=r.msg||'清理失败';});});};
</script>
<?php include __DIR__ . '/footer.php'; ?>
