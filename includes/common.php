<?php
if (!defined('IN_FAKA')) define('IN_FAKA', true);

function cfg($key, $default = '') {
    static $cache = null;
    if ($cache === null) {
        $cache = [];
        foreach (all('SELECT k,v FROM ' . T('config')) as $r) $cache[$r['k']] = $r['v'];
    }
    return array_key_exists($key, $cache) ? $cache[$key] : $default;
}

function setcfg($key, $value) {
    q('INSERT INTO ' . T('config') . ' (k,v) VALUES (?,?) ON DUPLICATE KEY UPDATE v=VALUES(v)', [$key, $value]);
}

function h($s) { return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8'); }

function json_out($data) {
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode($data, JSON_UNESCAPED_UNICODE);
    exit;
}

function ok($data = []) { json_out(array_merge(['ok' => true], $data)); }
function fail($msg, $data = []) { json_out(array_merge(['ok' => false, 'msg' => $msg], $data)); }

function tradeno() {
    return date('ymdHis') . substr(md5(uniqid('', true)), 0, 8);
}

function site_url() {
    $scheme = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') || (isset($_SERVER['HTTP_X_FORWARDED_PROTO']) && $_SERVER['HTTP_X_FORWARDED_PROTO'] === 'https') ? 'https' : 'http';
    return $scheme . '://' . $_SERVER['HTTP_HOST'];
}

function send_json_response($code, $msg) {
    http_response_code($code);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode(['code' => $code, 'msg' => $msg], JSON_UNESCAPED_UNICODE);
    exit;
}

function client_ip() {
    foreach (['HTTP_X_FORWARDED_FOR', 'HTTP_CF_CONNECTING_IP', 'REMOTE_ADDR'] as $k) {
        if (!empty($_SERVER[$k])) {
            $ip = trim(explode(',', $_SERVER[$k])[0]);
            if (filter_var($ip, FILTER_VALIDATE_IP)) return $ip;
        }
    }
    return '';
}
