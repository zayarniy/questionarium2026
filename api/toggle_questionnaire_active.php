<?php
session_start();
require_once '../config/database.php';

header('Content-Type: application/json');

if (!isset($_SESSION['user_id'])) {
    echo json_encode(['success' => false, 'error' => 'Не авторизован']);
    exit;
}

$user_id = $_SESSION['user_id'];
$id = $_POST['id'] ?? 0;
$is_active = isset($_POST['is_active']) ? (int)$_POST['is_active'] : 0;

if (!$id) {
    echo json_encode(['success' => false, 'error' => 'ID опросника не указан']);
    exit;
}

try {
    $stmt = $pdo->prepare("UPDATE questionnaires SET is_active = ? WHERE id = ? AND user_id = ?");
    $stmt->execute([$is_active, $id, $user_id]);
    
    if ($stmt->rowCount() > 0) {
        echo json_encode(['success' => true]);
    } else {
        echo json_encode(['success' => false, 'error' => 'Опросник не найден']);
    }
} catch (Exception $e) {
    echo json_encode(['success' => false, 'error' => $e->getMessage()]);
}
?>