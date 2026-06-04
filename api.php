<?php
/**
 * REST API для задания 8
 */

header('Content-Type: application/json; charset=UTF-8');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, PUT, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit();
}

try {
    $db = new PDO("mysql:host=localhost;dbname=u82292;charset=utf8", 'u82292', '7009026', [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC
    ]);
} catch(PDOException $e) {
    echo json_encode(['success' => false, 'error' => 'Ошибка БД: ' . $e->getMessage()]);
    exit();
}

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$action = $_GET['action'] ?? '';

$input = json_decode(file_get_contents('php://input'), true);
if (!$input) {
    $input = $_POST;
}

function sendResponse($data, $code = 200) {
    http_response_code($code);
    echo json_encode($data, JSON_UNESCAPED_UNICODE);
    exit();
}

switch ($action) {
    case 'submit':
        $errors = [];
        
        $name = trim($input['name'] ?? '');
        if (empty($name)) {
            $errors['name'] = 'Введите ваше имя';
        } elseif (strlen($name) < 2) {
            $errors['name'] = 'Имя должно быть не менее 2 символов';
        }
        
        $phone = trim($input['phone'] ?? '');
        if (empty($phone)) {
            $errors['phone'] = 'Введите номер телефона';
        } elseif (strlen($phone) < 10) {
            $errors['phone'] = 'Введите полный номер телефона';
        }
        
        $email = trim($input['email'] ?? '');
        if (empty($email)) {
            $errors['email'] = 'Введите email';
        } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $errors['email'] = 'Неверный формат email';
        }
        
        if (!empty($errors)) {
            sendResponse(['success' => false, 'errors' => $errors]);
        }
        
        $db->exec("CREATE TABLE IF NOT EXISTS users (
            id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            login VARCHAR(50) NOT NULL UNIQUE,
            password_hash VARCHAR(255) NOT NULL,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
        )");
        
        $db->exec("CREATE TABLE IF NOT EXISTS applications (
            id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            full_name VARCHAR(150) NOT NULL,
            phone VARCHAR(20) NOT NULL,
            email VARCHAR(100) NOT NULL,
            biography TEXT,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            user_id INT UNSIGNED NULL
        )");
        
        $login = 'user_' . substr(md5(uniqid()), 0, 8);
        $plainPassword = substr(md5(uniqid()), 0, 10);
        $passwordHash = password_hash($plainPassword, PASSWORD_DEFAULT);
        
        try {
            $db->beginTransaction();
            
            $stmt = $db->prepare("INSERT INTO users (login, password_hash) VALUES (?, ?)");
            $stmt->execute([$login, $passwordHash]);
            $userId = $db->lastInsertId();
            
            $stmt = $db->prepare("INSERT INTO applications (full_name, phone, email, biography, user_id) VALUES (?, ?, ?, ?, ?)");
            $stmt->execute([$name, $phone, $email, $input['message'] ?? '', $userId]);
            
            $db->commit();
            
            sendResponse([
                'success' => true,
                'message' => 'Заявка успешно отправлена!',
                'login' => $login,
                'password' => $plainPassword
            ]);
            
        } catch(PDOException $e) {
            $db->rollBack();
            sendResponse(['success' => false, 'error' => 'Ошибка сохранения: ' . $e->getMessage()]);
        }
        break;
        
    case 'login':
        $login = trim($input['login'] ?? '');
        $password = trim($input['password'] ?? '');
        
        if (empty($login) || empty($password)) {
            sendResponse(['success' => false, 'error' => 'Введите логин и пароль']);
        }
        
        $stmt = $db->prepare("SELECT id, login, password_hash FROM users WHERE login = ?");
        $stmt->execute([$login]);
        $user = $stmt->fetch();
        
        if ($user && password_verify($password, $user['password_hash'])) {
            $_SESSION['user_id'] = $user['id'];
            $_SESSION['user_login'] = $user['login'];
            sendResponse(['success' => true, 'message' => 'Вход выполнен']);
        } else {
            sendResponse(['success' => false, 'error' => 'Неверный логин или пароль']);
        }
        break;
        
    case 'getProfile':
        if (empty($_SESSION['user_id'])) {
            sendResponse(['success' => false, 'error' => 'Не авторизован']);
        }
        
        $stmt = $db->prepare("SELECT full_name, phone, email, biography FROM applications WHERE user_id = ? ORDER BY id DESC LIMIT 1");
        $stmt->execute([$_SESSION['user_id']]);
        $profile = $stmt->fetch();
        
        sendResponse(['success' => true, 'profile' => $profile ?: []]);
        break;
        
    case 'updateProfile':
        if (empty($_SESSION['user_id'])) {
            sendResponse(['success' => false, 'error' => 'Не авторизован']);
        }
        
        $stmt = $db->prepare("UPDATE applications SET full_name=?, phone=?, email=?, biography=? WHERE user_id=?");
        $stmt->execute([
            trim($input['name'] ?? ''),
            trim($input['phone'] ?? ''),
            trim($input['email'] ?? ''),
            trim($input['message'] ?? ''),
            $_SESSION['user_id']
        ]);
        
        sendResponse(['success' => true, 'message' => 'Профиль обновлен']);
        break;
        
    default:
        sendResponse(['error' => 'Неизвестное действие. Доступные: submit, login, getProfile, updateProfile']);
        break;
}
?>