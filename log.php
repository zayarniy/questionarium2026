<?php
// log.php - функции для логирования

define('LOG_FILE', __DIR__ . '/logs/password_reset.log');
define('LOG_DIR', __DIR__ . '/logs');

// Создаем директорию для логов, если её нет
if (!file_exists(LOG_DIR)) {
    mkdir(LOG_DIR, 0755, true);
}

/**
 * Запись сообщения в лог-файл
 * @param string $message Сообщение для записи
 * @param string $level Уровень сообщения (INFO, ERROR, SECURITY, DEBUG, WARNING)
 */
function logMessage($message, $level = 'INFO') {
    $timestamp = date('Y-m-d H:i:s');
    $ip = $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0';
    $user_agent = $_SERVER['HTTP_USER_AGENT'] ?? 'Unknown';
    
    $log_entry = sprintf(
        "[%s] [%s] [IP: %s] %s\n",
        $timestamp,
        $level,
        $ip,
        $message
    );
    
    // Добавляем User-Agent только для важных событий
    if ($level === 'SECURITY' || $level === 'ERROR') {
        $log_entry .= sprintf("  User-Agent: %s\n", $user_agent);
    }
    
    // Добавляем разделитель для лучшей читаемости
    if ($level === 'ERROR' || $level === 'SECURITY') {
        $log_entry .= str_repeat('-', 80) . "\n";
    }
    
    file_put_contents(LOG_FILE, $log_entry, FILE_APPEND | LOCK_EX);
}

/**
 * Очистка старых записей в логе (старше 30 дней)
 */
function cleanOldLogs() {
    if (file_exists(LOG_FILE)) {
        $lines = file(LOG_FILE);
        $thirty_days_ago = strtotime('-30 days');
        $new_lines = [];
        $keep_line = true;
        
        foreach ($lines as $line) {
            // Проверяем, содержит ли строка дату
            if (preg_match('/\[(\d{4}-\d{2}-\d{2})/', $line, $matches)) {
                $log_date = strtotime($matches[1]);
                $keep_line = ($log_date > $thirty_days_ago);
            }
            
            if ($keep_line) {
                $new_lines[] = $line;
            }
        }
        
        file_put_contents(LOG_FILE, implode('', $new_lines));
    }
}

// Очищаем старые логи при каждом вызове (раз в день)
$last_clean_file = LOG_DIR . '/last_clean.txt';

if (file_exists($last_clean_file)) {
    $last_clean = (int)file_get_contents($last_clean_file);
} else {
    $last_clean = 0;
}

if (time() - $last_clean > 86400) { // 24 часа
    cleanOldLogs();
    file_put_contents($last_clean_file, time());
    logMessage("Old logs cleaned up", "INFO");
}
?>