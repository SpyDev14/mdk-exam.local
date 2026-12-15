<?php
declare(strict_types=1);
require_once __DIR__ . '/../functions.php';

requireAuth();

$pdo = getPDO();

$errors      = [];
$serviceName = '';
$monthlyCost = '';
$billingDay  = '';


if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verifyCsrf($_POST['csrf'] ?? null)) {
        $errors[] = 'Неверный CSRF-токен. Обновите страницу.';
    } else {
        $action = $_POST['action'] ?? '';

        if ($action === 'add') {
            $serviceName = trim($_POST['service_name'] ?? '');
            $monthlyCost = str_replace(',', '.', trim($_POST['monthly_cost'] ?? ''));
            $billingDay  = trim($_POST['billing_day'] ?? '');

            if ($serviceName === '' || mb_strlen($serviceName) > 100) {
                $errors[] = 'Название сервиса обязательно (до 100 символов).';
            }
            if (!is_numeric($monthlyCost) || (float)$monthlyCost < 0) {
                $errors[] = 'Стоимость должна быть неотрицательным числом.';
            }
            if (!ctype_digit($billingDay) || (int)$billingDay < 1 || (int)$billingDay > 31) {
                $errors[] = 'День списания должен быть целым числом от 1 до 31.';
            }

            if (!$errors) {
                $stmt = $pdo->prepare(
                    'INSERT INTO subscriptions (user_id, service_name, monthly_cost, billing_day)
                     VALUES (?, ?, ?, ?)'
                );
                $stmt->execute([
                    $_SESSION['user_id'],
                    $serviceName,
                    number_format((float)$monthlyCost, 2, '.', ''),
                    (int)$billingDay,
                ]);

                setFlash('success', 'Подписка добавлена.');
                header('Location: index.php');
                exit;
            }
        }
        elseif ($action === 'delete') {
            $id = (int)($_POST['id'] ?? 0);
            if ($id > 0) {
                // user_id в WHERE, чтобы чужую запись удалить было точно нельзя
                $stmt = $pdo->prepare(
                    'DELETE FROM subscriptions WHERE id = ? AND user_id = ?'
                );
                $stmt->execute([$id, $_SESSION['user_id']]);

                if ($stmt->rowCount() > 0) {
                    setFlash('success', 'Подписка удалена.');
                } else {
                    setFlash('error', 'Подписка не найдена.');
                }
            }
            header('Location: index.php');
            exit;
        }
    }
}

// записи текущего пользователя
$stmt = $pdo->prepare(
    'SELECT id, service_name, monthly_cost, billing_day, created_at
     FROM subscriptions
     WHERE user_id = ?
     ORDER BY billing_day ASC, service_name ASC'
);
$stmt->execute([$_SESSION['user_id']]);
$subscriptions = $stmt->fetchAll();

// сумма всех расходов
$totalStmt = $pdo->prepare(
    'SELECT COALESCE(SUM(monthly_cost), 0) FROM subscriptions WHERE user_id = ?'
);
$totalStmt->execute([$_SESSION['user_id']]);
$totalMonthly = (float)$totalStmt->fetchColumn();

$csrf    = csrfToken();
$success = getFlash('success');
$flashErr = getFlash('error');
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <title>Менеджер подписок</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
<div class="container">

    <header class="bar">
        <div>Аккаутн: <strong><?= e($_SESSION['user_login']) ?></strong></div>
        <form method="post" action="logout.php">
            <input type="hidden" name="csrf" value="<?= e($csrf) ?>">
            <button type="submit">Выход</button>
        </form>
    </header>

    <h1>Менеджер платных подписок</h1>

    <?php if ($success): ?>
        <p class="success"><?= e($success) ?></p>
    <?php endif; ?>
    <?php if ($flashErr): ?>
        <ul class="errors"><li><?= e($flashErr) ?></li></ul>
    <?php endif; ?>
    <?php if ($errors): ?>
        <ul class="errors">
            <?php foreach ($errors as $err): ?>
                <li><?= e($err) ?></li>
            <?php endforeach; ?>
        </ul>
    <?php endif; ?>

    <form method="post" action="index.php">
        <input type="hidden" name="csrf" value="<?= e($csrf) ?>">
        <input type="hidden" name="action" value="add">

        <label>Сервис
            <input type="text" name="service_name" value="<?= e($serviceName) ?>"
                   maxlength="100" required>
        </label>
        <label>Стоимость в месяц (₽)
            <input type="text" name="monthly_cost" value="<?= e($monthlyCost) ?>"
                   inputmode="decimal" required>
        </label>
        <label>День списания (1–31)
            <input type="number" name="billing_day" min="1" max="31"
                   value="<?= e($billingDay) ?>" required>
        </label>

        <button type="submit">Добавить подписку</button>
    </form>

    <h2>Ваши подписки</h2>

    <?php if (!$subscriptions): ?>
        <p>Пока нет добавленных подписок.</p>
    <?php else: ?>
        <table>
            <thead>
            <tr>
                <th>Сервис</th>
                <th>Стоимость/мес.</th>
                <th>День списания</th>
                <th>Добавлено</th>
                <th></th>
            </tr>
            </thead>
            <tbody>
            <?php foreach ($subscriptions as $s): ?>
                <tr>
                    <td><?= e($s['service_name']) ?></td>
                    <td><?= number_format((float)$s['monthly_cost'], 2, ',', ' ') ?> ₽</td>
                    <td><?= (int)$s['billing_day'] ?>-е число</td>
                    <td><?= e($s['created_at']) ?></td>
                    <td>
                        <form method="post" action="index.php"
                            data-confirm="Удалить подписку «<?= e($s['service_name']) ?>»?">
                            <input type="hidden" name="csrf" value="<?= e($csrf) ?>">
                            <input type="hidden" name="action" value="delete">
                            <input type="hidden" name="id" value="<?= (int)$s['id'] ?>">
                            <button type="submit" class="danger">Удалить</button>
                        </form>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>

        <div class="total">
            Итого:
            <strong><?= number_format($totalMonthly, 2, ',', ' ') ?> ₽</strong>
        </div>
    <?php endif; ?>

</div>
</body>
<script>
document.querySelectorAll('form[data-confirm]').forEach(function (f) {
    f.addEventListener('submit', function (e) {
        if (!confirm(f.dataset.confirm)) e.preventDefault();
    });
});
</script>
</html>
