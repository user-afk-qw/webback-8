-- ============================================
-- База данных для заданий 3-8
-- Пользователь: u82292
-- Пароль: 7009026
-- ============================================

-- 1. Таблица заявок (applications)
CREATE TABLE IF NOT EXISTS applications (
    id INT(10) UNSIGNED NOT NULL AUTO_INCREMENT,
    full_name VARCHAR(150) NOT NULL,
    phone VARCHAR(20) NOT NULL,
    email VARCHAR(100) NOT NULL,
    birth_date DATE NULL,
    gender ENUM('male', 'female') NULL,
    biography TEXT,
    contract_agreed TINYINT(1) NOT NULL DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    user_id INT(10) UNSIGNED NULL,
    PRIMARY KEY (id)
);

-- 2. Таблица пользователей (users) - для авторизации
CREATE TABLE IF NOT EXISTS users (
    id INT(10) UNSIGNED NOT NULL AUTO_INCREMENT,
    login VARCHAR(50) NOT NULL UNIQUE,
    password_hash VARCHAR(255) NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id)
);

-- 3. Таблица языков программирования (справочник)
CREATE TABLE IF NOT EXISTS programming_languages (
    id INT(10) UNSIGNED NOT NULL AUTO_INCREMENT,
    name VARCHAR(50) NOT NULL UNIQUE,
    PRIMARY KEY (id)
);

-- 4. Таблица связи заявок и языков (один ко многим)
CREATE TABLE IF NOT EXISTS application_languages (
    id INT(10) UNSIGNED NOT NULL AUTO_INCREMENT,
    application_id INT(10) UNSIGNED NOT NULL,
    language_id INT(10) UNSIGNED NOT NULL,
    PRIMARY KEY (id),
    FOREIGN KEY (application_id) REFERENCES applications(id) ON DELETE CASCADE,
    FOREIGN KEY (language_id) REFERENCES programming_languages(id)
);

-- 5. Таблица администраторов
CREATE TABLE IF NOT EXISTS admin (
    id INT(10) UNSIGNED NOT NULL AUTO_INCREMENT,
    login VARCHAR(50) NOT NULL UNIQUE,
    password_hash VARCHAR(255) NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id)
);

-- ============================================
-- ЗАПОЛНЕНИЕ ТАБЛИЦ НАЧАЛЬНЫМИ ДАННЫМИ
-- ============================================

-- 5. Вставка языков программирования
INSERT IGNORE INTO programming_languages (name) VALUES 
('Pascal'), 
('C'), 
('C++'), 
('JavaScript'), 
('PHP'), 
('Python'), 
('Java'), 
('Haskell'), 
('Clojure'), 
('Prolog'), 
('Scala'), 
('Go');

-- 6. Вставка администратора (логин: admin, пароль: 7009026)
-- Хеш пароля: $2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi
INSERT IGNORE INTO admin (login, password_hash) VALUES 
('admin', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi');

-- ============================================
-- ПРОВЕРОЧНЫЕ ЗАПРОСЫ
-- ============================================

-- Проверка структуры таблицы applications
-- DESCRIBE applications;

-- Проверка структуры таблицы users
-- DESCRIBE users;

-- Проверка структуры таблицы programming_languages
-- DESCRIBE programming_languages;

-- Проверка структуры таблицы application_languages
-- DESCRIBE application_languages;

-- Проверка структуры таблицы admin
-- DESCRIBE admin;

-- Показать все языки программирования
-- SELECT * FROM programming_languages;

-- Показать администратора
-- SELECT id, login FROM admin;

-- ============================================
-- ДОПОЛНИТЕЛЬНЫЕ ЗАПРОСЫ (по желанию)
-- ============================================

-- Очистка всех таблиц (сброс данных)
-- DELETE FROM application_languages;
-- DELETE FROM applications;
-- DELETE FROM users;
-- DELETE FROM admin;

-- Удаление всех таблиц
-- DROP TABLE IF EXISTS application_languages;
-- DROP TABLE IF EXISTS applications;
-- DROP TABLE IF EXISTS users;
-- DROP TABLE IF EXISTS programming_languages;
-- DROP TABLE IF EXISTS admin;

-- Показать все заявки с их языками
-- SELECT 
--     a.id, 
--     a.full_name, 
--     a.phone, 
--     a.email, 
--     GROUP_CONCAT(pl.name SEPARATOR ', ') as languages
-- FROM applications a
-- LEFT JOIN application_languages al ON a.id = al.application_id
-- LEFT JOIN programming_languages pl ON al.language_id = pl.id
-- GROUP BY a.id
-- ORDER BY a.id DESC;

-- Статистика по языкам (сколько раз выбран каждый язык)
-- SELECT 
--     pl.name, 
--     COUNT(al.application_id) as count
-- FROM programming_languages pl
-- LEFT JOIN application_languages al ON pl.id = al.language_id
-- GROUP BY pl.id
-- ORDER BY count DESC;