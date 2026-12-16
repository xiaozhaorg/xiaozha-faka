<?php
require __DIR__ . '/_init.php';
require_admin();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $act = $_POST['act'] ?? '';
    if ($act === 'save') {
        $id = (int)($_POST['id'] ?? 0);
        $name = trim($_POST['name'] ?? '');
        $sort = (int)($_POST['sort'] ?? 10);
        $status = (int)($_POST['status'] ?? 1);
        if ($name === '') fail('分类名不能为空');
        if ($id) q('UPDATE ' . T('category') . ' SET name=?,sort=?,status=? WHERE id=?', [$name,$sort,$status,$id]);
        else q('INSERT INTO ' . T('category') . ' (name,sort,status) VALUES (?,?,?)', [$name,$sort,$status]);
        ok();
    }
    if ($act === 'delete') {
        $id = (int)($_POST['id'] ?? 0);
        $cnt = (int)val('SELECT COUNT(*) FROM ' . T('product') . ' WHERE cid=?', [$id]);
        if ($cnt) fail('该分类下有 ' . $cnt . ' 个商品，请先转移或删除');
        q('DELETE FROM ' . T('category') . ' WHERE id=?', [$id]);
        ok();
    }
}
if (isset($_GET['ajax'])) {
    $list = all('SELECT c.*,(SELECT COUNT(*) FROM ' . T('product') . ' p WHERE p.cid=c.id) pcnt FROM ' . T('category') . ' c ORDER BY sort ASC,id DESC');
    ok(['list' => $list]);
}

$cats = all('SELECT c.*,(SELECT COUNT(*) FROM ' . T('product') . ' p WHERE p.cid=c.id) pcnt FROM ' . T('category') . ' c ORDER BY sort ASC,id DESC');
include __DIR__ . '/header.php';
?>
<div class="page-title"><h1>商品分类</h1><button class="primary-btn sm" id="addBtn">+ 新增分类</button></div>
<div class="panel"><div class="table-wrap"><table>
<thead><tr><th>ID</th><th>分类名称</th><th>商品数</th><th>排序</th><th>状态</th><th>操作</th></tr></thead>
<tbody id="tbody">
<?php if (!$cats): ?><tr><td colspan="6" class="empty-cell">暂无分类，点击右上角新增</td></tr><?php endif; ?>
<?php foreach ($cats as $c): ?>
<tr><td><?= $c['id'] ?></td><td><?= h($c['name']) ?></td><td><?= $c['pcnt'] ?></td><td><?= $c['sort'] ?></td>
<td><span class="tag <?= $c['status']?'on':'off' ?>"><?= $c['status']?'启用':'停用' ?></span></td>
<td><a href="javascript:;" class="op edit" data-id="<?= $c['id'] ?>" data-name="<?= h($c['name']) ?>" data-sort="<?= $c['sort'] ?>" data-status="<?= $c['status'] ?>">编辑</a>
<a href="javascript:;" class="op del" data-id="<?= $c['id'] ?>">删除</a></td></tr>
<?php endforeach; ?>
</tbody></table></div></div>

<div class="modal" id="modal" hidden><div class="modal-box">
<h3 id="modalTitle">新增分类</h3>
<form id="form" class="form">
<input type="hidden" name="act" value="save"><input type="hidden" name="id" id="f_id">
<div class="field"><label>分类名称</label><input type="text" name="name" id="f_name" required></div>
<div class="field"><label>排序</label><input type="number" name="sort" id="f_sort" value="10"></div>
<div class="field"><label>状态</label><select name="status" id="f_status"><option value="1">启用</option><option value="0">停用</option></select></div>
<div class="modal-actions"><button type="button" class="ghost-btn" id="cancelBtn">取消</button><button type="submit" class="primary-btn">保存</button></div>
</form></div></div>
<script>
var modal=document.getElementById('modal'),form=document.getElementById('form');
document.getElementById('addBtn').onclick=function(){form.reset();document.getElementById('f_id').value='';document.getElementById('modalTitle').textContent='新增分类';modal.hidden=false;};
document.getElementById('cancelBtn').onclick=function(){modal.hidden=true;};
document.querySelectorAll('.edit').forEach(function(b){b.onclick=function(){
  document.getElementById('f_id').value=b.dataset.id;document.getElementById('f_name').value=b.dataset.name;
  document.getElementById('f_sort').value=b.dataset.sort;document.getElementById('f_status').value=b.dataset.status;
  document.getElementById('modalTitle').textContent='编辑分类';modal.hidden=false;};});
document.querySelectorAll('.del').forEach(function(b){b.onclick=function(){
  if(!confirm('确认删除该分类？'))return;post({act:'delete',id:b.dataset.id});};});
form.addEventListener('submit',function(e){e.preventDefault();post(new FormData(form));});
function post(data){if(!(data instanceof FormData)&&!(data instanceof URLSearchParams))data=new URLSearchParams(data);fetch(location.href,{method:'POST',body:data}).then(r=>r.json()).then(function(d){if(d.ok)location.reload();else alert(d.msg);}).catch(function(){alert('操作失败，请检查网络或登录状态');});}
</script>
<?php include __DIR__ . '/footer.php'; ?>
