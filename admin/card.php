<?php
require __DIR__ . '/_init.php';
require_admin();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $act = $_POST['act'] ?? '';
    if ($act === 'import') {
        $pid = (int)($_POST['pid'] ?? 0);
        $raw = $_POST['cards'] ?? '';
        if (!$pid) fail('请选择商品');
        if (!one('SELECT id FROM ' . T('product') . ' WHERE id=?', [$pid])) fail('商品不存在');
        $lines = array_filter(array_map('trim', preg_split('/\r\n|\r|\n/', $raw)), function ($l) { return $l !== ''; });
        if (!$lines) fail('没有可导入的卡密');
        $rows = [];
        foreach ($lines as $km) $rows[] = [$pid, mb_substr($km, 0, 2000), date('Y-m-d H:i:s')];
        $DB->beginTransaction();
        $st = $DB->prepare('INSERT INTO ' . T('card') . ' (pid,km,status,addtime) VALUES (?,?,0,?)');
        foreach ($rows as $r) $st->execute($r);
        q('UPDATE ' . T('product') . ' SET stock=stock+? WHERE id=?', [count($rows), $pid]);
        $DB->commit();
        ok(['count' => count($rows)]);
    }
    if ($act === 'delete') {
        $id = (int)($_POST['id'] ?? 0);
        $c = one('SELECT * FROM ' . T('card') . ' WHERE id=?', [$id]);
        if (!$c) fail('卡密不存在');
        if ((int)$c['status'] === 1) fail('已售卡密不可删除');
        q('DELETE FROM ' . T('card') . ' WHERE id=?', [$id]);
        q('UPDATE ' . T('product') . ' SET stock=GREATEST(stock-1,0) WHERE id=?', [$c['pid']]);
        ok();
    }
}

$products = all('SELECT id,name,reusable FROM ' . T('product') . ' ORDER BY sort ASC,id ASC');
$pid = (int)($_GET['pid'] ?? 0);
$status = $_GET['status'] ?? '';
$where = []; $args = [];
if ($pid) { $where[] = 'k.pid=?'; $args[] = $pid; }
if ($status !== '') { $where[] = 'k.status=?'; $args[] = (int)$status; }
$wsql = $where ? ('WHERE ' . implode(' AND ', $where)) : '';
$cards = all('SELECT k.*,p.name pname FROM ' . T('card') . ' k LEFT JOIN ' . T('product') . ' p ON p.id=k.pid ' . $wsql . ' ORDER BY k.id DESC LIMIT 200', $args);
include __DIR__ . '/header.php';
?>
<div class="page-title"><h1>卡密库存</h1><button class="primary-btn sm" id="importBtn">+ 批量导入卡密</button></div>
<div class="panel">
  <div class="filter-bar">
    <form method="get" class="inline-form">
      <select name="pid"><option value="0">全部商品</option><?php foreach ($products as $p): ?><option value="<?= $p['id'] ?>" <?= $pid==$p['id']?'selected':'' ?>><?= h($p['name']) ?></option><?php endforeach; ?></select>
      <select name="status"><option value="">全部状态</option><option value="0" <?= $status==='0'?'selected':'' ?>>未售</option><option value="1" <?= $status==='1'?'selected':'' ?>>已售</option></select>
      <button type="submit" class="ghost-btn sm">筛选</button>
    </form>
    <span class="muted">最多显示 200 条</span>
  </div>
  <div class="table-wrap"><table>
  <thead><tr><th>ID</th><th>商品</th><th>卡密</th><th>状态</th><th>订单</th><th>导入时间</th><th>操作</th></tr></thead>
  <tbody>
  <?php if (!$cards): ?><tr><td colspan="7" class="empty-cell">暂无卡密</td></tr><?php endif; ?>
  <?php foreach ($cards as $c): ?>
    <tr><td><?= $c['id'] ?></td><td><?= h($c['pname']) ?></td><td><code class="km"><?= h($c['km']) ?></code></td>
    <td><span class="tag <?= $c['status']?'off':'on' ?>"><?= $c['status']?'已售':'未售' ?></span></td>
    <td><?= $c['orderno'] ? '<code>'.h($c['orderno']).'</code>' : '-' ?></td><td><?= h($c['addtime']) ?></td>
    <td><?php if (!$c['status']): ?><a href="javascript:;" class="op del" data-id="<?= $c['id'] ?>">删除</a><?php else: ?>-<?php endif; ?></td></tr>
  <?php endforeach; ?>
  </tbody></table></div>
</div>

<div class="modal" id="modal" hidden><div class="modal-box wide"><h3>批量导入卡密</h3>
<form id="form" class="form">
<input type="hidden" name="act" value="import">
<div class="field"><label>导入到商品</label><select name="pid" id="f_pid" required><option value="">请选择</option><?php foreach ($products as $p): ?><option value="<?= $p['id'] ?>" data-reusable="<?= (int)($p['reusable'] ?? 0) ?>" <?= $pid==$p['id']?'selected':'' ?>><?= h($p['name']) ?><?= $p['reusable']?'（固定卡密·可复用）':'' ?></option><?php endforeach; ?></select><small id="pidModeTip">选择商品后显示卡密模式</small></div>
<div class="field"><label>卡密列表</label><textarea name="cards" id="f_cards" rows="12" placeholder="每行一条卡密，例如：&#10;ABCD-EFGH-IJKL&#10;1234-5678-9012" required></textarea><small>一行一条，空行自动忽略</small></div>
<div class="modal-actions"><button type="button" class="ghost-btn" id="cancelBtn">取消</button><button type="submit" class="primary-btn">导入</button></div>
</form></div></div>
<script>
var modal=document.getElementById('modal'),form=document.getElementById('form');
var pidSel=document.getElementById('f_pid'),modeTip=document.getElementById('pidModeTip');
function updModeTip(){var o=pidSel.options[pidSel.selectedIndex];
  modeTip.textContent=o&&o.dataset.reusable==='1'?'固定卡密模式：导入一条即可，所有买家收到同一张卡、不会消耗':'一次性模式：一行一条，卖出一张少一张';}
pidSel.addEventListener('change',updModeTip);updModeTip();
document.getElementById('importBtn').onclick=function(){modal.hidden=false;updModeTip();};
document.getElementById('cancelBtn').onclick=function(){modal.hidden=true;};
document.querySelectorAll('.del').forEach(function(b){b.onclick=function(){if(!confirm('确认删除该卡密？'))return;post({act:'delete',id:b.dataset.id});};});
form.addEventListener('submit',function(e){e.preventDefault();var btn=form.querySelector('[type=submit]');btn.disabled=true;
  fetch(location.href,{method:'POST',body:new FormData(form)}).then(r=>r.json()).then(function(d){if(d.ok){alert('成功导入 '+d.count+' 条卡密');location.reload();}else{alert(d.msg);btn.disabled=false;}});});
function post(data){if(!(data instanceof FormData)&&!(data instanceof URLSearchParams))data=new URLSearchParams(data);fetch(location.href,{method:'POST',body:data}).then(r=>r.json()).then(function(d){if(d.ok)location.reload();else alert(d.msg);}).catch(function(){alert('操作失败，请检查网络或登录状态');});}
</script>
<?php include __DIR__ . '/footer.php'; ?>
