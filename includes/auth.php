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
