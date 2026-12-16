<?php
define('IN_FAKA', true);
require __DIR__ . '/includes/db.php';
require __DIR__ . '/includes/common.php';
require __DIR__ . '/includes/pay.php';

$pid = isset($_GET['id']) ? (int)$_GET['id'] : 0;
$p = one('SELECT * FROM ' . T('product') . ' WHERE id=? AND status=1', [$pid]);
if (!$p) { http_response_code(404); echo '商品不存在'; exit; }
$channels = enabled_channels();

$pageTitle = '下单 - ' . $p['name'];
include __DIR__ . '/includes/header.php';
?>
<main class="wrap main narrow">
  <div class="panel">
    <div class="panel-head"><h2>确认下单</h2></div>
    <div class="panel-body">
      <div class="order-product">
        <div class="op-name"><?= h($p['name']) ?></div>
        <div class="op-price">¥<?= number_format((float)$p['price'],2) ?></div>
      </div>
      <form id="orderForm" class="form">
        <input type="hidden" name="pid" value="<?= $p['id'] ?>">
        <div class="field">
          <label>购买数量</label>
          <div class="stepper">
            <button type="button" data-step="-1">−</button>
            <input type="number" name="num" id="num" value="1" min="1" max="100" readonly>
            <button type="button" data-step="1">+</button>
          </div>
        </div>
        <?php if ($p['input_placeholder']): ?>
        <div class="field">
          <label><?= h($p['input_placeholder']) ?></label>
          <input type="text" name="input" id="input" placeholder="<?= h($p['input_placeholder']) ?>" required>
        </div>
        <?php endif; ?>
        <div class="field">
          <label>接收卡密的邮箱</label>
          <input type="email" name="email" id="email" placeholder="如：you@example.com">
          <small>发货后卡密同步发送到该邮箱，也可凭邮箱查询订单（选填）</small>
        </div>
        <div class="total-line">应付金额：<strong id="total">¥<?= number_format((float)$p['price'],2) ?></strong></div>
        <button type="submit" class="primary-btn" id="submitBtn">提交订单并支付</button>
      </form>
      <div id="payArea" class="pay-area" hidden></div>
    </div>
  </div>
</main>
<script src="/assets/qrcode.min.js"></script>
<script>
function esc(s){return String(s==null?'':s).replace(/[&<>"']/g,function(c){return {'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c];});}
function copyText(t){if(navigator.clipboard)navigator.clipboard.writeText(t);else{var x=document.createElement('textarea');x.value=t;document.body.appendChild(x);x.select();document.execCommand('copy');x.remove();}}
function renderUsdt(area,orderno,p){
  var html='<div class="usdt-pay"><h3>USDT 转账支付</h3>'+
    '<div class="usdt-amount">应付 <strong>'+esc(p.amount)+' USDT</strong> <small>('+esc(p.network)+')</small></div>'+
    '<div class="usdt-addr-label">请精确转账以下金额到收款地址（含小数尾数）</div>'+
    '<div class="usdt-addr">'+esc(p.address)+'</div>'+
    '<button type="button" class="copy-btn" id="copyAddr">复制收款地址</button>'+
    '<button type="button" class="copy-btn" id="copyAmt">复制金额</button>'+
    '<p class="tip">转账完成后系统自动检测到账（约 1 分钟），也可手动查询。金额不匹配将无法识别订单。</p>'+
    '<button type="button" class="primary-btn sm" id="chkUsdt">我已完成转账，立即查询</button>'+
    '<div id="usdtChk" class="muted" style="margin-top:10px"></div></div>';
  area.innerHTML=html;area.hidden=false;
  document.getElementById('copyAddr').onclick=function(){copyText(p.address);this.textContent='已复制';};
  document.getElementById('copyAmt').onclick=function(){copyText(p.amount);this.textContent='已复制';};
  var checked=false;
  function check(){
    var tip=document.getElementById('usdtChk');if(!tip)return;
    if(checked){tip.textContent='查询中...';}
    fetch('/api.php?act=checkusdt&orderno='+encodeURIComponent(orderno)).then(r=>r.json()).then(function(d){
      if(!d.ok){tip.textContent=d.msg||'查询失败';return;}
      if(d.paid){
        checked=true;tip.innerHTML='<span style="color:var(--ok)">支付成功，卡密已发出！</span>';
        var h='<div class="card-result"><div class="card-result-title">您的卡密</div><div class="card-result-body">'+String(d.cards||'').split("\n").filter(Boolean).map(esc).join('<br>')+'</div></div>';
        tip.insertAdjacentHTML('afterend',h);
        clearInterval(timer);
      }else{tip.textContent='尚未检测到到账，请确认已转账且金额完全一致';}
    }).catch(function(){tip.textContent='网络错误';});
  }
  document.getElementById('chkUsdt').onclick=check;
  var timer=setInterval(function(){if(!checked)check();},15000);
  check();
}
function renderOfficial(area,orderno,p){
  var html='<div class="qrcode-pay"><h3>'+esc(p.typeName)+'扫码付款</h3>'+
    '<div class="usdt-amount">应付 <strong>¥'+esc(p.amount)+'</strong></div>'+
    '<div class="qr-img-wrap"><div id="officialQr" class="qr-canvas"></div></div>'+
    '<p class="tip">请用'+esc(p.typeName)+'扫描二维码完成付款，到账后系统自动发放卡密，无需人工核单。</p>'+
    '<div class="qr-ord">订单号：<code>'+esc(orderno)+'</code></div>'+
    '<div id="ofChk" class="muted" style="margin-top:10px">支付结果自动刷新中...</div></div>';
  area.innerHTML=html;area.hidden=false;
  try{new QRCode(document.getElementById('officialQr'),{text:p.qr,width:220,height:220,colorDark:'#1f2437',colorLight:'#fff',correctLevel:QRCode.CorrectLevel.M});}
  catch(e){document.getElementById('officialQr').textContent='二维码生成失败：'+e.message;return;}
  function showCards(cards){
    clearInterval(timer);
    document.getElementById('ofChk').innerHTML='<span style="color:var(--ok)">支付成功，卡密已发出</span>';
    var h='<div class="card-result"><div class="card-result-title">您的卡密</div><div class="card-result-body">'+String(cards||'').split("\n").filter(Boolean).map(esc).join('<br>')+'</div></div>';
    document.getElementById('ofChk').insertAdjacentHTML('afterend',h);
  }
  var timer=setInterval(function(){
    fetch('/api.php?act=checkpay&orderno='+encodeURIComponent(orderno)).then(r=>r.json()).then(function(q){
      if(q.ok&&q.paid&&q.status===2){ showCards(q.cards); }
    }).catch(function(){});
  },3000);
  // 首屏立即查一次，缩短等待
  fetch('/api.php?act=checkpay&orderno='+encodeURIComponent(orderno)).then(r=>r.json()).then(function(q){
    if(q.ok&&q.paid&&q.status===2){ showCards(q.cards); }
  }).catch(function(){});
}
function renderQrcode(area,orderno,p){
  var html='<div class="qrcode-pay"><h3>'+esc(p.typeName)+'扫码付款</h3>'+
    '<div class="usdt-amount">应付 <strong>¥'+esc(p.amount)+'</strong></div>'+
    '<div class="qr-img-wrap"><img src="'+esc(p.qr)+'" alt="收款二维码" class="qr-img"></div>'+
    (p.account?'<div class="qr-account">收款账号：'+esc(p.account)+'</div>':'')+
    '<p class="tip">请用'+esc(p.typeName)+'扫描上方二维码，按应付金额付款。付款后点击下方按钮，我们会核对到账后自动发放卡密。</p>'+
    '<div class="qr-ord">订单号：<code>'+esc(orderno)+'</code> <button type="button" class="copy-btn sm" id="qrCopyNo">复制</button></div>'+
    '<button type="button" class="primary-btn" id="qrPaid" style="margin-top:14px;width:100%">我已完成付款</button>'+
    '<div id="qrChk" class="muted" style="margin-top:10px"></div></div>';
  area.innerHTML=html;area.hidden=false;
  document.getElementById('qrCopyNo').onclick=function(){copyText(orderno);this.textContent='已复制';};
  document.getElementById('qrPaid').onclick=function(){
    var b=this;b.disabled=true;b.textContent='提交中...';
    fetch('/api.php?act=markpaid&orderno='+encodeURIComponent(orderno)).then(r=>r.json()).then(function(d){
      if(!d.ok){alert(d.msg||'提交失败');b.disabled=false;b.textContent='我已完成付款';return;}
      document.getElementById('qrChk').innerHTML='<span style="color:var(--ok)">已提交，请等待核单。可通过「查单」查看发货结果。</span>';
      b.textContent='已提交，等待核单';
      var timer=setInterval(function(){
        fetch('/api.php?act=query&orderno='+encodeURIComponent(orderno)).then(r=>r.json()).then(function(q){
          if(q.ok&&q.order&&q.order.status===2){
            clearInterval(timer);
            document.getElementById('qrChk').insertAdjacentHTML('afterend','<div class="card-result"><div class="card-result-title">您的卡密</div><div class="card-result-body">'+String(q.order.cards||'').split("\n").filter(Boolean).map(esc).join('<br>')+'</div></div>');
          }
        }).catch(function(){});
      },10000);
    }).catch(function(){alert('网络错误');b.disabled=false;b.textContent='我已完成付款';});
  };
}
var PRICE = <?= (float)$p['price'] ?>;
document.querySelectorAll('.stepper button').forEach(function(b){
  b.addEventListener('click',function(){
    var el=document.getElementById('num');var n=parseInt(el.value)+parseInt(b.dataset.step);
    if(n<1)n=1;if(n>100)n=100;el.value=n;
    document.getElementById('total').textContent='¥'+(PRICE*n).toFixed(2);
  });
});
document.getElementById('orderForm').addEventListener('submit',function(e){
  e.preventDefault();
  var btn=document.getElementById('submitBtn');btn.disabled=true;btn.textContent='处理中...';
  var fd=new FormData(this);
  fetch('/api.php?act=create',{method:'POST',body:fd}).then(r=>r.json()).then(function(d){
    if(!d.ok){alert(d.msg||'下单失败');btn.disabled=false;btn.textContent='提交订单并支付';return;}
    var chans=d.channels||[],names=d.typeNames||{},orderno=d.orderno;
    if(!chans.length){alert('商家尚未配置支付方式');btn.disabled=false;btn.textContent='提交订单并支付';return;}
    var html='<h3>选择支付方式</h3><div class="pay-list">',n=0;
    chans.forEach(function(c){
      var mode=c.mode||'epay';
      var types=(c.types||'').split(',').map(function(s){return s.trim();}).filter(Boolean);
      if(!types.length)types=[mode==='usdt'?'usdt':mode==='paypal'?'paypal':'alipay'];
      types.forEach(function(t){
        var label=names[t]||t;
        var tag=(mode==='usdt'||mode==='paypal')?' <em class="pay-native">原生</em>':(mode==='qrcode'?' <em class="pay-native">收款码</em>':'');
        html+='<button type="button" class="pay-opt" data-code="'+esc(c.code)+'" data-mode="'+mode+'" data-type="'+esc(t)+'">'+label+tag+(chans.length>1?'（'+esc(c.name)+'）':'')+' <span>→</span></button>';
        n++;
      });
    });
    if(!n)html+='<p class="tip">暂无可用支付方式</p>';
    html+='</div><p class="tip">订单号：<code>'+esc(orderno)+'</code>　<a href="/query.php">去查单</a></p>';
    var area=document.getElementById('payArea');area.innerHTML=html;area.hidden=false;
    area.querySelectorAll('.pay-opt').forEach(function(b){
      b.addEventListener('click',function(){
        fetch('/api.php?act=pay&orderno='+encodeURIComponent(orderno)+'&code='+encodeURIComponent(b.dataset.code)+'&type='+encodeURIComponent(b.dataset.type))
        .then(r=>r.json()).then(function(p){
          if(!p.ok){alert(p.msg||'支付发起失败');return;}
          if(p.mode==='epay'||p.mode==='paypal'){window.location.href=p.url;return;}
          if(p.mode==='usdt'){renderUsdt(area,orderno,p);return;}
          if(p.mode==='qrcode'){renderQrcode(area,orderno,p);return;}
          if(p.mode==='official'){renderOfficial(area,orderno,p);return;}
        }).catch(function(){alert('网络错误');});
      });
    });
    document.getElementById('orderForm').hidden=true;
  }).catch(function(){alert('网络错误');btn.disabled=false;btn.textContent='提交订单并支付';});
});
</script>
<?php include __DIR__ . '/includes/footer.php'; ?>
