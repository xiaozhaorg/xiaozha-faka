<?php
require __DIR__ . '/_init.php';
require_admin();
$a = current_admin();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username'] ?? '');
    $oldpass = (string)($_POST['oldpass'] ?? '');
    $newpass = (string)($_POST['newpass'] ?? '');
    if ($username === '') fail('账号不能为空');
    if (!password_verify($oldpass, $a['password'])) fail('原密码错误');
    if ($newpass !== '' && strlen($newpass) < 6) fail('新密码至少 6 位');
    [$ok, $msg] = update_admin($a['id'], $username, $newpass);
    if (!$ok) fail($msg);
    ok(['msg' => $msg]);
}
include __DIR__ . '/header.php';
?>
<div class="page-title"><h1>账号设置</h1></div>
<div class="settings-wrap">
<form id="form" class="form">
<div class="panel"><div class="panel-head"><h2>管理员信息</h2></div><div class="panel-body">
<div class="field"><label>管理员账号</label><input type="text" name="username" value="<?= h($a['username']) ?>" required></div>
<div class="field"><label>原密码</label><input type="password" name="oldpass" required><small>修改任何信息都需验证原密码</small></div>
<div class="field"><label>新密码</label><input type="password" name="newpass" minlength="6"><small>留空表示不修改密码；修改需至少 6 位</small></div>
</div></div>
<div class="modal-actions" style="padding:0 2px"><button type="submit" class="primary-btn">保存</button></div>
</form>
<div id="msg"></div>
</div>
<script>
function esc(s){return String(s==null?'':s).replace(/[&<>"']/g,function(c){return {'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c];});}
document.getElementById('form').addEventListener('submit',function(e){e.preventDefault();
  var f=this,b=f.querySelector('button[type=submit]');b.disabled=true;
  fetch(location.href,{method:'POST',body:new FormData(f)}).then(r=>r.json()).then(function(d){
    document.getElementById('msg').innerHTML=d.ok?'<div class="alert ok">'+esc(d.msg)+'</div>':'<div class="alert err">'+esc(d.msg)+'</div>';
    if(d.ok)setTimeout(function(){location.reload();},600);
    else{b.disabled=false;}
  }).catch(function(){document.getElementById('msg').innerHTML='<div class="alert err">网络错误</div>';b.disabled=false;});
});
</script>
<?php include __DIR__ . '/footer.php'; ?>
