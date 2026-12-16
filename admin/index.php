<?php
require __DIR__ . '/_init.php';
require_admin();

$stat = [
    'products' => (int)val('SELECT COUNT(*) FROM ' . T('product')),
    'cards' => (int)val('SELECT COUNT(*) FROM ' . T('card') . ' WHERE status=0'),
    'orders' => (int)val('SELECT COUNT(*) FROM ' . T('order')),
    'sales' => (float)val('SELECT COALESCE(SUM(money),0) FROM ' . T('order') . ' WHERE status=2'),
    'today' => (int)val('SELECT COUNT(*) FROM ' . T('order') . ' WHERE DATE(addtime)=CURDATE()'),
];
$recent = all('SELECT o.*,p.name pname FROM ' . T('order') . ' o LEFT JOIN ' . T('product') . ' p ON p.id=o.pid ORDER BY o.id DESC LIMIT 8');
include __DIR__ . '/header.php';
?>
<div class="page-title"><h1>概览</h1><p>站点运营数据一览</p></div>
<div class="stat-grid">
  <div class="stat-card"><div class="stat-label">在售商品</div><div class="stat-num"><?= $stat['products'] ?></div></div>
  <div class="stat-card"><div class="stat-label">卡密库存</div><div class="stat-num"><?= $stat['cards'] ?></div></div>
  <div class="stat-card"><div class="stat-label">订单总数</div><div class="stat-num"><?= $stat['orders'] ?></div></div>
  <div class="stat-card"><div class="stat-label">成交金额</div><div class="stat-num">¥<?= number_format($stat['sales'],2) ?></div></div>
</div>
<div class="panel">
  <div class="panel-head"><h2>最近订单</h2><a href="order.php" class="link-btn">查看全部 →</a></div>
  <div class="table-wrap"><table>
    <thead><tr><th>订单号</th><th>商品</th><th>金额</th><th>状态</th><th>时间</th></tr></thead>
    <tbody>
    <?php if (!$recent): ?><tr><td colspan="5" class="empty-cell">暂无订单</td></tr><?php endif; ?>
    <?php foreach ($recent as $o): ?>
      <tr><td><code><?= h($o['orderno']) ?></code></td><td><?= h($o['pname']) ?></td><td>¥<?= number_format((float)$o['money'],2) ?></td>
      <td><?= status_badge((int)$o['status']) ?></td><td><?= h($o['addtime']) ?></td></tr>
    <?php endforeach; ?>
    </tbody>
  </table></div>
</div>
<?php
function status_badge($s){ $m=[0=>'待支付',1=>'确认中',2=>'已发货',3=>'已退款']; return '<span class="badge '.$s.'">'.($m[$s]??'未知').'</span>'; }
include __DIR__ . '/footer.php';
