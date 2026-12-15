<?php
declare(strict_types=1);
require_once __DIR__ . '/bootstrap.php';
require_once __DIR__ . '/SoonstagramDB.php';

$user_id = require_auth();

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST' && isset($_POST['add_comment'])) {
    verify_csrf();
    $comment = trim((string)($_POST['comment'] ?? ''));
    $post_id = parse_positive_int($_POST['post_id'] ?? null);
    if ($comment !== '' && $post_id !== null) {
        $stmt = $pdo->prepare('INSERT INTO comments (post_id, user_id, comment) VALUES (?, ?, ?)');
        $stmt->execute([$post_id, $user_id, $comment]);
    }
    header('Location: home.php');
    exit();
}

$posts_stmt = $pdo->prepare(
    'SELECT p.id, p.photo, p.description, u.username,
            (SELECT COUNT(*) FROM likes WHERE post_id = p.id) AS likes_count,
            (SELECT COUNT(*) FROM likes WHERE post_id = p.id AND user_id = ?) AS user_liked
     FROM posts p
     JOIN follows f ON p.user_id = f.followed_id
     JOIN soonstagramusers u ON p.user_id = u.id
     WHERE f.follower_id = ?
     ORDER BY p.id DESC
     LIMIT 9'
);
$posts_stmt->execute([$user_id, $user_id]);
$posts = $posts_stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="ko">
<head>
    <meta charset="UTF-8">
    <title>Home - Soonstagram</title>
    <style>
        .grid { display: grid; grid-template-columns: repeat(3, 1fr); grid-gap: 10px; }
        .grid img { width: 300px; height: 350px; object-fit: cover; }
        header { display: flex; justify-content: space-between; align-items: center; padding: 20px; }
        .post-item { display: flex; flex-direction: column; align-items: flex-start; }
        .inline-form { display: inline; margin: 0; }
    </style>
</head>
<body>
    <header>
        <h1>Soonstagram</h1>
        <div>
            <button type="button" onclick="window.location.href='profile.php';">View Profile</button>
            <form action="logout.php" method="post" class="inline-form">
                <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                <button type="submit">Logout</button>
            </form>
        </div>
    </header>
    <div class="grid">
        <?php foreach ($posts as $post): ?>
            <div class="post-item">
                <img src="<?= e($post['photo']) ?>" alt="Post Image">
                <p><strong><?= e($post['username']) ?></strong></p>
                <p><?= e($post['description']) ?></p>
                <div>
                    <span>좋아요: <?= (int)$post['likes_count'] ?></span>
                    <form action="like_post.php" method="post" class="inline-form">
                        <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                        <input type="hidden" name="post_id" value="<?= (int)$post['id'] ?>">
                        <input type="hidden" name="redirect" value="home">
                        <button type="submit"><?= $post['user_liked'] ? '좋아요 취소' : '좋아요' ?></button>
                    </form>
                </div>
                <div>
                    <form action="home.php" method="post">
                        <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                        <input type="hidden" name="post_id" value="<?= (int)$post['id'] ?>">
                        <textarea name="comment" rows="2" cols="40" placeholder="댓글을 입력하세요..." required></textarea>
                        <input type="submit" name="add_comment" value="댓글 달기">
                    </form>
                    <?php
                    $comments_stmt = $pdo->prepare(
                        'SELECT c.id, c.comment, u.username, c.user_id
                         FROM comments c
                         JOIN soonstagramusers u ON c.user_id = u.id
                         WHERE c.post_id = ?
                         ORDER BY c.id ASC'
                    );
                    $comments_stmt->execute([(int)$post['id']]);
                    $comments = $comments_stmt->fetchAll();
                    ?>
                    <?php foreach ($comments as $comment): ?>
                        <div>
                            <strong><?= e($comment['username']) ?>:</strong> <?= e($comment['comment']) ?>
                            <?php if ((int)$comment['user_id'] === $user_id): ?>
                                <a href="edit_comment.php?comment_id=<?= (int)$comment['id'] ?>">수정</a>
                                <form action="delete_comment.php" method="post" class="inline-form" onsubmit="return confirm('정말 삭제하시겠습니까?')">
                                    <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                                    <input type="hidden" name="comment_id" value="<?= (int)$comment['id'] ?>">
                                    <input type="hidden" name="redirect" value="home">
                                    <button type="submit">삭제</button>
                                </form>
                            <?php endif; ?>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>
        <?php endforeach; ?>
    </div>
</body>
</html>
