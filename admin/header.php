<?php if (!defined('IN_FAKA')) exit;
$cur = basename($_SERVER['PHP_SELF'], '.php');
$menu = [
  'index' => ['概览','index.php','▦'],
  'product' => ['商品管理','product.php','▤'],
  'category' => ['商品分类','category.php','▥'],
  'card' => ['卡密库存','card.php','▧'],
  'order' => ['订单管理','order.php','▤'],
  'pay' => ['支付接口','pay.php','◈'],
  'settings' => ['网站设置','settings.php','⚙'],
  'account' => ['账号设置','account.php','◉'],
  'help' => ['帮助中心','help.php','?'],
];
?>
<!DOCTYPE html>
<html lang="zh-CN"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<link rel="icon" type="image/x-icon" href="/favicon.ico?v=20261216c">
<link rel="apple-touch-icon" href="/favicon.ico?v=20261216c">
<script>try{var t=localStorage.getItem('faka_theme');if(t==='dark'||t==='light')document.documentElement.setAttribute('data-theme',t)}catch(e){}</script>
<title><?= h($menu[$cur][0] ?? '后台') ?> - 管理后台</title>
<link rel="stylesheet" href="/assets/admin.css?v=20261216f"></head>
<body class="admin-page">
<aside class="sidebar">
  <div class="side-brand"><span class="brand-mark">吒</span><span>管理后台</span></div>
  <nav class="side-nav">
    <?php foreach ($menu as $k=>$m): ?>
    <a href="<?= $m[1] ?>" class="side-link <?= $cur===$k?'on':'' ?>"><span class="ico"><?= $m[2] ?></span><?= $m[0] ?></a>
    <?php endforeach; ?>
  </nav>
  <div class="side-foot">
    <a href="/" target="_blank">查看前台 ↗</a>
    <a href="logout.php">退出登录</a>
  </div>
</aside>
<main class="admin-main">
  <div class="admin-top"><div class="crumb">管理后台 / <?= h($menu[$cur][0] ?? '') ?></div><div class="admin-top-right"><div class="admin-user"><?= h($_SESSION['admin_user'] ?? '') ?></div><button type="button" class="theme-toggle" title="切换明暗主题" aria-label="切换明暗主题"><svg class="i-moon" width="18" height="18" viewBox="0 0 24 24"><path d="M21 12.8A9 9 0 1 1 11.2 3a7 7 0 0 0 9.8 9.8z"/></svg><svg class="i-sun" width="18" height="18" viewBox="0 0 24 24"><circle cx="12" cy="12" r="4"/><path d="M12 2v2M12 20v2M4.9 4.9l1.4 1.4M17.7 17.7l1.4 1.4M2 12h2M20 12h2M6.3 17.7l-1.4 1.4M19.1 4.9l-1.4 1.4"/></svg></button></div></div>
  <div class="admin-content">
