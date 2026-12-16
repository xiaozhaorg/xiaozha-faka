<?php
define('IN_FAKA', true);
require __DIR__ . '/includes/db.php';
require __DIR__ . '/includes/common.php';
$pageTitle = '查询订单';
include __DIR__ . '/includes/header.php';
?>
<main class="wrap main narrow">
  <div class="panel">
    <div class="panel-head"><h2>订单查询</h2></div>
    <div class="panel-body">
      <form id="qForm" class="form">
        <div class="field">
          <label>订单号 / 邮箱 / 联系方式</label>
          <input type="text" id="keyword" placeholder="订单号，或下单时填写的邮箱、QQ、微信、手机号等" required>
          <small>忘记订单号也能查；用邮箱或联系方式查询至少输入 3 个字符</small>
        </div>
        <button type="submit" class="primary-btn">查询</button>
      </form>
      <div id="qResult"></div>
    </div>
  </div>
</main>
<script>
function esc(s){return String(s==null?'':s).replace(/[&<>"']/g,function(c){return {'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c];});}
function orderHtml(o){
  var html='<div class="result-card"><div class="res-row"><span>订单号</span><code>'+esc(o.orderno)+'</code></div>'+
    '<div class="res-row"><span>商品</span><span>'+esc(o.pname)+' × '+o.num+'</span></div>'+
    '<div class="res-row"><span>金额</span><span>¥'+o.money+'</span></div>'+
    '<div class="res-row"><span>状态</span><span class="badge '+o.status+'">'+esc(o.statusText)+'</span></div>'+
    '<div class="res-row"><span>下单时间</span><span>'+esc(o.addtime)+'</span></div>';
  if(o.status===2&&o.cards){
    var text=o.cards.split("\n").filter(Boolean).map(esc).join('<br>');
    html+='<div class="card-result"><div class="card-result-title">您的卡密</div><div class="card-result-body">'+text+'</div><button type="button" class="copy-btn" data-cards="'+esc(o.cards)+'">复制卡密</button></div>';
  }
  return html+'</div>';
}
document.getElementById('qForm').addEventListener('submit',function(e){
  e.preventDefault();
  var kw=document.getElementById('keyword').value.trim();
  var box=document.getElementById('qResult');
  if(!kw){box.innerHTML='<div class="alert err">请输入查询内容</div>';return;}
  box.innerHTML='<p class="muted">查询中...</p>';
  fetch('/api.php?act=query&key='+encodeURIComponent(kw)).then(r=>r.json()).then(function(d){
    if(!d.ok){box.innerHTML='<div class="alert err">'+esc(d.msg)+'</div>';return;}
    if(d.mode==='list'){
      var html='<p class="muted" style="margin:14px 0 8px">找到 '+d.count+' 笔相关订单（最多显示 20 笔）：</p>';
      html+='<div style="display:flex;flex-direction:column;gap:14px">';
      d.orders.forEach(function(o){html+=orderHtml(o);});
      box.innerHTML=html+'</div>';
    }else{
      box.innerHTML=orderHtml(d.order);
    }
    box.querySelectorAll('.copy-btn').forEach(function(cb){
      cb.addEventListener('click',function(){
        if(navigator.clipboard)navigator.clipboard.writeText(this.dataset.cards);
        else{var t=document.createElement('textarea');t.value=this.dataset.cards;document.body.appendChild(t);t.select();document.execCommand('copy');t.remove();}
        this.textContent='已复制';
      });
    });
  }).catch(function(){box.innerHTML='<div class="alert err">网络错误</div>';});
});
</script>
<?php include __DIR__ . '/includes/footer.php'; ?>
