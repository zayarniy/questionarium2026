<?php
session_start();
require_once 'config/database.php';

// Получаем публичные опросники (если нужно показать какие-то общие)
$stmt = $pdo->query("SELECT q.*, u.username, u.public_slug 
                     FROM questionnaires q 
                     JOIN users u ON q.user_id = u.id 
                     ORDER BY q.created_at DESC 
                     LIMIT 10");
$public_questionnaires = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Questionarium - Система управления вопросами</title>
    <link rel="icon" type="image/png" href="favicon64x64.png">
    <link rel="manifest" href="manifest.json">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0-alpha1/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.8.1/font/bootstrap-icons.css">
    <link href="css/style.css" rel="stylesheet">
</head>
<body>
    <!-- Навигация -->
    <nav class="navbar navbar-expand-lg navbar-dark bg-primary">
        <div class="container">
            <a class="navbar-brand" href="index.php">
                <i class="bi bi-question-circle"></i> Questionarium
            </a>
            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav">
                <span class="navbar-toggler-icon"></span>
            </button>
            <div class="collapse navbar-collapse" id="navbarNav">
                <ul class="navbar-nav ms-auto">
                    <?php if (isset($_SESSION['user_id'])): ?>
                        <li class="nav-item">
                            <a class="nav-link" href="admin.php">
                                <i class="bi bi-gear"></i> Управление
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="profile.php">
                                <i class="bi bi-person"></i> <?php echo htmlspecialchars($_SESSION['username']); ?>
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="logout.php">
                                <i class="bi bi-box-arrow-right"></i> Выход
                            </a>
                        </li>
                    <?php else: ?>
                        <li class="nav-item">
                            <a class="nav-link" href="login.php">
                                <i class="bi bi-box-arrow-in-right"></i> Вход
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="register.php">
                                <i class="bi bi-person-plus"></i> Регистрация
                            </a>
                        </li>
                    <?php endif; ?>
                </ul>
            </div>
        </div>
    </nav>

    <!-- Основной контент (ваш существующий HTML код) -->
    <div class="container mt-4">
        <!-- Здесь вставьте ваш существующий HTML код с небольшими изменениями -->
        <!-- Добавьте кнопку для перехода к публичной странице пользователя если есть сессия -->
        
        <?php if (isset($_SESSION['user_id'])): ?>
        <div class="row mb-3">
            <div class="col-12">
                <div class="alert alert-info">
                    <i class="bi bi-share"></i> 
                    Ваша публичная ссылка: 
                    <a href="public.php?user=<?php echo $_SESSION['public_slug']; ?>" target="_blank">
                        <?php echo $_SERVER['HTTP_HOST']; ?>/public.php?user=<?php echo $_SESSION['public_slug']; ?>
                    </a>
                </div>
            </div>
        </div>
        <?php endif; ?>
        
        <!-- Остальной ваш HTML код -->
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0-alpha1/dist/js/bootstrap.bundle.min.js"></script>
    <script src="js/script.js"></script>
</body>
</html>