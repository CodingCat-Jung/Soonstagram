<?php
declare(strict_types=1);
require_once __DIR__ . '/bootstrap.php';
require_once __DIR__ . '/SoonstagramDB.php';

$message = '';

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST' && isset($_POST['submit'])) {
    verify_csrf();

    $name = trim((string)($_POST['name'] ?? ''));
    $gender = trim((string)($_POST['gender'] ?? ''));
    $age = filter_var($_POST['age'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1, 'max_range' => 120]]);
    $student_id = trim((string)($_POST['student_id'] ?? ''));
    $username = trim((string)($_POST['username'] ?? ''));
    $raw_password = (string)($_POST['password'] ?? '');

    if ($name === '' || $gender === '' || $age === false || $student_id === '' || $username === '') {
        $message = '모든 항목을 올바르게 입력해 주세요.';
    } elseif (strlen($raw_password) < 8) {
        $message = '비밀번호는 8자 이상이어야 합니다.';
    } else {
        $password = password_hash($raw_password, PASSWORD_DEFAULT);
        try {
            $stmt = $pdo->prepare(
                'INSERT INTO soonstagramusers (name, gender, age, student_id, username, password) VALUES (?, ?, ?, ?, ?, ?)'
            );
            $stmt->execute([$name, $gender, (int)$age, $student_id, $username, $password]);
            $message = '회원가입 성공! 크루가 되신 것을 축하드립니다!';
        } catch (PDOException $e) {
            error_log('Signup failed: ' . $e->getMessage());
            $message = ($e->getCode() === '23000')
                ? '이미 사용 중인 사용자 이름입니다.'
                : '회원가입 처리 중 오류가 발생했습니다.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="ko">
<head>
    <meta charset="UTF-8">
    <title>Soonstagram에 오신 것을 환영합니다!</title>
</head>
<body>
    <h2>Soonstagram의 크루가 되시겠습니까?</h2>
    <?php if ($message !== ''): ?>
        <p><?= e($message) ?></p>
    <?php endif; ?>
    <form action="sign_up.php" method="post">
        <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
        Name: <input type="text" name="name" maxlength="50" required><br>
        Gender: <input type="text" name="gender" maxlength="10" required><br>
        Age: <input type="number" name="age" min="1" max="120" required><br>
        Student ID: <input type="text" name="student_id" maxlength="20" required><br>
        Username: <input type="text" name="username" maxlength="50" required><br>
        Password: <input type="password" name="password" minlength="8" required><br>
        <input type="submit" name="submit" value="가입하기">
    </form>
    <button type="button" onclick="window.location.href='main.php';">로그인 하기</button>
</body>
</html>
