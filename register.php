<?php
session_start();

// Если пользователь уже авторизован, перенаправляем на главную
/*
if (isset($_SESSION['user_id'])) {
    header('Location: index.php');
    exit;
}*/

require_once 'config/database.php';

$error = '';
$success = '';
$username = '';
$email = '';
$full_name = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $full_name = trim($_POST['full_name'] ?? '');
    $password = $_POST['password'] ?? '';
    $confirm_password = $_POST['confirm_password'] ?? '';
    
    // Валидация
    $errors = [];
    
    // Проверка имени пользователя
    if (empty($username)) {
        $errors[] = 'Имя пользователя не может быть пустым';
    } elseif (strlen($username) < 3) {
        $errors[] = 'Имя пользователя должно содержать не менее 3 символов';
    } elseif (!preg_match('/^[a-zA-Z0-9_]+$/', $username)) {
        $errors[] = 'Имя пользователя может содержать только буквы латинского алфавита, цифры и символ подчеркивания';
    }
    
    // Проверка email
    if (empty($email)) {
        $errors[] = 'Email не может быть пустым';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors[] = 'Некорректный формат email';
    }
    
    // Проверка пароля
    if (empty($password)) {
        $errors[] = 'Пароль не может быть пустым';
    } elseif (strlen($password) < 6) {
        $errors[] = 'Пароль должен содержать не менее 6 символов';
    }
    
    // Проверка совпадения паролей
    if ($password !== $confirm_password) {
        $errors[] = 'Пароли не совпадают';
    }
    
    // Если нет ошибок валидации, проверяем уникальность в БД
    if (empty($errors)) {
        try {
            // Проверка уникальности username
            $stmt = $pdo->prepare("SELECT id FROM users WHERE username = ?");
            $stmt->execute([$username]);
            if ($stmt->fetch()) {
                $errors[] = 'Это имя пользователя уже занято';
            }
            
            // Проверка уникальности email
            $stmt = $pdo->prepare("SELECT id FROM users WHERE email = ?");
            $stmt->execute([$email]);
            if ($stmt->fetch()) {
                $errors[] = 'Этот email уже зарегистрирован';
            }
            
            // Если все проверки пройдены, создаем пользователя
            if (empty($errors)) {
                // Хешируем пароль
                $password_hash = password_hash($password, PASSWORD_DEFAULT);
                
                // Генерируем уникальный публичный слаг
                $public_slug = $username . '-' . md5(uniqid() . rand(1, 1000));
                $public_slug = substr(preg_replace('/[^a-zA-Z0-9\-]/', '', $public_slug), 0, 50);
                
                // Вставляем пользователя
                $stmt = $pdo->prepare("
                    INSERT INTO users (username, email, password_hash, full_name, public_slug) 
                    VALUES (?, ?, ?, ?, ?)
                ");
                $stmt->execute([$username, $email, $password_hash, $full_name, $public_slug]);
                
                $success = 'Регистрация прошла успешно! Теперь вы можете войти в систему.';
                
                // Очищаем поля формы
                $username = '';
                $email = '';
                $full_name = '';
            }
        } catch (Exception $e) {
            $errors[] = 'Ошибка базы данных: ' . $e->getMessage();
        }
    }
    
    // Формируем сообщение об ошибке
    if (!empty($errors)) {
        $error = implode('<br>', $errors);
    }
}
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Регистрация - Questionarium</title>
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
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 20px;
        }
        
        .register-container {
            max-width: 500px;
            width: 100%;
            margin: 0 auto;
        }
        
        .register-card {
            background: white;
            border-radius: 20px;
            box-shadow: 0 20px 40px rgba(0, 0, 0, 0.1);
            overflow: hidden;
            animation: slideUp 0.5s ease-out;
        }
        
        @keyframes slideUp {
            from {
                opacity: 0;
                transform: translateY(20px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }
        
        .register-header {
            background: linear-gradient(135deg, var(--primary-color), var(--secondary-color));
            color: white;
            padding: 2rem;
            text-align: center;
        }
        
        .register-header h2 {
            margin: 0;
            font-weight: 600;
            font-size: 1.8rem;
        }
        
        .register-header p {
            margin: 0.5rem 0 0;
            opacity: 0.9;
            font-size: 0.95rem;
        }
        
        .register-body {
            padding: 2rem;
        }
        
        .form-label {
            font-weight: 500;
            color: #495057;
            margin-bottom: 0.3rem;
        }
        
        .input-group-text {
            background-color: #f8f9fa;
            border-right: none;
            color: var(--primary-color);
        }
        
        .form-control {
            border-left: none;
            padding: 0.6rem 0.75rem;
        }
        
        .form-control:focus {
            border-color: #ced4da;
            box-shadow: none;
            border-left: none;
        }
        
        .input-group:focus-within {
            box-shadow: 0 0 0 0.2rem rgba(67, 97, 238, 0.25);
            border-radius: 0.375rem;
        }
        
        .input-group:focus-within .input-group-text {
            border-color: #86b7fe;
        }
        
        .password-requirements {
            background-color: #f8f9fa;
            border-radius: 8px;
            padding: 1rem;
            margin: 1rem 0;
            font-size: 0.9rem;
        }
        
        .requirement-item {
            margin-bottom: 0.5rem;
            color: #6c757d;
        }
        
        .requirement-item i {
            margin-right: 0.5rem;
            font-size: 0.8rem;
        }
        
        .requirement-item.valid {
            color: #28a745;
        }
        
        .requirement-item.invalid {
            color: #dc3545;
        }
        
        .btn-register {
            background: linear-gradient(135deg, var(--primary-color), var(--secondary-color));
            border: none;
            color: white;
            padding: 0.8rem;
            font-weight: 600;
            width: 100%;
            border-radius: 10px;
            transition: transform 0.2s, box-shadow 0.2s;
        }
        
        .btn-register:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(67, 97, 238, 0.3);
            color: white;
        }
        
        .btn-register:active {
            transform: translateY(0);
        }
        
        .login-link {
            text-align: center;
            margin-top: 1.5rem;
            padding-top: 1.5rem;
            border-top: 1px solid #dee2e6;
        }
        
        .login-link a {
            color: var(--primary-color);
            text-decoration: none;
            font-weight: 500;
        }
        
        .login-link a:hover {
            text-decoration: underline;
        }
        
        .alert {
            border-radius: 10px;
            border: none;
            padding: 1rem;
            margin-bottom: 1.5rem;
        }
        
        .alert-success {
            background-color: #d4edda;
            color: #155724;
        }
        
        .alert-danger {
            background-color: #f8d7da;
            color: #721c24;
        }
        
        .terms {
            font-size: 0.85rem;
            color: #6c757d;
            text-align: center;
            margin-top: 1rem;
        }
        
        .terms a {
            color: var(--primary-color);
            text-decoration: none;
        }
        
        .terms a:hover {
            text-decoration: underline;
        }
        
        .floating-label {
            position: relative;
            margin-bottom: 1rem;
        }
        
        .validation-icon {
            position: absolute;
            right: 10px;
            top: 50%;
            transform: translateY(-50%);
            z-index: 10;
        }
    </style>
</head>
<body>
    <div class="register-container">
        <div class="register-card">
            <div class="register-header">
                <h2><i class="bi bi-person-plus"></i> Регистрация</h2>
                <p>Создайте аккаунт для доступа к системе</p>
            </div>
            
            <div class="register-body">
                <!-- Уведомления -->
                <?php if ($error): ?>
                    <div class="alert alert-danger alert-dismissible fade show" role="alert">
                        <i class="bi bi-exclamation-triangle"></i>
                        <?php echo $error; ?>
                        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                    </div>
                <?php endif; ?>
                
                <?php if ($success): ?>
                    <div class="alert alert-success alert-dismissible fade show" role="alert">
                        <i class="bi bi-check-circle"></i>
                        <?php echo $success; ?>
                        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                    </div>
                    <div class="text-center mt-3">
                        <a href="login.php" class="btn btn-primary">
                            <i class="bi bi-box-arrow-in-right"></i> Перейти к входу
                        </a>
                    </div>
                <?php else: ?>
                    <!-- Форма регистрации -->
                    <form method="POST" action="" id="registerForm">
                        <div class="mb-3">
                            <label for="username" class="form-label">
                                <i class="bi bi-person"></i> Имя пользователя
                            </label>
                            <div class="input-group">
                                <span class="input-group-text"><i class="bi bi-at"></i></span>
                                <input type="text" class="form-control" id="username" name="username" 
                                       value="<?php echo htmlspecialchars($username); ?>" 
                                       placeholder="john_doe" required 
                                       pattern="[a-zA-Z0-9_]+" 
                                       title="Только латинские буквы, цифры и символ подчеркивания"
                                       minlength="3">
                            </div>
                            <div class="form-text">
                                <i class="bi bi-info-circle"></i> Минимум 3 символа. Допустимы: a-z, 0-9, _
                            </div>
                        </div>
                        
                        <div class="mb-3">
                            <label for="email" class="form-label">
                                <i class="bi bi-envelope"></i> Email
                            </label>
                            <div class="input-group">
                                <span class="input-group-text"><i class="bi bi-envelope"></i></span>
                                <input type="email" class="form-control" id="email" name="email" 
                                       value="<?php echo htmlspecialchars($email); ?>" 
                                       placeholder="example@mail.com" required>
                            </div>
                            <div class="form-text">
                                <i class="bi bi-info-circle"></i> Используется для входа и уведомлений
                            </div>
                        </div>
                        
                        <div class="mb-3">
                            <label for="full_name" class="form-label">
                                <i class="bi bi-card-text"></i> Полное имя (необязательно)
                            </label>
                            <div class="input-group">
                                <span class="input-group-text"><i class="bi bi-person-badge"></i></span>
                                <input type="text" class="form-control" id="full_name" name="full_name" 
                                       value="<?php echo htmlspecialchars($full_name); ?>" 
                                       placeholder="Иван Петров">
                            </div>
                            <div class="form-text">
                                <i class="bi bi-info-circle"></i> Будет отображаться на публичной странице
                            </div>
                        </div>
                        
                        <div class="mb-3">
                            <label for="password" class="form-label">
                                <i class="bi bi-lock"></i> Пароль
                            </label>
                            <div class="input-group">
                                <span class="input-group-text"><i class="bi bi-key"></i></span>
                                <input type="password" class="form-control" id="password" name="password" 
                                       placeholder="••••••••" required minlength="6">
                                <button class="btn btn-outline-secondary" type="button" id="togglePassword">
                                    <i class="bi bi-eye"></i>
                                </button>
                            </div>
                        </div>
                        
                        <div class="mb-3">
                            <label for="confirm_password" class="form-label">
                                <i class="bi bi-lock"></i> Подтверждение пароля
                            </label>
                            <div class="input-group">
                                <span class="input-group-text"><i class="bi bi-key"></i></span>
                                <input type="password" class="form-control" id="confirm_password" 
                                       name="confirm_password" placeholder="••••••••" required>
                                <button class="btn btn-outline-secondary" type="button" id="toggleConfirmPassword">
                                    <i class="bi bi-eye"></i>
                                </button>
                            </div>
                        </div>
                        
                        <!-- Требования к паролю -->
                        <div class="password-requirements">
                            <div class="requirement-item" id="req-length">
                                <i class="bi bi-x-circle"></i> Не менее 6 символов
                            </div>
                            <div class="requirement-item" id="req-number">
                                <i class="bi bi-x-circle"></i> Хотя бы одна цифра
                            </div>
                            <div class="requirement-item" id="req-lowercase">
                                <i class="bi bi-x-circle"></i> Хотя бы одна строчная буква
                            </div>
                            <div class="requirement-item" id="req-uppercase">
                                <i class="bi bi-x-circle"></i> Хотя бы одна заглавная буква
                            </div>
                            <div class="requirement-item" id="req-match">
                                <i class="bi bi-x-circle"></i> Пароли совпадают
                            </div>
                        </div>
                        
                        <!-- Согласие с условиями -->
                        <div class="mb-3 form-check">
                            <input type="checkbox" class="form-check-input" id="terms" required>
                            <label class="form-check-label" for="terms">
                                Я соглашаюсь с <a href="#" data-bs-toggle="modal" data-bs-target="#termsModal">условиями использования</a>
                            </label>
                        </div>
                        
                        <button type="submit" class="btn btn-register">
                            <i class="bi bi-person-plus"></i> Зарегистрироваться
                        </button>
                    </form>
                    
                    <div class="login-link">
                        <p class="mb-0">
                            Уже есть аккаунт? <a href="login.php">Войдите</a>
                        </p>
                    </div>
                    
                    <div class="terms">
                        <i class="bi bi-shield-check"></i>
                        Ваши данные защищены и не передаются третьим лицам
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <!-- Модальное окно с условиями использования -->
    <div class="modal fade" id="termsModal" tabindex="-1">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Условия использования</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <h6>1. Общие положения</h6>
                    <p>Регистрируясь в системе, вы соглашаетесь с условиями использования сервиса.</p>
                    
                    <h6>2. Обязательства пользователя</h6>
                    <ul>
                        <li>Предоставлять достоверную информацию</li>
                        <li>Не передавать доступ к аккаунту третьим лицам</li>
                        <li>Не использовать сервис для противоправных действий</li>
                    </ul>
                    
                    <h6>3. Конфиденциальность</h6>
                    <p>Мы гарантируем защиту ваших персональных данных. Информация не передается третьим лицам.</p>
                    
                    <h6>4. Публичный доступ</h6>
                    <p>Созданные вами опросники могут быть доступны по публичной ссылке для просмотра. Вы можете в любой момент сменить ссылку в профиле.</p>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-primary" data-bs-dismiss="modal">Закрыть</button>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0-alpha1/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            const password = document.getElementById('password');
            const confirmPassword = document.getElementById('confirm_password');
            
            // Функция проверки пароля
            function checkPasswordStrength() {
                const value = password.value;
                
                // Проверка длины
                const reqLength = document.getElementById('req-length');
                if (value.length >= 6) {
                    reqLength.innerHTML = '<i class="bi bi-check-circle text-success"></i> Не менее 6 символов';
                    reqLength.classList.add('valid');
                } else {
                    reqLength.innerHTML = '<i class="bi bi-x-circle text-danger"></i> Не менее 6 символов';
                    reqLength.classList.remove('valid');
                }
                
                // Проверка наличия цифр
                const reqNumber = document.getElementById('req-number');
                if (/\d/.test(value)) {
                    reqNumber.innerHTML = '<i class="bi bi-check-circle text-success"></i> Хотя бы одна цифра';
                    reqNumber.classList.add('valid');
                } else {
                    reqNumber.innerHTML = '<i class="bi bi-x-circle text-danger"></i> Хотя бы одна цифра';
                    reqNumber.classList.remove('valid');
                }
                
                // Проверка строчных букв
                const reqLowercase = document.getElementById('req-lowercase');
                if (/[a-z]/.test(value)) {
                    reqLowercase.innerHTML = '<i class="bi bi-check-circle text-success"></i> Хотя бы одна строчная буква';
                    reqLowercase.classList.add('valid');
                } else {
                    reqLowercase.innerHTML = '<i class="bi bi-x-circle text-danger"></i> Хотя бы одна строчная буква';
                    reqLowercase.classList.remove('valid');
                }
                
                // Проверка заглавных букв
                const reqUppercase = document.getElementById('req-uppercase');
                if (/[A-Z]/.test(value)) {
                    reqUppercase.innerHTML = '<i class="bi bi-check-circle text-success"></i> Хотя бы одна заглавная буква';
                    reqUppercase.classList.add('valid');
                } else {
                    reqUppercase.innerHTML = '<i class="bi bi-x-circle text-danger"></i> Хотя бы одна заглавная буква';
                    reqUppercase.classList.remove('valid');
                }
            }
            
            // Функция проверки совпадения паролей
            function checkPasswordMatch() {
                const reqMatch = document.getElementById('req-match');
                if (password.value && confirmPassword.value && password.value === confirmPassword.value) {
                    reqMatch.innerHTML = '<i class="bi bi-check-circle text-success"></i> Пароли совпадают';
                    reqMatch.classList.add('valid');
                    confirmPassword.classList.remove('is-invalid');
                    confirmPassword.classList.add('is-valid');
                } else if (confirmPassword.value) {
                    reqMatch.innerHTML = '<i class="bi bi-x-circle text-danger"></i> Пароли совпадают';
                    reqMatch.classList.remove('valid');
                    confirmPassword.classList.remove('is-valid');
                    confirmPassword.classList.add('is-invalid');
                } else {
                    reqMatch.innerHTML = '<i class="bi bi-x-circle"></i> Пароли совпадают';
                    reqMatch.classList.remove('valid');
                    confirmPassword.classList.remove('is-valid', 'is-invalid');
                }
            }
            
            // Слушатели событий
            password.addEventListener('input', function() {
                checkPasswordStrength();
                checkPasswordMatch();
            });
            
            confirmPassword.addEventListener('input', checkPasswordMatch);
            
            // Показать/скрыть пароль
            document.getElementById('togglePassword').addEventListener('click', function() {
                const type = password.getAttribute('type') === 'password' ? 'text' : 'password';
                password.setAttribute('type', type);
                this.querySelector('i').classList.toggle('bi-eye');
                this.querySelector('i').classList.toggle('bi-eye-slash');
            });
            
            document.getElementById('toggleConfirmPassword').addEventListener('click', function() {
                const type = confirmPassword.getAttribute('type') === 'password' ? 'text' : 'password';
                confirmPassword.setAttribute('type', type);
                this.querySelector('i').classList.toggle('bi-eye');
                this.querySelector('i').classList.toggle('bi-eye-slash');
            });
            
            // Валидация формы перед отправкой
            document.getElementById('registerForm').addEventListener('submit', function(e) {
                if (password.value !== confirmPassword.value) {
                    e.preventDefault();
                    alert('Пароли не совпадают!');
                }
                
                if (password.value.length < 6) {
                    e.preventDefault();
                    alert('Пароль должен содержать не менее 6 символов!');
                }
            });
            
            // Валидация username в реальном времени
            document.getElementById('username').addEventListener('input', function() {
                const value = this.value;
                const pattern = /^[a-zA-Z0-9_]+$/;
                
                if (value.length >= 3 && pattern.test(value)) {
                    this.classList.remove('is-invalid');
                    this.classList.add('is-valid');
                } else {
                    this.classList.remove('is-valid');
                    this.classList.add('is-invalid');
                }
            });
            
            // Валидация email в реальном времени
            document.getElementById('email').addEventListener('input', function() {
                const value = this.value;
                const pattern = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
                
                if (pattern.test(value)) {
                    this.classList.remove('is-invalid');
                    this.classList.add('is-valid');
                } else {
                    this.classList.remove('is-valid');
                    this.classList.add('is-invalid');
                }
            });
        });
    </script>
</body>
</html>