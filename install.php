<?php
header('Content-Type: text/html; charset=utf-8');
$CFG = require __DIR__ . '/config.php';
$dsn = sprintf('mysql:host=%s;port=%d;charset=%s', $CFG['db']['host'], $CFG['db']['port'], $CFG['db']['charset']);
$done = false; $err = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $user = trim($_POST['user'] ?? '');
    $pass = trim($_POST['pass'] ?? '');
    if ($user === '' || $pass === '') $err = '请填写管理员账号和密码';
    else {
        try {
            $DB = new PDO($dsn, $CFG['db']['user'], $CFG['db']['pass'], [PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION]);
            $DB->exec('CREATE DATABASE IF NOT EXISTS `' . $CFG['db']['name'] . '` DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci');
            $DB->exec('USE `' . $CFG['db']['name'] . '`');
            $sql = file_get_contents(__DIR__ . '/install.sql');
            foreach (array_filter(array_map('trim', explode(';', $sql))) as $stmt) $DB->exec($stmt);
            $exist = $DB->query("SELECT COUNT(*) FROM fk_admin")->fetchColumn();
            if (!$exist) {
                $st = $DB->prepare('INSERT INTO fk_admin (username,password,addtime) VALUES (?,?,NOW())');
                $st->execute([$user, password_hash($pass, PASSWORD_DEFAULT)]);
            }
            $done = true;
        } catch (Throwable $e) { $err = '安装失败：' . $e->getMessage(); }
    }
}
?>
<!DOCTYPE html><html lang="zh-CN"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>安装 - 小吒发卡</title>
<style>body{font-family:-apple-system,"Microsoft YaHei",sans-serif;background:#f4f5fa;color:#1f2437;padding:40px 16px}.box{max-width:520px;margin:auto;background:#fff;border-radius:16px;padding:32px;box-shadow:0 10px 40px rgba(30,35,60,.08)}h1{font-size:22px;margin-bottom:8px}p.t{color:#8a90a6;margin-bottom:24px}.f{margin-bottom:16px}.f label{display:block;font-size:13px;color:#5b6178;margin-bottom:6px;font-weight:600}.f input{width:100%;padding:10px 12px;border:1px solid #eaecf4;border-radius:8px;font-size:14px;box-sizing:border-box}button{padding:11px 24px;border:0;border-radius:9px;background:linear-gradient(135deg,#6d5efc,#8b5cf6);color:#fff;font-size:14px;cursor:pointer}.alert{padding:12px;border-radius:8px;margin-bottom:16px}.err{background:#ffe9ee;color:#e11d48}.ok{background:#e8f8ef;color:#16a34a}code{background:#f3f2fb;padding:2px 6px;border-radius:5px}</style></head>
<body><div class="box"><h1>小吒发卡安装</h1><p class="t">首次部署前，请先在 <code>config.php</code> 中填写数据库账号密码，然后在此创建管理员。</p>
<?php if ($err): ?><div class="alert err"><?= h($err) ?></div><?php endif; ?>
<?php if ($done): ?><div class="alert ok">安装完成。请立即删除 install.php，然后 <a href="/admin/">进入后台</a>。</div>
<?php else: ?><form method="post" class="f">
<div class="f"><label>管理员账号</label><input name="user" required></div>
<div class="f"><label>管理员密码</label><input name="pass" type="password" required></div>
<button type="submit">安装</button></form><?php endif; ?>
</div></body></html>
