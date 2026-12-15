<?php
declare(strict_types=1);
require_once __DIR__ . '/bootstrap.php';
require_once __DIR__ . '/SoonstagramDB.php';

$user_id = require_auth();
$error = '';

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST' && isset($_POST['submit_post'])) {
    verify_csrf();
    $description = trim((string)($_POST['description'] ?? ''));

    try {
        $photoPath = save_uploaded_image($_FILES['photo'] ?? [], __DIR__ . '/photo');
        $relativePath = 'photo/' . basename($photoPath);
        $stmt = $pdo->prepare('INSERT INTO posts (user_id, description, photo) VALUES (?, ?, ?)');
        $stmt->execute([$user_id, $description, $relativePath]);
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
    <title>Add New Post</title>
</head>
<body>
    <h1>Add New Post</h1>
    <?php if ($error !== ''): ?>
        <p style="color:#c0392b;"><?= e($error) ?></p>
    <?php endif; ?>
    <form action="add_post.php" method="post" enctype="multipart/form-data">
        <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
        Description: <textarea name="description" required></textarea><br>
        Photo: <input type="file" name="photo" accept="image/jpeg,image/png,image/gif,image/webp" required><br>
        <input type="submit" name="submit_post" value="Upload Post">
    </form>
    <a href="profile.php?user_id=<?= $user_id ?>">Back to Profile</a>
</body>
</html>
