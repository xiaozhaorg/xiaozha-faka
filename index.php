<?php
define('IN_FAKA', true);
require __DIR__ . '/includes/db.php';
require __DIR__ . '/includes/common.php';

$cats = all('SELECT * FROM ' . T('category') . ' WHERE status=1 ORDER BY sort ASC,id ASC');
$cid = isset($_GET['cid']) ? (int)$_GET['cid'] : 0;
$kw = isset($_GET['kw']) ? trim($_GET['kw']) : '';

$where = ['p.status=1'];
$args = [];
if ($cid) { $where[] = 'p.cid=?'; $args[] = $cid; }
if ($kw !== '') { $where[] = '(p.name LIKE ? OR p.description LIKE ?)'; $args[] = "%$kw%"; $args[] = "%$kw%"; }
$products = all('SELECT p.*,c.name cname FROM ' . T('product') . ' p LEFT JOIN ' . T('category') . ' c ON c.id=p.cid WHERE ' . implode(' AND ', $where) . ' ORDER BY p.sort ASC,p.id DESC', $args);

$pageTitle = cfg('site_name','小吒发卡');
include __DIR__ . '/includes/header.php';
?>
<main class="wrap main">
  <?php $noticeText = trim((string)cfg('notice','')); if ($noticeText !== '' && (string)cfg('notice_on','1') !== '0'): ?>
  <div class="goods-notice"><span class="notice-label">公告</span><span class="notice-text"><?= h($noticeText) ?></span></div>
  <?php endif; ?>
  <div class="catbar">
    <a href="/" class="cat <?= !$cid?'on':'' ?>">全部商品</a>
    <?php foreach ($cats as $c): ?>
      <a href="/?cid=<?= $c['id'] ?>" class="cat <?= $cid==$c['id']?'on':'' ?>"><?= h($c['name']) ?></a>
    <?php endforeach; ?>
    <form class="search" method="get" action="/">
      <?php if($cid): ?><input type="hidden" name="cid" value="<?= $cid ?>"><?php endif; ?>
      <input type="text" name="kw" value="<?= h($kw) ?>" placeholder="搜索商品">
      <button type="submit">搜索</button>
    </form>
  </div>

  <?php if (!$products): ?>
    <div class="empty">
      <div class="empty-icon">◇</div>
      <p>暂无商品</p>
      <span>商家尚未上架商品，请稍后再来</span>
    </div>
  <?php else: ?>
    <div class="goods-grid">
      <?php foreach ($products as $p): ?>
      <article class="goods-card">
        <div class="goods-top">
          <span class="goods-cat"><?= h($p['cname'] ?: '未分类') ?></span>
          <?php if ($p['stock'] <= 0): ?><span class="goods-oos">售罄</span><?php endif; ?>
        </div>
        <h3 class="goods-name"><?= h($p['name']) ?></h3>
        <p class="goods-desc"><?= h(mb_substr($p['description'] ?: '', 0, 60)) ?></p>
        <div class="goods-bottom">
          <div class="price"><small>¥</small><?= number_format((float)$p['price'],2) ?></div>
          <button type="button" class="buy-btn" data-pid="<?= $p['id'] ?>" data-name="<?= h($p['name']) ?>" data-price="<?= (float)$p['price'] ?>" data-ph="<?= h($p['input_placeholder']) ?>">立即购买</button>
        </div>
      </article>
      <?php endforeach; ?>
    </div>
  <?php endif; ?>
</main>

<div class="pay-modal" id="payModal" hidden>
  <div class="pm-backdrop" data-close></div>
  <div class="pm-dialog">
    <div class="pm-head"><h3>确认付款</h3><button type="button" class="pm-close" data-close aria-label="关闭">×</button></div>
    <div class="pm-body" id="pmBody"></div>
  </div>
</div>
<script src="/assets/qrcode.min.js"></script>
<script>
function esc(s){return String(s==null?'':s).replace(/[&<>"']/g,function(c){return {'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c];});}
var modal=document.getElementById('payModal'),pmBody=document.getElementById('pmBody');
var curProduct=null,curOrderno='',pollTimer=null,channelsCache=null;

document.querySelectorAll('.buy-btn').forEach(function(b){
  b.addEventListener('click',function(){
    curProduct={pid:b.dataset.pid,name:b.dataset.name,price:parseFloat(b.dataset.price)||0,ph:b.dataset.ph||''};
    curOrderno='';stopPoll();
    openConfirm();
  });
});
modal.addEventListener('click',function(e){if(e.target.hasAttribute('data-close'))closeModal();});
document.addEventListener('keydown',function(e){if(e.key==='Escape'&&!modal.hidden)closeModal();});
function closeModal(){modal.hidden=true;stopPoll();document.body.style.overflow='';}
function openModal(){modal.hidden=false;document.body.style.overflow='hidden';}
function stopPoll(){if(pollTimer){clearInterval(pollTimer);pollTimer=null;}}

function openConfirm(){
  openModal();
  pmBody.innerHTML='<div class="pm-loading">支付信息加载中…</div>';
  if(channelsCache){renderConfirm(channelsCache);return;}
  fetch('/api.php?act=channels').then(function(r){return r.json();}).then(function(d){
    if(!d.ok){pmBody.innerHTML='<div class="alert err">'+esc(d.msg||'支付方式加载失败')+'</div>';return;}
    channelsCache=d;renderConfirm(d);
  }).catch(function(){pmBody.innerHTML='<div class="alert err">网络错误，请重试</div>';});
}

function renderConfirm(d){
  var opts=[],names=d.typeNames||{};
  (d.channels||[]).forEach(function(c){
    var mode=c.mode||'epay';
    var types=(c.types||'').split(',').map(function(s){return s.trim();}).filter(Boolean);
    if(!types.length)types=[mode==='usdt'?'usdt':'alipay'];
    types.forEach(function(t){
      var label=names[t]||t;
      var tag=(mode==='usdt'||mode==='paypal'||mode==='paypal_classic')?'原生':(mode==='qrcode'?'收款码':'');
      var icon=payIcon(t,mode);
      opts.push({code:c.code,mode:mode,type:t,label:label,tag:tag,icon:icon,cname:c.name||''});
    });
  });
  var h='<div class="pm-grid">';
  h+='<div class="pm-left"><div class="pm-sec-title">选择支付方式</div><div class="pm-methods">';
  if(!opts.length)h+='<div class="tip">商家尚未配置支付方式</div>';
  opts.forEach(function(o,i){
    h+='<button type="button" class="pm-method'+(i===0?' on':'')+'" data-i="'+i+'">'+o.icon+'<span class="pm-mname">'+esc(o.label)+(o.tag?' <em>'+o.tag+'</em>':'')+'</span><span class="pm-arrow">›</span></button>';
  });
  h+='</div></div>';
  h+='<div class="pm-right"><div class="pm-order-title">'+esc(curProduct.name)+'</div>';
  h+='<div class="pm-field"><label>数量</label><div class="stepper"><button type="button" data-step="-1">−</button><input type="number" id="pmNum" value="1" min="1" max="100" readonly><button type="button" data-step="1">+</button></div></div>';
  if(curProduct.ph)h+='<div class="pm-field"><label>'+esc(curProduct.ph)+'</label><input type="text" id="pmInput" placeholder="'+esc(curProduct.ph)+'"></div>';
  h+='<div class="pm-field"><label>接收卡密的邮箱（选填）</label><input type="email" id="pmEmail" placeholder="you@example.com"></div>';
  h+='<div class="pm-bill"><div class="pm-bill-row"><span>商品金额</span><span id="pmUnit">¥'+curProduct.price.toFixed(2)+' × 1</span></div><div class="pm-bill-row pm-total"><span>应付合计</span><strong id="pmTotal">¥'+curProduct.price.toFixed(2)+'</strong></div></div>';
  h+='<div class="pm-actions"><button type="button" class="ghost-btn" data-close>取消</button><button type="button" class="primary-btn" id="pmPay">前往付款</button></div>';
  h+='</div></div>';
  pmBody.innerHTML=h;

  var sel=0;
  pmBody.querySelectorAll('.pm-method').forEach(function(b){
    b.addEventListener('click',function(){
      pmBody.querySelectorAll('.pm-method').forEach(function(x){x.classList.remove('on');});
      b.classList.add('on');sel=parseInt(b.dataset.i,10);
    });
  });
  pmBody.querySelectorAll('.stepper button').forEach(function(b){
    b.addEventListener('click',function(){
      var el=document.getElementById('pmNum'),n=parseInt(el.value,10)+parseInt(b.dataset.step,10);
      if(n<1)n=1;if(n>100)n=100;el.value=n;
      document.getElementById('pmUnit').textContent='¥'+curProduct.price.toFixed(2)+' × '+n;
      document.getElementById('pmTotal').textContent='¥'+(curProduct.price*n).toFixed(2);
    });
  });
  document.getElementById('pmPay').addEventListener('click',function(){
    var btn=this;btn.disabled=true;btn.textContent='处理中…';
    var fd=new FormData();
    fd.append('pid',curProduct.pid);
    fd.append('num',document.getElementById('pmNum').value);
    fd.append('email',document.getElementById('pmEmail').value.trim());
    var inputEl=document.getElementById('pmInput');if(inputEl)fd.append('input',inputEl.value.trim());
    fetch('/api.php?act=create',{method:'POST',body:fd}).then(function(r){return r.json();}).then(function(c){
      if(!c.ok){alert(c.msg||'下单失败');btn.disabled=false;btn.textContent='前往付款';return;}
      curOrderno=c.orderno;
      var o=opts[sel];
      return fetch('/api.php?act=pay&orderno='+encodeURIComponent(curOrderno)+'&code='+encodeURIComponent(o.code)+'&type='+encodeURIComponent(o.type)).then(function(r){return r.json();}).then(function(p){
        if(!p.ok){alert(p.msg||'支付发起失败');btn.disabled=false;btn.textContent='前往付款';return;}
        if(p.mode==='epay'||p.mode==='paypal'){window.location.href=p.url;return;}
        if(p.mode==='usdt'){renderUsdt(p);return;}
        if(p.mode==='qrcode'){renderQrcode(p);return;}
        if(p.mode==='official'){renderOfficial(p);return;}
      });
    }).catch(function(){alert('网络错误');btn.disabled=false;btn.textContent='前往付款';});
  });
}

function payIcon(t,mode){
  var map={alipay:'支',wxpay:'微',qqpay:'Q',tenpay:'财',bank:'银',usdt:'₮',paypal:'P',paypal_classic:'P',epay:'易'};
  var cls={alipay:'ali',wxpay:'wx',usdt:'usdt',paypal:'pp',paypal_classic:'pp'}[t]||'ep';
  return '<span class="pm-icon '+cls+'">'+(map[t]||'¥')+'</span>';
}

function gotoResult(){stopPoll();window.location.href='/success.php?orderno='+encodeURIComponent(curOrderno);}

function renderUsdt(p){
  var h='<div class="pm-pay"><h3>USDT 转账支付</h3><div class="pm-pay-amt">应付 <strong>'+esc(p.amount)+' USDT</strong> <small>('+esc(p.network)+')</small></div>';
  h+='<div class="pm-addr-label">请精确转账以下金额到收款地址（含小数尾数）</div><div class="pm-addr">'+esc(p.address)+'</div>';
  h+='<div class="pm-copy-row"><button type="button" class="ghost-btn sm" id="cpAddr">复制地址</button><button type="button" class="ghost-btn sm" id="cpAmt">复制金额</button></div>';
  h+='<p class="tip">转账完成后系统自动检测到账（约 1 分钟）。</p><button type="button" class="primary-btn sm" id="ckUsdt">我已完成转账，立即查询</button>';
  h+='<div id="pmChk" class="muted" style="margin-top:10px">自动检测中…</div></div>';
  pmBody.innerHTML=h;
  document.getElementById('cpAddr').onclick=function(){copyText(p.address);this.textContent='已复制';};
  document.getElementById('cpAmt').onclick=function(){copyText(p.amount);this.textContent='已复制';};
  var checked=false;
  function check(){
    var tip=document.getElementById('pmChk');if(!tip)return;
    fetch('/api.php?act=checkusdt&orderno='+encodeURIComponent(curOrderno)).then(function(r){return r.json();}).then(function(d){
      if(!d.ok){tip.textContent=d.msg||'查询失败';return;}
      if(d.paid){checked=true;tip.innerHTML='<span style="color:var(--ok)">支付成功，正在跳转…</span>';gotoResult();}
      else{tip.textContent='尚未检测到到账，请确认金额完全一致';}
    }).catch(function(){tip.textContent='网络错误';});
  }
  document.getElementById('ckUsdt').onclick=check;
  pollTimer=setInterval(function(){if(!checked)check();},15000);
  check();
}

function renderOfficial(p){
  var h='<div class="pm-pay"><h3>'+esc(p.typeName)+' 扫码付款</h3><div class="pm-pay-amt">应付 <strong>¥'+esc(p.amount)+'</strong></div>';
  h+='<div class="pm-qr-wrap"><div id="pmQr"></div></div>';
  h+='<p class="tip">请用'+esc(p.typeName)+'扫码完成付款，到账后自动发放卡密。</p>';
  h+='<div class="qr-ord">订单号：<code>'+esc(curOrderno)+'</code></div><div id="pmChk" class="muted" style="margin-top:10px">支付结果自动刷新中…</div></div>';
  pmBody.innerHTML=h;
  try{new QRCode(document.getElementById('pmQr'),{text:p.qr,width:200,height:200,colorDark:'#1f2437',colorLight:'#fff',correctLevel:QRCode.CorrectLevel.M});}
  catch(e){document.getElementById('pmQr').textContent='二维码生成失败：'+e.message;return;}
  var jumped=false;
  function chk(){
    if(jumped)return;
    fetch('/api.php?act=checkpay&orderno='+encodeURIComponent(curOrderno)).then(function(r){return r.json();}).then(function(q){
      if(q.ok&&q.paid&&q.status===2){jumped=true;document.getElementById('pmChk').innerHTML='<span style="color:var(--ok)">支付成功，正在跳转…</span>';gotoResult();}
    }).catch(function(){});
  }
  pollTimer=setInterval(chk,3000);chk();
}

function renderQrcode(p){
  var h='<div class="pm-pay"><h3>'+esc(p.typeName)+' 扫码付款</h3><div class="pm-pay-amt">应付 <strong>¥'+esc(p.amount)+'</strong></div>';
  h+='<div class="pm-qr-wrap"><img src="'+esc(p.qr)+'" alt="收款二维码" class="qr-img"></div>';
  if(p.account)h+='<div class="qr-account">收款账号：'+esc(p.account)+'</div>';
  h+='<p class="tip">扫码付款后点击下方按钮，核单后自动发放卡密。</p>';
  h+='<div class="qr-ord">订单号：<code>'+esc(curOrderno)+'</code></div>';
  h+='<button type="button" class="primary-btn sm" id="pmPaid" style="margin-top:12px;width:100%">我已完成付款</button><div id="pmChk" class="muted" style="margin-top:10px"></div></div>';
  pmBody.innerHTML=h;
  document.getElementById('pmPaid').onclick=function(){
    var b=this;b.disabled=true;b.textContent='提交中…';
    fetch('/api.php?act=markpaid&orderno='+encodeURIComponent(curOrderno)).then(function(r){return r.json();}).then(function(d){
      if(!d.ok){alert(d.msg||'提交失败');b.disabled=false;b.textContent='我已完成付款';return;}
      document.getElementById('pmChk').innerHTML='<span style="color:var(--ok)">已提交，等待核单…</span>';b.textContent='已提交，等待核单';
      pollTimer=setInterval(function(){
        fetch('/api.php?act=query&orderno='+encodeURIComponent(curOrderno)).then(function(r){return r.json();}).then(function(q){
          if(q.ok&&q.order&&q.order.status===2)gotoResult();
        }).catch(function(){});
      },10000);
    }).catch(function(){alert('网络错误');b.disabled=false;b.textContent='我已完成付款';});
  };
}
function copyText(t){if(navigator.clipboard)navigator.clipboard.writeText(t);else{var x=document.createElement('textarea');x.value=t;document.body.appendChild(x);x.select();document.execCommand('copy');x.remove();}}
</script>
<?php include __DIR__ . '/includes/footer.php'; ?>
