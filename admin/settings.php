<?php
require __DIR__ . '/_init.php';
require_admin();

$keys = ['site_name','site_desc','notice','notice_on','kfqq','kfwx','footer',
         'mail_enabled','mail_host','mail_port','mail_secure','mail_user','mail_pass','mail_from','mail_from_name'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $act = $_POST['act'] ?? '';
    if ($act === 'testmail') {
        require_once dirname(__DIR__) . '/includes/mail.php';
        $to = trim((string)($_POST['test_to'] ?? ''));
        if (!filter_var($to, FILTER_VALIDATE_EMAIL)) fail('请填写有效的收件邮箱');
        [$sent, $msg] = smtp_send($to, '[' . cfg('site_name', '小吒发卡') . '] 邮件配置测试',
            "你好！\n\n这是一封来自「" . cfg('site_name', '小吒发卡') . "」的测试邮件。\n"
            . "收到本邮件说明 SMTP 配置正确，发货时买家就能收到卡密邮件。\n\n"
            . "发送时间：" . date('Y-m-d H:i:s') . "\n（本邮件由系统自动发送，请勿直接回复）");
        mail_log(($sent ? 'TEST OK ' : 'TEST FAIL ') . $to . ' : ' . $msg);
        if ($sent) ok(['msg' => $msg]); else fail($msg);
    }
    foreach ($keys as $k) {
        if ($k === 'mail_pass' && trim((string)($_POST[$k] ?? '')) === '') continue; // 留空保留原密码
        setcfg($k, $_POST[$k] ?? '');
    }
    ok();
}
$s = [];
foreach ($keys as $k) $s[$k] = cfg($k, '');
include __DIR__ . '/header.php';
?>
<div class="page-title"><h1>网站设置</h1></div>
<div class="settings-wrap">
<form id="form" class="form">

<div class="panel"><div class="panel-head"><h2>基础信息</h2></div><div class="panel-body">
<div class="field"><label>网站名称</label><input type="text" name="site_name" value="<?= h($s['site_name']) ?>"></div>
<div class="field"><label>网站简介</label><input type="text" name="site_desc" value="<?= h($s['site_desc']) ?>"></div>
<div class="field"><label>页脚文字</label><input type="text" name="footer" value="<?= h($s['footer']) ?>" placeholder="留空则显示 © 年份 网站名称"></div>
</div></div>

<div class="panel"><div class="panel-head"><h2>商品页公告</h2></div><div class="panel-body">
<div class="field"><label>公告内容</label><textarea name="notice" rows="3" placeholder="如：新店开业，下单请留意公告；留空则不显示"><?= h($s['notice']) ?></textarea><small>显示在首页商品列表上方的公告卡片中，支持文字说明；留空则不显示</small></div>
<div class="field"><label class="chk" style="display:inline-flex;gap:8px;align-items:center;cursor:pointer">
<input type="hidden" name="notice_on" value="0">
<input type="checkbox" name="notice_on" value="1" <?= (string)($s['notice_on'] ?? '1') !== '0' ? 'checked' : '' ?> style="width:auto"> 显示公告卡片</label></div>
</div></div>

<div class="panel"><div class="panel-head"><h2>客服联系方式</h2></div><div class="panel-body">
<div class="form-row"><div class="field"><label>客服QQ</label><input type="text" name="kfqq" value="<?= h($s['kfqq']) ?>"></div>
<div class="field"><label>客服微信</label><input type="text" name="kfwx" value="<?= h($s['kfwx']) ?>"></div></div>
</div></div>

<div class="panel"><div class="panel-head"><h2>邮件通知（发货时发送卡密）</h2></div><div class="panel-body">
<p class="muted" style="margin:0 0 16px;line-height:1.7">开启后，订单发货时会把卡密同时发送到买家下单时填写的邮箱。未填邮箱的订单只在前台显示，不受影响。</p>
<div class="field"><label class="chk" style="display:inline-flex;gap:8px;align-items:center;cursor:pointer">
<input type="hidden" name="mail_enabled" value="0">
<input type="checkbox" name="mail_enabled" value="1" <?= (string)$s['mail_enabled'] === '1' ? 'checked' : '' ?> style="width:auto"> 启用邮件通知</label></div>
<div class="form-row"><div class="field"><label>SMTP 服务器</label><input type="text" name="mail_host" value="<?= h($s['mail_host']) ?>" placeholder="如 smtp.qq.com"></div>
<div class="field"><label>端口</label><input type="number" name="mail_port" value="<?= h($s['mail_port'] ?: '465') ?>" placeholder="465"></div></div>
<div class="field"><label>加密方式</label><select name="mail_secure">
<option value="ssl" <?= ($s['mail_secure'] ?: 'ssl') === 'ssl' ? 'selected' : '' ?>>SSL / TLS（端口 465，推荐）</option>
<option value="tls" <?= ($s['mail_secure'] ?? '') === 'tls' ? 'selected' : '' ?>>STARTTLS（端口 587）</option>
<option value="none" <?= ($s['mail_secure'] ?? '') === 'none' ? 'selected' : '' ?>>不加密（端口 25）</option>
</select></div>
<div class="form-row"><div class="field"><label>SMTP 账号</label><input type="text" name="mail_user" value="<?= h($s['mail_user']) ?>" placeholder="通常是完整邮箱地址"></div>
<div class="field"><label>SMTP 密码 / 授权码</label><input type="password" name="mail_pass" value="<?= h($s['mail_pass']) ?>" placeholder="留空表示不修改"><small>QQ / 163 邮箱请使用「授权码」，不是登录密码</small></div></div>
<div class="form-row"><div class="field"><label>发件人邮箱</label><input type="text" name="mail_from" value="<?= h($s['mail_from']) ?>" placeholder="留空则同 SMTP 账号"></div>
<div class="field"><label>发件人名称</label><input type="text" name="mail_from_name" value="<?= h($s['mail_from_name']) ?>" placeholder="留空则同网站名称"></div></div>
<div class="field"><label>发送测试邮件到</label><div style="display:flex;gap:8px"><input type="email" id="test_to" placeholder="填写你自己的邮箱"><button type="button" class="ghost-btn sm" id="testBtn">发送测试邮件</button></div><small>保存设置后再测试；发送结果会写入 uploads/mail.log</small></div>
</div></div>

<div class="modal-actions" style="padding:0 2px"><button type="submit" class="primary-btn">保存设置</button></div>
</form>
<div id="msg"></div>
</div>
<script>
document.getElementById('form').addEventListener('submit',function(e){e.preventDefault();
  fetch(location.href,{method:'POST',body:new FormData(this)}).then(r=>r.json()).then(function(d){
    document.getElementById('msg').innerHTML=d.ok?'<div class="alert ok">已保存</div>':'<div class="alert err">'+esc(d.msg)+'</div>';
    setTimeout(function(){location.reload();},600);});});
document.getElementById('testBtn').addEventListener('click',function(){
  var to=document.getElementById('test_to').value.trim(),b=this;
  if(!to){alert('请先填写测试收件邮箱');return;}
  b.disabled=true;b.textContent='发送中...';
  var fd=new FormData();fd.append('act','testmail');fd.append('test_to',to);
  fetch(location.href,{method:'POST',body:fd}).then(r=>r.json()).then(function(d){
    document.getElementById('msg').innerHTML=d.ok?'<div class="alert ok">测试邮件已发送：'+esc(d.msg)+'</div>':'<div class="alert err">'+esc(d.msg)+'</div>';
    b.disabled=false;b.textContent='发送测试邮件';
  }).catch(function(){alert('网络错误');b.disabled=false;b.textContent='发送测试邮件';});
});
function esc(s){return String(s==null?'':s).replace(/[&<>"']/g,function(c){return {'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c];});}
</script>
<?php include __DIR__ . '/footer.php'; ?>
