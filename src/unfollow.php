<?php
declare(strict_types=1);
require_once __DIR__ . '/bootstrap.php';
require_once __DIR__ . '/SoonstagramDB.php';

$follower_id = require_auth();
require_post_csrf();

$followed_id = parse_positive_int($_POST['user_id'] ?? null);
if ($followed_id === null) {
    http_response_code(400);
    exit('잘못된 요청입니다.');
}

$pdo->prepare('DELETE FROM follows WHERE follower_id = ? AND followed_id = ?')
    ->execute([$follower_id, $followed_id]);

header('Location: profile.php?user_id=' . $followed_id);
exit();
