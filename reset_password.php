<?php
session_start();
require_once 'config/database.php';
require_once 'log.php';

// Загружаем конфигурацию
$mail_config = require 'mail_config.php';

$error = '';
$success = '';
$token_valid = false;
$user_id = null;
$token = '';
$token_data = null;

// Проверяем наличие токена в URL
if (isset($_GET['token']) && !empty($_GET['token'])) {
    $token = $_GET['token'];
    
    try {
        $pdo = getDbConnection();
        
        // Создаем таблицы если нужно
        createPasswordResetTables($pdo);
        
        // Проверяем токен
        $stmt = $pdo->prepare("
            SELECT user_id, expires_at, used_at 
            FROM password_reset_tokens 
            WHERE token = ?
        ");
        $stmt->execute([$token]);
        $token_data = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if ($token_data) {
            // Проверяем, не истек ли токен
            if (strtotime($token_data['expires_at']) > time()) {
                // Проверяем, не использован ли токен
                if ($token_data['used_at'] === null) {
                    $token_valid = true;
                    $user_id = $token_data['user_id'];
                    logMessage("Valid token accessed for user_id: $user_id", "INFO");
                } else {
                    $error = 'Этот токен уже был использован. Запросите новый сброс пароля.';
                    logMessage("Attempt to use already used token: $token", "SECURITY");
                }
            } else {
                $error = 'Срок действия ссылки истек. Запросите новый сброс пароля.';
                logMessage("Expired token accessed: $token", "SECURITY");
                
                // Удаляем истекший токен
                $stmt = $pdo->prepare("DELETE FROM password_reset_tokens WHERE token = ?");
                $stmt->execute([$token]);
            }
        } else {
            $error = 'Недействительная ссылка для сброса пароля.';
            logMessage("Invalid token accessed: $token", "SECURITY");
        }
    } catch (PDOException $e) {
        logMessage("Database error in reset_password: " . $e->getMessage(), "ERROR");
        $error = 'Произошла ошибка. Пожалуйста, попробуйте позже.';
    }
} else {
    $error = 'Отсутствует токен сброса пароля.';
}

// Обработка POST запроса (смена пароля)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && $token_valid && $user_id) {
    $password = $_POST['password'] ?? '';
    $confirm_password = $_POST['confirm_password'] ?? '';
    
    // Валидация
    if (empty($password)) {
        $error = 'Введите новый пароль';
    } elseif (strlen($password) < 6) {
        $error = 'Пароль должен содержать не менее 6 символов';
    } elseif ($password !== $confirm_password) {
        $error = 'Пароли не совпадают';
    } else {
        try {
            $pdo = getDbConnection();
            
            // Хешируем новый пароль
            $password_hash = password_hash($password, PASSWORD_DEFAULT);
            
            // Обновляем пароль пользователя
            $stmt = $pdo->prepare("UPDATE users SET password_hash = ? WHERE id = ?");
            $stmt->execute([$password_hash, $user_id]);
            
            // Отмечаем токен как использованный
            $ip = $_SERVER['REMOTE_ADDR'];
            $stmt = $pdo->prepare("
                UPDATE password_reset_tokens 
                SET used_at = NOW(), used_ip = ? 
                WHERE token = ?
            ");
            $stmt->execute([$ip, $token]);
            
            logMessage("Password successfully reset for user_id: $user_id from IP: $ip", "INFO");
            
            $success = 'Пароль успешно изменен! Теперь вы можете войти с новым паролем.';
            $token_valid = false; // Скрываем форму
            
        } catch (PDOException $e) {
            logMessage("Error resetting password for user_id $user_id: " . $e->getMessage(), "ERROR");
            $error = 'Ошибка при сохранении пароля. Пожалуйста, попробуйте позже.';
        }
    }
}

/**
 * Создание таблиц для сброса пароля
 */
function createPasswordResetTables($pdo) {
    try {
        // Таблица для токенов сброса пароля
        $createTokensTable = "
            CREATE TABLE IF NOT EXISTS password_reset_tokens (
                id INT PRIMARY KEY AUTO_INCREMENT,
                user_id INT NOT NULL,
                token VARCHAR(64) NOT NULL UNIQUE,
                expires_at DATETIME NOT NULL,
                created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                used_at TIMESTAMP NULL,
                used_ip VARCHAR(45) NULL,
                INDEX idx_user_id (user_id),
                INDEX idx_expires_at (expires_at),
                FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
        ";
        $pdo->exec($createTokensTable);
        
        // Таблица для логирования попыток
        $createAttemptsTable = "
            CREATE TABLE IF NOT EXISTS password_reset_attempts (
                id INT PRIMARY KEY AUTO_INCREMENT,
                ip_address VARCHAR(45) NOT NULL,
                email VARCHAR(255),
                user_agent TEXT,
                created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                INDEX idx_ip_time (ip_address, created_at)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
        ";
        $pdo->exec($createAttemptsTable);
        
    } catch (PDOException $e) {
        logMessage("Error creating tables: " . $e->getMessage(), "ERROR");
    }
}

// Функция для получения соединения с БД
function getDbConnection() {
    global $pdo;
    return $pdo;
}
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Сброс пароля - Questionarium</title>
    <!-- Bootstrap 5 CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0-alpha1/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Иконки Bootstrap -->
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.8.1/font/bootstrap-icons.css">
    <style>
        :root {
            --primary-color: #4361ee;
            --secondary-color: #3a0ca3;
            --accent-color: #4cc9f0;
        }
        
        body {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 20px;
        }
        
        .reset-container {
            max-width: 450px;
            width: 100%;
            margin: 0 auto;
        }
        
        .reset-card {
            background: white;
            border-radius: 20px;
            box-shadow: 0 20px 40px rgba(0, 0, 0, 0.1);
            overflow: hidden;
            animation: slideUp 0.5s ease-out;
        }
        
        @keyframes slideUp {
            from {
                opacity: 0;
                transform: translateY(20px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }
        
        .reset-header {
            background: linear-gradient(135deg, var(--primary-color), var(--secondary-color));
            color: white;
            padding: 2rem;
            text-align: center;
        }
        
        .reset-header h2 {
            margin: 0;
            font-weight: 600;
            font-size: 1.8rem;
        }
        
        .reset-header p {
            margin: 0.5rem 0 0;
            opacity: 0.9;
            font-size: 0.95rem;
        }
        
        .reset-body {
            padding: 2rem;
        }
        
        .form-label {
            font-weight: 500;
            color: #495057;
            margin-bottom: 0.3rem;
        }
        
        .input-group-text {
            background-color: #f8f9fa;
            border-right: none;
            color: var(--primary-color);
        }
        
        .form-control {
            border-left: none;
            padding: 0.6rem 0.75rem;
        }
        
        .form-control:focus {
            border-color: #ced4da;
            box-shadow: none;
            border-left: none;
        }
        
        .input-group:focus-within {
            box-shadow: 0 0 0 0.2rem rgba(67, 97, 238, 0.25);
            border-radius: 0.375rem;
        }
        
        .btn-reset {
            background: linear-gradient(135deg, var(--primary-color), var(--secondary-color));
            border: none;
            color: white;
            padding: 0.8rem;
            font-weight: 600;
            width: 100%;
            border-radius: 10px;
            transition: transform 0.2s, box-shadow 0.2s;
        }
        
        .btn-reset:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(67, 97, 238, 0.3);
            color: white;
        }
        
        .btn-reset:disabled {
            opacity: 0.65;
            transform: none;
        }
        
        .alert {
            border-radius: 10px;
            border: none;
            padding: 1rem;
            margin-bottom: 1.5rem;
        }
        
        .alert-success {
            background-color: #d4edda;
            color: #155724;
        }
        
        .alert-danger {
            background-color: #f8d7da;
            color: #721c24;
        }
        
        .alert-warning {
            background-color: #fff3cd;
            color: #856404;
        }
        
        .password-requirements {
            background-color: #f8f9fa;
            border-radius: 8px;
            padding: 1rem;
            margin: 1rem 0;
            font-size: 0.9rem;
        }
        
        .requirement-item {
            margin-bottom: 0.5rem;
            color: #6c757d;
        }
        
        .requirement-item i {
            margin-right: 0.5rem;
            font-size: 0.8rem;
        }
        
        .requirement-item.valid {
            color: #28a745;
        }
        
        .requirement-item.invalid {
            color: #dc3545;
        }
        
        .back-link {
            text-align: center;
            margin-top: 1.5rem;
        }
        
        .back-link a {
            color: var(--primary-color);
            text-decoration: none;
            font-weight: 500;
        }
        
        .back-link a:hover {
            text-decoration: underline;
        }
        
        .token-info {
            background-color: #e9f2ff;
            border-left: 4px solid var(--primary-color);
            padding: 1rem;
            border-radius: 8px;
            margin-bottom: 1.5rem;
            font-size: 0.9rem;
        }
    </style>
</head>
<body>
    <div class="reset-container">
        <div class="reset-card">
            <div class="reset-header">
                <h2><i class="bi bi-key"></i> Сброс пароля</h2>
                <p>Введите новый пароль для вашего аккаунта</p>
            </div>
            
            <div class="reset-body">
                <?php if ($error): ?>
                    <div class="alert alert-danger">
                        <i class="bi bi-exclamation-triangle"></i>
                        <?php echo htmlspecialchars($error); ?>
                    </div>
                    
                    <div class="back-link">
                        <a href="send_reset_link.html">
                            <i class="bi bi-arrow-left"></i> Запросить новую ссылку
                        </a>
                        <br>
                        <a href="login.php" class="mt-2 d-block">
                            <i class="bi bi-box-arrow-in-right"></i> Вернуться к входу
                        </a>
                    </div>
                <?php endif; ?>
                
                <?php if ($success): ?>
                    <div class="alert alert-success">
                        <i class="bi bi-check-circle"></i>
                        <?php echo htmlspecialchars($success); ?>
                    </div>
                    
                    <div class="back-link">
                        <a href="login.php" class="btn btn-primary">
                            <i class="bi bi-box-arrow-in-right"></i> Перейти к входу
                        </a>
                    </div>
                <?php endif; ?>
                
                <?php if ($token_valid && $token_data): ?>
                    <div class="token-info">
                        <i class="bi bi-info-circle"></i>
                        Срок действия ссылки: <?php echo date('d.m.Y H:i', strtotime($token_data['expires_at'])); ?>
                    </div>
                    
                    <form method="POST" action="" id="resetForm">
                        <div class="mb-3">
                            <label for="password" class="form-label">
                                <i class="bi bi-lock"></i> Новый пароль
                            </label>
                            <div class="input-group">
                                <span class="input-group-text"><i class="bi bi-key"></i></span>
                                <input type="password" class="form-control" id="password" name="password" 
                                       placeholder="Введите новый пароль" required minlength="6">
                                <button class="btn btn-outline-secondary" type="button" id="togglePassword">
                                    <i class="bi bi-eye"></i>
                                </button>
                            </div>
                        </div>
                        
                        <div class="mb-3">
                            <label for="confirm_password" class="form-label">
                                <i class="bi bi-lock"></i> Подтверждение пароля
                            </label>
                            <div class="input-group">
                                <span class="input-group-text"><i class="bi bi-key"></i></span>
                                <input type="password" class="form-control" id="confirm_password" 
                                       name="confirm_password" placeholder="Подтвердите пароль" required>
                                <button class="btn btn-outline-secondary" type="button" id="toggleConfirmPassword">
                                    <i class="bi bi-eye"></i>
                                </button>
                            </div>
                        </div>
                        
                        <!-- Требования к паролю -->
                        <div class="password-requirements">
                            <div class="requirement-item" id="req-length">
                                <i class="bi bi-x-circle"></i> Не менее 6 символов
                            </div>
                            <div class="requirement-item" id="req-match">
                                <i class="bi bi-x-circle"></i> Пароли совпадают
                            </div>
                        </div>
                        
                        <button type="submit" class="btn btn-reset" id="submitBtn" disabled>
                            <i class="bi bi-check-circle"></i> Сохранить новый пароль
                        </button>
                    </form>
                    
                    <div class="back-link">
                        <a href="login.php">
                            <i class="bi bi-arrow-left"></i> Вернуться к входу
                        </a>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0-alpha1/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            const password = document.getElementById('password');
            const confirmPassword = document.getElementById('confirm_password');
            const submitBtn = document.getElementById('submitBtn');
            
            if (!password || !confirmPassword || !submitBtn) return;
            
            // Функция проверки пароля
            function validatePassword() {
                const value = password.value;
                const confirmValue = confirmPassword.value;
                
                // Проверка длины
                const reqLength = document.getElementById('req-length');
                if (value.length >= 6) {
                    reqLength.innerHTML = '<i class="bi bi-check-circle text-success"></i> Не менее 6 символов';
                    reqLength.classList.add('valid');
                } else {
                    reqLength.innerHTML = '<i class="bi bi-x-circle text-danger"></i> Не менее 6 символов';
                    reqLength.classList.remove('valid');
                }
                
                // Проверка совпадения
                const reqMatch = document.getElementById('req-match');
                if (value && confirmValue && value === confirmValue) {
                    reqMatch.innerHTML = '<i class="bi bi-check-circle text-success"></i> Пароли совпадают';
                    reqMatch.classList.add('valid');
                    confirmPassword.classList.remove('is-invalid');
                    confirmPassword.classList.add('is-valid');
                } else if (confirmValue) {
                    reqMatch.innerHTML = '<i class="bi bi-x-circle text-danger"></i> Пароли совпадают';
                    reqMatch.classList.remove('valid');
                    confirmPassword.classList.remove('is-valid');
                    confirmPassword.classList.add('is-invalid');
                } else {
                    reqMatch.innerHTML = '<i class="bi bi-x-circle"></i> Пароли совпадают';
                    reqMatch.classList.remove('valid');
                    confirmPassword.classList.remove('is-valid', 'is-invalid');
                }
                
                // Активация кнопки
                if (value.length >= 6 && value === confirmValue && confirmValue.length > 0) {
                    submitBtn.disabled = false;
                } else {
                    submitBtn.disabled = true;
                }
            }
            
            password.addEventListener('input', validatePassword);
            confirmPassword.addEventListener('input', validatePassword);
            
            // Показать/скрыть пароль
            document.getElementById('togglePassword')?.addEventListener('click', function() {
                const type = password.getAttribute('type') === 'password' ? 'text' : 'password';
                password.setAttribute('type', type);
                this.querySelector('i').classList.toggle('bi-eye');
                this.querySelector('i').classList.toggle('bi-eye-slash');
            });
            
            document.getElementById('toggleConfirmPassword')?.addEventListener('click', function() {
                const type = confirmPassword.getAttribute('type') === 'password' ? 'text' : 'password';
                confirmPassword.setAttribute('type', type);
                this.querySelector('i').classList.toggle('bi-eye');
                this.querySelector('i').classList.toggle('bi-eye-slash');
            });
            
            // Валидация формы перед отправкой
            document.getElementById('resetForm')?.addEventListener('submit', function(e) {
                if (password.value !== confirmPassword.value) {
                    e.preventDefault();
                    alert('Пароли не совпадают!');
                }
                
                if (password.value.length < 6) {
                    e.preventDefault();
                    alert('Пароль должен содержать не менее 6 символов!');
                }
            });
            
            // Запускаем валидацию при загрузке
            validatePassword();
        });
    </script>
</body>
</html>