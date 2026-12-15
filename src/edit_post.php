<?php
declare(strict_types=1);
require_once __DIR__ . '/bootstrap.php';
require_once __DIR__ . '/SoonstagramDB.php';

$user_id = require_auth();
$post_id = parse_positive_int($_GET['post_id'] ?? null);
if ($post_id === null) {
    http_response_code(400);
    exit('잘못된 접근입니다.');
}

$stmt = $pdo->prepare('SELECT * FROM posts WHERE id = ?');
$stmt->execute([$post_id]);
$post = $stmt->fetch();

if (!$post || (int)$post['user_id'] !== $user_id) {
    http_response_code(403);
    exit('해당 게시물을 수정할 권한이 없습니다.');
}

$error = '';
if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
    verify_csrf();

    if (isset($_POST['delete_post'])) {
        $pdo->prepare('DELETE FROM likes WHERE post_id = ?')->execute([$post_id]);
        $pdo->prepare('DELETE FROM comments WHERE post_id = ?')->execute([$post_id]);
        $pdo->prepare('DELETE FROM posts WHERE id = ? AND user_id = ?')->execute([$post_id, $user_id]);

        $oldFile = __DIR__ . '/photo/' . basename((string)$post['photo']);
        if (is_file($oldFile)) {
            @unlink($oldFile);
        }

        header('Location: profile.php?user_id=' . $user_id);
        exit();
    }

    $description = trim((string)($_POST['description'] ?? ''));
    try {
        if (!empty($_FILES['photo']['name'])) {
            $newPath = save_uploaded_image($_FILES['photo'], __DIR__ . '/photo');
            $relativePath = 'photo/' . basename($newPath);
            $pdo->prepare('UPDATE posts SET photo = ?, description = ? WHERE id = ? AND user_id = ?')
                ->execute([$relativePath, $description, $post_id, $user_id]);

            $oldFile = __DIR__ . '/photo/' . basename((string)$post['photo']);
            if (is_file($oldFile) && basename($oldFile) !== basename($newPath)) {
                @unlink($oldFile);
            }
        } else {
            $pdo->prepare('UPDATE posts SET description = ? WHERE id = ? AND user_id = ?')
                ->execute([$description, $post_id, $user_id]);
        }
        header('Location: profile.php?user_id=' . $user_id);
        exit();
    } catch (RuntimeException $e) {
        $error = $e->getMessage();
    }
}
?>
<!DOCTYPE html>
<html lang="ko">
<head>
    <meta charset="UTF-8">
    <title>게시물 수정</title>
</head>
<body>
    <h1>게시물 수정</h1>
    <?php if ($error !== ''): ?>
        <p style="color:#c0392b;"><?= e($error) ?></p>
    <?php endif; ?>
    <form action="edit_post.php?post_id=<?= $post_id ?>" method="post" enctype="multipart/form-data">
        <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
        <label for="photo">사진:</label><br>
        <img src="<?= e($post['photo']) ?>" alt="Current Photo" style="width:300px;height:auto;"><br>
        <input type="file" name="photo" id="photo" accept="image/jpeg,image/png,image/gif,image/webp"><br><br>
        <label for="description">설명:</label><br>
        <textarea name="description" id="description" rows="4" cols="50"><?= e($post['description']) ?></textarea><br>
        <input type="submit" value="수정">
    </form>
    <form action="edit_post.php?post_id=<?= $post_id ?>" method="post" onsubmit="return confirm('정말 삭제하시겠습니까?');">
        <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
        <input type="hidden" name="delete_post" value="1">
        <input type="submit" value="삭제">
    </form>
    <button type="button" onclick="window.location.href='profile.php?user_id=<?= $user_id ?>';">프로필로 돌아가기</button>
</body>
</html>
