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
$labels = $_POST['labels'] ?? [];

// Получаем количество вопросов из TSV
try {
    $tsv_content = file_get_contents($url);
    $lines = explode("\n", $tsv_content);
    $question_count = count($lines) - 1; // Минус заголовок
} catch (Exception $e) {
    $question_count = 0;
}

try {
    if ($id) {
        // Обновление
        $stmt = $pdo->prepare("
            UPDATE questionnaires 
            SET name = ?, description = ?, url = ?, question_count = ?, is_active = ? 
            WHERE id = ? AND user_id = ?
        ");
        $stmt->execute([$name, $description, $url, $question_count, $is_active, $id, $user_id]);
        
        // Удаляем старые связи с метками
        $stmt = $pdo->prepare("DELETE FROM questionnaire_labels WHERE questionnaire_id = ?");
        $stmt->execute([$id]);
    } else {
        // Добавление
        $stmt = $pdo->prepare("
            INSERT INTO questionnaires (user_id, name, description, url, question_count, is_active) 
            VALUES (?, ?, ?, ?, ?, ?)
        ");
        $stmt->execute([$user_id, $name, $description, $url, $question_count, $is_active]);
        $id = $pdo->lastInsertId();
    }
    
    // Добавляем связи с метками
    if (!empty($labels)) {
        $stmt = $pdo->prepare("INSERT INTO questionnaire_labels (questionnaire_id, label_id) VALUES (?, ?)");
        foreach ($labels as $label_id) {
            $stmt->execute([$id, $label_id]);
        }
    }
    
    echo json_encode(['success' => true, 'id' => $id, 'question_count' => $question_count]);
} catch (Exception $e) {
    echo json_encode(['success' => false, 'error' => $e->getMessage()]);
}
?>