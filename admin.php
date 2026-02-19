<?php
session_start();
require_once 'config/database.php';

if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}

$user_id = $_SESSION['user_id'];

// Получаем опросники пользователя
$stmt = $pdo->prepare("SELECT * FROM questionnaires WHERE user_id = ? ORDER BY created_at DESC");
$stmt->execute([$user_id]);
$questionnaires = $stmt->fetchAll();

// Получаем метки пользователя
$stmt = $pdo->prepare("SELECT * FROM labels WHERE user_id = ? ORDER BY name");
$stmt->execute([$user_id]);
$labels = $stmt->fetchAll();

// Получаем связи опросников с метками
$questionnaire_labels = [];
foreach ($questionnaires as $q) {
    $stmt = $pdo->prepare("
        SELECT l.* FROM labels l 
        JOIN questionnaire_labels ql ON l.id = ql.label_id 
        WHERE ql.questionnaire_id = ?
    ");
    $stmt->execute([$q['id']]);
    $questionnaire_labels[$q['id']] = $stmt->fetchAll();
}
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Управление - Questionarium</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0-alpha1/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.8.1/font/bootstrap-icons.css">
    <link href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css" rel="stylesheet" />
    <style>
        .label-badge {
            display: inline-block;
            padding: 0.35em 0.65em;
            font-size: 0.75em;
            font-weight: 700;
            line-height: 1;
            color: #fff;
            text-align: center;
            white-space: nowrap;
            vertical-align: baseline;
            border-radius: 0.375rem;
            margin-right: 0.25rem;
            margin-bottom: 0.25rem;
        }
        .label-badge .remove-label {
            cursor: pointer;
            margin-left: 0.25rem;
            color: rgba(255,255,255,0.8);
        }
        .label-badge .remove-label:hover {
            color: #fff;
        }
        .questionnaire-item {
            border: 1px solid #dee2e6;
            border-radius: 0.5rem;
            padding: 1rem;
            margin-bottom: 1rem;
            background-color: #fff;
        }
        .questionnaire-item:hover {
            box-shadow: 0 0.125rem 0.25rem rgba(0,0,0,0.075);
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
                        <a class="nav-link active" href="admin.php">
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
                </ul>
            </div>
        </div>
    </nav>

    <div class="container mt-4">
        <!-- Публичная ссылка -->
        <div class="alert alert-info">
            <i class="bi bi-share"></i> 
            Ваша публичная ссылка: 
            <a href="public.php?user=<?php echo $_SESSION['public_slug']; ?>" target="_blank" class="alert-link">
                <?php echo $_SERVER['HTTP_HOST']; ?>/public.php?user=<?php echo $_SESSION['public_slug']; ?>
            </a>
            <button class="btn btn-sm btn-outline-info ms-2" onclick="copyPublicLink()">
                <i class="bi bi-files"></i> Копировать
            </button>
        </div>

        <!-- Вкладки -->
        <ul class="nav nav-tabs mb-4" id="myTab" role="tablist">
            <li class="nav-item" role="presentation">
                <button class="nav-link active" id="questionnaires-tab" data-bs-toggle="tab" data-bs-target="#questionnaires" type="button" role="tab">
                    <i class="bi bi-list-check"></i> Опросники
                </button>
            </li>
            <li class="nav-item" role="presentation">
                <button class="nav-link" id="labels-tab" data-bs-toggle="tab" data-bs-target="#labels" type="button" role="tab">
                    <i class="bi bi-tags"></i> Метки
                </button>
            </li>
        </ul>

        <!-- Содержимое вкладок -->
        <div class="tab-content" id="myTabContent">
            <!-- Вкладка опросников -->
            <div class="tab-pane fade show active" id="questionnaires" role="tabpanel">
                <div class="row">
                    <div class="col-md-4">
                        <div class="card">
                            <div class="card-header">
                                <h5 class="mb-0">Добавить опросник</h5>
                            </div>
                            <div class="card-body">
                                <form id="questionnaireForm">
                                    <input type="hidden" id="edit_id" name="edit_id">
                                    <div class="mb-3">
                                        <label class="form-label">Название</label>
                                        <input type="text" class="form-control" id="name" name="name" required>
                                    </div>
                                    <div class="mb-3">
                                        <label class="form-label">Описание</label>
                                        <textarea class="form-control" id="description" name="description" rows="2"></textarea>
                                    </div>
                                    <div class="mb-3">
                                        <label class="form-label">URL опросника (TSV)</label>
                                        <input type="url" class="form-control" id="url" name="url" required>
                                    </div>
                                    <div class="mb-3">
                                        <label class="form-label">Метки</label>
                                        <select class="form-select" id="label_select" multiple>
                                            <?php foreach ($labels as $label): ?>
                                                <option value="<?php echo $label['id']; ?>">
                                                    <?php echo htmlspecialchars($label['name']); ?>
                                                </option>
                                            <?php endforeach; ?>
                                        </select>
                                    </div>
                                    <div class="d-grid gap-2">
                                        <button type="submit" class="btn btn-primary" id="saveBtn">
                                            <i class="bi bi-save"></i> Сохранить
                                        </button>
                                        <button type="button" class="btn btn-secondary" id="cancelEdit" style="display: none;">
                                            Отмена
                                        </button>
                                    </div>
                                </form>
                            </div>
                        </div>
                    </div>
                    
                    <div class="col-md-8">
                        <div class="card">
                            <div class="card-header">
                                <h5 class="mb-0">Мои опросники</h5>
                            </div>
                            <div class="card-body">
                                <div id="questionnairesList">
                                    <?php foreach ($questionnaires as $q): ?>
                                        <div class="questionnaire-item" data-id="<?php echo $q['id']; ?>">
                                            <div class="d-flex justify-content-between align-items-start">
                                                <div>
                                                    <h6 class="mb-1"><?php echo htmlspecialchars($q['name']); ?></h6>
                                                    <p class="mb-1 text-muted small"><?php echo htmlspecialchars($q['description']); ?></p>
                                                    <p class="mb-1 small">
                                                        <i class="bi bi-link-45deg"></i> 
                                                        <a href="<?php echo htmlspecialchars($q['url']); ?>" target="_blank">
                                                            <?php echo htmlspecialchars(substr($q['url'], 0, 50)) . '...'; ?>
                                                        </a>
                                                    </p>
                                                    <p class="mb-1 small">
                                                        <i class="bi bi-question-circle"></i> 
                                                        Вопросов: <span class="question-count"><?php echo $q['question_count']; ?></span>
                                                    </p>
                                                    <div class="labels-container mb-2">
                                                        <?php if (isset($questionnaire_labels[$q['id']])): ?>
                                                            <?php foreach ($questionnaire_labels[$q['id']] as $label): ?>
                                                                <span class="label-badge" style="background-color: <?php echo $label['color']; ?>">
                                                                    <?php echo htmlspecialchars($label['name']); ?>
                                                                    <i class="bi bi-x remove-label" data-label-id="<?php echo $label['id']; ?>"></i>
                                                                </span>
                                                            <?php endforeach; ?>
                                                        <?php endif; ?>
                                                    </div>
                                                </div>
                                                <div>
                                                    <button class="btn btn-sm btn-outline-primary edit-questionnaire" 
                                                            data-id="<?php echo $q['id']; ?>"
                                                            data-name="<?php echo htmlspecialchars($q['name']); ?>"
                                                            data-description="<?php echo htmlspecialchars($q['description']); ?>"
                                                            data-url="<?php echo htmlspecialchars($q['url']); ?>">
                                                        <i class="bi bi-pencil"></i>
                                                    </button>
                                                    <button class="btn btn-sm btn-outline-danger delete-questionnaire" 
                                                            data-id="<?php echo $q['id']; ?>">
                                                        <i class="bi bi-trash"></i>
                                                    </button>
                                                </div>
                                            </div>
                                        </div>
                                    <?php endforeach; ?>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Вкладка меток -->
            <div class="tab-pane fade" id="labels" role="tabpanel">
                <div class="row">
                    <div class="col-md-4">
                        <div class="card">
                            <div class="card-header">
                                <h5 class="mb-0">Добавить метку</h5>
                            </div>
                            <div class="card-body">
                                <form id="labelForm">
                                    <input type="hidden" id="label_edit_id" name="label_edit_id">
                                    <div class="mb-3">
                                        <label class="form-label">Название метки</label>
                                        <input type="text" class="form-control" id="label_name" name="label_name" required>
                                    </div>
                                    <div class="mb-3">
                                        <label class="form-label">Цвет</label>
                                        <input type="color" class="form-control form-control-color" id="label_color" name="label_color" value="#4361ee">
                                    </div>
                                    <div class="d-grid gap-2">
                                        <button type="submit" class="btn btn-primary" id="saveLabelBtn">
                                            <i class="bi bi-save"></i> Сохранить
                                        </button>
                                        <button type="button" class="btn btn-secondary" id="cancelLabelEdit" style="display: none;">
                                            Отмена
                                        </button>
                                    </div>
                                </form>
                            </div>
                        </div>
                    </div>
                    
                    <div class="col-md-8">
                        <div class="card">
                            <div class="card-header">
                                <h5 class="mb-0">Мои метки</h5>
                            </div>
                            <div class="card-body">
                                <div id="labelsList" class="row">
                                    <?php foreach ($labels as $label): ?>
                                        <div class="col-md-6 mb-2">
                                            <div class="d-flex justify-content-between align-items-center p-2 border rounded" data-id="<?php echo $label['id']; ?>">
                                                <span class="label-badge" style="background-color: <?php echo $label['color']; ?>">
                                                    <?php echo htmlspecialchars($label['name']); ?>
                                                </span>
                                                <div>
                                                    <button class="btn btn-sm btn-outline-primary edit-label" 
                                                            data-id="<?php echo $label['id']; ?>"
                                                            data-name="<?php echo htmlspecialchars($label['name']); ?>"
                                                            data-color="<?php echo $label['color']; ?>">
                                                        <i class="bi bi-pencil"></i>
                                                    </button>
                                                    <button class="btn btn-sm btn-outline-danger delete-label" 
                                                            data-id="<?php echo $label['id']; ?>">
                                                        <i class="bi bi-trash"></i>
                                                    </button>
                                                </div>
                                            </div>
                                        </div>
                                    <?php endforeach; ?>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0-alpha1/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>
    <script>
        // Инициализация Select2
        $('#label_select').select2({
            placeholder: 'Выберите метки',
            allowClear: true
        });

        // Копирование публичной ссылки
        function copyPublicLink() {
            const link = document.querySelector('.alert-link').href;
            navigator.clipboard.writeText(link).then(() => {
                alert('Ссылка скопирована в буфер обмена');
            });
        }

        // Сохранение опросника
        $('#questionnaireForm').on('submit', function(e) {
            e.preventDefault();
            
            const formData = {
                id: $('#edit_id').val(),
                name: $('#name').val(),
                description: $('#description').val(),
                url: $('#url').val(),
                labels: $('#label_select').val()
            };
            
            $.ajax({
                url: 'api/save_questionnaire.php',
                method: 'POST',
                data: formData,
                dataType: 'json',
                success: function(response) {
                    if (response.success) {
                        location.reload();
                    } else {
                        alert('Ошибка: ' + response.error);
                    }
                }
            });
        });

        // Удаление опросника
        $('.delete-questionnaire').on('click', function() {
            if (!confirm('Удалить опросник?')) return;
            
            const id = $(this).data('id');
            
            $.ajax({
                url: 'api/delete_questionnaire.php',
                method: 'POST',
                data: { id: id },
                dataType: 'json',
                success: function(response) {
                    if (response.success) {
                        location.reload();
                    } else {
                        alert('Ошибка: ' + response.error);
                    }
                }
            });
        });

        // Редактирование опросника
        $('.edit-questionnaire').on('click', function() {
            const id = $(this).data('id');
            const name = $(this).data('name');
            const description = $(this).data('description');
            const url = $(this).data('url');
            
            $('#edit_id').val(id);
            $('#name').val(name);
            $('#description').val(description);
            $('#url').val(url);
            
            // Загружаем метки опросника
            $.ajax({
                url: 'api/get_questionnaire_labels.php',
                method: 'GET',
                data: { id: id },
                dataType: 'json',
                success: function(response) {
                    if (response.success) {
                        $('#label_select').val(response.labels).trigger('change');
                    }
                }
            });
            
            $('#saveBtn').html('<i class="bi bi-pencil"></i> Обновить');
            $('#cancelEdit').show();
        });

        // Отмена редактирования
        $('#cancelEdit').on('click', function() {
            $('#edit_id').val('');
            $('#name').val('');
            $('#description').val('');
            $('#url').val('');
            $('#label_select').val([]).trigger('change');
            $('#saveBtn').html('<i class="bi bi-save"></i> Сохранить');
            $(this).hide();
        });

        // Сохранение метки
        $('#labelForm').on('submit', function(e) {
            e.preventDefault();
            
            const formData = {
                id: $('#label_edit_id').val(),
                name: $('#label_name').val(),
                color: $('#label_color').val()
            };
            
            $.ajax({
                url: 'api/save_label.php',
                method: 'POST',
                data: formData,
                dataType: 'json',
                success: function(response) {
                    if (response.success) {
                        location.reload();
                    } else {
                        alert('Ошибка: ' + response.error);
                    }
                }
            });
        });

        // Удаление метки
        $('.delete-label').on('click', function() {
            if (!confirm('Удалить метку?')) return;
            
            const id = $(this).data('id');
            
            $.ajax({
                url: 'api/delete_label.php',
                method: 'POST',
                data: { id: id },
                dataType: 'json',
                success: function(response) {
                    if (response.success) {
                        location.reload();
                    } else {
                        alert('Ошибка: ' + response.error);
                    }
                }
            });
        });

        // Редактирование метки
        $('.edit-label').on('click', function() {
            const id = $(this).data('id');
            const name = $(this).data('name');
            const color = $(this).data('color');
            
            $('#label_edit_id').val(id);
            $('#label_name').val(name);
            $('#label_color').val(color);
            
            $('#saveLabelBtn').html('<i class="bi bi-pencil"></i> Обновить');
            $('#cancelLabelEdit').show();
        });

        // Отмена редактирования метки
        $('#cancelLabelEdit').on('click', function() {
            $('#label_edit_id').val('');
            $('#label_name').val('');
            $('#label_color').val('#4361ee');
            $('#saveLabelBtn').html('<i class="bi bi-save"></i> Сохранить');
            $(this).hide();
        });

        // Удаление метки с опросника
        $('.remove-label').on('click', function() {
            const labelId = $(this).data('label-id');
            const questionnaireItem = $(this).closest('.questionnaire-item');
            const questionnaireId = questionnaireItem.data('id');
            
            if (!confirm('Убрать метку?')) return;
            
            $.ajax({
                url: 'api/update_questionnaire_labels.php',
                method: 'POST',
                data: {
                    questionnaire_id: questionnaireId,
                    remove_label: labelId
                },
                dataType: 'json',
                success: function(response) {
                    if (response.success) {
                        location.reload();
                    } else {
                        alert('Ошибка: ' + response.error);
                    }
                }
            });
        });
    </script>
</body>
</html>