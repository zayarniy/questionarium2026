<?php
session_start();
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Сброс пароля - Questionarium</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0-alpha1/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.8.1/font/bootstrap-icons.css">
</head>
<body class="bg-light">
    <div class="container">
        <div class="row justify-content-center mt-5">
            <div class="col-md-6 col-lg-4">
                <div class="card shadow">
                    <div class="card-header bg-primary text-white text-center">
                        <h4><i class="bi bi-key"></i> Сброс пароля</h4>
                    </div>
                    <div class="card-body">
                        <div class="alert alert-warning">
                            <i class="bi bi-exclamation-triangle"></i>
                            Функция сброса пароля временно недоступна.
                        </div>
                        
                        <form>
                            <div class="mb-3">
                                <label class="form-label">Новый пароль</label>
                                <input type="password" class="form-control" disabled>
                            </div>
                            <div class="mb-3">
                                <label class="form-label">Подтверждение пароля</label>
                                <input type="password" class="form-control" disabled>
                            </div>
                            <div class="d-grid">
                                <button type="submit" class="btn btn-primary" disabled>
                                    <i class="bi bi-check-circle"></i> Сохранить пароль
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