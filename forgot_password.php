<?php
session_start();

// Если пользователь уже авторизован, перенаправляем на главную
if (isset($_SESSION['user_id'])) {
    header('Location: index.php');
    exit;
}
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Восстановление пароля - Questionarium</title>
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
        
        .forgot-container {
            max-width: 450px;
            width: 100%;
            margin: 0 auto;
        }
        
        .forgot-card {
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
        
        .forgot-header {
            background: linear-gradient(135deg, var(--primary-color), var(--secondary-color));
            color: white;
            padding: 2rem;
            text-align: center;
        }
        
        .forgot-header h2 {
            margin: 0;
            font-weight: 600;
            font-size: 1.8rem;
        }
        
        .forgot-header p {
            margin: 0.5rem 0 0;
            opacity: 0.9;
            font-size: 0.95rem;
        }
        
        .forgot-body {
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
        
        .btn-send {
            background: linear-gradient(135deg, var(--primary-color), var(--secondary-color));
            border: none;
            color: white;
            padding: 0.8rem;
            font-weight: 600;
            width: 100%;
            border-radius: 10px;
            transition: transform 0.2s, box-shadow 0.2s;
        }
        
        .btn-send:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(67, 97, 238, 0.3);
            color: white;
        }
        
        .btn-send:disabled {
            opacity: 0.6;
            transform: none;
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
        
        .alert-info {
            background-color: #d1ecf1;
            color: #0c5460;
        }
        
        .timer {
            font-size: 0.9rem;
            color: #6c757d;
            text-align: center;
            margin-top: 1rem;
        }
        
        .security-note {
            font-size: 0.85rem;
            color: #6c757d;
            text-align: center;
            margin-top: 1rem;
        }
        
        .security-note i {
            color: var(--primary-color);
        }
    </style>
</head>
<body>
    <div class="forgot-container">
        <div class="forgot-card">
            <div class="forgot-header">
                <h2><i class="bi bi-key"></i> Восстановление пароля</h2>
                <p>Мы отправим ссылку для сброса на ваш email</p>
            </div>
            
            <div class="forgot-body">
                <!-- Уведомления будут появляться здесь -->
                <div id="alertContainer"></div>
                
                <form id="forgotForm">
                    <div class="mb-4">
                        <label for="email" class="form-label">
                            <i class="bi bi-envelope"></i> Email
                        </label>
                        <div class="input-group">
                            <span class="input-group-text"><i class="bi bi-envelope"></i></span>
                            <input type="email" class="form-control" id="email" name="email" 
                                   placeholder="example@mail.com" required>
                        </div>
                        <div class="form-text">
                            <i class="bi bi-info-circle"></i> Введите email, указанный при регистрации
                        </div>
                    </div>
                    
                    <button type="submit" class="btn btn-send" id="sendBtn">
                        <i class="bi bi-send"></i> Отправить ссылку
                    </button>
                </form>
                
                <div id="timerContainer" class="timer" style="display: none;">
                    <i class="bi bi-hourglass-split"></i> Повторная отправка через <span id="timer">60</span> секунд
                </div>
                
                <div class="security-note">
                    <i class="bi bi-shield-check"></i>
                    Для безопасности ссылка действительна 1 час
                </div>
                
                <div class="login-link">
                    <p class="mb-0">
                        <i class="bi bi-arrow-left"></i> <a href="login.php">Вернуться к входу</a>
                    </p>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0-alpha1/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        let countdownTimer;
        let secondsLeft = 60;
        
        document.getElementById('forgotForm').addEventListener('submit', async function(e) {
            e.preventDefault();
            
            const email = document.getElementById('email').value;
            const sendBtn = document.getElementById('sendBtn');
            
            // Простейшая валидация email
            if (!email || !email.includes('@') || !email.includes('.')) {
                showAlert('Пожалуйста, введите корректный email', 'danger');
                return;
            }
            
            // Блокируем кнопку
            sendBtn.disabled = true;
            sendBtn.innerHTML = '<span class="spinner-border spinner-border-sm"></span> Отправка...';
            
            try {
                const response = await fetch('send_reset_link.php', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                    },
                    body: JSON.stringify({ email: email })
                });
                
                const data = await response.json();
                
                if (data.status === 'success') {
                    showAlert(data.message, 'success');
                    startTimer();
                } else if (data.status === 'debug') {
                    // Для режима разработки
                    showAlert(data.message + '<br><br>Ссылка для сброса: <a href="' + data.reset_url + '" target="_blank">' + data.reset_url + '</a>', 'info');
                } else {
                    showAlert(data.message, 'danger');
                    sendBtn.disabled = false;
                    sendBtn.innerHTML = '<i class="bi bi-send"></i> Отправить ссылку';
                }
            } catch (error) {
                showAlert('Произошла ошибка при отправке запроса', 'danger');
                sendBtn.disabled = false;
                sendBtn.innerHTML = '<i class="bi bi-send"></i> Отправить ссылку';
            }
        });
        
        function showAlert(message, type) {
            const alertContainer = document.getElementById('alertContainer');
            const alertClass = type === 'success' ? 'alert-success' : 
                              type === 'danger' ? 'alert-danger' : 'alert-info';
            
            alertContainer.innerHTML = `
                <div class="alert ${alertClass} alert-dismissible fade show" role="alert">
                    <i class="bi bi-${type === 'success' ? 'check-circle' : type === 'danger' ? 'exclamation-triangle' : 'info-circle'}"></i>
                    ${message}
                    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                </div>
            `;
            
            // Автоматически скрываем через 10 секунд
            setTimeout(() => {
                const alert = document.querySelector('.alert');
                if (alert) {
                    alert.remove();
                }
            }, 10000);
        }
        
        function startTimer() {
            secondsLeft = 60;
            document.getElementById('timerContainer').style.display = 'block';
            document.getElementById('sendBtn').disabled = true;
            
            countdownTimer = setInterval(() => {
                secondsLeft--;
                document.getElementById('timer').textContent = secondsLeft;
                
                if (secondsLeft <= 0) {
                    clearInterval(countdownTimer);
                    document.getElementById('timerContainer').style.display = 'none';
                    document.getElementById('sendBtn').disabled = false;
                    document.getElementById('sendBtn').innerHTML = '<i class="bi bi-send"></i> Отправить ссылку';
                }
            }, 1000);
        }
        
        // Валидация email в реальном времени
        document.getElementById('email').addEventListener('input', function() {
            const email = this.value;
            const pattern = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
            
            if (pattern.test(email)) {
                this.classList.remove('is-invalid');
                this.classList.add('is-valid');
            } else {
                this.classList.remove('is-valid');
                if (email.length > 0) {
                    this.classList.add('is-invalid');
                }
            }
        });
    </script>
</body>
</html>