<?php
declare(strict_types=1);
require_once __DIR__ . '/bootstrap.php';
require_once __DIR__ . '/SoonstagramDB.php';

$user_id = require_auth();
require_post_csrf();

$comment_id = parse_positive_int($_POST['comment_id'] ?? null);
if ($comment_id === null) {
    http_response_code(400);
    exit('잘못된 접근입니다.');
}

$stmt = $pdo->prepare('SELECT user_id FROM comments WHERE id = ?');
$stmt->execute([$comment_id]);
$comment = $stmt->fetch();

if (!$comment || (int)$comment['user_id'] !== $user_id) {
    http_response_code(403);
    exit('해당 댓글을 삭제할 권한이 없습니다.');
}

$pdo->prepare('DELETE FROM comments WHERE id = ? AND user_id = ?')->execute([$comment_id, $user_id]);

$redirect = ($_POST['redirect'] ?? 'home') === 'profile'
    ? 'profile.php?user_id=' . (parse_positive_int($_POST['profile_user_id'] ?? null) ?? $user_id)
    : 'home.php';

header('Location: ' . $redirect);
exit();
