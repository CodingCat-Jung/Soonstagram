<?php
declare(strict_types=1);
require_once __DIR__ . '/bootstrap.php';
require_once __DIR__ . '/SoonstagramDB.php';

$user_id = require_auth();
$search_username = trim((string)($_GET['username'] ?? ''));
$search_user = null;
$follow_exists = false;
$message = '';

if ($search_username !== '') {
    $stmt = $pdo->prepare('SELECT id, name, username FROM soonstagramusers WHERE username = ?');
    $stmt->execute([$search_username]);
    $search_user = $stmt->fetch();

    if ($search_user) {
        $follow_check = $pdo->prepare('SELECT COUNT(*) FROM follows WHERE follower_id = ? AND followed_id = ?');
        $follow_check->execute([$user_id, (int)$search_user['id']]);
        $follow_exists = (int)$follow_check->fetchColumn() > 0;
    } else {
        $message = '사용자를 찾을 수 없습니다.';
    }
}
?>
<!DOCTYPE html>
<html lang="ko">
<head>
    <meta charset="UTF-8">
    <title>사용자 검색</title>
</head>
<body>
    <h1>사용자 검색</h1>
    <form action="search.php" method="get">
        <input type="text" name="username" value="<?= e($search_username) ?>" placeholder="사용자 이름 입력" required>
        <input type="submit" value="검색">
    </form>
    <?php if ($search_user): ?>
        <h2>검색 결과:</h2>
        <p>이름: <?= e($search_user['name']) ?></p>
        <p>사용자 이름: <a href="profile.php?user_id=<?= (int)$search_user['id'] ?>"><?= e($search_user['username']) ?></a></p>
        <?php if ((int)$search_user['id'] === $user_id): ?>
            <p>본인 계정입니다.</p>
        <?php elseif ($follow_exists): ?>
            <p>이미 팔로우 중입니다.</p>
        <?php else: ?>
            <form action="follow.php" method="post">
                <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                <input type="hidden" name="user_id" value="<?= (int)$search_user['id'] ?>">
                <input type="submit" value="팔로우">
            </form>
        <?php endif; ?>
    <?php elseif ($message !== ''): ?>
        <p><?= e($message) ?></p>
    <?php endif; ?>
    <button type="button" onclick="window.location.href='profile.php?user_id=<?= $user_id ?>';">프로필로 돌아가기</button>
</body>
</html>
