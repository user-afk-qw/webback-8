<?php
session_start();

try {
    $db = new PDO("mysql:host=localhost;dbname=u82292;charset=utf8", 'u82292', '7009026', [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC
    ]);
} catch(PDOException $e) {
    die("Ошибка подключения к БД");
}

$user = null;
$profile = null;
$error = '';
$success = '';

if (isset($_GET['logout'])) {
    session_destroy();
    header('Location: profile.php');
    exit();
}

if (!empty($_SESSION['user_id'])) {
    $stmt = $db->prepare("SELECT * FROM users WHERE id = ?");
    $stmt->execute([$_SESSION['user_id']]);
    $user = $stmt->fetch();
    
    $stmt = $db->prepare("SELECT * FROM applications WHERE user_id = ? ORDER BY id DESC LIMIT 1");
    $stmt->execute([$_SESSION['user_id']]);
    $profile = $stmt->fetch();
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && !empty($_SESSION['user_id'])) {
    $full_name = trim($_POST['full_name'] ?? '');
    $phone = trim($_POST['phone'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $biography = trim($_POST['biography'] ?? '');
    
    if (empty($full_name) || empty($phone) || empty($email)) {
        $error = 'Заполните все обязательные поля';
    } else {
        try {
            $stmt = $db->prepare("UPDATE applications SET full_name=?, phone=?, email=?, biography=? WHERE user_id=?");
            $stmt->execute([$full_name, $phone, $email, $biography, $_SESSION['user_id']]);
            $success = 'Данные успешно обновлены!';
            
            $profile['full_name'] = $full_name;
            $profile['phone'] = $phone;
            $profile['email'] = $email;
            $profile['biography'] = $biography;
        } catch(PDOException $e) {
            $error = 'Ошибка при обновлении: ' . $e->getMessage();
        }
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['login_action'])) {
    $login = trim($_POST['login'] ?? '');
    $password = trim($_POST['password'] ?? '');
    
    if (empty($login) || empty($password)) {
        $error = 'Введите логин и пароль';
    } else {
        $stmt = $db->prepare("SELECT id, login, password_hash FROM users WHERE login = ?");
        $stmt->execute([$login]);
        $userData = $stmt->fetch();
        
        if ($userData && password_verify($password, $userData['password_hash'])) {
            $_SESSION['user_id'] = $userData['id'];
            $_SESSION['user_login'] = $userData['login'];
            header('Location: profile.php');
            exit();
        } else {
            $error = 'Неверный логин или пароль';
        }
    }
}
?>

<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Личный кабинет - Drupal-Coder</title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
            padding: 40px 20px;
        }
        .container { max-width: 800px; margin: 0 auto; }
        .card {
            background: white;
            border-radius: 20px;
            padding: 40px;
            box-shadow: 0 20px 60px rgba(0,0,0,0.3);
        }
        h1 { color: #667eea; margin-bottom: 10px; }
        .user-info {
            background: #f0f2f5;
            padding: 15px;
            border-radius: 10px;
            margin-bottom: 20px;
        }
        .form-group { margin-bottom: 20px; }
        label { display: block; margin-bottom: 8px; font-weight: 600; color: #333; }
        input, textarea {
            width: 100%;
            padding: 12px;
            border: 2px solid #e0e0e0;
            border-radius: 8px;
            font-size: 16px;
        }
        input:focus, textarea:focus { outline: none; border-color: #667eea; }
        button {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 12px 24px;
            border: none;
            border-radius: 8px;
            font-size: 16px;
            font-weight: 600;
            cursor: pointer;
            width: 100%;
        }
        button:hover { transform: translateY(-2px); }
        .alert-success {
            background: #d4edda;
            color: #155724;
            padding: 12px;
            border-radius: 8px;
            margin-bottom: 20px;
            border-left: 4px solid #28a745;
        }
        .alert-error {
            background: #f8d7da;
            color: #721c24;
            padding: 12px;
            border-radius: 8px;
            margin-bottom: 20px;
            border-left: 4px solid #dc3545;
        }
        .back-link {
            display: inline-block;
            margin-top: 20px;
            color: #667eea;
            text-decoration: none;
        }
        .logout-link { color: #dc3545; margin-left: 20px; }
        hr { margin: 20px 0; border: none; border-top: 1px solid #e0e0e0; }
    </style>
</head>
<body>
    <div class="container">
        <div class="card">
            <?php if (!empty($_SESSION['user_id']) && $user): ?>
                <h1>👋 Личный кабинет</h1>
                <div class="user-info">
                    <p><strong>Логин:</strong> <?= htmlspecialchars($user['login']) ?></p>
                    <p><strong>ID пользователя:</strong> <?= $user['id'] ?></p>
                </div>
                
                <?php if ($success): ?>
                    <div class="alert-success">✅ <?= $success ?></div>
                <?php endif; ?>
                <?php if ($error): ?>
                    <div class="alert-error">❌ <?= $error ?></div>
                <?php endif; ?>
                
                <form method="POST">
                    <div class="form-group">
                        <label>ФИО *</label>
                        <input type="text" name="full_name" value="<?= htmlspecialchars($profile['full_name'] ?? '') ?>" required>
                    </div>
                    <div class="form-group">
                        <label>Телефон *</label>
                        <input type="tel" name="phone" value="<?= htmlspecialchars($profile['phone'] ?? '') ?>" required>
                    </div>
                    <div class="form-group">
                        <label>Email *</label>
                        <input type="email" name="email" value="<?= htmlspecialchars($profile['email'] ?? '') ?>" required>
                    </div>
                    <div class="form-group">
                        <label>Дополнительная информация</label>
                        <textarea name="biography" rows="4"><?= htmlspecialchars($profile['biography'] ?? '') ?></textarea>
                    </div>
                    <button type="submit">💾 Сохранить изменения</button>
                </form>
                
                <hr>
                <a href="index.html" class="back-link">← На главную</a>
                <a href="?logout=1" class="back-link logout-link" onclick="return confirm('Выйти из аккаунта?')">🚪 Выйти</a>
                
            <?php else: ?>
                <h1>🔐 Вход в личный кабинет</h1>
                <p style="color: #666; margin-bottom: 20px;">Введите логин и пароль, которые вы получили после отправки заявки.</p>
                
                <?php if ($error): ?>
                    <div class="alert-error">❌ <?= $error ?></div>
                <?php endif; ?>
                
                <form method="POST" class="login-form">
                    <div class="form-group">
                        <label>Логин</label>
                        <input type="text" name="login" placeholder="user_xxxxxxxx" required>
                    </div>
                    <div class="form-group">
                        <label>Пароль</label>
                        <input type="password" name="password" placeholder="**********" required>
                    </div>
                    <input type="hidden" name="login_action" value="1">
                    <button type="submit">Войти</button>
                </form>
                
                <hr>
                <a href="index.html" class="back-link">← Вернуться к форме</a>
            <?php endif; ?>
        </div>
    </div>
</body>
</html>