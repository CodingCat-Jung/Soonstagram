<?php
declare(strict_types=1);
require_once __DIR__ . '/bootstrap.php';
require_once __DIR__ . '/SoonstagramDB.php';

$user_id = require_auth();
require_post_csrf();

$post_id = parse_positive_int($_POST['post_id'] ?? null);
if ($post_id === null) {
    http_response_code(400);
    exit('잘못된 접근입니다.');
}

$stmt = $pdo->prepare('SELECT id FROM likes WHERE user_id = ? AND post_id = ?');
$stmt->execute([$user_id, $post_id]);
if ($stmt->fetch()) {
    $pdo->prepare('DELETE FROM likes WHERE user_id = ? AND post_id = ?')->execute([$user_id, $post_id]);
} else {
    $pdo->prepare('INSERT IGNORE INTO likes (user_id, post_id) VALUES (?, ?)')->execute([$user_id, $post_id]);
}

$redirect = ($_POST['redirect'] ?? 'home') === 'profile'
    ? 'profile.php?user_id=' . (parse_positive_int($_POST['profile_user_id'] ?? null) ?? $user_id)
    : 'home.php';

header('Location: ' . $redirect);
exit();
