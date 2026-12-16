<?php
if (!defined('IN_FAKA')) define('IN_FAKA', true);

// 邮件配置全部来自后台「网站设置」，不落盘到代码里
function mail_cfg() {
    return [
        'enabled'   => (string)cfg('mail_enabled', '0') === '1',
        'host'      => trim((string)cfg('mail_host', '')),
        'port'      => (int)cfg('mail_port', '465'),
        'secure'    => strtolower(trim((string)cfg('mail_secure', 'ssl'))), // ssl / tls / none
        'user'      => trim((string)cfg('mail_user', '')),
        'pass'      => (string)cfg('mail_pass', ''),
        'from'      => trim((string)cfg('mail_from', '')) ?: trim((string)cfg('mail_user', '')),
        'from_name' => trim((string)cfg('mail_from_name', '')) ?: trim((string)cfg('site_name', '小吒发卡')),
    ];
}

function mail_log($msg) {
    $file = dirname(__DIR__) . '/uploads/mail.log';
    @file_put_contents($file, date('Y-m-d H:i:s') . ' ' . $msg . PHP_EOL, FILE_APPEND | LOCK_EX);
}

function mail_mime_header($text) {
    return '=?UTF-8?B?' . base64_encode((string)$text) . '?=';
}

// 原生 SMTP 客户端：支持 SSL(465) / STARTTLS(587) / 无加密，AUTH LOGIN
function smtp_send($to, $subject, $body) {
    $c = mail_cfg();
    if (!$c['enabled']) return [false, '邮件通知未启用'];
    if ($c['host'] === '') return [false, 'SMTP服务器未配置'];
    if (!filter_var($to, FILTER_VALIDATE_EMAIL)) return [false, '收件邮箱格式不正确'];
    if (!in_array($c['secure'], ['ssl', 'tls', 'none'], true)) return [false, '加密方式配置错误'];

    $remote = ($c['secure'] === 'ssl' ? 'ssl://' : '') . $c['host'] . ':' . $c['port'];
    $fp = @stream_socket_client($remote, $errno, $errstr, 10, STREAM_CLIENT_CONNECT);
    if (!$fp) return [false, 'SMTP连接失败：' . $errstr];
    stream_set_timeout($fp, 10);

    $read = function () use ($fp) {
        $data = '';
        while (($line = fgets($fp, 1024)) !== false) {
            $data .= $line;
            // SMTP 多行响应形如 "250-xxx" 最后一行 "250 xxx"
            if (!isset($line[3]) || $line[3] !== '-') break;
        }
        return $data;
    };
    $cmd = function ($line) use ($fp, $read) {
        fwrite($fp, $line . "\r\n");
        return $read();
    };
    $code = function ($r) {
        return substr(trim($r), 0, 3);
    };

    try {
        $r = $read(); // 220 问候
        if ($code($r) !== '220') return [false, 'SMTP服务不可用：' . trim($r)];

        $hello = 'EHLO ' . (isset($_SERVER['HTTP_HOST']) && $_SERVER['HTTP_HOST'] !== '' ? preg_replace('/[^A-Za-z0-9.\-]/', '', $_SERVER['HTTP_HOST']) : 'localhost');
        $r = $cmd($hello);
        if ($code($r) !== '250') $r = $cmd('HELO localhost'); // 老服务器降级
        if ($code($r) !== '250') return [false, 'SMTP握手失败：' . trim($r)];

        if ($c['secure'] === 'tls') {
            $r = $cmd('STARTTLS');
            if ($code($r) !== '220') return [false, 'SMTP不支持STARTTLS：' . trim($r)];
            if (!@stream_socket_enable_crypto($fp, true, STREAM_CRYPTO_METHOD_TLS_CLIENT)) {
                return [false, 'STARTTLS加密握手失败'];
            }
            $r = $cmd($hello);
            if ($code($r) !== '250') return [false, '加密后SMTP握手失败'];
        }

        if ($c['user'] !== '') {
            $r = $cmd('AUTH LOGIN');
            if ($code($r) !== '334') return [false, 'SMTP认证不受支持：' . trim($r)];
            $r = $cmd(base64_encode($c['user']));
            if ($code($r) !== '334') return [false, 'SMTP用户名被拒绝：' . trim($r)];
            $r = $cmd(base64_encode($c['pass']));
            if ($code($r) !== '235') return [false, 'SMTP密码错误或认证失败：' . trim($r)];
        }

        $from = $c['from'] !== '' ? $c['from'] : $c['user'];
        if (!filter_var($from, FILTER_VALIDATE_EMAIL)) return [false, '发件邮箱未配置或格式错误'];

        $r = $cmd('MAIL FROM:<' . $from . '>');
        if ($code($r) !== '250') return [false, '发件地址被拒绝：' . trim($r)];
        $r = $cmd('RCPT TO:<' . $to . '>');
        if (!in_array($code($r), ['250', '251'], true)) return [false, '收件地址被拒绝：' . trim($r)];
        $r = $cmd('DATA');
        if ($code($r) !== '354') return [false, 'SMTP无法发送邮件数据：' . trim($r)];

        // 邮件正文：行首的点需要转义，统一 CRLF
        $body = str_replace(["\r\n", "\r"], "\n", (string)$body);
        $body = preg_replace('/^\./m', '..', $body);
        $mail = "From: " . mail_mime_header($c['from_name']) . " <" . $from . ">\r\n"
              . "To: <" . $to . ">\r\n"
              . "Subject: " . mail_mime_header($subject) . "\r\n"
              . "MIME-Version: 1.0\r\n"
              . "Content-Type: text/plain; charset=UTF-8\r\n"
              . "Content-Transfer-Encoding: 8bit\r\n"
              . "Date: " . date('r') . "\r\n"
              . "\r\n"
              . str_replace("\n", "\r\n", $body)
              . "\r\n.\r\n";
        fwrite($fp, $mail);
        $r = $read();
        if ($code($r) !== '250') return [false, '邮件发送失败：' . trim($r)];
        $cmd('QUIT');
        return [true, '已发送至 ' . $to];
    } catch (Throwable $e) {
        return [false, '邮件异常：' . $e->getMessage()];
    } finally {
        fclose($fp);
    }
}

// 发货后发送卡密邮件；未启用 / 无邮箱均静默跳过，不阻断发货
function send_order_mail($orderno, $cards = '') {
    $c = mail_cfg();
    if (!$c['enabled']) return ['ok' => false, 'skip' => true, 'msg' => '邮件通知未启用'];
    $o = one('SELECT * FROM ' . T('order') . ' WHERE orderno=?', [$orderno]);
    if (!$o) return ['ok' => false, 'skip' => true, 'msg' => '订单不存在'];
    $to = trim((string)($o['email'] ?? ''));
    if ($to === '') return ['ok' => false, 'skip' => true, 'msg' => '订单未填写邮箱'];
    if ((int)$o['status'] !== 2) return ['ok' => false, 'skip' => true, 'msg' => '订单未发货'];
    if ($cards === '') $cards = (string)($o['cards'] ?? '');

    $site = (string)cfg('site_name', '小吒发卡');
    $subject = '[' . $site . '] 您的卡密已发货（订单 ' . $orderno . '）';
    $body = $site . ' - 卡密发货通知' . "\n"
          . "========================\n"
          . "订单号：" . $orderno . "\n"
          . "商品：" . $o['pname'] . ' × ' . (int)$o['num'] . "\n"
          . "金额：¥" . number_format((float)$o['money'], 2) . "\n"
          . "下单时间：" . $o['addtime'] . "\n"
          . "发货时间：" . ($o['paytime'] ?: date('Y-m-d H:i:s')) . "\n\n"
          . "您的卡密：\n"
          . "------------------------\n"
          . $cards . "\n"
          . "------------------------\n\n"
          . "请妥善保管，也可到网站「订单查询」页面凭订单号或下单时填写的邮箱 / 联系方式随时查看。\n"
          . "如非本人购买或有疑问，请联系网站客服。\n\n"
          . "（本邮件由系统自动发送，请勿直接回复）";

    [$ok, $msg] = smtp_send($to, $subject, $body);
    mail_log(($ok ? 'OK ' : 'FAIL ') . $orderno . ' -> ' . $to . ' : ' . $msg);
    return ['ok' => $ok, 'msg' => $msg];
}
