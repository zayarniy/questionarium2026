<?php
// Включите это в самом начале файла
error_reporting(0);
ini_set('display_errors', 0);

session_start();
require_once 'config/database.php';
require_once 'log.php';

// Загружаем конфигурацию
$mail_config = require 'mail_config.php';

// Подключаем PHPMailer
use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;
use PHPMailer\PHPMailer\SMTP;

// Путь к PHPMailer (настройте под вашу структуру)
$phpmailer_paths = [
    __DIR__ . '/vendor/autoload.php', // Composer autoload
    __DIR__ . '/PHPMailer/src/Exception.php',
    __DIR__ . '/PHPMailer/src/PHPMailer.php',
    __DIR__ . '/PHPMailer/src/SMTP.php'
];

$phpmailer_loaded = false;
foreach ($phpmailer_paths as $path) {
    if (file_exists($path)) {
        if (basename($path) === 'autoload.php') {
            require_once $path;
            $phpmailer_loaded = true;
            break;
        } elseif (strpos($path, 'Exception.php') !== false) {
            require_once $path;
        } elseif (strpos($path, 'PHPMailer.php') !== false) {
            require_once $path;
        } elseif (strpos($path, 'SMTP.php') !== false) {
            require_once $path;
            $phpmailer_loaded = true;
        }
    }
}

if (!$phpmailer_loaded) {
    logMessage("PHPMailer не найден", "ERROR");
    die(json_encode(['status' => 'error', 'message' => 'Ошибка конфигурации сервера']));
}

header('Content-Type: application/json');

// Проверяем, что запрос POST
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    logMessage("Неправильный метод запроса: " . $_SERVER['REQUEST_METHOD'], "SECURITY");
    echo json_encode(['status' => 'error', 'message' => 'Неправильный метод запроса']);
    exit();
}

// Получаем данные из запроса
$input = file_get_contents('php://input');
$data = json_decode($input, true);

if (json_last_error() !== JSON_ERROR_NONE) {
    logMessage("Неверный формат JSON: " . json_last_error_msg(), "ERROR");
    echo json_encode(['status' => 'error', 'message' => 'Неверный формат JSON в запросе']);
    exit();
}

$email = isset($data['email']) ? trim($data['email']) : '';

// Валидация email
if (empty($email)) {
    logMessage("Пустой email в запросе", "SECURITY");
    echo json_encode(['status' => 'error', 'message' => 'Email не может быть пустым']);
    exit();
}

if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    logMessage("Неверный формат email: $email", "SECURITY");
    echo json_encode(['status' => 'error', 'message' => 'Неверный формат email']);
    exit();
}

try {
    $pdo = getDbConnection();
    
    // Создаем таблицы если они не существуют (на всякий случай)
    createPasswordResetTables($pdo);
    
    // Проверяем количество попыток сброса с этого IP за последний час
    $ip = $_SERVER['REMOTE_ADDR'];
    
    // Проверяем существование таблицы перед запросом
    try {
        $stmt = $pdo->prepare("
            SELECT COUNT(*) FROM password_reset_attempts 
            WHERE ip_address = ? AND created_at > DATE_SUB(NOW(), INTERVAL 1 HOUR)
        ");
        $stmt->execute([$ip]);
        $attempts_count = $stmt->fetchColumn();
    } catch (PDOException $e) {
        // Если таблицы нет, просто создаем её и продолжаем
        createPasswordResetTables($pdo);
        $attempts_count = 0;
    }
    
    if ($attempts_count >= $mail_config['security']['max_attempts_per_hour']) {
        logMessage("Превышен лимит попыток сброса для IP: $ip", "SECURITY");
        echo json_encode([
            'status' => 'error', 
            'message' => 'Превышен лимит попыток сброса пароля. Попробуйте позже.'
        ]);
        exit();
    }
    
    // Логируем попытку
    try {
        $stmt = $pdo->prepare("
            INSERT INTO password_reset_attempts (ip_address, email, user_agent) 
            VALUES (?, ?, ?)
        ");
        $stmt->execute([$ip, $email, $_SERVER['HTTP_USER_AGENT'] ?? '']);
    } catch (PDOException $e) {
        // Если не удалось записать в лог, продолжаем работу
        logMessage("Не удалось записать попытку в лог: " . $e->getMessage(), "WARNING");
    }
    
    // Ищем пользователя по email в таблице users
    $stmt = $pdo->prepare("SELECT id, username, full_name, email FROM users WHERE email = ?");
    $stmt->execute([$email]);
    $user = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$user) {
        // Для безопасности не сообщаем, что пользователь не найден
        logMessage("Password reset requested for non-existent email: $email", "SECURITY");
        echo json_encode([
            'status' => 'success', 
            'message' => 'Если email зарегистрирован в системе, на него будет отправлена ссылка для сброса пароля.'
        ]);
        exit();
    }
    
    logMessage("Password reset requested for user: " . $user['username'] . " ($email)");
    
    // Генерируем уникальный токен сброса
    $token = bin2hex(random_bytes(32));
    $expires_at = date('Y-m-d H:i:s', strtotime('+' . $mail_config['security']['token_expiry_hours'] . ' hours'));
    
    // Удаляем старые токены пользователя
    $stmt = $pdo->prepare("DELETE FROM password_reset_tokens WHERE user_id = ? OR expires_at < NOW()");
    $stmt->execute([$user['id']]);
    
    // Сохраняем новый токен
    $insertTokenSql = "
        INSERT INTO password_reset_tokens (user_id, token, expires_at) 
        VALUES (?, ?, ?)
    ";
    
    $tokenStmt = $pdo->prepare($insertTokenSql);
    $tokenStmt->execute([$user['id'], $token, $expires_at]);
    
    // Формируем URL для сброса пароля
    $protocol = (isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on') ? 'https' : 'http';
    $host = $_SERVER['HTTP_HOST'];
    $script_dir = rtrim(dirname($_SERVER['SCRIPT_NAME']), '/');
    
    // Корректное формирование URL
    $reset_url = $protocol . '://' . $host . $script_dir . '/reset_password.php?token=' . urlencode($token);
    
    logMessage("Reset URL generated for user {$user['id']}: $reset_url");
    
    // Отправляем email с ссылкой через PHPMailer
    $emailSent = sendResetEmailPHPMailer($user['email'], $user['full_name'] ?: $user['username'], $reset_url, $mail_config);
    
    if ($emailSent) {
        logMessage("Password reset link sent successfully to: $email, user_id: " . $user['id']);
        echo json_encode([
            'status' => 'success', 
            'message' => 'Ссылка для сброса пароля отправлена на ваш email. Проверьте папку "Входящие" или "Спам".'
        ]);
    } else {
        // Удаляем токен если не удалось отправить email
        $pdo->prepare("DELETE FROM password_reset_tokens WHERE token = ?")
            ->execute([$token]);
            
        logMessage("Failed to send reset email to: $email", "ERROR");
        
        // В режиме разработки можно показать ссылку
        if ($mail_config['debug']['enabled'] || 
            ($mail_config['security']['allow_debug_links'] && 
             ($_SERVER['HTTP_HOST'] === 'localhost' || strpos($_SERVER['HTTP_HOST'], '127.0.0.1') !== false))) {
            echo json_encode([
                'status' => 'debug', 
                'message' => 'В режиме разработки: не удалось отправить email',
                'reset_url' => $reset_url
            ]);
        } else {
            echo json_encode([
                'status' => 'error', 
                'message' => 'Не удалось отправить email. Пожалуйста, обратитесь к администратору.'
            ]);
        }
    }
    
} catch (PDOException $e) {
    logMessage("Database error in send_reset_link: " . $e->getMessage(), "ERROR");
    echo json_encode(['status' => 'error', 'message' => 'Произошла ошибка при обработке запроса']);
    exit();
} catch (Exception $e) {
    logMessage("Error in send_reset_link: " . $e->getMessage(), "ERROR");
    echo json_encode(['status' => 'error', 'message' => 'Произошла внутренняя ошибка']);
    exit();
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
        
        logMessage("Password reset tables created or already exist", "INFO");
        
    } catch (PDOException $e) {
        logMessage("Error creating tables: " . $e->getMessage(), "ERROR");
        // Не выбрасываем исключение, продолжаем работу
    }
}

/**
 * Отправка email со ссылкой сброса пароля через PHPMailer
 */
function sendResetEmailPHPMailer($to, $userName, $reset_url, $config) {
    try {
        $mail = new PHPMailer(true);
        
        // Настройки SMTP из конфига
        $mail->isSMTP();
        $mail->Host = $config['smtp']['host'];
        $mail->SMTPAuth = true;
        $mail->Username = $config['smtp']['username'];
        $mail->Password = $config['smtp']['password'];
        
        if ($config['smtp']['secure'] === 'ssl') {
            $mail->SMTPSecure = PHPMailer::ENCRYPTION_SMTPS;
        } else {
            $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
        }
        
        $mail->Port = $config['smtp']['port'];
        
        // Отладка если включена
        if ($config['debug']['enabled']) {
            $mail->SMTPDebug = $config['debug']['level'];
            $mail->Debugoutput = function($str, $level) {
                logMessage("SMTP Debug: $str", "DEBUG");
            };
        }
        
        // Отправитель и получатель
        $mail->setFrom($config['smtp']['from_email'], $config['smtp']['from_name']);
        $mail->addAddress($to, $userName);
        $mail->addReplyTo($config['smtp']['reply_to'], $config['smtp']['from_name']);
        
        // Контент письма
        $mail->isHTML(true);
        $mail->CharSet = 'UTF-8';
        $mail->Subject = 'Сброс пароля - Questionarium';
        
        // HTML тело письма
        $year = date('Y');
        $html_content = "<!DOCTYPE html>
        <html>
        <head>
            <meta charset='UTF-8'>
            <meta name='viewport' content='width=device-width, initial-scale=1.0'>
            <title>Сброс пароля</title>
            <style>
                body { font-family: 'Segoe UI', Arial, sans-serif; line-height: 1.6; color: #333; }
                .container { max-width: 600px; margin: 0 auto; background-color: #f9f9f9; border-radius: 10px; overflow: hidden; }
                .header { background: linear-gradient(135deg, #4361ee, #3a0ca3); color: white; padding: 30px; text-align: center; }
                .content { padding: 30px; background-color: white; }
                .button { display: inline-block; padding: 12px 30px; background: linear-gradient(135deg, #4361ee, #3a0ca3); color: white; text-decoration: none; border-radius: 5px; font-weight: bold; margin: 20px 0; }
                .button:hover { background: linear-gradient(135deg, #3a0ca3, #4361ee); }
                .footer { background-color: #f5f5f5; padding: 20px; text-align: center; font-size: 12px; color: #777; }
                .warning { background-color: #fff3cd; border: 1px solid #ffeeba; color: #856404; padding: 15px; border-radius: 5px; margin-top: 20px; }
                .link-box { background-color: #f5f5f5; padding: 15px; border-radius: 5px; word-break: break-all; font-size: 12px; margin: 20px 0; }
            </style>
        </head>
        <body>
            <div class='container'>
                <div class='header'>
                    <h1>Questionarium</h1>
                    <p>Система управления вопросами</p>
                </div>
                <div class='content'>
                    <h2>Здравствуйте, " . htmlspecialchars($userName) . "!</h2>
                    <p>Вы запросили сброс пароля для вашего аккаунта в системе Questionarium.</p>
                    
                    <div style='text-align: center;'>
                        <a href='" . htmlspecialchars($reset_url) . "' class='button'>СБРОСИТЬ ПАРОЛЬ</a>
                    </div>
                    
                    <p>Если кнопка не работает, скопируйте ссылку в браузер:</p>
                    <div class='link-box'>
                        " . htmlspecialchars($reset_url) . "
                    </div>
                    
                    <div class='warning'>
                        <strong>⚠️ Важно!</strong><br>
                        • Ссылка действительна в течение " . $config['security']['token_expiry_hours'] . " часа<br>
                        • Если вы не запрашивали сброс пароля, проигнорируйте это письмо<br>
                        • Никому не сообщайте ссылку для сброса
                    </div>
                </div>
                <div class='footer'>
                    <p>&copy; $year Questionarium. Все права защищены.</p>
                    <p>Это автоматическое письмо, пожалуйста, не отвечайте на него.</p>
                </div>
            </div>
        </body>
        </html>";
        
        $mail->Body = $html_content;
        
        // Текстовое тело
        $mail->AltBody = "Сброс пароля\n\nЗдравствуйте, $userName!\n\nВы запросили сброс пароля. Перейдите по ссылке:\n$reset_url\n\nСсылка активна {$config['security']['token_expiry_hours']} час(а).\n\n© $year Questionarium";
        
        // Отправляем
        return $mail->send();
        
    } catch (Exception $e) {
        logMessage("PHPMailer Error: " . $e->getMessage(), "ERROR");
        if ($config['debug']['show_errors']) {
            echo "PHPMailer Error: " . $e->getMessage();
        }
        return false;
    }
}

// Функция для получения соединения с БД
function getDbConnection() {
    global $pdo;
    return $pdo;
}
?>