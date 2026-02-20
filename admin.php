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
    <!-- Bootstrap 5 CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0-alpha1/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Иконки Bootstrap -->
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.8.1/font/bootstrap-icons.css">
    <!-- Select2 для красивого выбора меток -->
    <link href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css" rel="stylesheet" />
    <style>
        :root {
            --primary-color: #4361ee;
            --secondary-color: #3a0ca3;
            --accent-color: #4cc9f0;
            --light-color: #f8f9fa;
            --dark-color: #212529;
            --success-color: #06d6a0;
            --warning-color: #ffb703;
            --danger-color: #ef476f;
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
        
        .theme-card {
            border: none;
            border-radius: 10px;
            box-shadow: 0 4px 6px rgba(0, 0, 0, 0.05);
            transition: transform 0.3s, box-shadow 0.3s;
            margin-bottom: 15px;
        }
        
        .theme-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 8px 15px rgba(0, 0, 0, 0.1);
        }
        
        .section-title {
            color: var(--primary-color);
            border-bottom: 2px solid var(--accent-color);
            padding-bottom: 8px;
            margin-bottom: 20px;
            font-weight: 600;
        }
        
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
            cursor: pointer;
            transition: all 0.2s;
        }
        
        .label-badge:hover {
            opacity: 0.9;
            transform: scale(1.05);
        }
        
        .label-badge.selected {
            box-shadow: 0 0 0 2px var(--primary-color), 0 0 0 4px rgba(67, 97, 238, 0.2);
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
            transition: all 0.2s;
        }
        
        .questionnaire-item:hover {
            box-shadow: 0 0.5rem 1rem rgba(0,0,0,0.1);
            transform: translateY(-2px);
        }
        
        .questionnaire-item.inactive {
            background-color: #f8f9fa;
            opacity: 0.8;
            border-left: 4px solid var(--danger-color);
        }
        
        .questionnaire-item.inactive .questionnaire-info {
            opacity: 0.7;
        }
        
        .questionnaire-item.filter-hidden {
            display: none;
        }
        
        .questionnaire-content {
            display: flex;
            flex-direction: column;
            gap: 1rem;
        }
        
        @media (min-width: 768px) {
            .questionnaire-content {
                flex-direction: row;
                justify-content: space-between;
                align-items: flex-start;
            }
        }
        
        .questionnaire-info {
            flex: 1;
            min-width: 0;
            word-wrap: break-word;
        }
        
        .questionnaire-actions {
            display: flex;
            gap: 0.5rem;
            flex-wrap: wrap;
            justify-content: flex-start;
            align-items: center;
        }
        
        @media (min-width: 768px) {
            .questionnaire-actions {
                justify-content: flex-end;
                flex-shrink: 0;
            }
        }
        
        .btn-survey {
            background-color: #28a745;
            color: white;
            white-space: nowrap;
        }
        
        .btn-survey:hover {
            background-color: #218838;
            color: white;
        }
        
        /* Компактные кнопки для мобильных */
        @media (max-width: 767px) {
            .btn-sm {
                padding: 0.25rem 0.4rem;
                font-size: 0.75rem;
            }
            
            .questionnaire-actions {
                width: 100%;
            }
            
            .btn-survey {
                flex: 1;
                white-space: normal;
                font-size: 0.8rem;
                padding: 0.4rem 0.5rem;
            }
        }
        
        /* Переключатель активности */
        .active-toggle {
            display: flex;
            align-items: center;
            gap: 0.5rem;
            padding: 0.25rem 0.5rem;
            border-radius: 20px;
            background-color: #e9ecef;
            font-size: 0.8rem;
        }
        
        .active-toggle .form-check-input {
            width: 2.5rem;
            height: 1.25rem;
            margin: 0;
            cursor: pointer;
        }
        
        .active-toggle .form-check-input:checked {
            background-color: var(--success-color);
            border-color: var(--success-color);
        }
        
        .status-badge {
            display: inline-flex;
            align-items: center;
            padding: 0.25rem 0.75rem;
            border-radius: 20px;
            font-size: 0.75rem;
            font-weight: 600;
            text-transform: uppercase;
        }
        
        .status-badge.active {
            background-color: var(--success-color);
            color: white;
        }
        
        .status-badge.inactive {
            background-color: var(--danger-color);
            color: white;
        }
        
        /* Панель фильтрации */
        .filter-panel {
            background-color: #fff;
            border-radius: 10px;
            padding: 1rem;
            margin-bottom: 1.5rem;
            box-shadow: 0 2px 4px rgba(0,0,0,0.05);
        }
        
        .filter-title {
            font-size: 0.9rem;
            font-weight: 600;
            color: var(--primary-color);
            margin-bottom: 0.75rem;
        }
        
        .filter-labels {
            display: flex;
            flex-wrap: wrap;
            gap: 0.5rem;
            margin-bottom: 1rem;
        }
        
        .filter-label-item {
            display: inline-flex;
            align-items: center;
            padding: 0.35rem 1rem;
            border-radius: 20px;
            font-size: 0.85rem;
            cursor: pointer;
            transition: all 0.2s;
            border: 1px solid #dee2e6;
            background-color: white;
        }
        
        .filter-label-item:hover {
            background-color: #e9ecef;
        }
        
        .filter-label-item.selected {
            background-color: var(--primary-color);
            color: white;
            border-color: var(--primary-color);
        }
        
        .filter-label-item .badge {
            margin-left: 0.5rem;
            background-color: rgba(0,0,0,0.1);
        }
        
        .filter-label-item.selected .badge {
            background-color: rgba(255,255,255,0.2);
            color: white;
        }
        
        .filter-actions {
            display: flex;
            gap: 0.5rem;
            flex-wrap: wrap;
            align-items: center;
            padding-top: 0.5rem;
            border-top: 1px solid #dee2e6;
        }
        
        .filter-badge {
            display: inline-flex;
            align-items: center;
            padding: 0.25rem 0.75rem;
            border-radius: 20px;
            font-size: 0.85rem;
            cursor: pointer;
            transition: all 0.2s;
            border: 1px solid #dee2e6;
        }
        
        .filter-badge:hover {
            background-color: #e9ecef;
        }
        
        .filter-badge.active {
            background-color: var(--primary-color);
            color: white;
            border-color: var(--primary-color);
        }
        
        .clear-filters {
            color: var(--danger-color);
            cursor: pointer;
            font-size: 0.85rem;
            margin-left: auto;
        }
        
        .clear-filters:hover {
            text-decoration: underline;
        }
        
        .filter-stats {
            font-size: 0.85rem;
            color: #6c757d;
            margin-left: 1rem;
        }
        
        /* Стили для интерфейса опроса */
        .question-item {
            padding: 12px 15px;
            margin-bottom: 8px;
            background-color: white;
            border-left: 4px solid var(--primary-color);
            border-radius: 8px;
            cursor: pointer;
            transition: all 0.2s;
            position: relative;
            word-wrap: break-word;
        }
        
        .question-item:hover {
            background-color: #e9f2ff;
            transform: translateX(5px);
        }
        
        .question-item.playing {
            background-color: #fff8e1;
            border-left-color: #ffc107;
        }
        
        .student-questions {
            background-color: white;
            border-radius: 10px;
            padding: 20px;
            box-shadow: 0 4px 6px rgba(0, 0, 0, 0.05);
            min-height: 300px;
            max-height: 500px;
            overflow-y: auto;
        }
        
        .student-question-item {
            padding: 12px 15px;
            margin-bottom: 10px;
            background-color: #f8f9fa;
            border-radius: 8px;
            border-left: 4px solid var(--accent-color);
            position: relative;
            cursor: pointer;
            transition: all 0.2s;
            word-wrap: break-word;
        }
        
        .student-question-item:hover {
            background-color: #e9f2ff;
        }
        
        .student-question-item.playing {
            background-color: #fff8e1;
            border-left-color: #ffc107;
        }
        
        .voice-toggle {
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 10px 20px;
            background-color: white;
            border-radius: 10px;
            box-shadow: 0 4px 6px rgba(0, 0, 0, 0.05);
        }
        
        .status-indicator {
            width: 12px;
            height: 12px;
            border-radius: 50%;
            display: inline-block;
            margin-right: 8px;
        }
        
        .status-on {
            background-color: #28a745;
        }
        
        .status-off {
            background-color: #dc3545;
        }
        
        .badge-theme {
            background-color: var(--primary-color);
            color: white;
            padding: 5px 10px;
            border-radius: 20px;
            font-size: 0.8rem;
            white-space: nowrap;
        }
        
        .play-icon {
            position: absolute;
            right: 10px;
            top: 10px;
            opacity: 0;
            transition: opacity 0.2s;
            color: var(--primary-color);
        }
        
        .question-item:hover .play-icon,
        .student-question-item:hover .play-icon {
            opacity: 1;
        }
        
        .empty-state {
            text-align: center;
            color: #6c757d;
            padding: 40px 20px;
        }
        
        .empty-state i {
            font-size: 3rem;
            margin-bottom: 15px;
            color: #dee2e6;
        }
        
        .export-modal .modal-content {
            border-radius: 15px;
            border: none;
        }
        
        .modal-header {
            background: linear-gradient(135deg, var(--primary-color), var(--secondary-color));
            color: white;
            border-radius: 15px 15px 0 0 !important;
        }
        
        .export-preview {
            max-height: 300px;
            overflow-y: auto;
            border: 1px solid #dee2e6;
            border-radius: 5px;
            padding: 10px;
            background-color: #f8f9fa;
            margin-bottom: 15px;
        }
        
        .export-preview-item {
            padding: 8px;
            border-bottom: 1px solid #dee2e6;
            word-wrap: break-word;
        }
        
        .export-preview-item:last-child {
            border-bottom: none;
        }
        
        .current-questionnaire-info {
            background-color: #e9f2ff;
            padding: 10px 15px;
            border-radius: 8px;
            margin-top: 10px;
            border-left: 4px solid var(--primary-color);
        }
        
        .current-questionnaire-title {
            font-weight: 600;
            color: var(--primary-color);
            margin-bottom: 5px;
            word-wrap: break-word;
        }
        
        .footer-note {
            font-size: 0.85rem;
            color: #6c757d;
            margin-top: 10px;
        }
        
        /* Адаптивные отступы */
        @media (max-width: 767px) {
            .container {
                padding-left: 10px;
                padding-right: 10px;
            }
            
            .header {
                padding: 1rem;
            }
            
            .card-body {
                padding: 1rem;
            }
            
            .filter-actions {
                flex-direction: column;
                align-items: stretch;
            }
            
            .filter-badge {
                text-align: center;
            }
            
            .clear-filters {
                margin-left: 0;
                text-align: center;
            }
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
        <!-- Заголовок -->
        <div class="header text-center">
            <h1><i class="bi bi-gear"></i> Панель управления</h1>
            <p class="lead mb-0">Управление опросниками и метками</p>
        </div>

        <!-- Публичная ссылка -->
        <div class="alert alert-info d-flex flex-wrap align-items-center gap-2">
            <i class="bi bi-share"></i> 
            <span class="flex-grow-1">Ваша публичная ссылка:</span>
            <a href="public.php?user=<?php echo $_SESSION['public_slug']; ?>" target="_blank" class="alert-link text-break">
                <?php echo $_SERVER['HTTP_HOST']; ?>/public.php?user=<?php echo $_SESSION['public_slug']; ?>
            </a>
            <button class="btn btn-sm btn-outline-info ms-auto" onclick="copyPublicLink()">
                <i class="bi bi-files"></i>
            </button>
        </div>

        <!-- Вкладки -->
        <ul class="nav nav-tabs mb-4 flex-wrap" id="myTab" role="tablist">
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
                    <div class="col-md-4 mb-4">
                        <div class="card theme-card">
                            <div class="card-header bg-primary text-white">
                                <h5 class="mb-0"><i class="bi bi-plus-circle"></i> Добавить опросник</h5>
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
                                    <div class="mb-3">
                                        <div class="form-check form-switch">
                                            <input class="form-check-input" type="checkbox" id="is_active" name="is_active" checked>
                                            <label class="form-check-label" for="is_active">
                                                <span class="status-indicator status-on"></span>
                                                Активен (отображается в публичной ссылке)
                                            </label>
                                        </div>
                                    </div>
                                    <div class="d-grid gap-2">
                                        <button type="submit" class="btn btn-primary" id="saveBtn">
                                            <i class="bi bi-save"></i> Сохранить
                                        </button>
                                        <button type="button" class="btn btn-secondary" id="cancelEdit" style="display: none;">
                                            <i class="bi bi-x-circle"></i> Отмена
                                        </button>
                                    </div>
                                </form>
                            </div>
                        </div>
                    </div>
                    
                    <div class="col-md-8 mb-4">
                        <div class="card theme-card">
                            <div class="card-header bg-primary text-white">
                                <h5 class="mb-0"><i class="bi bi-list-check"></i> Мои опросники</h5>
                            </div>
                            <div class="card-body">
                                <!-- Панель фильтрации -->
                                <div class="filter-panel">
                                    <div class="filter-title">
                                        <i class="bi bi-funnel"></i> Фильтры
                                    </div>
                                    
                                    <!-- Фильтр по статусу активности -->
                                    <div class="filter-actions mb-3">
                                        <span class="filter-badge <?php echo !isset($_GET['filter']) || $_GET['filter'] === 'all' ? 'active' : ''; ?>" onclick="filterByStatus('all')" id="filterAll">
                                            <i class="bi bi-list"></i> Все
                                        </span>
                                        <span class="filter-badge <?php echo isset($_GET['filter']) && $_GET['filter'] === 'active' ? 'active' : ''; ?>" onclick="filterByStatus('active')" id="filterActive">
                                            <i class="bi bi-check-circle"></i> Активные
                                        </span>
                                        <span class="filter-badge <?php echo isset($_GET['filter']) && $_GET['filter'] === 'inactive' ? 'active' : ''; ?>" onclick="filterByStatus('inactive')" id="filterInactive">
                                            <i class="bi bi-x-circle"></i> Неактивные
                                        </span>
                                    </div>
                                    
                                    <!-- Фильтр по меткам -->
                                    <?php if (!empty($labels)): ?>
                                        <div class="filter-title">
                                            <i class="bi bi-tags"></i> Фильтр по меткам
                                        </div>
                                        <div class="filter-labels" id="labelFilters">
                                            <?php foreach ($labels as $label): ?>
                                                <span class="filter-label-item" data-label-id="<?php echo $label['id']; ?>" 
                                                      style="border-left: 3px solid <?php echo $label['color']; ?>"
                                                      onclick="toggleLabelFilter(<?php echo $label['id']; ?>)">
                                                    <?php echo htmlspecialchars($label['name']); ?>
                                                    <span class="badge bg-secondary"><?php echo count(array_filter($questionnaire_labels, function($labels) use ($label) { 
                                                        return in_array($label, $labels); 
                                                    })); ?></span>
                                                </span>
                                            <?php endforeach; ?>
                                        </div>
                                    <?php endif; ?>
                                    
                                    <!-- Кнопки управления фильтрами -->
                                    <div class="filter-actions">
                                        <span class="filter-badge" onclick="clearAllFilters()">
                                            <i class="bi bi-eraser"></i> Сбросить все фильтры
                                        </span>
                                        <span class="filter-stats" id="filterStats">
                                            Показано: <span id="visibleCount"><?php echo count($questionnaires); ?></span> из <?php echo count($questionnaires); ?>
                                        </span>
                                    </div>
                                </div>
                                
                                <!-- Список опросников -->
                                <div id="questionnairesList">
                                    <?php foreach ($questionnaires as $q): 
                                        $labelIds = array_column($questionnaire_labels[$q['id']] ?? [], 'id');
                                    ?>
                                        <div class="questionnaire-item <?php echo $q['is_active'] ? '' : 'inactive'; ?>" 
                                             data-id="<?php echo $q['id']; ?>"
                                             data-status="<?php echo $q['is_active'] ? 'active' : 'inactive'; ?>"
                                             data-labels="<?php echo implode(',', $labelIds); ?>">
                                            <div class="questionnaire-content">
                                                <div class="questionnaire-info">
                                                    <div class="d-flex align-items-center gap-2 mb-2">
                                                        <h6 class="mb-0"><?php echo htmlspecialchars($q['name']); ?></h6>
                                                        <span class="status-badge <?php echo $q['is_active'] ? 'active' : 'inactive'; ?>">
                                                            <?php echo $q['is_active'] ? 'Активен' : 'Неактивен'; ?>
                                                        </span>
                                                    </div>
                                                    <p class="mb-1 text-muted small"><?php echo htmlspecialchars($q['description']); ?></p>
                                                    <p class="mb-1 small text-break">
                                                        <i class="bi bi-link-45deg"></i> 
                                                        <a href="<?php echo htmlspecialchars($q['url']); ?>" target="_blank" class="text-break">
                                                            <?php echo htmlspecialchars($q['url']); ?>
                                                        </a>
                                                    </p>
                                                    <p class="mb-1 small">
                                                        <i class="bi bi-question-circle"></i> 
                                                        Вопросов: <span class="question-count"><?php echo $q['question_count']; ?></span>
                                                    </p>
                                                    <div class="labels-container mb-2">
                                                        <?php if (isset($questionnaire_labels[$q['id']])): ?>
                                                            <?php foreach ($questionnaire_labels[$q['id']] as $label): ?>
                                                                <span class="label-badge" style="background-color: <?php echo $label['color']; ?>" 
                                                                      onclick="filterBySingleLabel(<?php echo $label['id']; ?>)">
                                                                    <?php echo htmlspecialchars($label['name']); ?>
                                                                    <i class="bi bi-x remove-label" data-label-id="<?php echo $label['id']; ?>" data-questionnaire-id="<?php echo $q['id']; ?>"></i>
                                                                </span>
                                                            <?php endforeach; ?>
                                                        <?php endif; ?>
                                                    </div>
                                                </div>
                                                <div class="questionnaire-actions">
                                                    <!-- Переключатель активности -->
                                                    <div class="active-toggle">
                                                        <div class="form-check form-switch">
                                                            <input class="form-check-input toggle-active" 
                                                                   type="checkbox" 
                                                                   data-id="<?php echo $q['id']; ?>"
                                                                   <?php echo $q['is_active'] ? 'checked' : ''; ?>>
                                                        </div>
                                                    </div>
                                                    
                                                    <button class="btn btn-sm btn-success btn-survey" 
                                                            data-id="<?php echo $q['id']; ?>"
                                                            data-name="<?php echo htmlspecialchars($q['name']); ?>"
                                                            data-url="<?php echo htmlspecialchars($q['url']); ?>"
                                                            onclick="openSurveyModal(this)">
                                                        <i class="bi bi-play-circle"></i> <span class="d-none d-sm-inline">Опрос</span>
                                                    </button>
                                                    
                                                    <button class="btn btn-sm btn-outline-primary edit-questionnaire" 
                                                            data-id="<?php echo $q['id']; ?>"
                                                            data-name="<?php echo htmlspecialchars($q['name']); ?>"
                                                            data-description="<?php echo htmlspecialchars($q['description']); ?>"
                                                            data-url="<?php echo htmlspecialchars($q['url']); ?>"
                                                            data-active="<?php echo $q['is_active']; ?>">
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
                                    
                                    <?php if (empty($questionnaires)): ?>
                                        <div class="empty-state">
                                            <i class="bi bi-inbox"></i>
                                            <p>У вас пока нет опросников. Добавьте первый!</p>
                                        </div>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Вкладка меток -->
            <div class="tab-pane fade" id="labels" role="tabpanel">
                <div class="row">
                    <div class="col-md-4 mb-4">
                        <div class="card theme-card">
                            <div class="card-header bg-primary text-white">
                                <h5 class="mb-0"><i class="bi bi-plus-circle"></i> Добавить метку</h5>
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
                                            <i class="bi bi-x-circle"></i> Отмена
                                        </button>
                                    </div>
                                </form>
                            </div>
                        </div>
                    </div>
                    
                    <div class="col-md-8 mb-4">
                        <div class="card theme-card">
                            <div class="card-header bg-primary text-white">
                                <h5 class="mb-0"><i class="bi bi-tags"></i> Мои метки</h5>
                            </div>
                            <div class="card-body">
                                <div id="labelsList" class="row g-2">
                                    <?php foreach ($labels as $label): ?>
                                        <div class="col-12 col-sm-6">
                                            <div class="d-flex justify-content-between align-items-center p-2 border rounded" data-id="<?php echo $label['id']; ?>">
                                                <span class="label-badge" style="background-color: <?php echo $label['color']; ?>" 
                                                      onclick="filterBySingleLabel(<?php echo $label['id']; ?>)">
                                                    <?php echo htmlspecialchars($label['name']); ?>
                                                    <span class="badge bg-light text-dark ms-1"><?php echo count(array_filter($questionnaire_labels, function($labels) use ($label) { 
                                                        return in_array($label, $labels); 
                                                    })); ?></span>
                                                </span>
                                                <div class="flex-shrink-0">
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
                                    
                                    <?php if (empty($labels)): ?>
                                        <div class="col-12">
                                            <div class="empty-state">
                                                <i class="bi bi-tags"></i>
                                                <p>У вас пока нет меток. Добавьте первую!</p>
                                            </div>
                                        </div>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Модальное окно для проведения опроса -->
    <div class="modal fade" id="surveyModal" tabindex="-1" aria-labelledby="surveyModalLabel" aria-hidden="true" data-bs-backdrop="static">
        <div class="modal-dialog modal-xl modal-dialog-scrollable modal-fullscreen-lg-down">
            <div class="modal-content">
                <div class="modal-header bg-success text-white">
                    <h5 class="modal-title" id="surveyModalLabel">
                        <i class="bi bi-play-circle"></i> Проведение опроса: <span id="surveyQuestionnaireName"></span>
                    </h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Закрыть"></button>
                </div>
                <div class="modal-body">
                    <!-- Информация о текущем опроснике -->
                    <div class="row mb-3" id="surveyCurrentQuestionnaireRow">
                        <div class="col-12">
                            <div class="current-questionnaire-info">
                                <div class="d-flex justify-content-between align-items-start">
                                    <div>
                                        <div class="current-questionnaire-title">
                                            <i class="bi bi-journal-text"></i> Текущий опросник: <span id="surveyCurrentName"></span>
                                        </div>
                                        <div class="current-questionnaire-description" id="surveyCurrentDescription"></div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                    
                    <!-- Основной контент опроса -->
                    <div class="row">
                        <!-- Левая колонка: Темы -->
                        <div class="col-lg-4 mb-4">
                            <div class="card theme-card">
                                <div class="card-body">
                                    <div class="d-flex justify-content-between align-items-center mb-3">
                                        <h5 class="section-title mb-0"><i class="bi bi-tags"></i> Темы вопросов</h5>
                                        <span class="badge bg-secondary" id="surveyTotalQuestionsCount">0 вопросов</span>
                                    </div>
                                    
                                    <div id="surveyTopicsContainer">
                                        <div class="empty-state">
                                            <i class="bi bi-tag"></i>
                                            <p>Загрузка вопросов...</p>
                                        </div>
                                    </div>
                                    
                                    <div class="mt-3" id="surveyTopicsControls" style="display: none;">
                                        <button class="btn btn-outline-primary btn-sm w-100 mb-2" id="surveySelectAllTopicsBtn">
                                            <i class="bi bi-check-square"></i> Выбрать все
                                        </button>
                                        <button class="btn btn-outline-secondary btn-sm w-100" id="surveyDeselectAllTopicsBtn">
                                            <i class="bi bi-square"></i> Снять выделение
                                        </button>
                                    </div>
                                </div>
                            </div>
                            
                            <!-- Управление озвучкой -->
                            <div class="card theme-card">
                                <div class="card-body">
                                    <h5 class="section-title"><i class="bi bi-megaphone"></i> Озвучка вопросов</h5>
                                    <div class="voice-toggle mb-3">
                                        <div class="form-check form-switch">
                                            <input class="form-check-input" type="checkbox" id="surveyVoiceToggle" style="transform: scale(1.3);">
                                            <label class="form-check-label ms-3" for="surveyVoiceToggle">
                                                <span class="status-indicator status-off"></span>
                                                <strong id="surveyVoiceStatusText">Озвучка отключена</strong>
                                            </label>
                                        </div>
                                    </div>
                                    <div class="d-flex align-items-center mb-2">
                                        <button class="btn btn-outline-primary btn-sm me-2" id="surveyTestVoiceBtn">
                                            <i class="bi bi-volume-up"></i> Тест
                                        </button>
                                        <div class="footer-note">
                                            При включенной озвучке вопросы зачитываются
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                        
                        <!-- Центральная колонка: Вопросы по выбранной теме -->
                        <div class="col-lg-4 mb-4">
                            <div class="card theme-card h-100">
                                <div class="card-body">
                                    <div class="d-flex justify-content-between align-items-center mb-3">
                                        <h5 class="section-title mb-0"><i class="bi bi-list-check"></i> Вопросы по теме</h5>
                                        <span class="badge bg-primary" id="surveyFilteredQuestionsCount">0 вопросов</span>
                                    </div>
                                    
                                    <div id="surveySelectedTopicInfo" class="mb-3" style="display: none;">
                                        <p class="mb-1">Выбрано тем: <strong id="surveyCurrentTopicsCount">0</strong></p>
                                        <p class="mb-3 text-muted">Кликните по вопросу, чтобы добавить</p>
                                    </div>
                                    
                                    <div id="surveyQuestionsContainer" class="overflow-auto" style="max-height: 400px;">
                                        <div class="empty-state">
                                            <i class="bi bi-question-square"></i>
                                            <p>Выберите тему, чтобы увидеть вопросы</p>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                        
                        <!-- Правая колонка: Вопросы для ученика -->
                        <div class="col-lg-4 mb-4">
                            <div class="card theme-card h-100">
                                <div class="card-body">
                                    <div class="d-flex justify-content-between align-items-center mb-3">
                                        <h5 class="section-title mb-0"><i class="bi bi-person"></i> Вопросы ученика</h5>
                                        <span class="badge bg-success" id="surveyStudentQuestionsCount">0 вопросов</span>
                                    </div>
                                    
                                    <div class="d-grid gap-2 mb-3">
                                        <button class="btn btn-accent" id="surveyRandomQuestionBtn" disabled>
                                            <i class="bi bi-shuffle"></i> Случайный вопрос
                                        </button>
                                    </div>
                                    
                                    <div id="surveyStudentQuestionsContainer" class="student-questions" style="max-height: 400px;">
                                        <div class="empty-state">
                                            <i class="bi bi-journal-plus"></i>
                                            <p>Добавьте вопросы из списка слева</p>
                                        </div>
                                    </div>
                                    
                                    <div class="mt-3">
                                        <button class="btn btn-outline-secondary w-100 mb-2" id="surveyClearAllBtn" disabled>
                                            <i class="bi bi-trash"></i> Очистить все
                                        </button>
                                        <button class="btn btn-outline-primary w-100" id="surveyExportQuestionsBtn" disabled>
                                            <i class="bi bi-download"></i> Экспорт
                                        </button>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                    
                    <!-- Источник данных -->
                    <div class="row mt-3">
                        <div class="col-12">
                            <div class="text-center text-muted small">
                                <p id="surveyDataSourceInfo"></p>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">
                        <i class="bi bi-x-circle"></i> Закрыть
                    </button>
                </div>
            </div>
        </div>
    </div>

    <!-- Модальное окно экспорта -->
    <div class="modal fade export-modal" id="surveyExportModal" tabindex="-1" aria-labelledby="surveyExportModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-lg modal-dialog-scrollable">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="surveyExportModalLabel"><i class="bi bi-download"></i> Экспорт вопросов</h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Закрыть"></button>
                </div>
                <div class="modal-body">
                    <div class="mb-3">
                        <label for="surveyExportFileName" class="form-label">Имя файла</label>
                        <input type="text" class="form-control" id="surveyExportFileName" value="вопросы-для-ученика">
                        <div class="form-text">Расширение .txt добавится автоматически</div>
                    </div>
                    
                    <div class="mb-3">
                        <label class="form-label">Предпросмотр (<span id="surveyExportPreviewCount">0</span> вопросов):</label>
                        <div class="export-preview" id="surveyExportPreview">
                            <!-- Предпросмотр -->
                        </div>
                    </div>
                    
                    <div class="mb-3">
                        <label for="surveyExportFormat" class="form-label">Формат</label>
                        <select class="form-select" id="surveyExportFormat">
                            <option value="simple">Простой текст</option>
                            <option value="detailed">Подробный (с темой)</option>
                            <option value="numbered">Нумерованный список</option>
                        </select>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Отмена</button>
                    <button type="button" class="btn btn-primary" id="surveyConfirmExportBtn">Экспортировать</button>
                </div>
            </div>
        </div>
    </div>

    <!-- Скрипты -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0-alpha1/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>
    
    <script>
        // Глобальные переменные для опроса
        let surveyQuestions = [];
        let surveySelectedTopics = new Set();
        let surveyStudentQuestions = [];
        let surveySpeechEnabled = false;
        let surveySpeechSynth = window.speechSynthesis;
        let surveyVoices = [];
        let surveyCurrentlyPlayingQuestion = null;
        let surveyCurrentDataSource = "";
        let surveyCurrentQuestionnaire = null;
        
        // Переменные для фильтрации
        let selectedLabelFilters = new Set();
        let currentStatusFilter = 'all';
        
        // Инициализация при загрузке страницы
        document.addEventListener('DOMContentLoaded', function() {
            // Инициализация Select2
            $('#label_select').select2({
                placeholder: 'Выберите метки',
                allowClear: true
            });
            
            // Инициализация голосового синтезатора
            initSurveySpeechSynthesis();
            
            // Назначение обработчиков событий для админки
            document.getElementById('questionnaireForm').addEventListener('submit', saveQuestionnaire);
            document.getElementById('cancelEdit').addEventListener('click', cancelEdit);
            document.getElementById('labelForm').addEventListener('submit', saveLabel);
            document.getElementById('cancelLabelEdit').addEventListener('click', cancelLabelEdit);
            
            // Обработчики для кнопок в списке опросников
            document.querySelectorAll('.edit-questionnaire').forEach(btn => {
                btn.addEventListener('click', function() {
                    editQuestionnaire(this);
                });
            });
            
            document.querySelectorAll('.delete-questionnaire').forEach(btn => {
                btn.addEventListener('click', function() {
                    deleteQuestionnaire(this);
                });
            });
            
            document.querySelectorAll('.edit-label').forEach(btn => {
                btn.addEventListener('click', function() {
                    editLabel(this);
                });
            });
            
            document.querySelectorAll('.delete-label').forEach(btn => {
                btn.addEventListener('click', function() {
                    deleteLabel(this);
                });
            });
            
            document.querySelectorAll('.remove-label').forEach(btn => {
                btn.addEventListener('click', function(e) {
                    e.stopPropagation();
                    removeLabelFromQuestionnaire(this);
                });
            });
            
            // Обработчики для переключателей активности
            document.querySelectorAll('.toggle-active').forEach(toggle => {
                toggle.addEventListener('change', function() {
                    toggleActive(this);
                });
            });
            
            // Восстанавливаем состояние фильтров из localStorage
            restoreFilters();
        });
        
        // Копирование публичной ссылки
        function copyPublicLink() {
            const link = document.querySelector('.alert-link').href;
            navigator.clipboard.writeText(link).then(() => {
                showAlert('Ссылка скопирована в буфер обмена', 'success');
            });
        }
        
        // Сохранение опросника
        function saveQuestionnaire(e) {
            e.preventDefault();
            
            const formData = {
                id: document.getElementById('edit_id').value,
                name: document.getElementById('name').value,
                description: document.getElementById('description').value,
                url: document.getElementById('url').value,
                is_active: document.getElementById('is_active').checked ? 1 : 0,
                labels: $('#label_select').val()
            };
            
            $.ajax({
                url: 'api/save_questionnaire.php',
                method: 'POST',
                data: formData,
                dataType: 'json',
                success: function(response) {
                    if (response.success) {
                        showAlert('Опросник сохранен', 'success');
                        setTimeout(() => location.reload(), 1000);
                    } else {
                        showAlert('Ошибка: ' + response.error, 'danger');
                    }
                },
                error: function() {
                    showAlert('Ошибка при сохранении', 'danger');
                }
            });
        }
        
        // Редактирование опросника
        function editQuestionnaire(btn) {
            const id = btn.dataset.id;
            const name = btn.dataset.name;
            const description = btn.dataset.description;
            const url = btn.dataset.url;
            const isActive = btn.dataset.active === '1';
            
            document.getElementById('edit_id').value = id;
            document.getElementById('name').value = name;
            document.getElementById('description').value = description;
            document.getElementById('url').value = url;
            document.getElementById('is_active').checked = isActive;
            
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
            
            document.getElementById('saveBtn').innerHTML = '<i class="bi bi-pencil"></i> Обновить';
            document.getElementById('cancelEdit').style.display = 'block';
        }
        
        // Отмена редактирования опросника
        function cancelEdit() {
            document.getElementById('edit_id').value = '';
            document.getElementById('name').value = '';
            document.getElementById('description').value = '';
            document.getElementById('url').value = '';
            document.getElementById('is_active').checked = true;
            $('#label_select').val([]).trigger('change');
            document.getElementById('saveBtn').innerHTML = '<i class="bi bi-save"></i> Сохранить';
            document.getElementById('cancelEdit').style.display = 'none';
        }
        
        // Удаление опросника
        function deleteQuestionnaire(btn) {
            if (!confirm('Удалить опросник?')) return;
            
            const id = btn.dataset.id;
            
            $.ajax({
                url: 'api/delete_questionnaire.php',
                method: 'POST',
                data: { id: id },
                dataType: 'json',
                success: function(response) {
                    if (response.success) {
                        showAlert('Опросник удален', 'success');
                        setTimeout(() => location.reload(), 1000);
                    } else {
                        showAlert('Ошибка: ' + response.error, 'danger');
                    }
                }
            });
        }
        
        // Переключение активности опросника
        function toggleActive(toggle) {
            const id = toggle.dataset.id;
            const isActive = toggle.checked ? 1 : 0;
            
            $.ajax({
                url: 'api/toggle_questionnaire_active.php',
                method: 'POST',
                data: { 
                    id: id,
                    is_active: isActive 
                },
                dataType: 'json',
                success: function(response) {
                    if (response.success) {
                        // Обновляем отображение статуса
                        const questionnaireItem = toggle.closest('.questionnaire-item');
                        const statusBadge = questionnaireItem.querySelector('.status-badge');
                        
                        if (isActive) {
                            questionnaireItem.classList.remove('inactive');
                            statusBadge.className = 'status-badge active';
                            statusBadge.textContent = 'Активен';
                            questionnaireItem.dataset.status = 'active';
                            showAlert('Опросник активирован', 'success');
                        } else {
                            questionnaireItem.classList.add('inactive');
                            statusBadge.className = 'status-badge inactive';
                            statusBadge.textContent = 'Неактивен';
                            questionnaireItem.dataset.status = 'inactive';
                            showAlert('Опросник деактивирован', 'info');
                        }
                        
                        // Применяем текущие фильтры
                        applyFilters();
                    } else {
                        showAlert('Ошибка: ' + response.error, 'danger');
                        toggle.checked = !toggle.checked;
                    }
                },
                error: function() {
                    showAlert('Ошибка при обновлении статуса', 'danger');
                    toggle.checked = !toggle.checked;
                }
            });
        }
        
        // Сохранение метки
        function saveLabel(e) {
            e.preventDefault();
            
            const formData = {
                id: document.getElementById('label_edit_id').value,
                name: document.getElementById('label_name').value,
                color: document.getElementById('label_color').value
            };
            
            $.ajax({
                url: 'api/save_label.php',
                method: 'POST',
                data: formData,
                dataType: 'json',
                success: function(response) {
                    if (response.success) {
                        showAlert('Метка сохранена', 'success');
                        setTimeout(() => location.reload(), 1000);
                    } else {
                        showAlert('Ошибка: ' + response.error, 'danger');
                    }
                }
            });
        }
        
        // Редактирование метки
        function editLabel(btn) {
            const id = btn.dataset.id;
            const name = btn.dataset.name;
            const color = btn.dataset.color;
            
            document.getElementById('label_edit_id').value = id;
            document.getElementById('label_name').value = name;
            document.getElementById('label_color').value = color;
            
            document.getElementById('saveLabelBtn').innerHTML = '<i class="bi bi-pencil"></i> Обновить';
            document.getElementById('cancelLabelEdit').style.display = 'block';
        }
        
        // Отмена редактирования метки
        function cancelLabelEdit() {
            document.getElementById('label_edit_id').value = '';
            document.getElementById('label_name').value = '';
            document.getElementById('label_color').value = '#4361ee';
            document.getElementById('saveLabelBtn').innerHTML = '<i class="bi bi-save"></i> Сохранить';
            document.getElementById('cancelLabelEdit').style.display = 'none';
        }
        
        // Удаление метки
        function deleteLabel(btn) {
            if (!confirm('Удалить метку?')) return;
            
            const id = btn.dataset.id;
            
            $.ajax({
                url: 'api/delete_label.php',
                method: 'POST',
                data: { id: id },
                dataType: 'json',
                success: function(response) {
                    if (response.success) {
                        showAlert('Метка удалена', 'success');
                        setTimeout(() => location.reload(), 1000);
                    } else {
                        showAlert('Ошибка: ' + response.error, 'danger');
                    }
                }
            });
        }
        
        // Удаление метки с опросника
        function removeLabelFromQuestionnaire(btn) {
            const labelId = btn.dataset.labelId;
            const questionnaireId = btn.dataset.questionnaireId;
            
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
                        showAlert('Метка удалена', 'success');
                        setTimeout(() => location.reload(), 1000);
                    } else {
                        showAlert('Ошибка: ' + response.error, 'danger');
                    }
                }
            });
        }
        
        // ========== ФУНКЦИИ ФИЛЬТРАЦИИ ==========
        
        // Фильтрация по статусу
        function filterByStatus(status) {
            currentStatusFilter = status;
            
            // Обновляем активный класс у фильтров статуса
            document.querySelectorAll('.filter-badge').forEach(badge => {
                badge.classList.remove('active');
            });
            
            if (status === 'all') {
                document.getElementById('filterAll').classList.add('active');
            } else if (status === 'active') {
                document.getElementById('filterActive').classList.add('active');
            } else if (status === 'inactive') {
                document.getElementById('filterInactive').classList.add('active');
            }
            
            // Сохраняем состояние
            saveFilters();
            
            // Применяем фильтры
            applyFilters();
        }
        
        // Переключение фильтра по метке
        function toggleLabelFilter(labelId) {
            if (selectedLabelFilters.has(labelId)) {
                selectedLabelFilters.delete(labelId);
            } else {
                selectedLabelFilters.add(labelId);
            }
            
            // Обновляем выделение элементов фильтра
            updateLabelFilterSelection();
            
            // Сохраняем состояние
            saveFilters();
            
            // Применяем фильтры
            applyFilters();
        }
        
        // Фильтрация по одной метке (клик на метке в опроснике)
        function filterBySingleLabel(labelId) {
            // Очищаем другие фильтры
            selectedLabelFilters.clear();
            selectedLabelFilters.add(labelId);
            
            // Обновляем выделение
            updateLabelFilterSelection();
            
            // Сбрасываем фильтр статуса на "все"
            currentStatusFilter = 'all';
            document.querySelectorAll('.filter-badge').forEach(badge => {
                badge.classList.remove('active');
            });
            document.getElementById('filterAll').classList.add('active');
            
            // Сохраняем состояние
            saveFilters();
            
            // Применяем фильтры
            applyFilters();
        }
        
        // Обновление выделения элементов фильтра по меткам
        function updateLabelFilterSelection() {
            document.querySelectorAll('.filter-label-item').forEach(item => {
                const labelId = parseInt(item.dataset.labelId);
                if (selectedLabelFilters.has(labelId)) {
                    item.classList.add('selected');
                } else {
                    item.classList.remove('selected');
                }
            });
        }
        
        // Применение всех фильтров
        function applyFilters() {
            const questionnaireItems = document.querySelectorAll('.questionnaire-item');
            let visibleCount = 0;
            
            questionnaireItems.forEach(item => {
                const status = item.dataset.status;
                const itemLabels = item.dataset.labels ? item.dataset.labels.split(',').map(Number) : [];
                
                // Проверка фильтра по статусу
                let statusMatch = true;
                if (currentStatusFilter === 'active') {
                    statusMatch = status === 'active';
                } else if (currentStatusFilter === 'inactive') {
                    statusMatch = status === 'inactive';
                }
                
                // Проверка фильтра по меткам
                let labelsMatch = true;
                if (selectedLabelFilters.size > 0) {
                    // Опросник должен содержать ВСЕ выбранные метки
                    labelsMatch = Array.from(selectedLabelFilters).every(labelId => 
                        itemLabels.includes(labelId)
                    );
                }
                
                if (statusMatch && labelsMatch) {
                    item.classList.remove('filter-hidden');
                    visibleCount++;
                } else {
                    item.classList.add('filter-hidden');
                }
            });
            
            // Обновляем статистику
            document.getElementById('visibleCount').textContent = visibleCount;
            
            // Показываем сообщение, если нет видимых опросников
            const emptyMessage = document.querySelector('.empty-state');
            if (visibleCount === 0) {
                if (!emptyMessage) {
                    const questionnairesList = document.getElementById('questionnairesList');
                    const noResultsDiv = document.createElement('div');
                    noResultsDiv.className = 'empty-state';
                    noResultsDiv.id = 'noResultsMessage';
                    noResultsDiv.innerHTML = `
                        <i class="bi bi-search"></i>
                        <p>Нет опросников, соответствующих выбранным фильтрам</p>
                        <button class="btn btn-outline-primary btn-sm" onclick="clearAllFilters()">
                            <i class="bi bi-eraser"></i> Сбросить фильтры
                        </button>
                    `;
                    questionnairesList.appendChild(noResultsDiv);
                }
            } else {
                const noResultsMessage = document.getElementById('noResultsMessage');
                if (noResultsMessage) {
                    noResultsMessage.remove();
                }
            }
        }
        
        // Сброс всех фильтров
        function clearAllFilters() {
            currentStatusFilter = 'all';
            selectedLabelFilters.clear();
            
            // Обновляем UI
            document.querySelectorAll('.filter-badge').forEach(badge => {
                badge.classList.remove('active');
            });
            document.getElementById('filterAll').classList.add('active');
            
            updateLabelFilterSelection();
            
            // Сохраняем состояние
            saveFilters();
            
            // Применяем фильтры
            applyFilters();
        }
        
        // Сохранение состояния фильтров в localStorage
        function saveFilters() {
            const filters = {
                status: currentStatusFilter,
                labels: Array.from(selectedLabelFilters)
            };
            localStorage.setItem('questionnaireFilters', JSON.stringify(filters));
        }
        
        // Восстановление состояния фильтров из localStorage
        function restoreFilters() {
            const saved = localStorage.getItem('questionnaireFilters');
            if (saved) {
                try {
                    const filters = JSON.parse(saved);
                    currentStatusFilter = filters.status || 'all';
                    selectedLabelFilters = new Set(filters.labels || []);
                    
                    // Восстанавливаем UI
                    filterByStatus(currentStatusFilter);
                    updateLabelFilterSelection();
                    applyFilters();
                } catch (e) {
                    console.error('Ошибка восстановления фильтров:', e);
                }
            }
        }
        
        // Открытие модального окна опроса
        function openSurveyModal(btn) {
            const id = btn.dataset.id;
            const name = btn.dataset.name;
            const url = btn.dataset.url;
            
            // Сбрасываем состояние опроса
            surveyQuestions = [];
            surveySelectedTopics.clear();
            surveyStudentQuestions = [];
            
            // Устанавливаем заголовок
            document.getElementById('surveyQuestionnaireName').textContent = name;
            document.getElementById('surveyCurrentName').textContent = name;
            
            // Показываем модальное окно
            const surveyModal = new bootstrap.Modal(document.getElementById('surveyModal'));
            surveyModal.show();
            
            // Загружаем вопросы
            loadSurveyQuestions(url, name);
        }
        
        // Загрузка вопросов для опроса
        function loadSurveyQuestions(url, name) {
            // Показываем загрузку
            document.getElementById('surveyTopicsContainer').innerHTML = `
                <div class="empty-state">
                    <div class="spinner-border text-primary" role="status">
                        <span class="visually-hidden">Загрузка...</span>
                    </div>
                    <p class="mt-2">Загрузка вопросов...</p>
                </div>
            `;
            
            fetch(url)
                .then(response => {
                    if (!response.ok) {
                        throw new Error(`Ошибка загрузки: ${response.status}`);
                    }
                    return response.text();
                })
                .then(data => {
                    parseSurveyTSVData(data, true);
                    displaySurveyTopics();
                    updateSurveyQuestionsCount();
                    showSurveyTopicsControls();
                    
                    surveyCurrentDataSource = `Опросник: ${name}`;
                    updateSurveyDataSourceInfo(`Вопросы загружены из опросника: ${name}`);
                    
                    // Выбираем первую тему по умолчанию
                    if (surveyQuestions.length > 0) {
                        const firstTopic = Object.keys(groupSurveyByTopic(surveyQuestions))[0];
                        if (firstTopic) {
                            surveySelectedTopics.add(firstTopic);
                            updateSurveyTopicSelection(firstTopic);
                            displaySurveyQuestionsByTopics();
                        }
                    }
                })
                .catch(error => {
                    console.error('Ошибка загрузки:', error);
                    document.getElementById('surveyTopicsContainer').innerHTML = `
                        <div class="empty-state text-danger">
                            <i class="bi bi-exclamation-triangle"></i>
                            <p>Ошибка загрузки вопросов</p>
                        </div>
                    `;
                });
        }
        
        // Парсинг TSV данных для опроса
        function parseSurveyTSVData(tsvContent, skipHeader = false) {
            surveyQuestions = [];
            const lines = tsvContent.split('\n');
            let startIndex = 0;
            
            if (skipHeader && lines.length > 0) {
                startIndex = 1;
            }
            
            for (let i = startIndex; i < lines.length; i++) {
                const line = lines[i].trim();
                if (line === '') continue;
                
                const parts = line.split('\t');
                
                if (parts.length >= 2) {
                    const topic = parts[0].trim();
                    const question = parts[1].trim();
                    const note = parts.length >= 3 ? parts[2].trim() : '';
                    
                    if (topic === '' && question === '') continue;
                    
                    surveyQuestions.push({
                        id: i,
                        topic: topic,
                        question: question,
                        note: note
                    });
                }
            }
            
            // Активируем кнопки
            document.getElementById('surveyRandomQuestionBtn').disabled = surveyQuestions.length === 0;
            document.getElementById('surveyClearAllBtn').disabled = surveyQuestions.length === 0;
            document.getElementById('surveyExportQuestionsBtn').disabled = surveyQuestions.length === 0;
        }
        
        // Группировка вопросов по темам
        function groupSurveyByTopic(questionsArray) {
            return questionsArray.reduce((groups, question) => {
                const topic = question.topic;
                if (!groups[topic]) {
                    groups[topic] = [];
                }
                groups[topic].push(question);
                return groups;
            }, {});
        }
        
        // Отображение тем в опросе
        function displaySurveyTopics() {
            const topicsContainer = document.getElementById('surveyTopicsContainer');
            topicsContainer.innerHTML = '';
            
            const topics = Object.keys(groupSurveyByTopic(surveyQuestions));
            
            if (topics.length === 0) {
                topicsContainer.innerHTML = '<div class="empty-state"><i class="bi bi-tag"></i><p>Темы не найдены</p></div>';
                return;
            }
            
            topics.forEach(topic => {
                const topicQuestions = surveyQuestions.filter(q => q.topic === topic);
                const topicId = `survey-topic-${topic.replace(/\s+/g, '-').toLowerCase()}`;
                
                const topicHTML = `
                    <div class="form-check mb-2">
                        <input class="form-check-input survey-topic-checkbox" type="checkbox" value="${topic}" id="${topicId}">
                        <label class="form-check-label" for="${topicId}">
                            <span class="badge bg-primary rounded-pill">${topicQuestions.length}</span>
                            ${topic}
                        </label>
                    </div>
                `;
                
                topicsContainer.innerHTML += topicHTML;
            });
            
            // Назначение обработчиков событий для чекбоксов тем
            document.querySelectorAll('.survey-topic-checkbox').forEach(checkbox => {
                checkbox.addEventListener('change', function() {
                    const topic = this.value;
                    
                    if (this.checked) {
                        surveySelectedTopics.add(topic);
                    } else {
                        surveySelectedTopics.delete(topic);
                    }
                    
                    displaySurveyQuestionsByTopics();
                    updateSurveyFilteredQuestionsCount();
                });
            });
            
            // Назначаем обработчики для кнопок управления темами
            document.getElementById('surveySelectAllTopicsBtn').addEventListener('click', selectAllSurveyTopics);
            document.getElementById('surveyDeselectAllTopicsBtn').addEventListener('click', deselectAllSurveyTopics);
        }
        
        // Показать/скрыть элементы управления темами
        function showSurveyTopicsControls() {
            const topicsControls = document.getElementById('surveyTopicsControls');
            if (surveyQuestions.length > 0) {
                topicsControls.style.display = 'block';
            } else {
                topicsControls.style.display = 'none';
            }
        }
        
        // Выбрать все темы в опросе
        function selectAllSurveyTopics() {
            const topics = Object.keys(groupSurveyByTopic(surveyQuestions));
            surveySelectedTopics.clear();
            
            topics.forEach(topic => {
                surveySelectedTopics.add(topic);
                updateSurveyTopicSelection(topic);
            });
            
            displaySurveyQuestionsByTopics();
            updateSurveyFilteredQuestionsCount();
        }
        
        // Снять выделение со всех тем в опросе
        function deselectAllSurveyTopics() {
            const topics = Object.keys(groupSurveyByTopic(surveyQuestions));
            
            topics.forEach(topic => {
                surveySelectedTopics.delete(topic);
                updateSurveyTopicSelection(topic, false);
            });
            
            displaySurveyQuestionsByTopics();
            updateSurveyFilteredQuestionsCount();
        }
        
        // Обновление выбора темы в опросе
        function updateSurveyTopicSelection(topic, select = true) {
            const topicCheckbox = document.getElementById(`survey-topic-${topic.replace(/\s+/g, '-').toLowerCase()}`);
            if (topicCheckbox) {
                topicCheckbox.checked = select;
            }
        }
        
        // Отображение вопросов по выбранным темам в опросе
        function displaySurveyQuestionsByTopics() {
            const questionsContainer = document.getElementById('surveyQuestionsContainer');
            const selectedTopicInfo = document.getElementById('surveySelectedTopicInfo');
            
            if (surveySelectedTopics.size === 0) {
                questionsContainer.innerHTML = `
                    <div class="empty-state">
                        <i class="bi bi-question-square"></i>
                        <p>Выберите тему, чтобы увидеть вопросы</p>
                    </div>
                `;
                selectedTopicInfo.style.display = 'none';
                updateSurveyFilteredQuestionsCount();
                return;
            }
            
            const filteredQuestions = surveyQuestions.filter(q => surveySelectedTopics.has(q.topic));
            
            if (filteredQuestions.length === 0) {
                questionsContainer.innerHTML = `
                    <div class="empty-state">
                        <i class="bi bi-question-square"></i>
                        <p>По выбранным темам вопросы не найдены</p>
                    </div>
                `;
                selectedTopicInfo.style.display = 'none';
                updateSurveyFilteredQuestionsCount();
                return;
            }
            
            selectedTopicInfo.style.display = 'block';
            document.getElementById('surveyCurrentTopicsCount').textContent = surveySelectedTopics.size;
            
            questionsContainer.innerHTML = '';
            
            filteredQuestions.forEach(question => {
                const questionElement = document.createElement('div');
                questionElement.className = 'question-item';
                questionElement.innerHTML = `
                    <div class="d-flex justify-content-between align-items-start">
                        <div class="flex-grow-1">
                            <strong>${escapeHtml(question.question)}</strong>
                            ${question.note ? `<div class="text-muted small mt-1"><i class="bi bi-info-circle"></i> ${escapeHtml(question.note)}</div>` : ''}
                        </div>
                        <span class="badge-theme flex-shrink-0 ms-2">${question.topic}</span>
                    </div>
                    <div class="play-icon">
                        <i class="bi bi-volume-up"></i>
                    </div>
                `;
                
                questionElement.addEventListener('click', () => {
                    addSurveyQuestionToStudent(question);
                });
                
                questionsContainer.appendChild(questionElement);
            });
            
            updateSurveyFilteredQuestionsCount();
        }
        
        // Добавление вопроса в список ученика в опросе
        function addSurveyQuestionToStudent(question) {
            if (surveyStudentQuestions.some(q => q.id === question.id)) {
                showAlert('Этот вопрос уже добавлен', 'warning');
                return;
            }
            
            surveyStudentQuestions.push(question);
            
            displaySurveyStudentQuestions();
            updateSurveyStudentQuestionsCount();
            
            if (surveySpeechEnabled) {
                speakSurveyQuestion(question.question);
            }
            
            showAlert(`Вопрос добавлен`, 'success');
        }
        
        // Добавление случайного вопроса в опросе
        function addSurveyRandomQuestion() {
            if (surveySelectedTopics.size === 0) {
                showAlert('Сначала выберите тему', 'warning');
                return;
            }
            
            const filteredQuestions = surveyQuestions.filter(q => surveySelectedTopics.has(q.topic));
            
            if (filteredQuestions.length === 0) {
                showAlert('Нет вопросов по выбранным темам', 'warning');
                return;
            }
            
            // Исключаем уже добавленные вопросы
            const availableQuestions = filteredQuestions.filter(q => 
                !surveyStudentQuestions.some(sq => sq.id === q.id)
            );
            
            if (availableQuestions.length === 0) {
                showAlert('Все вопросы из выбранных тем уже добавлены', 'warning');
                return;
            }
            
            const randomIndex = Math.floor(Math.random() * availableQuestions.length);
            const randomQuestion = availableQuestions[randomIndex];
            
            addSurveyQuestionToStudent(randomQuestion);
        }
        
        // Отображение вопросов ученика в опросе
        function displaySurveyStudentQuestions() {
            const container = document.getElementById('surveyStudentQuestionsContainer');
            
            if (surveyStudentQuestions.length === 0) {
                container.innerHTML = `
                    <div class="empty-state">
                        <i class="bi bi-journal-plus"></i>
                        <p>Добавьте вопросы из списка слева</p>
                    </div>
                `;
                return;
            }
            
            container.innerHTML = '';
            
            surveyStudentQuestions.forEach((question, index) => {
                const questionElement = document.createElement('div');
                questionElement.className = 'student-question-item';
                questionElement.innerHTML = `
                    <div class="d-flex justify-content-between align-items-start">
                        <div class="flex-grow-1" style="padding-right: 30px;">
                            <span class="badge bg-secondary rounded-pill">${index + 1}</span>
                            <strong>${escapeHtml(question.question)}</strong>
                            ${question.note ? `<div class="text-muted small mt-1"><i class="bi bi-info-circle"></i> ${escapeHtml(question.note)}</div>` : ''}
                            <div class="small mt-1"><span class="badge bg-primary">${question.topic}</span></div>
                        </div>
                        <button class="btn btn-sm btn-outline-danger survey-remove-btn flex-shrink-0" data-id="${question.id}">
                            <i class="bi bi-x"></i>
                        </button>
                    </div>
                    <div class="play-icon">
                        <i class="bi bi-volume-up"></i>
                    </div>
                `;
                
                questionElement.addEventListener('click', (e) => {
                    if (!e.target.closest('.survey-remove-btn')) {
                        replaySurveyQuestion(question, questionElement);
                    }
                });
                
                container.appendChild(questionElement);
            });
            
            document.querySelectorAll('.survey-remove-btn').forEach(button => {
                button.addEventListener('click', function(e) {
                    e.stopPropagation();
                    const questionId = parseInt(this.dataset.id);
                    removeSurveyQuestionFromStudent(questionId);
                });
            });
        }
        
        // Воспроизвести вопрос повторно в опросе
        function replaySurveyQuestion(question, element) {
            if (surveyCurrentlyPlayingQuestion === question.id) {
                surveySpeechSynth.cancel();
                return;
            }
            
            document.querySelectorAll('.playing').forEach(el => {
                el.classList.remove('playing');
            });
            
            element.classList.add('playing');
            surveyCurrentlyPlayingQuestion = question.id;
            
            speakSurveyQuestion(question.question);
        }
        
        // Удаление вопроса из списка ученика в опросе
        function removeSurveyQuestionFromStudent(questionId) {
            surveyStudentQuestions = surveyStudentQuestions.filter(q => q.id !== questionId);
            displaySurveyStudentQuestions();
            updateSurveyStudentQuestionsCount();
        }
        
        // Очистка всех вопросов в опросе
        function clearAllSurveyQuestions() {
            if (surveyStudentQuestions.length === 0) return;
            
            if (confirm('Вы уверены, что хотите удалить все вопросы?')) {
                surveyStudentQuestions = [];
                displaySurveyStudentQuestions();
                updateSurveyStudentQuestionsCount();
                showAlert('Все вопросы удалены', 'info');
            }
        }
        
        // Показать модальное окно экспорта в опросе
        function showSurveyExportModal() {
            if (surveyStudentQuestions.length === 0) {
                showAlert('Нет вопросов для экспорта', 'warning');
                return;
            }
            
            updateSurveyExportPreview();
            const modal = new bootstrap.Modal(document.getElementById('surveyExportModal'));
            modal.show();
        }
        
        // Обновить предпросмотр экспорта в опросе
        function updateSurveyExportPreview() {
            const previewContainer = document.getElementById('surveyExportPreview');
            const previewCount = document.getElementById('surveyExportPreviewCount');
            const format = document.getElementById('surveyExportFormat').value;
            
            previewCount.textContent = surveyStudentQuestions.length;
            previewContainer.innerHTML = '';
            
            if (surveyStudentQuestions.length === 0) {
                previewContainer.innerHTML = '<div class="text-muted">Нет вопросов для экспорта</div>';
                return;
            }
            
            let previewHTML = '';
            
            surveyStudentQuestions.forEach((question, index) => {
                switch(format) {
                    case 'simple':
                        previewHTML += `<div class="export-preview-item">${escapeHtml(question.question)}</div>`;
                        break;
                    case 'detailed':
                        previewHTML += `
                            <div class="export-preview-item">
                                <strong>${escapeHtml(question.question)}</strong>
                                <div class="small text-muted">Тема: ${escapeHtml(question.topic)}</div>
                                ${question.note ? `<div class="small text-muted">Примечание: ${escapeHtml(question.note)}</div>` : ''}
                            </div>
                        `;
                        break;
                    case 'numbered':
                        previewHTML += `<div class="export-preview-item">${index + 1}. ${escapeHtml(question.question)}</div>`;
                        break;
                }
            });
            
            previewContainer.innerHTML = previewHTML;
        }
        
        // Экспорт вопросов из опроса
        function exportSurveyQuestions() {
            if (surveyStudentQuestions.length === 0) {
                showAlert('Нет вопросов для экспорта', 'warning');
                return;
            }
            
            const format = document.getElementById('surveyExportFormat').value;
            let fileName = document.getElementById('surveyExportFileName').value.trim();
            
            if (!fileName.toLowerCase().endsWith('.txt')) {
                fileName += '.txt';
            }
            
            let exportText = '';
            
            switch(format) {
                case 'simple':
                    exportText = `Вопросы для ученика (${surveyStudentQuestions.length} вопросов)\n`;
                    exportText += `Сгенерировано: ${new Date().toLocaleString()}\n\n`;
                    surveyStudentQuestions.forEach(q => {
                        exportText += `${q.question}\n\n`;
                    });
                    break;
                    
                case 'detailed':
                    exportText = `Вопросы для ученика (${surveyStudentQuestions.length} вопросов)\n`;
                    exportText += `Сгенерировано: ${new Date().toLocaleString()}\n`;
                    exportText += `Источник данных: ${surveyCurrentDataSource}\n\n`;
                    surveyStudentQuestions.forEach((q, index) => {
                        exportText += `Вопрос ${index + 1}:\n`;
                        exportText += `  Текст: ${q.question}\n`;
                        exportText += `  Тема: ${q.topic}\n`;
                        if (q.note) exportText += `  Примечание: ${q.note}\n`;
                        exportText += '\n';
                    });
                    break;
                    
                case 'numbered':
                    exportText = `Вопросы для ученика (${surveyStudentQuestions.length} вопросов)\n`;
                    exportText += `Сгенерировано: ${new Date().toLocaleString()}\n\n`;
                    surveyStudentQuestions.forEach((q, index) => {
                        exportText += `${index + 1}. ${q.question}\n`;
                    });
                    break;
            }
            
            const blob = new Blob([exportText], { type: 'text/plain;charset=utf-8' });
            const url = URL.createObjectURL(blob);
            const a = document.createElement('a');
            a.href = url;
            a.download = fileName;
            document.body.appendChild(a);
            a.click();
            document.body.removeChild(a);
            URL.revokeObjectURL(url);
            
            const modal = bootstrap.Modal.getInstance(document.getElementById('surveyExportModal'));
            modal.hide();
            
            showAlert(`Экспортировано ${surveyStudentQuestions.length} вопросов`, 'success');
        }
        
        // Инициализация синтеза речи для опроса
        function initSurveySpeechSynthesis() {
            surveyVoices = surveySpeechSynth.getVoices();
            
            if (surveyVoices.length === 0) {
                surveySpeechSynth.addEventListener('voiceschanged', function() {
                    surveyVoices = surveySpeechSynth.getVoices();
                });
            }
            
            surveySpeechSynth.addEventListener('end', function() {
                document.querySelectorAll('.playing').forEach(el => {
                    el.classList.remove('playing');
                });
                surveyCurrentlyPlayingQuestion = null;
            });
            
            document.getElementById('surveyVoiceToggle').addEventListener('change', toggleSurveyVoice);
            document.getElementById('surveyTestVoiceBtn').addEventListener('click', testSurveyVoice);
            document.getElementById('surveyRandomQuestionBtn').addEventListener('click', addSurveyRandomQuestion);
            document.getElementById('surveyClearAllBtn').addEventListener('click', clearAllSurveyQuestions);
            document.getElementById('surveyExportQuestionsBtn').addEventListener('click', showSurveyExportModal);
            document.getElementById('surveyConfirmExportBtn').addEventListener('click', exportSurveyQuestions);
            document.getElementById('surveyExportFormat').addEventListener('change', updateSurveyExportPreview);
            document.getElementById('surveyExportFileName').addEventListener('input', function(e) {
                let fileName = e.target.value.trim().replace(/\.txt$/i, '');
                if (fileName === '') fileName = 'вопросы-для-ученика';
                e.target.value = fileName;
            });
        }
        
        // Включение/выключение озвучки в опросе
        function toggleSurveyVoice() {
            const toggle = document.getElementById('surveyVoiceToggle');
            const statusText = document.getElementById('surveyVoiceStatusText');
            const statusIndicator = document.querySelector('#surveyVoiceToggle + label .status-indicator');
            
            surveySpeechEnabled = toggle.checked;
            
            if (surveySpeechEnabled) {
                statusText.textContent = 'Озвучка включена';
                statusIndicator.className = 'status-indicator status-on';
            } else {
                statusText.textContent = 'Озвучка отключена';
                statusIndicator.className = 'status-indicator status-off';
                surveySpeechSynth.cancel();
            }
        }
        
        // Тест озвучки в опросе
        function testSurveyVoice() {
            if (!surveySpeechEnabled) {
                showAlert('Включите озвучку для тестирования', 'warning');
                return;
            }
            
            speakSurveyQuestion("Тестовое сообщение. Озвучка работает корректно.");
        }
        
        // Озвучивание вопроса в опросе
        function speakSurveyQuestion(text) {
            if (!surveySpeechSynth) return;
            
            surveySpeechSynth.cancel();
            
            const utterance = new SpeechSynthesisUtterance(text);
            utterance.lang = 'ru-RU';
            utterance.rate = 0.9;
            utterance.pitch = 1;
            utterance.volume = 1;
            
            const russianVoice = surveyVoices.find(voice => voice.lang.startsWith('ru'));
            if (russianVoice) {
                utterance.voice = russianVoice;
            }
            
            surveySpeechSynth.speak(utterance);
        }
        
        // Экранирование HTML
        function escapeHtml(text) {
            const div = document.createElement('div');
            div.textContent = text;
            return div.innerHTML;
        }
        
        // Обновление счетчиков в опросе
        function updateSurveyQuestionsCount() {
            document.getElementById('surveyTotalQuestionsCount').textContent = `${surveyQuestions.length} вопросов`;
        }
        
        function updateSurveyFilteredQuestionsCount() {
            const filteredQuestions = surveyQuestions.filter(q => surveySelectedTopics.has(q.topic));
            document.getElementById('surveyFilteredQuestionsCount').textContent = `${filteredQuestions.length} вопросов`;
        }
        
        function updateSurveyStudentQuestionsCount() {
            document.getElementById('surveyStudentQuestionsCount').textContent = `${surveyStudentQuestions.length} вопросов`;
        }
        
        function updateSurveyDataSourceInfo(info) {
            document.getElementById('surveyDataSourceInfo').textContent = info;
        }
        
        // Показать уведомление
        function showAlert(message, type) {
            const existingAlert = document.querySelector('.alert-dismissible');
            if (existingAlert) {
                existingAlert.remove();
            }
            
            const alertHTML = `
                <div class="alert alert-${type} alert-dismissible fade show position-fixed top-0 end-0 m-3" role="alert" style="z-index: 9999; max-width: 350px;">
                    <strong>${type === 'success' ? '✓' : type === 'danger' ? '✗' : type === 'warning' ? '⚠' : 'ℹ'}</strong> ${message}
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
    </script>
</body>
</html>