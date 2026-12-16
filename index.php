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
          <a class="buy-btn" href="/order.php?id=<?= $p['id'] ?>">立即购买</a>
        </div>
      </article>
      <?php endforeach; ?>
    </div>
  <?php endif; ?>
</main>
<?php include __DIR__ . '/includes/footer.php'; ?>
