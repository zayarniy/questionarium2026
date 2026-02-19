<?php
session_start();
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Восстановление пароля - Questionarium</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0-alpha1/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.8.1/font/bootstrap-icons.css">
</head>
<body class="bg-light">
    <div class="container">
        <div class="row justify-content-center mt-5">
            <div class="col-md-6 col-lg-4">
                <div class="card shadow">
                    <div class="card-header bg-primary text-white text-center">
                        <h4><i class="bi bi-envelope"></i> Восстановление пароля</h4>
                    </div>
                    <div class="card-body">
                        <div class="alert alert-info">
                            <i class="bi bi-info-circle"></i>
                            Функция восстановления пароля находится в разработке.
                        </div>
                        
                        <form>
                            <div class="mb-3">
                                <label class="form-label">Email</label>
                                <input type="email" class="form-control" placeholder="Введите ваш email">
                            </div>
                            <div class="d-grid">
                                <button type="submit" class="btn btn-primary" disabled>
                                    <i class="bi bi-send"></i> Отправить ссылку
                                </button>
                            </div>
                        </form>
                        
                        <hr>
                        <div class="text-center">
                            <a href="login.php" class="text-decoration-none">Вернуться к входу</a>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</body>
</html>