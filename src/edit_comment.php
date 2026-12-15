<?php
declare(strict_types=1);
require_once __DIR__ . '/bootstrap.php';
require_once __DIR__ . '/SoonstagramDB.php';

$user_id = require_auth();
$comment_id = parse_positive_int($_GET['comment_id'] ?? null);
if ($comment_id === null) {
    http_response_code(400);
    exit('잘못된 접근입니다.');
}

$stmt = $pdo->prepare('SELECT * FROM comments WHERE id = ?');
$stmt->execute([$comment_id]);
$comment = $stmt->fetch();

if (!$comment || (int)$comment['user_id'] !== $user_id) {
    http_response_code(403);
    exit('해당 댓글을 수정할 권한이 없습니다.');
}

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
    verify_csrf();
    $updated_comment = trim((string)($_POST['comment'] ?? ''));
    if ($updated_comment !== '') {
        $pdo->prepare('UPDATE comments SET comment = ? WHERE id = ? AND user_id = ?')
            ->execute([$updated_comment, $comment_id, $user_id]);
    }
    header('Location: home.php');
    exit();
}
?>
<!DOCTYPE html>
<html lang="ko">
<head>
    <meta charset="UTF-8">
    <title>댓글 수정</title>
</head>
<body>
    <h1>댓글 수정</h1>
    <form action="edit_comment.php?comment_id=<?= $comment_id ?>" method="post">
        <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
        <textarea name="comment" rows="4" cols="50" required><?= e($comment['comment']) ?></textarea><br>
        <input type="submit" value="수정">
    </form>
    <button type="button" onclick="window.location.href='home.php';">홈으로</button>
</body>
</html>
