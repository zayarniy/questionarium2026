<?php
session_start();
require_once '../config/database.php';

header('Content-Type: application/json');

if (!isset($_SESSION['user_id'])) {
    echo json_encode(['success' => false, 'error' => 'Не авторизован']);
    exit;
}

$user_id = $_SESSION['user_id'];

try {
    // Генерируем новый уникальный слаг
    do {
        $slug = 'user-' . bin2hex(random_bytes(8));
        $stmt = $pdo->prepare("SELECT id FROM users WHERE public_slug = ?");
        $stmt->execute([$slug]);
    } while ($stmt->fetch());
    
    // Обновляем слаг пользователя
    $stmt = $pdo->prepare("UPDATE users SET public_slug = ? WHERE id = ?");
    $stmt->execute([$slug, $user_id]);
    
    $_SESSION['public_slug'] = $slug;
    
    echo json_encode(['success' => true, 'slug' => $slug]);
} catch (Exception $e) {
    echo json_encode(['success' => false, 'error' => $e->getMessage()]);
}
?>