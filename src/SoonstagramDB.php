<?php
declare(strict_types=1);

$host = getenv('DB_HOST') ?: '127.0.0.1';
$dbname = getenv('DB_NAME') ?: 'soonstagram';
$username = getenv('DB_USER') ?: 'soonstagram_app';
$password = getenv('DB_PASS');

if ($password === false || $password === '') {
    error_log('Database connection aborted: DB_PASS environment variable is not set.');
    http_response_code(500);
    exit('데이터베이스 연결 설정이 완료되지 않았습니다.');
}

try {
    $dsn = sprintf('mysql:host=%s;dbname=%s;charset=utf8mb4', $host, $dbname);
    $pdo = new PDO($dsn, $username, $password, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES => false,
    ]);
} catch (PDOException $e) {
    error_log('Database connection error: ' . $e->getMessage());
    http_response_code(500);
    exit('데이터베이스 연결 중 오류가 발생했습니다.');
}
