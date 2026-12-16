<?php
require __DIR__ . '/_init.php';
require_admin();

if ($_SERVER['REQUEST_METHOD'] !== 'POST' || empty($_FILES['file'])) fail('未收到文件');
$f = $_FILES['file'];
if ($f['error'] !== UPLOAD_ERR_OK) fail('上传失败，请重试');
if ($f['size'] > 2 * 1024 * 1024) fail('图片不能超过 2MB');
$info = @getimagesize($f['tmp_name']);
if (!$info) fail('文件不是有效图片');
$allow = [IMAGETYPE_JPEG=>'jpg', IMAGETYPE_PNG=>'png', IMAGETYPE_GIF=>'gif', IMAGETYPE_WEBP=>'webp'];
if (!isset($allow[$info[2]])) fail('仅支持 JPG/PNG/GIF/WebP');
$ext = $allow[$info[2]];
$dir = dirname(__DIR__) . '/uploads';
if (!is_dir($dir)) @mkdir($dir, 0755, true);
$name = 'qr_' . date('YmdHis') . '_' . substr(md5(uniqid('', true)), 0, 8) . '.' . $ext;
if (!move_uploaded_file($f['tmp_name'], $dir . '/' . $name)) fail('保存文件失败，请检查目录权限');
ok(['url' => '/uploads/' . $name]);
