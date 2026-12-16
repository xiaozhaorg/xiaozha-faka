<?php
require __DIR__ . '/_init.php';
if (admin_logged()) { header('Location: index.php'); exit; }
$err = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (verify_admin($_POST['username'] ?? '', $_POST['password'] ?? '')) { header('Location: index.php'); exit; }
    $err = '账号或密码错误';
}
?>
<!DOCTYPE html>
<html lang="zh-CN"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<link rel="icon" type="image/x-icon" href="/favicon.ico?v=20261216c">
<link rel="apple-touch-icon" href="/favicon.ico?v=20261216c">
<script>try{var t=localStorage.getItem('faka_theme');if(t==='dark'||t==='light')document.documentElement.setAttribute('data-theme',t)}catch(e){}</script>
<title>后台登录 - <?= h(cfg('site_name','小吒发卡')) ?></title>
<link rel="stylesheet" href="/assets/admin.css?v=20261216b"></head>
<body class="login-page">
<div class="login-box">
  <div class="login-brand"><span class="brand-mark">吒</span><span><?= h(cfg('site_name','小吒发卡')) ?></span></div>
  <h2>管理后台登录</h2>
  <?php if ($err): ?><div class="alert err"><?= h($err) ?></div><?php endif; ?>
  <form method="post" class="form">
    <div class="field"><label>账号</label><input type="text" name="username" required autofocus></div>
    <div class="field"><label>密码</label><input type="password" name="password" required></div>
    <button type="submit" class="primary-btn">登录</button>
  </form>
  <a href="/" class="back-link">← 返回前台</a>
</div>
<button type="button" class="theme-toggle login-theme" title="切换明暗主题" aria-label="切换明暗主题"><svg class="i-moon" width="18" height="18" viewBox="0 0 24 24"><path d="M21 12.8A9 9 0 1 1 11.2 3a7 7 0 0 0 9.8 9.8z"/></svg><svg class="i-sun" width="18" height="18" viewBox="0 0 24 24"><circle cx="12" cy="12" r="4"/><path d="M12 2v2M12 20v2M4.9 4.9l1.4 1.4M17.7 17.7l1.4 1.4M2 12h2M20 12h2M6.3 17.7l-1.4 1.4M19.1 4.9l-1.4 1.4"/></svg></button>
<script src="/assets/admin.js?v=20261216b"></script>
</body></html>
