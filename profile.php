<?php
session_start();
require_once 'config/database.php';

if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}

$user_id = $_SESSION['user_id'];
$message = '';
$message_type = '';

// Получаем данные пользователя
$stmt = $pdo->prepare("SELECT * FROM users WHERE id = ?");
$stmt->execute([$user_id]);
$user = $stmt->fetch();

// Обработка отправки формы
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    
    if ($action === 'update_profile') {
        $username = trim($_POST['username'] ?? '');
        $email = trim($_POST['email'] ?? '');
        $full_name = trim($_POST['full_name'] ?? '');
        
        // Валидация
        $errors = [];
        
        if (empty($username)) {
            $errors[] = 'Имя пользователя не может быть пустым';
        }
        
        if (empty($email)) {
            $errors[] = 'Email не может быть пустым';
        } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $errors[] = 'Некорректный формат email';
        }
        
        // Проверка уникальности username (исключая текущего пользователя)
        $stmt = $pdo->prepare("SELECT id FROM users WHERE username = ? AND id != ?");
        $stmt->execute([$username, $user_id]);
        if ($stmt->fetch()) {
            $errors[] = 'Это имя пользователя уже занято';
        }
        
        // Проверка уникальности email (исключая текущего пользователя)
        $stmt = $pdo->prepare("SELECT id FROM users WHERE email = ? AND id != ?");
        $stmt->execute([$email, $user_id]);
        if ($stmt->fetch()) {
            $errors[] = 'Этот email уже зарегистрирован';
        }
        
        if (empty($errors)) {
            try {
                $stmt = $pdo->prepare("UPDATE users SET username = ?, email = ?, full_name = ? WHERE id = ?");
                $stmt->execute([$username, $email, $full_name, $user_id]);
                
                // Обновляем сессию
                $_SESSION['username'] = $username;
                
                $message = 'Профиль успешно обновлен';
                $message_type = 'success';
                
                // Обновляем данные пользователя
                $user['username'] = $username;
                $user['email'] = $email;
                $user['full_name'] = $full_name;
                
            } catch (Exception $e) {
                $message = 'Ошибка при обновлении профиля: ' . $e->getMessage();
                $message_type = 'danger';
            }
        } else {
            $message = implode('<br>', $errors);
            $message_type = 'danger';
        }
    }
    
    elseif ($action === 'change_password') {
        $current_password = $_POST['current_password'] ?? '';
        $new_password = $_POST['new_password'] ?? '';
        $confirm_password = $_POST['confirm_password'] ?? '';
        
        $errors = [];
        
        if (empty($current_password)) {
            $errors[] = 'Введите текущий пароль';
        }
        
        if (empty($new_password)) {
            $errors[] = 'Введите новый пароль';
        } elseif (strlen($new_password) < 6) {
            $errors[] = 'Новый пароль должен содержать не менее 6 символов';
        }
        
        if ($new_password !== $confirm_password) {
            $errors[] = 'Пароли не совпадают';
        }
        
        if (empty($errors)) {
            // Проверяем текущий пароль
            if (password_verify($current_password, $user['password_hash'])) {
                try {
                    $new_password_hash = password_hash($new_password, PASSWORD_DEFAULT);
                    $stmt = $pdo->prepare("UPDATE users SET password_hash = ? WHERE id = ?");
                    $stmt->execute([$new_password_hash, $user_id]);
                    
                    $message = 'Пароль успешно изменен';
                    $message_type = 'success';
                    
                } catch (Exception $e) {
                    $message = 'Ошибка при изменении пароля: ' . $e->getMessage();
                    $message_type = 'danger';
                }
            } else {
                $message = 'Неверный текущий пароль';
                $message_type = 'danger';
            }
        } else {
            $message = implode('<br>', $errors);
            $message_type = 'danger';
        }
    }
    
    elseif ($action === 'regenerate_slug') {
        // Генерируем новый публичный слаг
        $new_slug = $user['username'] . '-' . md5(uniqid() . rand(1, 1000));
        $new_slug = substr(preg_replace('/[^a-zA-Z0-9\-]/', '', $new_slug), 0, 50);
        
        try {
            $stmt = $pdo->prepare("UPDATE users SET public_slug = ? WHERE id = ?");
            $stmt->execute([$new_slug, $user_id]);
            
            $_SESSION['public_slug'] = $new_slug;
            $user['public_slug'] = $new_slug;
            
            $message = 'Публичная ссылка обновлена';
            $message_type = 'success';
            
        } catch (Exception $e) {
            $message = 'Ошибка при обновлении ссылки: ' . $e->getMessage();
            $message_type = 'danger';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Профиль пользователя - Questionarium</title>
    <link rel="icon" type="image/png" href="favicon64x64.png">
    <link rel="manifest" href="manifest.json">

    <!-- Bootstrap 5 CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0-alpha1/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Иконки Bootstrap -->
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.8.1/font/bootstrap-icons.css">
    <style>
        :root {
            --primary-color: #4361ee;
            --secondary-color: #3a0ca3;
            --accent-color: #4cc9f0;
            --light-color: #f8f9fa;
            --dark-color: #212529;
        }
        
        body {
            background-color: #f5f7ff;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        }
        
        .header {
            background: linear-gradient(135deg, var(--primary-color), var(--secondary-color));
            color: white;
            padding: 1.5rem;
            border-radius: 15px;
            margin-bottom: 2rem;
            box-shadow: 0 5px 15px rgba(0, 0, 0, 0.1);
        }
        
        .profile-card {
            border: none;
            border-radius: 15px;
            box-shadow: 0 4px 6px rgba(0, 0, 0, 0.05);
            margin-bottom: 20px;
            overflow: hidden;
        }
        
        .profile-card .card-header {
            background: linear-gradient(135deg, var(--primary-color), var(--secondary-color));
            color: white;
            border-bottom: none;
            padding: 1rem 1.5rem;
        }
        
        .profile-card .card-header h5 {
            margin: 0;
            font-weight: 600;
        }
        
        .profile-card .card-body {
            padding: 2rem;
        }
        
        .info-item {
            margin-bottom: 1.5rem;
        }
        
        .info-label {
            font-weight: 600;
            color: var(--primary-color);
            margin-bottom: 0.3rem;
        }
        
        .info-value {
            background-color: #f8f9fa;
            padding: 0.75rem 1rem;
            border-radius: 8px;
            border: 1px solid #e9ecef;
            word-break: break-all;
        }
        
        .public-link {
            background-color: #e9f2ff;
            border-left: 4px solid var(--primary-color);
            padding: 1rem;
            border-radius: 8px;
            margin: 1.5rem 0;
        }
        
        .public-link a {
            color: var(--primary-color);
            text-decoration: none;
            font-weight: 500;
            word-break: break-all;
        }
        
        .public-link a:hover {
            text-decoration: underline;
        }
        
        .btn-regenerate {
            background-color: #ffc107;
            border-color: #ffc107;
            color: #000;
        }
        
        .btn-regenerate:hover {
            background-color: #e0a800;
            border-color: #d39e00;
            color: #000;
        }
        
        .password-requirements {
            font-size: 0.85rem;
            color: #6c757d;
            margin-top: 0.3rem;
        }
        
        .avatar-placeholder {
            width: 100px;
            height: 100px;
            background: linear-gradient(135deg, var(--primary-color), var(--secondary-color));
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0 auto 1.5rem;
            color: white;
            font-size: 2.5rem;
            font-weight: 600;
            box-shadow: 0 4px 10px rgba(0, 0, 0, 0.1);
        }
        
        .stats-card {
            background-color: white;
            border-radius: 10px;
            padding: 1.5rem;
            text-align: center;
            box-shadow: 0 4px 6px rgba(0, 0, 0, 0.05);
            height: 100%;
        }
        
        .stats-number {
            font-size: 2rem;
            font-weight: 700;
            color: var(--primary-color);
        }
        
        .stats-label {
            color: #6c757d;
            font-size: 0.9rem;
        }
        
        .tab-content {
            background-color: white;
            border-radius: 0 0 10px 10px;
            padding: 2rem;
            border: 1px solid #dee2e6;
            border-top: none;
        }
    </style>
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
                    <li class="nav-item">
                        <a class="nav-link" href="admin.php">
                            <i class="bi bi-gear"></i> Управление
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link active" href="profile.php">
                            <i class="bi bi-person"></i> <?php echo htmlspecialchars($_SESSION['username']); ?>
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="logout.php">
                            <i class="bi bi-box-arrow-right"></i> Выход
                        </a>
                    </li>
                </ul>
            </div>
        </div>
    </nav>

    <div class="container mt-4">
        <!-- Заголовок -->
        <div class="header text-center">
            <h1><i class="bi bi-person-circle"></i> Профиль пользователя</h1>
            <p class="lead mb-0">Управление личными данными и настройками</p>
        </div>

        <!-- Уведомления -->
        <?php if ($message): ?>
            <div class="alert alert-<?php echo $message_type; ?> alert-dismissible fade show" role="alert">
                <?php echo $message; ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
            </div>
        <?php endif; ?>

        <!-- Статистика -->
        <div class="row mb-4">
            <div class="col-md-4 mb-3">
                <div class="stats-card">
                    <?php
                    // Получаем количество опросников
                    $stmt = $pdo->prepare("SELECT COUNT(*) FROM questionnaires WHERE user_id = ?");
                    $stmt->execute([$user_id]);
                    $questionnaires_count = $stmt->fetchColumn();
                    ?>
                    <div class="stats-number"><?php echo $questionnaires_count; ?></div>
                    <div class="stats-label">опросников</div>
                </div>
            </div>
            <div class="col-md-4 mb-3">
                <div class="stats-card">
                    <?php
                    // Получаем количество меток
                    $stmt = $pdo->prepare("SELECT COUNT(*) FROM labels WHERE user_id = ?");
                    $stmt->execute([$user_id]);
                    $labels_count = $stmt->fetchColumn();
                    ?>
                    <div class="stats-number"><?php echo $labels_count; ?></div>
                    <div class="stats-label">меток</div>
                </div>
            </div>
            <div class="col-md-4 mb-3">
                <div class="stats-card">
                    <?php
                    // Получаем дату регистрации
                    $created_date = new DateTime($user['created_at']);
                    $now = new DateTime();
                    $days = $created_date->diff($now)->days;
                    ?>
                    <div class="stats-number"><?php echo $days; ?></div>
                    <div class="stats-label">дней с регистрации</div>
                </div>
            </div>
        </div>

        <!-- Навигация по вкладкам -->
        <ul class="nav nav-tabs" id="profileTab" role="tablist">
            <li class="nav-item" role="presentation">
                <button class="nav-link active" id="profile-tab" data-bs-toggle="tab" data-bs-target="#profile" type="button" role="tab">
                    <i class="bi bi-person"></i> Личные данные
                </button>
            </li>
            <li class="nav-item" role="presentation">
                <button class="nav-link" id="security-tab" data-bs-toggle="tab" data-bs-target="#security" type="button" role="tab">
                    <i class="bi bi-shield-lock"></i> Безопасность
                </button>
            </li>
            <li class="nav-item" role="presentation">
                <button class="nav-link" id="public-tab" data-bs-toggle="tab" data-bs-target="#public" type="button" role="tab">
                    <i class="bi bi-globe"></i> Публичный доступ
                </button>
            </li>
        </ul>

        <!-- Содержимое вкладок -->
        <div class="tab-content" id="profileTabContent">
            <!-- Вкладка личных данных -->
            <div class="tab-pane fade show active" id="profile" role="tabpanel">
                <div class="row">
                    <div class="col-md-3 text-center mb-4">
                        <div class="avatar-placeholder">
                            <?php echo strtoupper(substr($user['username'], 0, 1)); ?>
                        </div>
                        <h5><?php echo htmlspecialchars($user['full_name'] ?: $user['username']); ?></h5>
                        <p class="text-muted small"><?php echo htmlspecialchars($user['email']); ?></p>
                        <p class="text-muted small">
                            <i class="bi bi-calendar"></i> Зарегистрирован: <?php echo date('d.m.Y', strtotime($user['created_at'])); ?>
                        </p>
                    </div>
                    <div class="col-md-9">
                        <form method="POST" action="">
                            <input type="hidden" name="action" value="update_profile">
                            
                            <div class="mb-3">
                                <label for="username" class="form-label">Имя пользователя</label>
                                <input type="text" class="form-control" id="username" name="username" 
                                       value="<?php echo htmlspecialchars($user['username']); ?>" required>
                                <div class="form-text">Отображается в системе, должно быть уникальным</div>
                            </div>
                            
                            <div class="mb-3">
                                <label for="email" class="form-label">Email</label>
                                <input type="email" class="form-control" id="email" name="email" 
                                       value="<?php echo htmlspecialchars($user['email']); ?>" required>
                                <div class="form-text">Используется для входа и уведомлений</div>
                            </div>
                            
                            <div class="mb-3">
                                <label for="full_name" class="form-label">Полное имя</label>
                                <input type="text" class="form-control" id="full_name" name="full_name" 
                                       value="<?php echo htmlspecialchars($user['full_name']); ?>">
                                <div class="form-text">Отображается на публичной странице</div>
                            </div>
                            
                            <button type="submit" class="btn btn-primary">
                                <i class="bi bi-save"></i> Сохранить изменения
                            </button>
                        </form>
                    </div>
                </div>
            </div>

            <!-- Вкладка безопасности -->
            <div class="tab-pane fade" id="security" role="tabpanel">
                <div class="row">
                    <div class="col-md-8 offset-md-2">
                        <form method="POST" action="">
                            <input type="hidden" name="action" value="change_password">
                            
                            <div class="mb-3">
                                <label for="current_password" class="form-label">Текущий пароль</label>
                                <input type="password" class="form-control" id="current_password" name="current_password" required>
                            </div>
                            
                            <div class="mb-3">
                                <label for="new_password" class="form-label">Новый пароль</label>
                                <input type="password" class="form-control" id="new_password" name="new_password" required>
                                <div class="password-requirements">
                                    <i class="bi bi-info-circle"></i> Минимум 6 символов
                                </div>
                            </div>
                            
                            <div class="mb-3">
                                <label for="confirm_password" class="form-label">Подтверждение пароля</label>
                                <input type="password" class="form-control" id="confirm_password" name="confirm_password" required>
                            </div>
                            
                            <button type="submit" class="btn btn-warning">
                                <i class="bi bi-key"></i> Изменить пароль
                            </button>
                        </form>
                        
                        <hr class="my-4">
                        
                        <div class="alert alert-info">
                            <h6><i class="bi bi-shield-check"></i> Рекомендации по безопасности</h6>
                            <ul class="mb-0 small">
                                <li>Используйте сложный пароль из букв, цифр и специальных символов</li>
                                <li>Не используйте один пароль на разных сайтах</li>
                                <li>Регулярно меняйте пароль для большей безопасности</li>
                                <li>Никому не сообщайте свой пароль</li>
                            </ul>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Вкладка публичного доступа -->
            <div class="tab-pane fade" id="public" role="tabpanel">
                <div class="row">
                    <div class="col-md-8 offset-md-2">
                        <div class="public-link">
                            <h6><i class="bi bi-link-45deg"></i> Ваша публичная ссылка:</h6>
                            <a href="public.php?user=<?php echo $user['public_slug']; ?>" target="_blank">
                                <?php echo $_SERVER['HTTP_HOST']; ?>/public.php?user=<?php echo $user['public_slug']; ?>
                            </a>
                            <div class="mt-2">
                                <button class="btn btn-sm btn-outline-primary" onclick="copyPublicLink()">
                                    <i class="bi bi-files"></i> Копировать ссылку
                                </button>
                            </div>
                        </div>
                        
                        <div class="alert alert-info">
                            <h6><i class="bi bi-info-circle"></i> Что это такое?</h6>
                            <p>По этой ссылке любой пользователь сможет просмотреть ваши опросники без необходимости входа в систему. Ученики смогут:</p>
                            <ul>
                                <li>Видеть список всех ваших опросников</li>
                                <li>Фильтровать опросники по меткам</li>
                                <li>Просматривать вопросы внутри опросников</li>
                            </ul>
                            <p class="mb-0"><strong>Важно:</strong> Редактирование опросников по этой ссылке невозможно - только просмотр.</p>
                        </div>
                        
                        <form method="POST" action="" class="mt-3">
                            <input type="hidden" name="action" value="regenerate_slug">
                            <button type="submit" class="btn btn-regenerate" onclick="return confirm('При генерации новой ссылки старая перестанет работать. Продолжить?')">
                                <i class="bi bi-arrow-repeat"></i> Сгенерировать новую ссылку
                            </button>
                        </form>
                        
                        <hr class="my-4">
                        
                        <h6><i class="bi bi-share"></i> Поделиться ссылкой</h6>
                        <div class="d-flex gap-2">
                            <a href="https://t.me/share/url?url=<?php echo urlencode('http://' . $_SERVER['HTTP_HOST'] . '/public.php?user=' . $user['public_slug']); ?>&text=Мои опросники" 
                               target="_blank" class="btn btn-outline-primary">
                                <i class="bi bi-telegram"></i> Telegram
                            </a>
                            <a href="https://wa.me/?text=<?php echo urlencode('Мои опросники: http://' . $_SERVER['HTTP_HOST'] . '/public.php?user=' . $user['public_slug']); ?>" 
                               target="_blank" class="btn btn-outline-success">
                                <i class="bi bi-whatsapp"></i> WhatsApp
                            </a>
                            <a href="mailto:?subject=Мои опросники&body=Ссылка на мои опросники: <?php echo urlencode('http://' . $_SERVER['HTTP_HOST'] . '/public.php?user=' . $user['public_slug']); ?>" 
                               class="btn btn-outline-secondary">
                                <i class="bi bi-envelope"></i> Email
                            </a>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        
        <!-- Дополнительная информация -->
        <div class="row mt-4">
            <div class="col-12">
                <div class="card bg-light">
                    <div class="card-body">
                        <h6><i class="bi bi-question-circle"></i> Часто задаваемые вопросы</h6>
                        <div class="accordion" id="faqAccordion">
                            <div class="accordion-item">
                                <h2 class="accordion-header">
                                    <button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#faq1">
                                        Как изменить email?
                                    </button>
                                </h2>
                                <div id="faq1" class="accordion-collapse collapse" data-bs-parent="#faqAccordion">
                                    <div class="accordion-body">
                                        Вы можете изменить email на вкладке "Личные данные". После изменения email будет использоваться для входа в систему.
                                    </div>
                                </div>
                            </div>
                            <div class="accordion-item">
                                <h2 class="accordion-header">
                                    <button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#faq2">
                                        Безопасно ли использовать публичную ссылку?
                                    </button>
                                </h2>
                                <div id="faq2" class="accordion-collapse collapse" data-bs-parent="#faqAccordion">
                                    <div class="accordion-body">
                                        Да, публичная ссылка позволяет только просматривать опросники. Редактирование, добавление и удаление опросников по ней невозможно. Если ссылка попала к нежелательным лицам, вы можете сгенерировать новую.
                                    </div>
                                </div>
                            </div>
                            <div class="accordion-item">
                                <h2 class="accordion-header">
                                    <button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#faq3">
                                        Что делать, если я забыл пароль?
                                    </button>
                                </h2>
                                <div id="faq3" class="accordion-collapse collapse" data-bs-parent="#faqAccordion">
                                    <div class="accordion-body">
                                        На странице входа есть ссылка "Забыли пароль?". Функция восстановления пароля находится в разработке. Временно обратитесь к администратору системы.
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0-alpha1/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Копирование публичной ссылки
        function copyPublicLink() {
            const link = document.querySelector('.public-link a').href;
            navigator.clipboard.writeText(link).then(() => {
                showAlert('Ссылка скопирована в буфер обмена', 'success');
            }).catch(err => {
                showAlert('Ошибка при копировании', 'danger');
            });
        }
        
        // Валидация паролей
        document.getElementById('confirm_password')?.addEventListener('input', function() {
            const password = document.getElementById('new_password').value;
            const confirm = this.value;
            
            if (password !== confirm) {
                this.setCustomValidity('Пароли не совпадают');
                this.classList.add('is-invalid');
            } else {
                this.setCustomValidity('');
                this.classList.remove('is-invalid');
                this.classList.add('is-valid');
            }
        });
        
        document.getElementById('new_password')?.addEventListener('input', function() {
            if (this.value.length > 0 && this.value.length < 6) {
                this.setCustomValidity('Минимальная длина 6 символов');
                this.classList.add('is-invalid');
            } else {
                this.setCustomValidity('');
                this.classList.remove('is-invalid');
                this.classList.add('is-valid');
            }
        });
        
        // Показать уведомление
        function showAlert(message, type) {
            const alertHTML = `
                <div class="alert alert-${type} alert-dismissible fade show position-fixed top-0 end-0 m-3" role="alert" style="z-index: 9999; max-width: 350px;">
                    <strong>${type === 'success' ? '✓' : '✗'}</strong> ${message}
                    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                </div>
            `;
            
            document.body.insertAdjacentHTML('beforeend', alertHTML);
            
            setTimeout(() => {
                const alert = document.querySelector('.alert-dismissible');
                if (alert) {
                    alert.remove();
                }
            }, 3000);
        }
        
        // Подтверждение смены ссылки
        document.querySelector('form[action*="regenerate_slug"]')?.addEventListener('submit', function(e) {
            if (!confirm('При генерации новой ссылки старая перестанет работать. Продолжить?')) {
                e.preventDefault();
            }
        });
    </script>
</body>
</html>