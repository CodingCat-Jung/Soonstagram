<?php
declare(strict_types=1);
require_once __DIR__ . '/bootstrap.php';
require_once __DIR__ . '/SoonstagramDB.php';

$current_user_id = require_auth();
$requested_id = isset($_GET['user_id']) ? parse_positive_int($_GET['user_id']) : $current_user_id;
if ($requested_id === null) {
    http_response_code(400);
    exit('잘못된 사용자 ID입니다.');
}

// 본인 프로필만 수정 가능 (IDOR 차단: 항상 세션의 current_user_id 기준)
if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST' && isset($_POST['update_profile'])) {
    verify_csrf();
    $name = trim((string)($_POST['name'] ?? ''));
    $age = filter_var($_POST['age'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1, 'max_range' => 120]]);
    if ($name !== '' && $age !== false) {
        $stmt = $pdo->prepare('UPDATE soonstagramusers SET name = ?, age = ? WHERE id = ?');
        $stmt->execute([$name, (int)$age, $current_user_id]);
    }
    header('Location: profile.php?user_id=' . $current_user_id);
    exit();
}

// 댓글 추가 처리
if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST' && isset($_POST['add_comment'])) {
    verify_csrf();
    $comment = trim((string)($_POST['comment'] ?? ''));
    $post_id = parse_positive_int($_POST['post_id'] ?? null);
    if ($comment !== '' && $post_id !== null) {
        $stmt = $pdo->prepare('INSERT INTO comments (post_id, user_id, comment) VALUES (?, ?, ?)');
        $stmt->execute([$post_id, $current_user_id, $comment]);
    }
    header('Location: profile.php?user_id=' . $requested_id);
    exit();
}

$stmt = $pdo->prepare('SELECT id, username, name, age FROM soonstagramusers WHERE id = ?');
$stmt->execute([$requested_id]);
$user = $stmt->fetch();
if (!$user) {
    http_response_code(404);
    exit('사용자 정보를 찾을 수 없습니다.');
}

$follower_stmt = $pdo->prepare('SELECT COUNT(*) FROM follows WHERE followed_id = ?');
$follower_stmt->execute([$requested_id]);
$follower_result = (int)$follower_stmt->fetchColumn();

$following_stmt = $pdo->prepare('SELECT COUNT(*) FROM follows WHERE follower_id = ?');
$following_stmt->execute([$requested_id]);
$following_result = (int)$following_stmt->fetchColumn();

$posts_stmt = $pdo->prepare(
    'SELECT p.id, p.photo, p.description, u.username,
            (SELECT COUNT(*) FROM likes WHERE post_id = p.id) AS likes_count,
            (SELECT COUNT(*) FROM likes WHERE post_id = p.id AND user_id = ?) AS user_liked
     FROM posts p
     JOIN soonstagramusers u ON p.user_id = u.id
     WHERE p.user_id = ?
     ORDER BY p.id DESC'
);
$posts_stmt->execute([$current_user_id, $requested_id]);
$posts = $posts_stmt->fetchAll();

$is_following_stmt = $pdo->prepare('SELECT COUNT(*) FROM follows WHERE follower_id = ? AND followed_id = ?');
$is_following_stmt->execute([$current_user_id, $requested_id]);
$is_following_result = (int)$is_following_stmt->fetchColumn() > 0;

$is_own_profile = ($requested_id === $current_user_id);
?>
<!DOCTYPE html>
<html lang="ko">
<head>
    <meta charset="UTF-8">
    <title><?= e($user['username']) ?>'s Profile</title>
    <style>
        body { display: flex; margin: 0; padding: 20px; font-family: Arial, sans-serif; background: #f4f4f4; }
        .profile-sidebar { flex: 1; padding: 20px; margin-right: 20px; }
        .posts-container { flex: 2; padding: 20px; display: grid; grid-template-columns: repeat(3, 1fr); grid-gap: 10px; }
        .post-image { width: 300px; height: 350px; object-fit: cover; }
        .inline-form { display: inline; margin: 0; }
    </style>
</head>
<body>
    <div class="profile-sidebar">
        <h1><?= e($user['username']) ?>'s Profile</h1>
        <div>
            <p>팔로워: <a href="followers.php?user_id=<?= $requested_id ?>"><?= $follower_result ?></a></p>
            <p>팔로잉: <a href="following.php?user_id=<?= $requested_id ?>"><?= $following_result ?></a></p>
        </div>

        <?php if (!$is_own_profile): ?>
            <?php if ($is_following_result): ?>
                <form action="unfollow.php" method="post" class="inline-form">
                    <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                    <input type="hidden" name="user_id" value="<?= $requested_id ?>">
                    <button type="submit">팔로우 중 (해제)</button>
                </form>
            <?php else: ?>
                <form action="follow.php" method="post" class="inline-form">
                    <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                    <input type="hidden" name="user_id" value="<?= $requested_id ?>">
                    <button type="submit">팔로우</button>
                </form>
            <?php endif; ?>
            <p>이름: <?= e($user['name']) ?></p>
            <p>나이: <?= (int)$user['age'] ?></p>
        <?php else: ?>
            <form action="profile.php?user_id=<?= $current_user_id ?>" method="post">
                <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                이름: <input type="text" name="name" value="<?= e($user['name']) ?>" maxlength="50" required><br>
                나이: <input type="number" name="age" value="<?= (int)$user['age'] ?>" min="1" max="120" required><br>
                <input type="submit" name="update_profile" value="프로필 업데이트">
            </form>
            <div>
                <button type="button" onclick="window.location.href='add_post.php';">게시물 추가</button>
            </div>
        <?php endif; ?>
        <div>
            <button type="button" onclick="window.location.href='search.php';">유저 검색</button>
            <button type="button" onclick="window.location.href='home.php';">홈</button>
        </div>
    </div>
    <div class="posts-container">
        <h2><?= $is_own_profile ? '내 게시물' : '게시물' ?></h2>
        <?php foreach ($posts as $post): ?>
            <div>
                <?php if ($is_own_profile): ?>
                    <a href="edit_post.php?post_id=<?= (int)$post['id'] ?>">
                        <img src="<?= e($post['photo']) ?>" alt="Post" class="post-image">
                    </a>
                <?php else: ?>
                    <img src="<?= e($post['photo']) ?>" alt="Post" class="post-image">
                <?php endif; ?>
                <p><?= e($post['description']) ?></p>
                <div>
                    <span>좋아요: <?= (int)$post['likes_count'] ?></span>
                    <form action="like_post.php" method="post" class="inline-form">
                        <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                        <input type="hidden" name="post_id" value="<?= (int)$post['id'] ?>">
                        <input type="hidden" name="redirect" value="profile">
                        <input type="hidden" name="profile_user_id" value="<?= $requested_id ?>">
                        <button type="submit"><?= $post['user_liked'] ? '좋아요 취소' : '좋아요' ?></button>
                    </form>
                </div>
                <div>
                    <form action="profile.php?user_id=<?= $requested_id ?>" method="post">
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
                            <?php if ((int)$comment['user_id'] === $current_user_id): ?>
                                <a href="edit_comment.php?comment_id=<?= (int)$comment['id'] ?>">수정</a>
                                <form action="delete_comment.php" method="post" class="inline-form" onsubmit="return confirm('정말 삭제하시겠습니까?')">
                                    <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                                    <input type="hidden" name="comment_id" value="<?= (int)$comment['id'] ?>">
                                    <input type="hidden" name="redirect" value="profile">
                                    <input type="hidden" name="profile_user_id" value="<?= $requested_id ?>">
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
