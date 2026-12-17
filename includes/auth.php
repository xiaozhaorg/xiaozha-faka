<?php
if (!defined('IN_FAKA')) define('IN_FAKA', true);
if (session_status() === PHP_SESSION_NONE) session_start();

function admin_logged() {
    return !empty($_SESSION['admin_id']);
}

function require_admin() {
    if (!admin_logged()) {
        header('Location: login.php');
        exit;
    }
}

function verify_admin($username, $password) {
    $row = one('SELECT * FROM ' . T('admin') . ' WHERE username=?', [$username]);
    if (!$row) return false;
    if (!password_verify($password, $row['password'])) return false;
    session_regenerate_id(true);
    $_SESSION['admin_id'] = $row['id'];
    $_SESSION['admin_user'] = $row['username'];
    return true;
}

function current_admin() {
    return one('SELECT * FROM ' . T('admin') . ' WHERE id=?', [$_SESSION['admin_id'] ?? 0]);
}

function update_admin($id, $username, $password = '') {
    $exists = one('SELECT id FROM ' . T('admin') . ' WHERE username=? AND id<>?', [$username, $id]);
    if ($exists) return [false, '该账号已被使用'];
    if ($password !== '') {
        q('UPDATE ' . T('admin') . ' SET username=?,password=? WHERE id=?', [$username, password_hash($password, PASSWORD_DEFAULT), $id]);
    } else {
        q('UPDATE ' . T('admin') . ' SET username=? WHERE id=?', [$username, $id]);
    }
    $_SESSION['admin_user'] = $username;
    return [true, '已保存'];
}
