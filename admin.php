<?php
/**
 * Админ-панель с HTTP-авторизацией
 */

session_start();

// Подключение к БД
try {
    $db = new PDO("mysql:host=localhost;dbname=u82292;charset=utf8", 'u82292', '7009026', [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC
    ]);
} catch(PDOException $e) {
    die("Ошибка подключения к БД: " . $e->getMessage());
}

// Проверка авторизации через сессию
$is_admin = false;
if (!empty($_SESSION['admin_logged_in'])) {
    $is_admin = true;
}

// HTTP-авторизация (если не через сессию)
if (!$is_admin && isset($_SERVER['PHP_AUTH_USER']) && isset($_SERVER['PHP_AUTH_PW'])) {
    $stmt = $db->prepare("SELECT password_hash FROM admin WHERE login = ?");
    $stmt->execute([$_SERVER['PHP_AUTH_USER']]);
    $admin = $stmt->fetch();
    
    if ($admin && password_verify($_SERVER['PHP_AUTH_PW'], $admin['password_hash'])) {
        $_SESSION['admin_logged_in'] = true;
        $_SESSION['admin_login'] = $_SERVER['PHP_AUTH_USER'];
        $is_admin = true;
    }
}

if (!$is_admin) {
    header('HTTP/1.1 401 Unauthorized');
    header('WWW-Authenticate: Basic realm="Admin Panel"');
    echo '<!DOCTYPE html>
    <html>
    <head><title>401 Требуется авторизация</title></head>
    <body style="font-family: Arial; text-align: center; padding: 50px;">
        <h1>🔐 Требуется авторизация</h1>
        <p>Для доступа к панели администратора введите логин и пароль</p>
        <p><strong>Логин:</strong> admin</p>
        <p><strong>Пароль:</strong> 7009026</p>
    </body>
    </html>';
    exit();
}

// Удаление записи
if (isset($_GET['delete'])) {
    $id = (int)$_GET['delete'];
    $db->prepare("DELETE FROM application_languages WHERE application_id = ?")->execute([$id]);
    $db->prepare("DELETE FROM applications WHERE id = ?")->execute([$id]);
    header('Location: admin.php');
    exit;
}

// Получение всех заявок
$applications = $db->query("SELECT * FROM applications ORDER BY id DESC")->fetchAll();

// Для каждой заявки получаем языки (если есть)
foreach ($applications as &$app) {
    $stmt = $db->prepare("SELECT pl.name FROM application_languages al 
                          JOIN programming_languages pl ON al.language_id = pl.id 
                          WHERE al.application_id = ?");
    $stmt->execute([$app['id']]);
    $app['langs'] = $stmt->fetchAll(PDO::FETCH_COLUMN);
}

// Статистика по языкам
$stats = $db->query("
    SELECT pl.name, COUNT(al.application_id) as cnt
    FROM programming_languages pl
    LEFT JOIN application_languages al ON pl.id = al.language_id
    GROUP BY pl.id ORDER BY cnt DESC
")->fetchAll();
?>

<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <title>Админ-панель</title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { font-family: 'Segoe UI', Arial; background: #f0f2f5; padding: 20px; }
        .container { max-width: 1400px; margin: 0 auto; background: white; border-radius: 15px; padding: 25px; }
        h1 { color: #667eea; margin-bottom: 10px; }
        .stats { display: flex; gap: 20px; margin: 20px 0; }
        .stat-card { background: linear-gradient(135deg, #667eea, #764ba2); color: white; padding: 20px; border-radius: 12px; min-width: 150px; }
        .stat-card h3 { font-size: 32px; }
        table { width: 100%; border-collapse: collapse; margin-top: 20px; }
        th, td { padding: 12px; text-align: left; border-bottom: 1px solid #ddd; }
        th { background: #667eea; color: white; }
        tr:hover { background: #f5f5f5; }
        .btn-delete { background: #f44336; color: white; padding: 5px 12px; text-decoration: none; border-radius: 5px; }
        .stat-bar { background: #e0e0e0; border-radius: 10px; height: 25px; margin: 5px 0; }
        .stat-fill { background: linear-gradient(90deg, #667eea, #764ba2); height: 100%; text-align: right; padding-right: 8px; color: white; border-radius: 10px; line-height: 25px; }
        .back-link { margin-top: 20px; display: inline-block; color: #667eea; }
        .logout { color: #c33; margin-left: 15px; }
    </style>
</head>
<body>
    <div class="container">
        <h1>👑 Админ-панель</h1>
        <p>Вы вошли как: <strong><?= htmlspecialchars($_SESSION['admin_login'] ?? 'admin') ?></strong>
        <a href="admin_logout.php" style="color:#c33; margin-left:15px;">🚪 Выйти</a></p>
        
        <div class="stats">
            <div class="stat-card"><h3><?= count($applications) ?></h3><p>Всего анкет</p></div>
            <div class="stat-card"><h3><?= count($stats) ?></h3><p>Языков</p></div>
        </div>
        
        <h2>📋 Список заявок</h2>
        <?php if (empty($applications)): ?>
            <p>Нет данных</p>
        <?php else: ?>
            <table>
                <thead>
                    <tr><th>ID</th><th>ФИО</th><th>Телефон</th><th>Email</th><th>Действия</th></tr>
                </thead>
                <tbody>
                    <?php foreach ($applications as $app): ?>
                    <tr>
                        <td><?= $app['id'] ?></td>
                        <td><?= htmlspecialchars($app['full_name']) ?></td>
                        <td><?= htmlspecialchars($app['phone']) ?></td>
                        <td><?= htmlspecialchars($app['email']) ?></td>
                        <td><a href="?delete=<?= $app['id'] ?>" class="btn-delete" onclick="return confirm('Удалить?')">🗑️ Удалить</a></td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        <?php endif; ?>
        
        <h2>📊 Статистика по языкам</h2>
        <?php 
        $max = !empty($stats) ? max(array_column($stats, 'cnt')) : 1;
        foreach($stats as $s): 
            $pct = ($s['cnt'] / $max) * 100;
        ?>
            <div>
                <strong><?= htmlspecialchars($s['name']) ?></strong> (<?= $s['cnt'] ?>)
                <div class="stat-bar"><div class="stat-fill" style="width: <?= $pct ?>%"><?= $s['cnt'] ?></div></div>
            </div>
        <?php endforeach; ?>
        
        <hr>
        <a href="index.html" class="back-link">← На главную</a>
    </div>
</body>
</html>