<?php
session_start();
require_once '../config/database.php';

header('Content-Type: application/json');

if (!isset($_SESSION['user_id'])) {
    echo json_encode(['success' => false, 'error' => 'Не авторизован']);
    exit;
}

$user_id = $_SESSION['user_id'];
$id = isset($_POST['id']) ? (int)$_POST['id'] : 0;

if (!$id) {
    echo json_encode(['success' => false, 'error' => 'ID опросника не указан']);
    exit;
}

// Проверяем, принадлежит ли опросник пользователю
$stmt = $pdo->prepare("SELECT url FROM questionnaires WHERE id = ? AND user_id = ?");
$stmt->execute([$id, $user_id]);
$questionnaire = $stmt->fetch();

if (!$questionnaire) {
    echo json_encode(['success' => false, 'error' => 'Опросник не найден']);
    exit;
}

try {
    // Загружаем TSV файл
    $tsv_content = @file_get_contents($questionnaire['url']);
    
    if ($tsv_content === false) {
        echo json_encode(['success' => false, 'error' => 'Не удалось загрузить файл по указанному URL']);
        exit;
    }
    
    $lines = explode("\n", $tsv_content);
    $question_count = 0;
    $topics = [];
    
    // Пропускаем заголовок
    for ($i = 1; $i < count($lines); $i++) {
        $line = trim($lines[$i]);
        if ($line === '') continue;
        
        $parts = explode("\t", $line);
        if (count($parts) >= 2) {
            $question_count++;
            $topic = trim($parts[0]);
            if (!in_array($topic, $topics)) {
                $topics[] = $topic;
            }
        }
    }
    
    $topic_count = count($topics);
    
    // Обновляем запись в базе данных
    $stmt = $pdo->prepare("UPDATE questionnaires SET question_count = ?, topic_count = ?, updated_at = NOW() WHERE id = ? AND user_id = ?");
    $stmt->execute([$question_count, $topic_count, $id, $user_id]);
    
    echo json_encode([
        'success' => true,
        'question_count' => $question_count,
        'topic_count' => $topic_count
    ]);
    
} catch (Exception $e) {
    echo json_encode(['success' => false, 'error' => $e->getMessage()]);
}
?>