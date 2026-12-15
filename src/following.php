<?php
declare(strict_types=1);
require_once __DIR__ . '/bootstrap.php';
require_once __DIR__ . '/SoonstagramDB.php';

$current_user_id = require_auth();
$user_id = parse_positive_int($_GET['user_id'] ?? null) ?? $current_user_id;

$stmt = $pdo->prepare(
    'SELECT u.id, u.username
     FROM soonstagramusers u
     JOIN follows f ON u.id = f.followed_id
     WHERE f.follower_id = ?'
);
$stmt->execute([$user_id]);
$followings = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="ko">
<head>
    <meta charset="UTF-8">
    <title>팔로잉 목록</title>
</head>
<body>
    <h1>팔로잉 목록</h1>
    <ul>
        <?php foreach ($followings as $following): ?>
            <li><a href="profile.php?user_id=<?= (int)$following['id'] ?>"><?= e($following['username']) ?></a></li>
        <?php endforeach; ?>
    </ul>
    <a href="profile.php?user_id=<?= $user_id ?>">프로필로 돌아가기</a>
</body>
</html>
