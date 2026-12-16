<?php
require __DIR__ . '/_init.php';
require_admin();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $act = $_POST['act'] ?? '';
    if ($act === 'save') {
        $id = (int)($_POST['id'] ?? 0);
        $cid = (int)($_POST['cid'] ?? 0);
        $name = trim($_POST['name'] ?? '');
        $desc = trim($_POST['description'] ?? '');
        $price = (float)($_POST['price'] ?? 0);
        $ph = trim($_POST['input_placeholder'] ?? '');
        $reusable = (int)($_POST['reusable'] ?? 0) === 1 ? 1 : 0;
        $sort = (int)($_POST['sort'] ?? 10);
        $status = (int)($_POST['status'] ?? 1);
        if ($name === '') fail('商品名称不能为空');
        if ($price < 0) fail('价格不能为负');
        if ($id) {
            q('UPDATE ' . T('product') . ' SET cid=?,name=?,description=?,price=?,input_placeholder=?,reusable=?,sort=?,status=? WHERE id=?', [$cid,$name,$desc,$price,$ph,$reusable,$sort,$status,$id]);
        } else {
            q('INSERT INTO ' . T('product') . ' (cid,name,description,price,input_placeholder,reusable,sort,status,addtime) VALUES (?,?,?,?,?,?,?,?,NOW())', [$cid,$name,$desc,$price,$ph,$reusable,$sort,$status]);
        }
        ok();
    }
    if ($act === 'delete') {
        $id = (int)($_POST['id'] ?? 0);
        $DB->beginTransaction();
        q('DELETE FROM ' . T('card') . ' WHERE pid=?', [$id]);
        q('DELETE FROM ' . T('product') . ' WHERE id=?', [$id]);
        $DB->commit();
        ok();
    }
}

$cats = all('SELECT * FROM ' . T('category') . ' ORDER BY sort ASC,id ASC');
$cid = (int)($_GET['cid'] ?? 0);
$where = '1=1'; $args = [];
if ($cid) { $where .= ' AND p.cid=?'; $args[] = $cid; }
$products = all('SELECT p.*,c.name cname,(SELECT COUNT(*) FROM ' . T('card') . ' k WHERE k.pid=p.id AND k.status=0) avail FROM ' . T('product') . ' p LEFT JOIN ' . T('category') . ' c ON c.id=p.cid WHERE ' . $where . ' ORDER BY p.sort ASC,p.id DESC', $args);
include __DIR__ . '/header.php';
?>
<div class="page-title"><h1>商品管理</h1><button class="primary-btn sm" id="addBtn">+ 新增商品</button></div>
<div class="panel" style="margin-bottom:14px"><div class="panel-body" style="padding:12px 16px">
<form method="get" class="inline-form">
  <label style="font-size:14px;color:var(--txt2)">分类筛选</label>
  <select name="cid" onchange="this.form.submit()" style="max-width:200px"><option value="0">全部分类</option><?php foreach ($cats as $c): ?><option value="<?= $c['id'] ?>" <?= $cid==$c['id']?'selected':'' ?>><?= h($c['name']) ?></option><?php endforeach; ?></select>
  <?php if ($cid): ?><a href="product.php" class="ghost-btn sm">清除筛选</a><?php endif; ?>
  <span class="muted" style="font-size:13px">共 <?= count($products) ?> 个商品</span>
</form></div></div>
<div class="panel"><div class="table-wrap"><table>
<thead><tr><th>ID</th><th>商品名称</th><th>分类</th><th>价格</th><th>卡密模式</th><th>库存</th><th>销量</th><th>状态</th><th>操作</th></tr></thead>
<tbody>
<?php if (!$products): ?><tr><td colspan="9" class="empty-cell">暂无商品，点击右上角新增</td></tr><?php endif; ?>
<?php foreach ($products as $p): ?>
<tr><td><?= $p['id'] ?></td><td><?= h($p['name']) ?></td><td><?= h($p['cname'] ?: '未分类') ?></td>
<td>¥<?= number_format((float)$p['price'],2) ?></td>
<td><span class="tag <?= $p['reusable']?'on':'off' ?>"><?= $p['reusable']?'固定·可复用':'一次性' ?></span></td>
<td><?= $p['avail'] ?></td><td><?= $p['sales'] ?></td>
<td><span class="tag <?= $p['status']?'on':'off' ?>"><?= $p['status']?'上架':'下架' ?></span></td>
<td><a href="javascript:;" class="op edit" data-id="<?= $p['id'] ?>" data-cid="<?= $p['cid'] ?>" data-name="<?= h($p['name']) ?>" data-desc="<?= h($p['description']) ?>" data-price="<?= $p['price'] ?>" data-ph="<?= h($p['input_placeholder']) ?>" data-reusable="<?= (int)($p['reusable'] ?? 0) ?>" data-sort="<?= $p['sort'] ?>" data-status="<?= $p['status'] ?>">编辑</a>
<a href="card.php?pid=<?= $p['id'] ?>" class="op">卡密</a>
<a href="javascript:;" class="op del" data-id="<?= $p['id'] ?>">删除</a></td></tr>
<?php endforeach; ?>
</tbody></table></div></div>

<div class="modal" id="modal" hidden><div class="modal-box wide"><h3 id="modalTitle">新增商品</h3>
<form id="form" class="form">
<input type="hidden" name="act" value="save"><input type="hidden" name="id" id="f_id">
<div class="field"><label>商品名称</label><input type="text" name="name" id="f_name" required></div>
<div class="field"><label>所属分类</label><select name="cid" id="f_cid"><option value="0">未分类</option><?php foreach ($cats as $c): ?><option value="<?= $c['id'] ?>"><?= h($c['name']) ?></option><?php endforeach; ?></select></div>
<div class="field"><label>售价（元）</label><input type="number" step="0.01" name="price" id="f_price" value="0"></div>
<div class="field"><label>下单输入项提示</label><input type="text" name="input_placeholder" id="f_ph" placeholder="如：请输入QQ号；留空则不收集"><small>填写后买家下单时必须输入该项</small></div>
<div class="field"><label>卡密模式</label><select name="reusable" id="f_reusable"><option value="0">一次性卡密（每单取一张新卡，取完即少）</option><option value="1">固定卡密（同一张卡可重复售卖，不消耗库存）</option></select><small>固定模式适合公共账号/共享卡等所有买家收到同一内容的场景</small></div>
<div class="field"><label>商品说明</label><textarea name="description" id="f_desc" rows="3"></textarea></div>
<div class="form-row"><div class="field"><label>排序</label><input type="number" name="sort" id="f_sort" value="10"></div>
<div class="field"><label>状态</label><select name="status" id="f_status"><option value="1">上架</option><option value="0">下架</option></select></div></div>
<div class="modal-actions"><button type="button" class="ghost-btn" id="cancelBtn">取消</button><button type="submit" class="primary-btn">保存</button></div>
</form></div></div>
<script>
var modal=document.getElementById('modal'),form=document.getElementById('form');
document.getElementById('addBtn').onclick=function(){form.reset();document.getElementById('f_id').value='';document.getElementById('modalTitle').textContent='新增商品';modal.hidden=false;};
document.getElementById('cancelBtn').onclick=function(){modal.hidden=true;};
document.querySelectorAll('.edit').forEach(function(b){b.onclick=function(){
  ['id','cid','name','desc','price','ph','reusable','sort','status'].forEach(function(k){document.getElementById('f_'+k).value=b.dataset[k];});
  document.getElementById('modalTitle').textContent='编辑商品';modal.hidden=false;};});
document.querySelectorAll('.del').forEach(function(b){b.onclick=function(){if(!confirm('确认删除该商品及其全部卡密？'))return;post({act:'delete',id:b.dataset.id});};});
form.addEventListener('submit',function(e){e.preventDefault();post(new FormData(form));});
function post(data){if(!(data instanceof FormData)&&!(data instanceof URLSearchParams))data=new URLSearchParams(data);fetch(location.href,{method:'POST',body:data}).then(r=>r.json()).then(function(d){if(d.ok)location.reload();else alert(d.msg);}).catch(function(){alert('操作失败，请检查网络或登录状态');});}
</script>
<?php include __DIR__ . '/footer.php'; ?>
