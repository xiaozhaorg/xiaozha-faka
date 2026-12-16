<?php
define('IN_FAKA', true);
require __DIR__ . '/includes/db.php';
require __DIR__ . '/includes/common.php';
require __DIR__ . '/includes/pay.php';
$orderno = trim($_GET['orderno'] ?? '');
$order = $orderno !== '' ? one('SELECT * FROM ' . T('order') . ' WHERE orderno=?', [$orderno]) : null;
$status = $order ? (int)$order['status'] : -1;
// 判断轮询方式：USDT 走 checkusdt；官方微信/支付宝走 checkpay；其余走 query
$pollAct = 'query';
$pollMode = '';
if ($order && ($order['paycode'] ?? '') !== '') {
    $ch = pay_channel($order['paycode']);
    if ($ch) {
        $pollMode = channel_mode($ch);
        if ($pollMode === 'usdt') $pollAct = 'checkusdt';
        elseif ($pollMode === 'wxpay' || $pollMode === 'alipay') $pollAct = 'checkpay';
    }
}
$pageTitle = '支付结果';
include __DIR__ . '/includes/header.php';
?>
<main class="wrap main narrow">
  <div class="panel">
    <div class="panel-head"><h2>支付结果</h2></div>
    <div class="panel-body">
      <?php if (!$order): ?>
        <div class="alert err">订单不存在，请 <a href="/query.php">查询订单</a></div>
      <?php else: ?>
      <div class="result-card">
        <div class="res-row"><span>订单号</span><code><?= h($order['orderno']) ?></code></div>
        <div class="res-row"><span>商品</span><span><?= h($order['pname']) ?> × <?= (int)$order['num'] ?></span></div>
        <div class="res-row"><span>金额</span><span>¥<?= number_format((float)$order['money'], 2) ?></span></div>
        <div class="res-row"><span>状态</span><span class="badge <?= $status ?>" id="stBadge"><?= [0=>'待支付',1=>'支付确认中',2=>'已发货',3=>'已退款'][$status] ?? '未知' ?></span></div>
      </div>
      <?php if ($status === 2): ?>
        <div class="card-result">
          <div class="card-result-title">您的卡密</div>
          <div class="card-result-body" id="cardBody"><?= nl2br(h($order['cards'])) ?></div>
          <button type="button" class="copy-btn" id="copyCards">复制卡密</button>
        </div>
        <?php if (!empty($order['email'])): ?>
        <p class="tip" style="margin-top:14px">卡密已发送至 <strong><?= h($order['email']) ?></strong></p>
        <?php endif; ?>
        <p class="tip" style="margin-top:14px"><a href="/">返回首页</a>　<a href="/query.php?orderno=<?= urlencode($order['orderno']) ?>">查看订单</a></p>
      <?php elseif ($status === 1): ?>
        <div class="alert" style="margin-top:16px" id="waitTip">买家已确认付款，等待商家核单发货。发卡后本页会自动显示卡密。</div>
        <p class="tip">若已发货但未刷新，可 <a href="javascript:location.reload()">点此刷新</a>　<a href="/query.php?orderno=<?= urlencode($order['orderno']) ?>">查询订单</a></p>
      <?php else: ?>
        <div class="alert" style="margin-top:16px" id="waitTip">支付确认中，请稍候…到账后本页会自动显示卡密。</div>
        <p class="tip">若已付款但未刷新，可 <a href="javascript:location.reload()">点此刷新</a>　<a href="/query.php?orderno=<?= urlencode($order['orderno']) ?>">查询订单</a></p>
      <?php endif; ?>
      <?php endif; ?>
    </div>
  </div>
</main>
<script>
function esc(s){return String(s==null?'':s).replace(/[&<>"']/g,function(c){return {'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c];});}
function copyCards(){
  var el=document.getElementById('cardBody'); if(!el)return;
  var text=el.innerText.replace(/\n+/g,'\n').trim();
  if(navigator.clipboard)navigator.clipboard.writeText(text);
  else{var t=document.createElement('textarea');t.value=text;document.body.appendChild(t);t.select();document.execCommand('copy');t.remove();}
  this.textContent='已复制';
}
var cb=document.getElementById('copyCards'); if(cb)cb.addEventListener('click',copyCards);
<?php if ($order && ($status === 0 || $status === 1)): ?>
var orderno=<?= json_encode($order['orderno']) ?>;
var pollAct=<?= json_encode($pollAct) ?>;
var tries=0, done=false;
function check(){
  if(done)return;
  var url='/api.php?act='+pollAct+'&orderno='+encodeURIComponent(orderno);
  fetch(url).then(function(r){return r.json();}).then(function(d){
    var paid=false, cards='';
    if(pollAct==='query'){ paid=d.ok&&d.order&&d.order.status===2; cards=d.order&&d.order.cards||''; }
    else{ paid=d.ok&&d.paid&&(d.status===2); cards=d.cards||''; }
    var tip=document.getElementById('waitTip');
    if(paid){
      done=true;
      if(tip)tip.innerHTML='<span style="color:var(--ok)">支付成功，正在显示卡密…</span>';
      location.reload();
      return;
    }
    tries++;
    if(tip&&tries%4===0)tip.textContent='仍在确认支付，请稍候…（已查询 '+tries+' 次，可随时刷新或去查单）';
  }).catch(function(){});
}
setInterval(check, 3000);
check();
<?php endif; ?>
</script>
<?php include __DIR__ . '/includes/footer.php'; ?>
