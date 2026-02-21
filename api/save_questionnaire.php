<?php
session_start();
require_once '../config/database.php';

header('Content-Type: application/json');

if (!isset($_SESSION['user_id'])) {
    echo json_encode(['success' => false, 'error' => 'Не авторизован']);
    exit;
}

$user_id = $_SESSION['user_id'];
$id = $_POST['id'] ?? null;
$name = $_POST['name'] ?? '';
$description = $_POST['description'] ?? '';
$url = $_POST['url'] ?? '';
$is_active = isset($_POST['is_active']) ? (int)$_POST['is_active'] : 1;
$labels = isset($_POST['labels']) ? json_decode($_POST['labels'], true) : [];

// Получаем количество вопросов и тем из TSV
try {
    $tsv_content = @file_get_contents($url);
    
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
    
} catch (Exception $e) {
    echo json_encode(['success' => false, 'error' => 'Ошибка при обработке файла: ' . $e->getMessage()]);
    exit;
}

try {
    if ($id) {
        // Обновление
        $stmt = $pdo->prepare("
            UPDATE questionnaires 
            SET name = ?, description = ?, url = ?, question_count = ?, topic_count = ?, is_active = ?, updated_at = NOW() 
            WHERE id = ? AND user_id = ?
        ");
        $stmt->execute([$name, $description, $url, $question_count, $topic_count, $is_active, $id, $user_id]);
        
        // Удаляем старые связи с метками
        $stmt = $pdo->prepare("DELETE FROM questionnaire_labels WHERE questionnaire_id = ?");
        $stmt->execute([$id]);
    } else {
        // Добавление
        $stmt = $pdo->prepare("
            INSERT INTO questionnaires (user_id, name, description, url, question_count, topic_count, is_active, created_at, updated_at) 
            VALUES (?, ?, ?, ?, ?, ?, ?, NOW(), NOW())
        ");
        $stmt->execute([$user_id, $name, $description, $url, $question_count, $topic_count, $is_active]);
        $id = $pdo->lastInsertId();
    }
    
    // Добавляем связи с метками
    if (!empty($labels)) {
        $stmt = $pdo->prepare("INSERT INTO questionnaire_labels (questionnaire_id, label_id) VALUES (?, ?)");
        foreach ($labels as $label_id) {
            $stmt->execute([$id, $label_id]);
        }
    }
    
    echo json_encode([
        'success' => true, 
        'id' => $id, 
        'question_count' => $question_count,
        'topic_count' => $topic_count
    ]);
    
} catch (Exception $e) {
    echo json_encode(['success' => false, 'error' => $e->getMessage()]);
}
?>