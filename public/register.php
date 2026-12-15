<?php
declare(strict_types=1);
require_once __DIR__ . '/../functions.php';

if (isLoggedIn()) {
    header('Location: index.php');
    exit;
}

$errors = [];
$login  = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $login           = trim($_POST['login'] ?? '');
    $password        = $_POST['password'] ?? '';
    $passwordConfirm = $_POST['password_confirm'] ?? '';

    if ($login === '') {
        $errors[] = 'Введите логин.';
    } elseif (mb_strlen($login) < 3 || mb_strlen($login) > 50) {
        $errors[] = 'Логин должен быть от 3 до 50 символов.';
    } elseif (!preg_match('/^[a-zA-Z0-9_]+$/', $login)) {
        $errors[] = 'Логин может содержать только латиницу, цифры и "_".';
    }

    if ($password === '') {
        $errors[] = 'Введите пароль.';
    } elseif (strlen($password) < 6) {
        $errors[] = 'Пароль должен быть не менее 6 символов.';
    }

    if ($password !== $passwordConfirm) {
        $errors[] = 'Пароли не совпадают.';
    }

    if (!$errors) {
        $pdo  = getPDO();
        $stmt = $pdo->prepare('SELECT id FROM users WHERE login = ? LIMIT 1');
        $stmt->execute([$login]);
        if ($stmt->fetch()) {
            $errors[] = 'Пользователь с таким логином уже существует.';
        }
    }

    if (!$errors) {
        $pdo  = getPDO();
        $hash = password_hash($password, PASSWORD_DEFAULT);

        $stmt = $pdo->prepare(
            'INSERT INTO users (login, password_hash) VALUES (?, ?)'
        );
        $stmt->execute([$login, $hash]);

        // сразу входим
        startSession();
        session_regenerate_id(true);
        $_SESSION['user_id']    = (int)$pdo->lastInsertId();
        $_SESSION['user_login'] = $login;

        header('Location: index.php');
        exit;
    }
}
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <title>Регистрация</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
<div class="container">
    <h1>Регистрация</h1>

    <?php if ($errors): ?>
        <ul class="errors">
            <?php foreach ($errors as $err): ?>
                <li><?= e($err) ?></li>
            <?php endforeach; ?>
        </ul>
    <?php endif; ?>

    <form method="post" novalidate>
        <label>Логин
            <input type="text" name="login" value="<?= e($login) ?>" required>
        </label>
        <label>Пароль
            <input type="password" name="password" required>
        </label>
        <label>Подтверждение пароля
            <input type="password" name="password_confirm" required>
        </label>
        <button type="submit">Зарегистрироваться</button>
    </form>

    <p>Уже есть аккаунт? <a href="login.php">Войти</a></p>
</div>
</body>
</html>
