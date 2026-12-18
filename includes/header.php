<?php if (!defined('IN_FAKA')) exit; ?>
<!DOCTYPE html>
<html lang="zh-CN">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<title><?= h($pageTitle ?? cfg('site_name','小吒发卡')) ?> - <?= h(cfg('site_name','小吒发卡')) ?></title>
<meta name="description" content="<?= h(cfg('site_desc','')) ?>">
<link rel="icon" type="image/x-icon" href="/favicon.ico?v=20261216c">
<link rel="apple-touch-icon" href="/favicon.ico?v=20261216c">
<script>try{var t=localStorage.getItem('faka_theme');if(t==='dark'||t==='light')document.documentElement.setAttribute('data-theme',t)}catch(e){}</script>
<link rel="stylesheet" href="/assets/style.css?v=20261218a">
</head>
<body>
<header class="site-header">
  <div class="wrap header-inner">
    <a href="/" class="brand">
      <span class="brand-mark">吒</span>
      <span class="brand-text"><?= h(cfg('site_name','小吒发卡')) ?></span>
    </a>
    <nav class="nav">
      <a href="/" class="nav-link <?= ($active??'')==='home'?'on':'' ?>">商品</a>
      <a href="/query.php" class="nav-link <?= ($active??'')==='query'?'on':'' ?>">查单</a>
      <a href="/admin/" class="nav-link">管理后台</a>
      <button type="button" class="theme-toggle" title="切换明暗主题" aria-label="切换明暗主题"><svg class="i-moon" width="18" height="18" viewBox="0 0 24 24"><path d="M21 12.8A9 9 0 1 1 11.2 3a7 7 0 0 0 9.8 9.8z"/></svg><svg class="i-sun" width="18" height="18" viewBox="0 0 24 24"><circle cx="12" cy="12" r="4"/><path d="M12 2v2M12 20v2M4.9 4.9l1.4 1.4M17.7 17.7l1.4 1.4M2 12h2M20 12h2M6.3 17.7l-1.4 1.4M19.1 4.9l-1.4 1.4"/></svg></button>
    </nav>
  </div>
</header>
