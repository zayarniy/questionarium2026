<?php
session_start();
require_once '../config/database.php';

header('Content-Type: application/json');

if (!isset($_SESSION['user_id'])) {
    echo json_encode(['success' => false, 'error' => 'Не авторизован']);
    exit;
}

$user_id = $_SESSION['user_id'];
$id = $_GET['id'] ?? 0;

if (!$id) {
    echo json_encode(['success' => false, 'error' => 'ID не указан']);
    exit;
}

try {
    // Получаем опросник
    $stmt = $pdo->prepare("SELECT * FROM questionnaires WHERE id = ? AND user_id = ?");
    $stmt->execute([$id, $user_id]);
    $questionnaire = $stmt->fetch();
    
    if (!$questionnaire) {
        echo json_encode(['success' => false, 'error' => 'Опросник не найден']);
        exit;
    }
    
    // Получаем метки опросника
    $stmt = $pdo->prepare("
        SELECT l.id FROM labels l 
        JOIN questionnaire_labels ql ON l.id = ql.label_id 
        WHERE ql.questionnaire_id = ?
    ");
    $stmt->execute([$id]);
    $labels = $stmt->fetchAll(PDO::FETCH_COLUMN);
    
    $questionnaire['labels'] = $labels;
    
    echo json_encode(['success' => true, 'questionnaire' => $questionnaire]);
} catch (Exception $e) {
    echo json_encode(['success' => false, 'error' => $e->getMessage()]);
}
?>