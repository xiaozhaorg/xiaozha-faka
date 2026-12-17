<?php
header('Content-Type: text/html; charset=utf-8');
$localFile = __DIR__ . '/config.local.php';
$CFG = require __DIR__ . '/config.php';
$done = false; $err = ''; $installed = false;

// 已安装检测：local 配置存在且库里有管理员
if (is_file($localFile)) {
    $lc = require $localFile;
    $db = array_merge($CFG['db'], $lc['db'] ?? []);
    try {
        $dsn = sprintf('mysql:host=%s;port=%d;dbname=%s;charset=%s', $db['host'], $db['port'], $db['name'], $db['charset']);
        $t = new PDO($dsn, $db['user'], $db['pass'], [PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION]);
        if ((int)$t->query('SELECT COUNT(*) FROM `' . $db['prefix'] . 'admin`')->fetchColumn() > 0) $installed = true;
    } catch (Throwable $e) {}
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && !$installed) {
    $f = [
        'host' => trim($_POST['db_host'] ?? ''),
        'port' => (int)($_POST['db_port'] ?? 3306),
        'name' => trim($_POST['db_name'] ?? ''),
        'user' => trim($_POST['db_user'] ?? ''),
        'pass' => (string)($_POST['db_pass'] ?? ''),
        'prefix' => trim($_POST['db_prefix'] ?? 'fk_'),
        'charset' => 'utf8mb4',
    ];
    $adminUser = trim($_POST['admin_user'] ?? '');
    $adminPass = (string)($_POST['admin_pass'] ?? '');
    if ($f['host'] === '' || $f['name'] === '' || $f['user'] === '') $err = '请填写数据库主机、库名和用户名';
    elseif (!preg_match('/^[A-Za-z0-9_]+$/', $f['prefix'])) $err = '表前缀只能包含字母、数字和下划线';
    elseif ($adminUser === '' || $adminPass === '') $err = '请填写管理员账号和密码';
    elseif (strlen($adminPass) < 6) $err = '管理员密码至少 6 位';
    else {
        try {
            $dsn = sprintf('mysql:host=%s;port=%d;charset=%s', $f['host'], $f['port'], $f['charset']);
            $DB = new PDO($dsn, $f['user'], $f['pass'], [PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION]);
            $DB->exec('CREATE DATABASE IF NOT EXISTS `' . str_replace('`', '', $f['name']) . '` DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci');
            $DB->exec('USE `' . str_replace('`', '', $f['name']) . '`');
            $sql = file_get_contents(__DIR__ . '/install.sql');
            if ($f['prefix'] !== 'fk_') $sql = str_replace('fk_', $f['prefix'], $sql);
            foreach (array_filter(array_map('trim', explode(';', $sql))) as $stmt) $DB->exec($stmt);
            $adminTable = '`' . $f['prefix'] . 'admin`';
            $exist = $DB->query('SELECT COUNT(*) FROM ' . $adminTable)->fetchColumn();
            if (!$exist) {
                $st = $DB->prepare('INSERT INTO ' . $adminTable . ' (username,password,addtime) VALUES (?,?,NOW())');
                $st->execute([$adminUser, password_hash($adminPass, PASSWORD_DEFAULT)]);
            }
            $export = var_export(['db' => $f, 'debug' => false], true);
            if (file_put_contents($localFile, "<?php\nreturn " . $export . ";\n") === false) {
                $err = '配置写入失败：请确认站点目录对 www 用户可写，或手动创建 config.local.php';
            } else {
                $done = true;
                $installed = true;
            }
        } catch (Throwable $e) { $err = '安装失败：' . $e->getMessage(); }
    }
}
?>
<!DOCTYPE html><html lang="zh-CN"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>安装 - 小吒发卡</title>
<style>body{font-family:-apple-system,"Microsoft YaHei",sans-serif;background:#f4f5fa;color:#1f2437;padding:40px 16px}.box{max-width:560px;margin:auto;background:#fff;border-radius:16px;padding:32px;box-shadow:0 10px 40px rgba(30,35,60,.08)}h1{font-size:22px;margin-bottom:8px}h2{font-size:15px;margin:22px 0 12px;color:#5b6178}p.t{color:#8a90a6;margin-bottom:24px}.f{margin-bottom:16px}.f label{display:block;font-size:13px;color:#5b6178;margin-bottom:6px;font-weight:600}.f input{width:100%;padding:10px 12px;border:1px solid #eaecf4;border-radius:8px;font-size:14px;box-sizing:border-box}.row{display:flex;gap:12px}.row>.f{flex:1}button{padding:11px 24px;border:0;border-radius:9px;background:linear-gradient(135deg,#6d5efc,#8b5cf6);color:#fff;font-size:14px;cursor:pointer}.alert{padding:12px;border-radius:8px;margin-bottom:16px}.err{background:#ffe9ee;color:#e11d48}.ok{background:#e8f8ef;color:#16a34a}code{background:#f3f2fb;padding:2px 6px;border-radius:5px}</style></head>
<body><div class="box"><h1>小吒发卡安装</h1><p class="t">填写数据库信息和管理员账号，系统将自动建库并初始化。安装完成后请删除 <code>install.php</code>。</p>
<?php if ($err): ?><div class="alert err"><?= htmlspecialchars($err, ENT_QUOTES, 'UTF-8') ?></div><?php endif; ?>
<?php if ($done): ?><div class="alert ok">安装完成。请立即删除 <code>install.php</code>，然后 <a href="/admin/">进入后台</a>。</div>
<?php elseif ($installed): ?><div class="alert ok">系统已安装。请删除 <code>install.php</code>，然后 <a href="/admin/">进入后台</a>。</div>
<?php else: ?><form method="post">
<h2>数据库信息</h2>
<div class="row"><div class="f"><label>数据库主机</label><input name="db_host" value="localhost" required></div><div class="f"><label>端口</label><input name="db_port" type="number" value="3306" required></div></div>
<div class="f"><label>数据库名</label><input name="db_name" required></div>
<div class="row"><div class="f"><label>数据库用户</label><input name="db_user" required></div><div class="f"><label>数据库密码</label><input name="db_pass" type="password"></div></div>
<div class="f"><label>表前缀</label><input name="db_prefix" value="fk_" required><small style="color:#8a90a6">默认 fk_，一般无需修改</small></div>
<h2>管理员账号</h2>
<div class="f"><label>管理员账号</label><input name="admin_user" required></div>
<div class="f"><label>管理员密码</label><input name="admin_pass" type="password" required minlength="6"><small style="color:#8a90a6">至少 6 位</small></div>
<button type="submit">安装</button>
</form><?php endif; ?>
</div></body></html>
