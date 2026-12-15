<?php
declare(strict_types=1);
require_once __DIR__ . '/bootstrap.php';

if (isset($_SESSION['user_id'])) {
    header('Location: home.php');
    exit();
}

$error = isset($_GET['error']) ? '아이디 또는 비밀번호가 올바르지 않습니다.' : '';
?>
<!DOCTYPE html>
<html lang="ko">
<head>
    <meta charset="UTF-8">
    <title>Welcome to Soonstagram</title>
    <style>
        body { display: flex; justify-content: center; align-items: center; height: 100vh; margin: 0; background: #f4f4f4; font-family: Arial, sans-serif; }
        .login-container { background: white; padding: 20px; border-radius: 8px; box-shadow: 0 4px 8px rgba(0,0,0,0.1); text-align: center; width: 300px; }
        input[type="text"], input[type="password"] { width: 200px; padding: 10px; margin: 10px 0; border: 1px solid #ddd; border-radius: 4px; }
        input[type="submit"], button { width: 100%; padding: 10px; border: none; background-color: #5C67F2; color: white; border-radius: 4px; cursor: pointer; margin-top: 10px; }
        input[type="submit"]:hover, button:hover { background-color: #4a54e1; }
        .error { color: #c0392b; font-size: 14px; }
    </style>
</head>
<body>
    <div class="login-container">
        <h3>Soonstagram</h3>
        <?php if ($error !== ''): ?>
            <p class="error"><?= e($error) ?></p>
        <?php endif; ?>
        <form action="login.php" method="post">
            <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
            Username: <input type="text" name="username" required><br>
            Password: <input type="password" name="password" required><br>
            <input type="submit" name="login" value="Login">
        </form>
        <button type="button" onclick="window.location.href='sign_up.php';">Sign Up</button>
    </div>
</body>
</html>
