<?php
$CFG = require dirname(__DIR__) . '/config.php';
$DB = null;
try {
    $dsn = sprintf('mysql:host=%s;port=%d;dbname=%s;charset=%s', $CFG['db']['host'], $CFG['db']['port'], $CFG['db']['name'], $CFG['db']['charset']);
    $DB = new PDO($dsn, $CFG['db']['user'], $CFG['db']['pass'], [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES => false,
    ]);
} catch (PDOException $e) {
    http_response_code(500);
    echo 'Database connection failed';
    if ($CFG['debug']) echo ': ' . htmlspecialchars($e->getMessage());
    exit;
}

function T($name) {
    global $CFG;
    return $CFG['db']['prefix'] . $name;
}

function q($sql, $params = []) {
    global $DB;
    $st = $DB->prepare($sql);
    $st->execute($params);
    return $st;
}
function one($sql, $params = []) { return q($sql, $params)->fetch(); }
function all($sql, $params = []) { return q($sql, $params)->fetchAll(); }
function val($sql, $params = []) { return q($sql, $params)->fetchColumn(); }
function execsql($sql, $params = []) { return q($sql, $params)->rowCount(); }
