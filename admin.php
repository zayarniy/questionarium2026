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
$allLabels = $stmt->fetchAll();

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

// Форматирование дат
function formatDate($date) {
    if (!$date) return '—';
    $d = new DateTime($date);
    return $d->format('d.m.Y H:i');
}
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Управление - Questionarium</title>
    <link rel="icon" type="image/x-icon" href="favicon.ico">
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
        
        /* Метки */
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
        
        /* Карточка опросника */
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
        
        /* Статистика */
        .stats-row {
            display: flex;
            gap: 1rem;
            margin-bottom: 0.5rem;
        }
        
        .stat-item {
            display: flex;
            align-items: center;
            gap: 0.25rem;
            font-size: 0.85rem;
            color: var(--dark-color);
        }
        
        .stat-item i {
            color: var(--primary-color);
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
        
        /* Дата */
        .date-info {
            font-size: 0.8rem;
            color: #6c757d;
            margin-top: 0.5rem;
            padding-top: 0.5rem;
            border-top: 1px dashed #dee2e6;
        }
        
        .date-info i {
            margin-right: 0.25rem;
        }
        
        /* Модальное окно */
        .modal-header {
            background: linear-gradient(135deg, var(--primary-color), var(--secondary-color));
            color: white;
            border-radius: 15px 15px 0 0 !important;
        }
        
        .modal-content {
            border: none;
            border-radius: 15px;
        }
        
        /* Формы */
        .form-container {
            background-color: #fff;
            border-radius: 10px;
            padding: 1.5rem;
        }
        
        .form-actions {
            display: flex;
            gap: 0.5rem;
            margin-top: 1.5rem;
        }
        
        .form-actions .btn {
            flex: 1;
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
        
        /* Список меток */
        .label-item {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 0.75rem;
            border: 1px solid #dee2e6;
            border-radius: 8px;
            margin-bottom: 0.5rem;
            background-color: #fff;
            transition: all 0.2s;
        }
        
        .label-item:hover {
            box-shadow: 0 2px 8px rgba(0,0,0,0.1);
        }
        
        .label-color-preview {
            width: 20px;
            height: 20px;
            border-radius: 4px;
            margin-right: 0.5rem;
        }
        
        .label-actions {
            display: flex;
            gap: 0.25rem;
        }
        
        /* Адаптивность */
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
            
            .questionnaire-actions {
                width: 100%;
                justify-content: flex-start;
            }
            
            .form-actions {
                flex-direction: column;
            }
            
            .stats-row {
                flex-wrap: wrap;
            }
        }
        
        /* Индикатор загрузки */
        .loading-overlay {
            display: none;
            position: fixed;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: rgba(255,255,255,0.8);
            z-index: 9999;
            justify-content: center;
            align-items: center;
        }
        
        .loading-overlay.show {
            display: flex;
        }
        
        .spinner-container {
            text-align: center;
            background: white;
            padding: 2rem;
            border-radius: 10px;
            box-shadow: 0 0 20px rgba(0,0,0,0.1);
        }
        
        /* Навигация по вкладкам */
        .nav-tabs .nav-link {
            color: var(--primary-color);
            font-weight: 500;
        }
        
        .nav-tabs .nav-link.active {
            color: var(--secondary-color);
            font-weight: 600;
        }
        
        /* Кнопка обновления */
        .btn-refresh {
            color: var(--primary-color);
            border-color: var(--primary-color);
        }
        
        .btn-refresh:hover {
            background-color: var(--primary-color);
            color: white;
        }
        
        .refresh-spinner {
            display: inline-block;
            width: 1rem;
            height: 1rem;
            border: 2px solid currentColor;
            border-right-color: transparent;
            border-radius: 50%;
            animation: spinner 0.75s linear infinite;
        }
        
        @keyframes spinner {
            to { transform: rotate(360deg); }
        }
    </style>
</head>
<body>
    <!-- Оверлей загрузки -->
    <div class="loading-overlay" id="loadingOverlay">
        <div class="spinner-container">
            <div class="spinner-border text-primary" style="width: 3rem; height: 3rem;" role="status">
                <span class="visually-hidden">Загрузка...</span>
            </div>
            <p class="mt-3 mb-0">Сохранение...</p>
        </div>
    </div>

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
        <ul class="nav nav-tabs mb-4" id="myTab" role="tablist">
            <li class="nav-item" role="presentation">
                <button class="nav-link active" id="questionnaires-tab" data-bs-toggle="tab" data-bs-target="#questionnaires" type="button" role="tab">
                    <i class="bi bi-list-check"></i> Опросники
                </button>
            </li>
            <li class="nav-item" role="presentation">
                <button class="nav-link" id="add-questionnaire-tab" data-bs-toggle="tab" data-bs-target="#add-questionnaire" type="button" role="tab">
                    <i class="bi bi-plus-circle"></i> Добавить опросник
                </button>
            </li>
            <li class="nav-item" role="presentation">
                <button class="nav-link" id="labels-tab" data-bs-toggle="tab" data-bs-target="#labels" type="button" role="tab">
                    <i class="bi bi-tags"></i> Метки
                </button>
            </li>
            <li class="nav-item" role="presentation">
                <button class="nav-link" id="add-label-tab" data-bs-toggle="tab" data-bs-target="#add-label" type="button" role="tab">
                    <i class="bi bi-plus-circle"></i> Добавить метку
                </button>
            </li>
        </ul>

        <!-- Содержимое вкладок -->
        <div class="tab-content" id="myTabContent">
            <!-- Вкладка со списком опросников -->
            <div class="tab-pane fade show active" id="questionnaires" role="tabpanel">
                <div class="row">
                    <div class="col-12">
                        <div class="card theme-card">
                            <div class="card-header bg-primary text-white d-flex justify-content-between align-items-center">
                                <h5 class="mb-0"><i class="bi bi-list-check"></i> Мои опросники</h5>
                                <span class="badge bg-light text-dark" id="totalQuestionnairesCount"><?php echo count($questionnaires); ?></span>
                            </div>
                            <div class="card-body">
                                <!-- Панель фильтрации -->
                                <div class="filter-panel">
                                    <div class="filter-title">
                                        <i class="bi bi-funnel"></i> Фильтры
                                    </div>
                                    
                                    <!-- Фильтр по статусу активности -->
                                    <div class="filter-actions mb-3">
                                        <span class="filter-badge active" onclick="filterByStatus('all')" id="filterAll">
                                            <i class="bi bi-list"></i> Все
                                        </span>
                                        <span class="filter-badge" onclick="filterByStatus('active')" id="filterActive">
                                            <i class="bi bi-check-circle"></i> Активные
                                        </span>
                                        <span class="filter-badge" onclick="filterByStatus('inactive')" id="filterInactive">
                                            <i class="bi bi-x-circle"></i> Неактивные
                                        </span>
                                    </div>
                                    
                                    <!-- Фильтр по меткам -->
                                    <?php if (!empty($allLabels)): ?>
                                        <div class="filter-title">
                                            <i class="bi bi-tags"></i> Фильтр по меткам
                                        </div>
                                        <div class="filter-labels" id="labelFilters">
                                            <?php 
                                            foreach ($allLabels as $label): 
                                                $count = 0;
                                                foreach ($questionnaire_labels as $labels) {
                                                    foreach ($labels as $l) {
                                                        if ($l['id'] == $label['id']) $count++;
                                                    }
                                                }
                                            ?>
                                                <span class="filter-label-item" data-label-id="<?php echo $label['id']; ?>" 
                                                      style="border-left: 3px solid <?php echo $label['color']; ?>"
                                                      onclick="toggleLabelFilter(<?php echo $label['id']; ?>)">
                                                    <?php echo htmlspecialchars($label['name']); ?>
                                                    <span class="badge bg-secondary"><?php echo $count; ?></span>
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
                                                    
                                                    <!-- Статистика вопросов и тем -->
                                                    <div class="stats-row">
                                                        <span class="stat-item">
                                                            <i class="bi bi-question-circle"></i>
                                                            Вопросов: <strong class="question-count" data-id="<?php echo $q['id']; ?>"><?php echo $q['question_count']; ?></strong>
                                                        </span>
                                                        <span class="stat-item">
                                                            <i class="bi bi-tags"></i>
                                                            Тем: <strong class="topic-count" data-id="<?php echo $q['id']; ?>"><?php echo $q['topic_count']; ?></strong>
                                                        </span>
                                                    </div>
                                                    
                                                    <!-- Метки опросника -->
                                                    <?php if (isset($questionnaire_labels[$q['id']]) && !empty($questionnaire_labels[$q['id']])): ?>
                                                        <div class="labels-container mb-2">
                                                            <?php foreach ($questionnaire_labels[$q['id']] as $label): ?>
                                                                <span class="label-badge" style="background-color: <?php echo $label['color']; ?>" 
                                                                      onclick="filterBySingleLabel(<?php echo $label['id']; ?>)">
                                                                    <?php echo htmlspecialchars($label['name']); ?>
                                                                    <i class="bi bi-x remove-label" data-label-id="<?php echo $label['id']; ?>" data-questionnaire-id="<?php echo $q['id']; ?>"></i>
                                                                </span>
                                                            <?php endforeach; ?>
                                                        </div>
                                                    <?php endif; ?>
                                                    
                                                    <!-- Информация о датах -->
                                                    <div class="date-info">
                                                        <small>
                                                            <i class="bi bi-calendar-plus"></i> Создан: <?php echo formatDate($q['created_at']); ?>
                                                            <?php if ($q['created_at'] != $q['updated_at']): ?>
                                                                <br><i class="bi bi-calendar-check"></i> Изменен: <?php echo formatDate($q['updated_at']); ?>
                                                            <?php endif; ?>
                                                        </small>
                                                    </div>
                                                </div>
                                                <div class="questionnaire-actions">
                                                    <!-- Кнопка перечитывания (НОВАЯ) -->
                                                    <button class="btn btn-sm btn-outline-primary btn-refresh refresh-questionnaire" 
                                                            data-id="<?php echo $q['id']; ?>"
                                                            onclick="refreshQuestionnaireStats(<?php echo $q['id']; ?>, this)"
                                                            title="Обновить статистику">
                                                        <i class="bi bi-arrow-repeat"></i>
                                                    </button>
                                                    
                                                    <!-- Переключатель активности -->
                                                    <div class="active-toggle">
                                                        <div class="form-check form-switch">
                                                            <input class="form-check-input toggle-active" 
                                                                   type="checkbox" 
                                                                   data-id="<?php echo $q['id']; ?>"
                                                                   <?php echo $q['is_active'] ? 'checked' : ''; ?>>
                                                        </div>
                                                    </div>
                                                    
                                                    <!-- Кнопка для проведения опроса -->
                                                    <a href="survey.php?id=<?php echo $q['id']; ?>" class="btn btn-sm btn-success" target="_blank" title="Провести опрос">
                                                        <i class="bi bi-mic"></i> <span class="d-none d-sm-inline">Опрос</span>
                                                    </a>
                                                    
                                                    <button class="btn btn-sm btn-outline-primary edit-questionnaire" 
                                                            data-id="<?php echo $q['id']; ?>"
                                                            onclick="openEditModal(<?php echo $q['id']; ?>)">
                                                        <i class="bi bi-pencil"></i>
                                                    </button>
                                                    
                                                    <button class="btn btn-sm btn-outline-danger delete-questionnaire" 
                                                            data-id="<?php echo $q['id']; ?>"
                                                            onclick="deleteQuestionnaire(<?php echo $q['id']; ?>)">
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

            <!-- Вкладка добавления опросника -->
            <div class="tab-pane fade" id="add-questionnaire" role="tabpanel">
                <div class="row">
                    <div class="col-lg-8 mx-auto">
                        <div class="card theme-card">
                            <div class="card-header bg-primary text-white">
                                <h5 class="mb-0"><i class="bi bi-plus-circle"></i> Добавить новый опросник</h5>
                            </div>
                            <div class="card-body">
                                <form id="addQuestionnaireForm" class="needs-validation" novalidate>
                                    <div class="mb-3">
                                        <label for="add_name" class="form-label">Название <span class="text-danger">*</span></label>
                                        <input type="text" class="form-control" id="add_name" required>
                                        <div class="invalid-feedback">Введите название опросника</div>
                                    </div>
                                    
                                    <div class="mb-3">
                                        <label for="add_description" class="form-label">Описание</label>
                                        <textarea class="form-control" id="add_description" rows="2"></textarea>
                                    </div>
                                    
                                    <div class="mb-3">
                                        <label for="add_url" class="form-label">URL опросника (TSV) <span class="text-danger">*</span></label>
                                        <input type="url" class="form-control" id="add_url" required>
                                        <div class="invalid-feedback">Введите корректный URL</div>
                                        <div class="form-text">Ссылка на TSV-файл с вопросами (тема, вопрос, примечание)</div>
                                    </div>
                                    
                                    <div class="mb-3">
                                        <label class="form-label">Метки</label>
                                        <div class="border rounded p-3" id="add_labels_container">
                                            <?php if (empty($allLabels)): ?>
                                                <p class="text-muted mb-0">Нет доступных меток. Создайте метки на вкладке "Добавить метку".</p>
                                            <?php else: ?>
                                                <div class="row">
                                                    <?php foreach ($allLabels as $label): ?>
                                                        <div class="col-md-4 mb-2">
                                                            <div class="form-check">
                                                                <input class="form-check-input add-label-checkbox" type="checkbox" 
                                                                       value="<?php echo $label['id']; ?>" 
                                                                       id="add_label_<?php echo $label['id']; ?>">
                                                                <label class="form-check-label" for="add_label_<?php echo $label['id']; ?>">
                                                                    <span class="label-badge" style="background-color: <?php echo $label['color']; ?>">
                                                                        <?php echo htmlspecialchars($label['name']); ?>
                                                                    </span>
                                                                </label>
                                                            </div>
                                                        </div>
                                                    <?php endforeach; ?>
                                                </div>
                                            <?php endif; ?>
                                        </div>
                                    </div>
                                    
                                    <div class="mb-3">
                                        <div class="form-check form-switch">
                                            <input class="form-check-input" type="checkbox" id="add_is_active" checked>
                                            <label class="form-check-label" for="add_is_active">
                                                <span class="status-indicator status-on"></span>
                                                Активен (отображается в публичной ссылке)
                                            </label>
                                        </div>
                                    </div>
                                    
                                    <div class="form-actions">
                                        <button type="submit" class="btn btn-primary">
                                            <i class="bi bi-save"></i> Сохранить
                                        </button>
                                        <button type="button" class="btn btn-secondary" onclick="clearAddQuestionnaireForm()">
                                            <i class="bi bi-x-circle"></i> Очистить
                                        </button>
                                    </div>
                                </form>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Вкладка со списком меток -->
            <div class="tab-pane fade" id="labels" role="tabpanel">
                <div class="row">
                    <div class="col-12">
                        <div class="card theme-card">
                            <div class="card-header bg-primary text-white d-flex justify-content-between align-items-center">
                                <h5 class="mb-0"><i class="bi bi-tags"></i> Мои метки</h5>
                                <span class="badge bg-light text-dark"><?php echo count($allLabels); ?></span>
                            </div>
                            <div class="card-body">
                                <div id="labelsList">
                                    <?php if (empty($allLabels)): ?>
                                        <div class="empty-state">
                                            <i class="bi bi-tags"></i>
                                            <p>У вас пока нет меток. Создайте первую!</p>
                                        </div>
                                    <?php else: ?>
                                        <?php foreach ($allLabels as $label): ?>
                                            <div class="label-item" data-id="<?php echo $label['id']; ?>">
                                                <div class="d-flex align-items-center">
                                                    <div class="label-color-preview" style="background-color: <?php echo $label['color']; ?>"></div>
                                                    <span class="fw-bold"><?php echo htmlspecialchars($label['name']); ?></span>
                                                    <span class="badge bg-secondary ms-2"><?php 
                                                        $count = 0;
                                                        foreach ($questionnaire_labels as $labels) {
                                                            foreach ($labels as $l) {
                                                                if ($l['id'] == $label['id']) $count++;
                                                            }
                                                        }
                                                        echo $count;
                                                    ?></span>
                                                </div>
                                                <div class="label-actions">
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
                                        <?php endforeach; ?>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Вкладка добавления метки -->
            <div class="tab-pane fade" id="add-label" role="tabpanel">
                <div class="row">
                    <div class="col-lg-6 mx-auto">
                        <div class="card theme-card">
                            <div class="card-header bg-primary text-white">
                                <h5 class="mb-0"><i class="bi bi-plus-circle"></i> Добавить новую метку</h5>
                            </div>
                            <div class="card-body">
                                <form id="addLabelForm" class="needs-validation" novalidate>
                                    <div class="mb-3">
                                        <label for="add_label_name" class="form-label">Название метки <span class="text-danger">*</span></label>
                                        <input type="text" class="form-control" id="add_label_name" required>
                                        <div class="invalid-feedback">Введите название метки</div>
                                    </div>
                                    
                                    <div class="mb-3">
                                        <label for="add_label_color" class="form-label">Цвет</label>
                                        <input type="color" class="form-control form-control-color" id="add_label_color" value="#4361ee">
                                    </div>
                                    
                                    <div class="form-actions">
                                        <button type="submit" class="btn btn-primary">
                                            <i class="bi bi-save"></i> Сохранить метку
                                        </button>
                                        <button type="button" class="btn btn-secondary" onclick="clearAddLabelForm()">
                                            <i class="bi bi-x-circle"></i> Очистить
                                        </button>
                                    </div>
                                </form>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Модальное окно редактирования опросника -->
    <div class="modal fade" id="editQuestionnaireModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">
                        <i class="bi bi-pencil"></i> Редактирование опросника
                    </h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Закрыть"></button>
                </div>
                <div class="modal-body">
                    <form id="editQuestionnaireForm">
                        <input type="hidden" id="edit_id">
                        
                        <div class="mb-3">
                            <label for="edit_name" class="form-label">Название <span class="text-danger">*</span></label>
                            <input type="text" class="form-control" id="edit_name" required>
                        </div>
                        
                        <div class="mb-3">
                            <label for="edit_description" class="form-label">Описание</label>
                            <textarea class="form-control" id="edit_description" rows="2"></textarea>
                        </div>
                        
                        <div class="mb-3">
                            <label for="edit_url" class="form-label">URL опросника (TSV) <span class="text-danger">*</span></label>
                            <input type="url" class="form-control" id="edit_url" required>
                            <div class="form-text">Количество вопросов и тем будет автоматически пересчитано при сохранении</div>
                        </div>
                        
                        <div class="mb-3">
                            <label class="form-label">Метки</label>
                            <div class="border rounded p-3" id="edit_labels_container">
                                <?php if (empty($allLabels)): ?>
                                    <p class="text-muted mb-0">Нет доступных меток.</p>
                                <?php else: ?>
                                    <div class="row" id="edit_labels_list">
                                        <!-- Метки будут загружены через JS -->
                                    </div>
                                <?php endif; ?>
                            </div>
                        </div>
                        
                        <div class="mb-3">
                            <div class="form-check form-switch">
                                <input class="form-check-input" type="checkbox" id="edit_is_active">
                                <label class="form-check-label" for="edit_is_active">
                                    Активен (отображается в публичной ссылке)
                                </label>
                            </div>
                        </div>
                        
                        <div class="row mb-3" id="edit_dates" style="display: none;">
                            <div class="col-md-6">
                                <div class="text-muted small">
                                    <i class="bi bi-calendar-plus"></i> Создан: <span id="edit_created_at"></span>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="text-muted small">
                                    <i class="bi bi-calendar-check"></i> Изменен: <span id="edit_updated_at"></span>
                                </div>
                            </div>
                        </div>
                        
                        <div class="d-flex justify-content-end gap-2">
                            <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">
                                <i class="bi bi-x-circle"></i> Отмена
                            </button>
                            <button type="submit" class="btn btn-primary">
                                <i class="bi bi-save"></i> Сохранить изменения
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>

    <!-- Модальное окно редактирования метки -->
    <div class="modal fade" id="editLabelModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">
                        <i class="bi bi-pencil"></i> Редактирование метки
                    </h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Закрыть"></button>
                </div>
                <div class="modal-body">
                    <form id="editLabelForm">
                        <input type="hidden" id="edit_label_id">
                        
                        <div class="mb-3">
                            <label for="edit_label_name" class="form-label">Название метки <span class="text-danger">*</span></label>
                            <input type="text" class="form-control" id="edit_label_name" required>
                        </div>
                        
                        <div class="mb-3">
                            <label for="edit_label_color" class="form-label">Цвет</label>
                            <input type="color" class="form-control form-control-color" id="edit_label_color" value="#4361ee">
                        </div>
                        
                        <div class="d-flex justify-content-end gap-2">
                            <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">
                                <i class="bi bi-x-circle"></i> Отмена
                            </button>
                            <button type="submit" class="btn btn-primary">
                                <i class="bi bi-save"></i> Сохранить изменения
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>

    <!-- Скрипты -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0-alpha1/dist/js/bootstrap.bundle.min.js"></script>
    
    <script>
        // Переменные для фильтрации
        let selectedLabelFilters = new Set();
        let currentStatusFilter = 'all';
        
        // Инициализация при загрузке страницы
        document.addEventListener('DOMContentLoaded', function() {
            // Обработчики событий форм
            document.getElementById('addQuestionnaireForm').addEventListener('submit', addQuestionnaire);
            document.getElementById('addLabelForm').addEventListener('submit', addLabel);
            document.getElementById('editQuestionnaireForm').addEventListener('submit', updateQuestionnaire);
            document.getElementById('editLabelForm').addEventListener('submit', updateLabel);
            
            // Обработчики для кнопок в списке меток
            document.querySelectorAll('.edit-label').forEach(btn => {
                btn.addEventListener('click', function() {
                    openEditLabelModal(this.dataset.id, this.dataset.name, this.dataset.color);
                });
            });
            
            document.querySelectorAll('.delete-label').forEach(btn => {
                btn.addEventListener('click', function() {
                    deleteLabel(this.dataset.id);
                });
            });
            
            document.querySelectorAll('.remove-label').forEach(btn => {
                btn.addEventListener('click', function(e) {
                    e.stopPropagation();
                    removeLabelFromQuestionnaire(this.dataset.labelId, this.dataset.questionnaireId);
                });
            });
            
            // Обработчики для переключателей активности
            document.querySelectorAll('.toggle-active').forEach(toggle => {
                toggle.addEventListener('change', function() {
                    toggleActive(this.dataset.id, this.checked);
                });
            });
            
            // Восстанавливаем состояние фильтров
            restoreFilters();
        });
        
        // Копирование публичной ссылки
        function copyPublicLink() {
            const link = document.querySelector('.alert-link').href;
            navigator.clipboard.writeText(link).then(() => {
                showAlert('Ссылка скопирована в буфер обмена', 'success');
            });
        }
        
        // Показать/скрыть оверлей загрузки
        function showLoading(show) {
            const overlay = document.getElementById('loadingOverlay');
            if (show) {
                overlay.classList.add('show');
            } else {
                overlay.classList.remove('show');
            }
        }
        
        // Очистка формы добавления опросника
        function clearAddQuestionnaireForm() {
            document.getElementById('add_name').value = '';
            document.getElementById('add_description').value = '';
            document.getElementById('add_url').value = '';
            document.getElementById('add_is_active').checked = true;
            
            document.querySelectorAll('#add_labels_container .add-label-checkbox').forEach(cb => {
                cb.checked = false;
            });
        }
        
        // Очистка формы добавления метки
        function clearAddLabelForm() {
            document.getElementById('add_label_name').value = '';
            document.getElementById('add_label_color').value = '#4361ee';
        }
        
        // Добавление опросника
        function addQuestionnaire(e) {
            e.preventDefault();
            
            // Валидация
            const name = document.getElementById('add_name').value.trim();
            const url = document.getElementById('add_url').value.trim();
            
            if (!name) {
                showAlert('Введите название опросника', 'warning');
                return;
            }
            
            if (!url) {
                showAlert('Введите URL опросника', 'warning');
                return;
            }
            
            showLoading(true);
            
            // Собираем выбранные метки
            const labels = [];
            document.querySelectorAll('#add_labels_container .add-label-checkbox:checked').forEach(cb => {
                labels.push(cb.value);
            });
            
            const formData = new FormData();
            formData.append('name', name);
            formData.append('description', document.getElementById('add_description').value.trim());
            formData.append('url', url);
            formData.append('is_active', document.getElementById('add_is_active').checked ? '1' : '0');
            formData.append('labels', JSON.stringify(labels));
            
            fetch('api/save_questionnaire.php', {
                method: 'POST',
                body: formData
            })
            .then(response => response.json())
            .then(data => {
                showLoading(false);
                if (data.success) {
                    showAlert('Опросник успешно добавлен', 'success');
                    clearAddQuestionnaireForm();
                    
                    // Переключаемся на вкладку со списком опросников
                    document.getElementById('questionnaires-tab').click();
                    
                    // Перезагружаем страницу после небольшой задержки
                    setTimeout(() => location.reload(), 1000);
                } else {
                    showAlert('Ошибка: ' + data.error, 'danger');
                }
            })
            .catch(error => {
                showLoading(false);
                showAlert('Ошибка при сохранении', 'danger');
            });
        }
        
        // Добавление метки
        function addLabel(e) {
            e.preventDefault();
            
            const name = document.getElementById('add_label_name').value.trim();
            
            if (!name) {
                showAlert('Введите название метки', 'warning');
                return;
            }
            
            showLoading(true);
            
            const formData = new FormData();
            formData.append('name', name);
            formData.append('color', document.getElementById('add_label_color').value);
            
            fetch('api/save_label.php', {
                method: 'POST',
                body: formData
            })
            .then(response => response.json())
            .then(data => {
                showLoading(false);
                if (data.success) {
                    showAlert('Метка успешно добавлена', 'success');
                    clearAddLabelForm();
                    
                    // Переключаемся на вкладку со списком меток
                    document.getElementById('labels-tab').click();
                    
                    // Перезагружаем страницу после небольшой задержки
                    setTimeout(() => location.reload(), 1000);
                } else {
                    showAlert('Ошибка: ' + data.error, 'danger');
                }
            })
            .catch(error => {
                showLoading(false);
                showAlert('Ошибка при сохранении', 'danger');
            });
        }
        
        // Открытие модального окна редактирования опросника
        function openEditModal(id) {
            showLoading(true);
            
            fetch('api/get_questionnaire.php?id=' + id)
                .then(response => response.json())
                .then(data => {
                    showLoading(false);
                    if (data.success) {
                        const q = data.questionnaire;
                        
                        document.getElementById('edit_id').value = q.id;
                        document.getElementById('edit_name').value = q.name;
                        document.getElementById('edit_description').value = q.description || '';
                        document.getElementById('edit_url').value = q.url;
                        document.getElementById('edit_is_active').checked = q.is_active == 1;
                        
                        // Отображаем даты
                        if (q.created_at) {
                            document.getElementById('edit_created_at').textContent = formatDate(q.created_at);
                            document.getElementById('edit_updated_at').textContent = formatDate(q.updated_at);
                            document.getElementById('edit_dates').style.display = 'flex';
                        }
                        
                        // Загружаем метки для редактирования
                        loadEditLabels(q.labels || []);
                        
                        // Открываем модальное окно
                        const modal = new bootstrap.Modal(document.getElementById('editQuestionnaireModal'));
                        modal.show();
                    } else {
                        showAlert('Ошибка загрузки данных', 'danger');
                    }
                })
                .catch(error => {
                    showLoading(false);
                    showAlert('Ошибка загрузки', 'danger');
                });
        }
        
        // Загрузка меток в модальное окно редактирования
        function loadEditLabels(selectedLabels) {
            const container = document.getElementById('edit_labels_list');
            if (!container) return;
            
            <?php if (!empty($allLabels)): ?>
                let html = '';
                <?php foreach ($allLabels as $label): ?>
                    html += `
                        <div class="col-md-4 mb-2">
                            <div class="form-check">
                                <input class="form-check-input edit-label-checkbox" type="checkbox" 
                                       value="<?php echo $label['id']; ?>" 
                                       id="edit_label_<?php echo $label['id']; ?>"
                                       ${selectedLabels.includes(<?php echo $label['id']; ?>) ? 'checked' : ''}>
                                <label class="form-check-label" for="edit_label_<?php echo $label['id']; ?>">
                                    <span class="label-badge" style="background-color: <?php echo $label['color']; ?>">
                                        <?php echo htmlspecialchars($label['name']); ?>
                                    </span>
                                </label>
                            </div>
                        </div>
                    `;
                <?php endforeach; ?>
                container.innerHTML = html;
            <?php endif; ?>
        }
        
        // Обновление опросника
        function updateQuestionnaire(e) {
            e.preventDefault();
            
            const id = document.getElementById('edit_id').value;
            const name = document.getElementById('edit_name').value.trim();
            const url = document.getElementById('edit_url').value.trim();
            
            if (!name || !url) {
                showAlert('Заполните обязательные поля', 'warning');
                return;
            }
            
            showLoading(true);
            
            // Собираем выбранные метки
            const labels = [];
            document.querySelectorAll('#edit_labels_list .edit-label-checkbox:checked').forEach(cb => {
                labels.push(cb.value);
            });
            
            const formData = new FormData();
            formData.append('id', id);
            formData.append('name', name);
            formData.append('description', document.getElementById('edit_description').value.trim());
            formData.append('url', url);
            formData.append('is_active', document.getElementById('edit_is_active').checked ? '1' : '0');
            formData.append('labels', JSON.stringify(labels));
            
            fetch('api/save_questionnaire.php', {
                method: 'POST',
                body: formData
            })
            .then(response => response.json())
            .then(data => {
                showLoading(false);
                if (data.success) {
                    showAlert('Опросник обновлен', 'success');
                    
                    // Обновляем количество вопросов и тем на странице
                    const countSpan = document.querySelector(`.question-count[data-id="${id}"]`);
                    const topicSpan = document.querySelector(`.topic-count[data-id="${id}"]`);
                    if (countSpan && data.question_count) {
                        countSpan.textContent = data.question_count;
                    }
                    if (topicSpan && data.topic_count) {
                        topicSpan.textContent = data.topic_count;
                    }
                    
                    // Закрываем модальное окно
                    bootstrap.Modal.getInstance(document.getElementById('editQuestionnaireModal')).hide();
                    
                    // Перезагружаем страницу после небольшой задержки
                    setTimeout(() => location.reload(), 1000);
                } else {
                    showAlert('Ошибка: ' + data.error, 'danger');
                }
            })
            .catch(error => {
                showLoading(false);
                showAlert('Ошибка при сохранении', 'danger');
            });
        }
        
        // Функция обновления статистики опросника (НОВАЯ)
        function refreshQuestionnaireStats(id, button) {
            // Показываем анимацию загрузки на кнопке
            const originalHtml = button.innerHTML;
            button.innerHTML = '<span class="refresh-spinner"></span>';
            button.disabled = true;
            
            const formData = new FormData();
            formData.append('id', id);
            
            fetch('api/refresh_questionnaire_stats.php', {
                method: 'POST',
                body: formData
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    // Обновляем отображение
                    const countSpan = document.querySelector(`.question-count[data-id="${id}"]`);
                    const topicSpan = document.querySelector(`.topic-count[data-id="${id}"]`);
                    
                    if (countSpan) countSpan.textContent = data.question_count;
                    if (topicSpan) topicSpan.textContent = data.topic_count;
                    
                    showAlert('Статистика обновлена', 'success');
                } else {
                    showAlert('Ошибка: ' + data.error, 'danger');
                }
            })
            .catch(error => {
                showAlert('Ошибка при обновлении', 'danger');
            })
            .finally(() => {
                // Возвращаем кнопку в исходное состояние
                button.innerHTML = originalHtml;
                button.disabled = false;
            });
        }
        
        // Открытие модального окна редактирования метки
        function openEditLabelModal(id, name, color) {
            document.getElementById('edit_label_id').value = id;
            document.getElementById('edit_label_name').value = name;
            document.getElementById('edit_label_color').value = color;
            
            const modal = new bootstrap.Modal(document.getElementById('editLabelModal'));
            modal.show();
        }
        
        // Обновление метки
        function updateLabel(e) {
            e.preventDefault();
            
            const id = document.getElementById('edit_label_id').value;
            const name = document.getElementById('edit_label_name').value.trim();
            
            if (!name) {
                showAlert('Введите название метки', 'warning');
                return;
            }
            
            showLoading(true);
            
            const formData = new FormData();
            formData.append('id', id);
            formData.append('name', name);
            formData.append('color', document.getElementById('edit_label_color').value);
            
            fetch('api/save_label.php', {
                method: 'POST',
                body: formData
            })
            .then(response => response.json())
            .then(data => {
                showLoading(false);
                if (data.success) {
                    showAlert('Метка обновлена', 'success');
                    
                    // Закрываем модальное окно
                    bootstrap.Modal.getInstance(document.getElementById('editLabelModal')).hide();
                    
                    // Перезагружаем страницу после небольшой задержки
                    setTimeout(() => location.reload(), 1000);
                } else {
                    showAlert('Ошибка: ' + data.error, 'danger');
                }
            })
            .catch(error => {
                showLoading(false);
                showAlert('Ошибка при сохранении', 'danger');
            });
        }
        
        // Удаление опросника
        function deleteQuestionnaire(id) {
            if (!confirm('Удалить опросник?')) return;
            
            showLoading(true);
            
            const formData = new FormData();
            formData.append('id', id);
            
            fetch('api/delete_questionnaire.php', {
                method: 'POST',
                body: formData
            })
            .then(response => response.json())
            .then(data => {
                showLoading(false);
                if (data.success) {
                    showAlert('Опросник удален', 'success');
                    setTimeout(() => location.reload(), 1000);
                } else {
                    showAlert('Ошибка: ' + data.error, 'danger');
                }
            })
            .catch(error => {
                showLoading(false);
                showAlert('Ошибка при удалении', 'danger');
            });
        }
        
        // Удаление метки
        function deleteLabel(id) {
            if (!confirm('Удалить метку?')) return;
            
            showLoading(true);
            
            const formData = new FormData();
            formData.append('id', id);
            
            fetch('api/delete_label.php', {
                method: 'POST',
                body: formData
            })
            .then(response => response.json())
            .then(data => {
                showLoading(false);
                if (data.success) {
                    showAlert('Метка удалена', 'success');
                    setTimeout(() => location.reload(), 1000);
                } else {
                    showAlert('Ошибка: ' + data.error, 'danger');
                }
            })
            .catch(error => {
                showLoading(false);
                showAlert('Ошибка при удалении', 'danger');
            });
        }
        
        // Переключение активности опросника
        function toggleActive(id, isActive) {
            showLoading(true);
            
            const formData = new FormData();
            formData.append('id', id);
            formData.append('is_active', isActive ? '1' : '0');
            
            fetch('api/toggle_questionnaire_active.php', {
                method: 'POST',
                body: formData
            })
            .then(response => response.json())
            .then(data => {
                showLoading(false);
                if (data.success) {
                    const item = document.querySelector(`.questionnaire-item[data-id="${id}"]`);
                    const badge = item.querySelector('.status-badge');
                    
                    if (isActive) {
                        item.classList.remove('inactive');
                        badge.className = 'status-badge active';
                        badge.textContent = 'Активен';
                        item.dataset.status = 'active';
                        showAlert('Опросник активирован', 'success');
                    } else {
                        item.classList.add('inactive');
                        badge.className = 'status-badge inactive';
                        badge.textContent = 'Неактивен';
                        item.dataset.status = 'inactive';
                        showAlert('Опросник деактивирован', 'info');
                    }
                    
                    applyFilters();
                } else {
                    showAlert('Ошибка: ' + data.error, 'danger');
                }
            })
            .catch(error => {
                showLoading(false);
                showAlert('Ошибка при обновлении статуса', 'danger');
            });
        }
        
        // Удаление метки с опросника
        function removeLabelFromQuestionnaire(labelId, questionnaireId) {
            if (!confirm('Убрать метку?')) return;
            
            showLoading(true);
            
            const formData = new FormData();
            formData.append('questionnaire_id', questionnaireId);
            formData.append('remove_label', labelId);
            
            fetch('api/update_questionnaire_labels.php', {
                method: 'POST',
                body: formData
            })
            .then(response => response.json())
            .then(data => {
                showLoading(false);
                if (data.success) {
                    showAlert('Метка удалена', 'success');
                    setTimeout(() => location.reload(), 1000);
                } else {
                    showAlert('Ошибка: ' + data.error, 'danger');
                }
            })
            .catch(error => {
                showLoading(false);
                showAlert('Ошибка при удалении', 'danger');
            });
        }
        
        // ========== ФУНКЦИИ ФИЛЬТРАЦИИ ==========
        
        function filterByStatus(status) {
            currentStatusFilter = status;
            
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
            
            saveFilters();
            applyFilters();
        }
        
        function toggleLabelFilter(labelId) {
            if (selectedLabelFilters.has(parseInt(labelId))) {
                selectedLabelFilters.delete(parseInt(labelId));
            } else {
                selectedLabelFilters.add(parseInt(labelId));
            }
            
            updateLabelFilterSelection();
            saveFilters();
            applyFilters();
        }
        
        function filterBySingleLabel(labelId) {
            selectedLabelFilters.clear();
            selectedLabelFilters.add(parseInt(labelId));
            
            updateLabelFilterSelection();
            
            currentStatusFilter = 'all';
            document.querySelectorAll('.filter-badge').forEach(badge => {
                badge.classList.remove('active');
            });
            document.getElementById('filterAll').classList.add('active');
            
            saveFilters();
            applyFilters();
        }
        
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
        
        function applyFilters() {
            const items = document.querySelectorAll('.questionnaire-item');
            let visibleCount = 0;
            
            items.forEach(item => {
                const status = item.dataset.status;
                const itemLabels = item.dataset.labels ? item.dataset.labels.split(',').map(Number) : [];
                
                let statusMatch = true;
                if (currentStatusFilter === 'active') {
                    statusMatch = status === 'active';
                } else if (currentStatusFilter === 'inactive') {
                    statusMatch = status === 'inactive';
                }
                
                let labelsMatch = true;
                if (selectedLabelFilters.size > 0) {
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
            
            document.getElementById('visibleCount').textContent = visibleCount;
            
            // Показываем сообщение, если нет результатов
            const noResultsMsg = document.getElementById('noResultsMessage');
            if (visibleCount === 0) {
                if (!noResultsMsg) {
                    const container = document.getElementById('questionnairesList');
                    const div = document.createElement('div');
                    div.className = 'empty-state';
                    div.id = 'noResultsMessage';
                    div.innerHTML = `
                        <i class="bi bi-search"></i>
                        <p>Нет опросников, соответствующих выбранным фильтрам</p>
                        <button class="btn btn-outline-primary btn-sm" onclick="clearAllFilters()">
                            <i class="bi bi-eraser"></i> Сбросить фильтры
                        </button>
                    `;
                    container.appendChild(div);
                }
            } else if (noResultsMsg) {
                noResultsMsg.remove();
            }
        }
        
        function clearAllFilters() {
            currentStatusFilter = 'all';
            selectedLabelFilters.clear();
            
            document.querySelectorAll('.filter-badge').forEach(badge => {
                badge.classList.remove('active');
            });
            document.getElementById('filterAll').classList.add('active');
            
            updateLabelFilterSelection();
            saveFilters();
            applyFilters();
        }
        
        function saveFilters() {
            const filters = {
                status: currentStatusFilter,
                labels: Array.from(selectedLabelFilters)
            };
            localStorage.setItem('questionnaireFilters', JSON.stringify(filters));
        }
        
        function restoreFilters() {
            const saved = localStorage.getItem('questionnaireFilters');
            if (saved) {
                try {
                    const filters = JSON.parse(saved);
                    currentStatusFilter = filters.status || 'all';
                    selectedLabelFilters = new Set(filters.labels || []);
                    
                    filterByStatus(currentStatusFilter);
                    updateLabelFilterSelection();
                    applyFilters();
                } catch (e) {
                    console.error('Ошибка восстановления фильтров:', e);
                }
            }
        }
        
        // Форматирование даты
        function formatDate(dateString) {
            const date = new Date(dateString);
            return date.toLocaleString('ru-RU', {
                day: '2-digit',
                month: '2-digit',
                year: 'numeric',
                hour: '2-digit',
                minute: '2-digit'
            });
        }
        
        // Показать уведомление
        function showAlert(message, type) {
            const alertDiv = document.createElement('div');
            alertDiv.className = `alert alert-${type} alert-dismissible fade show position-fixed top-0 end-0 m-3`;
            alertDiv.style.zIndex = '9999';
            alertDiv.style.maxWidth = '350px';
            alertDiv.innerHTML = `
                <strong>${type === 'success' ? '✓' : type === 'danger' ? '✗' : type === 'warning' ? '⚠' : 'ℹ'}</strong> ${message}
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            `;
            
            document.body.appendChild(alertDiv);
            
            setTimeout(() => alertDiv.remove(), 3000);
        }
    </script>
</body>
</html>