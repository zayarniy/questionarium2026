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
$color = $_POST['color'] ?? '#4361ee';

try {
    if ($id) {
        $stmt = $pdo->prepare("UPDATE labels SET name = ?, color = ? WHERE id = ? AND user_id = ?");
        $stmt->execute([$name, $color, $id, $user_id]);
    } else {
        $stmt = $pdo->prepare("INSERT INTO labels (user_id, name, color) VALUES (?, ?, ?)");
        $stmt->execute([$user_id, $name, $color]);
        $id = $pdo->lastInsertId();
    }
    
    echo json_encode(['success' => true, 'id' => $id]);
} catch (Exception $e) {
    echo json_encode(['success' => false, 'error' => $e->getMessage()]);
}
?>