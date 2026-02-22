<?php
session_start();
require_once 'config/database.php';

if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}

$questionnaire_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
$user_id = $_SESSION['user_id'];

// Получаем информацию об опроснике
$stmt = $pdo->prepare("SELECT * FROM questionnaires WHERE id = ? AND user_id = ?");
$stmt->execute([$questionnaire_id, $user_id]);
$questionnaire = $stmt->fetch();

if (!$questionnaire) {
    header('Location: admin.php');
    exit;
}
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Проведение опроса - <?php echo htmlspecialchars($questionnaire['name']); ?></title>
    <!-- Bootstrap 5 CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0-alpha1/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Иконки Bootstrap -->
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.8.1/font/bootstrap-icons.css">
    <style>
        :root {
            --primary-color: #4361ee;
            --secondary-color: #3a0ca3;
            --accent-color: #4cc9f0;
            --success-color: #06d6a0;
            --warning-color: #ffb703;
            --danger-color: #ef476f;
            --light-color: #f8f9fa;
            --dark-color: #212529;
        }
        
        body {
            background-color: #f5f7ff;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            min-height: 100vh;
            display: flex;
            flex-direction: column;
        }
        
        .header {
            background: linear-gradient(135deg, var(--primary-color), var(--secondary-color));
            color: white;
            padding: 1.5rem;
            border-radius: 15px;
            margin-bottom: 2rem;
            box-shadow: 0 5px 15px rgba(0, 0, 0, 0.1);
        }
        
        .section-title {
            color: var(--primary-color);
            border-bottom: 2px solid var(--accent-color);
            padding-bottom: 8px;
            margin-bottom: 20px;
            font-weight: 600;
        }
        
        .theme-card {
            border: none;
            border-radius: 10px;
            box-shadow: 0 4px 6px rgba(0, 0, 0, 0.05);
            transition: transform 0.3s, box-shadow 0.3s;
            margin-bottom: 15px;
            height: 100%;
            display: flex;
            flex-direction: column;
        }
        
        .theme-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 8px 15px rgba(0, 0, 0, 0.1);
        }
        
        .theme-card .card-header {
            flex-shrink: 0;
            cursor: pointer;
            transition: background-color 0.2s;
        }
        
        .theme-card .card-header:hover {
            background-color: var(--secondary-color) !important;
        }
        
        .theme-card .card-header .collapse-icon {
            transition: transform 0.3s;
        }
        
        .theme-card .card-header.collapsed .collapse-icon {
            transform: rotate(-90deg);
        }
        
        .theme-card .card-body {
            flex: 1;
            display: flex;
            flex-direction: column;
            overflow: hidden;
            transition: all 0.3s;
        }
        
        .theme-card .card-body.collapsed {
            display: none;
        }
        
        /* Контейнеры с прокруткой - все одинаковой высоты */
        .scrollable-container {
            flex: 1;
            overflow-y: auto;
            min-height: 0;
            max-height: none;
            padding-right: 5px;
        }
        
        .topics-container {
            flex: 1;
            overflow-y: auto;
            min-height: 0;
        }
        
        .questions-container {
            flex: 1;
            overflow-y: auto;
            min-height: 0;
        }
        
        .selected-questions {
            flex: 1;
            overflow-y: auto;
            min-height: 0;
        }
        
        /* Стили для тем */
        .topic-item {
            padding: 10px 15px;
            margin-bottom: 8px;
            background-color: white;
            border-left: 4px solid transparent;
            border-radius: 8px;
            cursor: pointer;
            transition: all 0.2s;
            border: 1px solid #dee2e6;
        }
        
        .topic-item:hover {
            background-color: #e9f2ff;
            transform: translateX(5px);
        }
        
        .topic-item.selected {
            border-left-color: var(--primary-color);
            background-color: #e9f2ff;
            border-color: var(--primary-color);
        }
        
        .topic-item .topic-name {
            font-weight: 500;
        }
        
        .topic-item .badge {
            float: right;
        }
        
        /* Стили для вопросов */
        .question-item {
            padding: 12px 15px;
            margin-bottom: 10px;
            background-color: white;
            border-left: 4px solid var(--primary-color);
            border-radius: 8px;
            cursor: pointer;
            transition: all 0.2s;
            position: relative;
            border: 1px solid #dee2e6;
        }
        
        .question-item:hover {
            background-color: #e9f2ff;
            transform: translateX(5px);
            box-shadow: 0 2px 8px rgba(0,0,0,0.1);
        }
        
        .question-item.selected {
            background-color: #e9f2ff;
            border-left-color: var(--success-color);
        }
        
        .question-item.playing {
            background-color: #fff8e1;
            border-left-color: var(--warning-color);
        }
        
        .question-item .question-text {
            font-weight: 500;
            margin-bottom: 5px;
            padding-right: 70px;
        }
        
        .question-item .question-note {
            font-size: 0.85rem;
            color: #6c757d;
            background-color: #f8f9fa;
            padding: 5px 10px;
            border-radius: 5px;
            margin-top: 5px;
            display: none;
        }
        
        .question-item .question-note.show {
            display: block;
        }
        
        .question-item .topic-badge {
            background-color: var(--primary-color);
            color: white;
            padding: 2px 8px;
            border-radius: 12px;
            font-size: 0.7rem;
            display: inline-block;
            margin-right: 5px;
        }
        
        .play-icon {
            position: absolute;
            right: 10px;
            top: 12px;
            opacity: 0;
            transition: opacity 0.2s;
            color: var(--primary-color);
            font-size: 1.2rem;
        }
        
        .question-item:hover .play-icon {
            opacity: 1;
        }
        
        .note-icon {
            position: absolute;
            right: 40px;
            top: 12px;
            color: var(--warning-color);
            font-size: 1.2rem;
            cursor: pointer;
            opacity: 0.7;
            transition: opacity 0.2s;
        }
        
        .note-icon:hover {
            opacity: 1;
        }
        
        /* Стили для выбранных вопросов */
        .selected-question-item {
            padding: 12px 15px;
            margin-bottom: 8px;
            background-color: #f8f9fa;
            border-left: 4px solid var(--success-color);
            border-radius: 8px;
            position: relative;
            cursor: pointer;
            transition: all 0.2s;
        }
        
        .selected-question-item:hover {
            background-color: #e9f2ff;
            transform: translateX(5px);
        }
        
        .selected-question-item.playing {
            background-color: #fff8e1;
            border-left-color: var(--warning-color);
        }
        
        .selected-question-item .question-number {
            font-weight: bold;
            color: var(--primary-color);
            margin-right: 8px;
            font-size: 1.1rem;
        }
        
        .selected-question-item .question-content {
            padding-right: 70px;
            margin-bottom: 5px;
        }
        
        .selected-question-item .question-text {
            font-weight: 500;
        }
        
        .selected-question-item .topic-badge {
            background-color: var(--primary-color);
            color: white;
            padding: 2px 8px;
            border-radius: 12px;
            font-size: 0.7rem;
            display: inline-block;
            margin-top: 5px;
        }
        
        .selected-question-item .selected-note-icon {
            position: absolute;
            right: 40px;
            top: 50%;
            transform: translateY(-50%);
            color: var(--warning-color);
            font-size: 1.2rem;
            cursor: pointer;
            opacity: 0.7;
            transition: opacity 0.2s;
        }
        
        .selected-question-item:hover .selected-note-icon {
            opacity: 1;
        }
        
        .selected-question-item .selected-play-icon {
            position: absolute;
            right: 10px;
            top: 50%;
            transform: translateY(-50%);
            color: var(--primary-color);
            font-size: 1.2rem;
            cursor: pointer;
            opacity: 0;
            transition: opacity 0.2s;
        }
        
        .selected-question-item:hover .selected-play-icon {
            opacity: 1;
        }
        
        .selected-question-item .remove-btn {
            position: absolute;
            left: 10px;
            top: 50%;
            transform: translateY(-50%);
            color: var(--danger-color);
            font-size: 1.2rem;
            cursor: pointer;
            opacity: 0;
            transition: opacity 0.2s;
            z-index: 2;
        }
        
        .selected-question-item:hover .remove-btn {
            opacity: 1;
        }
        
        .selected-question-item .remove-btn:hover {
            color: #dc3545;
            transform: translateY(-50%) scale(1.1);
        }
        
        /* Управление озвучкой */
        .voice-control {
            background-color: white;
            border-radius: 50px;
            padding: 10px 20px;
            display: inline-flex;
            align-items: center;
            gap: 15px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
        }
        
        .voice-toggle {
            display: flex;
            align-items: center;
            gap: 10px;
        }
        
        .status-indicator {
            width: 12px;
            height: 12px;
            border-radius: 50%;
            display: inline-block;
        }
        
        .status-on {
            background-color: #28a745;
            box-shadow: 0 0 10px #28a745;
        }
        
        .status-off {
            background-color: #dc3545;
        }
        
        /* Кнопки управления */
        .control-btn {
            width: 50px;
            height: 50px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.3rem;
            border: none;
            transition: all 0.2s;
            background-color: white;
            color: var(--primary-color);
            box-shadow: 0 2px 8px rgba(0,0,0,0.1);
        }
        
        .control-btn:hover {
            transform: scale(1.1);
        }
        
        .control-btn:active {
            transform: scale(0.95);
        }
        
        .control-btn.primary {
            background-color: var(--primary-color);
            color: white;
        }
        
        .control-btn.success {
            background-color: var(--success-color);
            color: white;
        }
        
        .control-btn.warning {
            background-color: var(--warning-color);
            color: white;
        }
        
        .control-btn.danger {
            background-color: var(--danger-color);
            color: white;
        }
        
        .control-btn:disabled {
            opacity: 0.5;
            cursor: not-allowed;
            transform: none;
        }
        
        /* Статистика */
        .stats-container {
            display: flex;
            justify-content: center;
            gap: 30px;
            margin: 20px 0;
        }
        
        .stat-item {
            text-align: center;
        }
        
        .stat-value {
            font-size: 2rem;
            font-weight: bold;
            color: var(--primary-color);
            line-height: 1;
        }
        
        .stat-label {
            font-size: 0.85rem;
            color: #6c757d;
        }
        
        /* Индикатор загрузки */
        .loading-spinner {
            display: none;
            text-align: center;
            padding: 40px;
        }
        
        .loading-spinner.show {
            display: block;
        }
        
        /* Модальное окно для заметки */
        .note-modal .modal-content {
            border-radius: 15px;
            border: none;
        }
        
        .note-modal .modal-header {
            background: linear-gradient(135deg, var(--primary-color), var(--secondary-color));
            color: white;
            border-radius: 15px 15px 0 0;
        }
        
        /* Адаптивность */
        @media (max-width: 768px) {
            .stats-container {
                flex-wrap: wrap;
                gap: 15px;
            }
            
            .stat-item {
                flex: 1 1 auto;
            }
            
            .voice-control {
                flex-wrap: wrap;
                justify-content: center;
            }
            
            .question-item .question-text,
            .selected-question-item .question-content {
                padding-right: 60px;
            }
            
            .theme-card {
                height: auto;
                min-height: 400px;
            }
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
        
        .footer-note {
            font-size: 0.85rem;
            color: #6c757d;
            margin-top: 10px;
        }

        /* Обеспечиваем одинаковую высоту для всех колонок */
        .equal-height-row {
            display: flex;
            flex-wrap: wrap;
        }
        
        .equal-height-row > [class*='col-'] {
            display: flex;
            flex-direction: column;
        }
        
        /* Кнопка случайного вопроса над списком */
        .random-question-btn {
            margin-bottom: 15px;
            width: 100%;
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
        <div class="header">
            <div class="d-flex justify-content-between align-items-center">
                <div>
                    <h1><i class="bi bi-mic"></i> Проведение опроса</h1>
                    <p class="lead mb-0"><?php echo htmlspecialchars($questionnaire['name']); ?></p>
                    <small class="text-white-50"><?php echo htmlspecialchars($questionnaire['description']); ?></small>
                </div>
                <a href="admin.php" class="btn btn-light">
                    <i class="bi bi-arrow-left"></i> Назад
                </a>
            </div>
        </div>

        <!-- Статистика -->
        <div class="stats-container">
            <div class="stat-item">
                <div class="stat-value" id="totalQuestions">0</div>
                <div class="stat-label">Всего вопросов</div>
            </div>
            <div class="stat-item">
                <div class="stat-value" id="filteredQuestions">0</div>
                <div class="stat-label">По темам</div>
            </div>
            <div class="stat-item">
                <div class="stat-value" id="selectedQuestions">0</div>
                <div class="stat-label">Выбрано</div>
            </div>
        </div>

        <!-- Управление озвучкой -->
        <div class="d-flex justify-content-center mb-4">
            <div class="voice-control">
                <div class="voice-toggle">
                    <span class="status-indicator status-off" id="voiceStatus"></span>
                    <span id="voiceStatusText">Озвучка отключена</span>
                </div>
                <div class="form-check form-switch">
                    <input class="form-check-input" type="checkbox" id="voiceToggle" style="transform: scale(1.2);">
                </div>
                <button class="btn btn-outline-primary btn-sm" id="testVoiceBtn">
                    <i class="bi bi-volume-up"></i> Тест
                </button>
            </div>
        </div>

        <!-- Индикатор загрузки -->
        <div class="loading-spinner" id="loadingSpinner">
            <div class="spinner-border text-primary" role="status">
                <span class="visually-hidden">Загрузка...</span>
            </div>
            <p class="mt-2">Загрузка вопросов...</p>
        </div>

        <!-- Основной контент -->
        <div class="row equal-height-row" id="mainContent" style="display: none;">
            <!-- Левая колонка: Темы -->
            <div class="col-lg-3 mb-4">
                <div class="card theme-card">
                    <div class="card-header bg-primary text-white d-flex justify-content-between align-items-center" onclick="toggleCardBody(this)">
                        <h5 class="mb-0"><i class="bi bi-tags"></i> Темы</h5>
                        <i class="bi bi-chevron-down collapse-icon"></i>
                    </div>
                    <div class="card-body">
                        <div class="mb-3">
                            <button class="btn btn-sm btn-outline-primary w-100 mb-2" id="selectAllTopics">
                                <i class="bi bi-check-all"></i> Выбрать все
                            </button>
                            <button class="btn btn-sm btn-outline-secondary w-100" id="deselectAllTopics">
                                <i class="bi bi-square"></i> Снять все
                            </button>
                        </div>
                        <div id="topicsList" class="topics-container">
                            <!-- Темы будут загружены сюда -->
                        </div>
                    </div>
                </div>
            </div>

            <!-- Центральная колонка: Вопросы -->
            <div class="col-lg-5 mb-4">
                <div class="card theme-card">
                    <div class="card-header bg-primary text-white d-flex justify-content-between align-items-center" onclick="toggleCardBody(this)">
                        <h5 class="mb-0"><i class="bi bi-list-check"></i> Вопросы по теме</h5>
                        <span class="badge bg-light text-dark me-2" id="questionsCount">0</span>
                        <i class="bi bi-chevron-down collapse-icon"></i>
                    </div>
                    <div class="card-body">
                        <!-- Кнопка случайного вопроса над списком -->
                        <button class="btn btn-success random-question-btn" id="randomQuestionBtn">
                            <i class="bi bi-shuffle"></i> Случайный вопрос
                        </button>
                        <div id="questionsList" class="questions-container">
                            <div class="empty-state">
                                <i class="bi bi-question-square"></i>
                                <p>Выберите тему, чтобы увидеть вопросы</p>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Правая колонка: Выбранные вопросы -->
            <div class="col-lg-4 mb-4">
                <div class="card theme-card">
                    <div class="card-header bg-primary text-white d-flex justify-content-between align-items-center" onclick="toggleCardBody(this)">
                        <h5 class="mb-0"><i class="bi bi-check-circle"></i> Выбранные вопросы</h5>
                        <span class="badge bg-light text-dark me-2" id="selectedCount">0</span>
                        <i class="bi bi-chevron-down collapse-icon"></i>
                    </div>
                    <div class="card-body">
                        <div class="mb-3">
                            <button class="btn btn-outline-danger w-100" id="clearAllBtn" disabled>
                                <i class="bi bi-trash"></i> Очистить все
                            </button>
                        </div>
                        <div id="selectedQuestionsList" class="selected-questions">
                            <div class="empty-state">
                                <i class="bi bi-journal-plus"></i>
                                <p>Добавьте вопросы из списка слева</p>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Информация об опроснике -->
        <div class="row mt-3">
            <div class="col-12">
                <div class="text-center text-muted small">
                    <p id="dataSourceInfo">Загрузка данных...</p>
                </div>
            </div>
        </div>
    </div>

    <!-- Модальное окно для заметки -->
    <div class="modal fade note-modal" id="noteModal" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">
                        <i class="bi bi-info-circle"></i> Примечание к вопросу
                    </h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body" id="noteModalBody">
                    <!-- Текст заметки -->
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Закрыть</button>
                </div>
            </div>
        </div>
    </div>

    <!-- Bootstrap JS -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0-alpha1/dist/js/bootstrap.bundle.min.js"></script>
    
    <script>
        // Глобальные переменные
        let allQuestions = [];
        let topics = new Set();
        let selectedTopics = new Set();
        let selectedQuestions = [];
        let speechEnabled = false;
        let speechSynth = window.speechSynthesis;
        let voices = [];
        let currentlyPlaying = null;
        
        // URL опросника из PHP
        const questionnaireUrl = <?php echo json_encode($questionnaire['url']); ?>;
        const questionnaireName = <?php echo json_encode($questionnaire['name']); ?>;
        
        // Инициализация при загрузке страницы
        document.addEventListener('DOMContentLoaded', function() {
            initSpeechSynthesis();
            loadQuestions();
            
            // Обработчики событий
            document.getElementById('voiceToggle').addEventListener('change', toggleVoice);
            document.getElementById('testVoiceBtn').addEventListener('click', testVoice);
            document.getElementById('selectAllTopics').addEventListener('click', selectAllTopics);
            document.getElementById('deselectAllTopics').addEventListener('click', deselectAllTopics);
            document.getElementById('randomQuestionBtn').addEventListener('click', selectRandomQuestion);
            document.getElementById('clearAllBtn').addEventListener('click', clearAllSelected);
        });
        
        // Функция сворачивания/разворачивания карточки
        function toggleCardBody(header) {
            const card = header.closest('.card');
            const body = card.querySelector('.card-body');
            const icon = header.querySelector('.collapse-icon');
            
            body.classList.toggle('collapsed');
            header.classList.toggle('collapsed');
        }
        
        // Инициализация синтеза речи
        function initSpeechSynthesis() {
            voices = speechSynth.getVoices();
            
            if (voices.length === 0) {
                speechSynth.addEventListener('voiceschanged', function() {
                    voices = speechSynth.getVoices();
                });
            }
            
            speechSynth.addEventListener('end', function() {
                document.querySelectorAll('.playing').forEach(el => {
                    el.classList.remove('playing');
                });
                currentlyPlaying = null;
            });
        }
        
        // Загрузка вопросов
        function loadQuestions() {
            showLoading(true);
            
            fetch(questionnaireUrl)
                .then(response => {
                    if (!response.ok) {
                        throw new Error(`Ошибка загрузки: ${response.status}`);
                    }
                    return response.text();
                })
                .then(data => {
                    parseQuestions(data);
                    displayTopics();
                    updateStats();
                    showLoading(false);
                    document.getElementById('mainContent').style.display = 'flex';
                    document.getElementById('dataSourceInfo').textContent = 
                        `Вопросы загружены из опросника: ${questionnaireName}`;
                })
                .catch(error => {
                    console.error('Ошибка:', error);
                    document.getElementById('loadingSpinner').innerHTML = `
                        <div class="text-danger">
                            <i class="bi bi-exclamation-triangle" style="font-size: 3rem;"></i>
                            <p class="mt-2">Ошибка загрузки вопросов</p>
                        </div>
                    `;
                });
        }
        
        // Парсинг TSV данных
        function parseQuestions(tsvContent) {
            allQuestions = [];
            const lines = tsvContent.split('\n');
            
            // Пропускаем заголовок
            for (let i = 1; i < lines.length; i++) {
                const line = lines[i].trim();
                if (line === '') continue;
                
                const parts = line.split('\t');
                
                if (parts.length >= 2) {
                    const topic = parts[0].trim();
                    const question = parts[1].trim();
                    const note = parts.length >= 3 ? parts[2].trim() : '';
                    
                    if (topic === '' && question === '') continue;
                    
                    allQuestions.push({
                        id: i,
                        topic: topic,
                        question: question,
                        note: note
                    });
                }
            }
            
            // Собираем уникальные темы
            topics = new Set(allQuestions.map(q => q.topic));
            
            document.getElementById('totalQuestions').textContent = allQuestions.length;
        }
        
        // Отображение тем
        function displayTopics() {
            const topicsList = document.getElementById('topicsList');
            topicsList.innerHTML = '';
            
            Array.from(topics).sort().forEach(topic => {
                const count = allQuestions.filter(q => q.topic === topic).length;
                
                const topicDiv = document.createElement('div');
                topicDiv.className = 'topic-item';
                topicDiv.dataset.topic = topic;
                topicDiv.innerHTML = `
                    <span class="topic-name">${escapeHtml(topic)}</span>
                    <span class="badge bg-primary">${count}</span>
                `;
                
                topicDiv.addEventListener('click', function() {
                    toggleTopic(topic);
                });
                
                topicsList.appendChild(topicDiv);
            });
        }
        
        // Переключение темы
        function toggleTopic(topic) {
            if (selectedTopics.has(topic)) {
                selectedTopics.delete(topic);
            } else {
                selectedTopics.add(topic);
            }
            
            updateTopicsSelection();
            displayQuestions();
            updateStats();
        }
        
        // Обновление выделения тем
        function updateTopicsSelection() {
            document.querySelectorAll('.topic-item').forEach(item => {
                const topic = item.dataset.topic;
                if (selectedTopics.has(topic)) {
                    item.classList.add('selected');
                } else {
                    item.classList.remove('selected');
                }
            });
        }
        
        // Выбрать все темы
        function selectAllTopics() {
            selectedTopics = new Set(topics);
            updateTopicsSelection();
            displayQuestions();
            updateStats();
        }
        
        // Снять все темы
        function deselectAllTopics() {
            selectedTopics.clear();
            updateTopicsSelection();
            displayQuestions();
            updateStats();
        }
        
        // Отображение вопросов по выбранным темам
        function displayQuestions() {
            const questionsList = document.getElementById('questionsList');
            const questionsCount = document.getElementById('questionsCount');
            
            if (selectedTopics.size === 0) {
                questionsList.innerHTML = `
                    <div class="empty-state">
                        <i class="bi bi-question-square"></i>
                        <p>Выберите тему, чтобы увидеть вопросы</p>
                    </div>
                `;
                questionsCount.textContent = '0';
                return;
            }
            
            const filteredQuestions = allQuestions.filter(q => selectedTopics.has(q.topic));
            
            if (filteredQuestions.length === 0) {
                questionsList.innerHTML = `
                    <div class="empty-state">
                        <i class="bi bi-question-square"></i>
                        <p>По выбранным темам вопросы не найдены</p>
                    </div>
                `;
                questionsCount.textContent = '0';
                return;
            }
            
            questionsCount.textContent = filteredQuestions.length;
            questionsList.innerHTML = '';
            
            filteredQuestions.forEach(question => {
                const isSelected = selectedQuestions.some(q => q.id === question.id);
                
                const questionDiv = document.createElement('div');
                questionDiv.className = `question-item ${isSelected ? 'selected' : ''}`;
                questionDiv.dataset.id = question.id;
                
                let noteIcon = '';
                if (question.note) {
                    noteIcon = `<i class="bi bi-info-circle note-icon" title="Показать примечание"></i>`;
                }
                
                questionDiv.innerHTML = `
                    <div class="question-text">${escapeHtml(question.question)}</div>
                    <div class="d-flex align-items-center">
                        <span class="topic-badge">${escapeHtml(question.topic)}</span>
                    </div>
                    ${noteIcon}
                    <div class="play-icon">
                        <i class="bi bi-volume-up"></i>
                    </div>
                    <div class="question-note" id="note-${question.id}">
                        ${escapeHtml(question.note)}
                    </div>
                `;
                
                // Обработчик клика на вопрос
                questionDiv.addEventListener('click', function(e) {
                    // Проверяем, не кликнули ли на иконку заметки
                    if (e.target.closest('.note-icon')) {
                        showNote(question.note);
                        return;
                    }
                    
                    // Проверяем, не кликнули ли на иконку озвучки
                    if (e.target.closest('.play-icon')) {
                        playQuestion(question, questionDiv);
                        return;
                    }
                    
                    toggleQuestionSelection(question);
                });
                
                // Обработчик для иконки заметки
                const noteIconEl = questionDiv.querySelector('.note-icon');
                if (noteIconEl) {
                    noteIconEl.addEventListener('click', function(e) {
                        e.stopPropagation();
                        showNote(question.note);
                    });
                }
                
                // Обработчик для иконки озвучки
                const playIcon = questionDiv.querySelector('.play-icon');
                playIcon.addEventListener('click', function(e) {
                    e.stopPropagation();
                    playQuestion(question, questionDiv);
                });
                
                questionsList.appendChild(questionDiv);
            });
        }
        
        // Переключение выбора вопроса
        function toggleQuestionSelection(question) {
            const index = selectedQuestions.findIndex(q => q.id === question.id);
            
            if (index === -1) {
                // Добавляем вопрос
                selectedQuestions.push(question);
                if (speechEnabled) {
                    playQuestion(question);
                }
                showAlert('Вопрос добавлен', 'success');
            } else {
                // Удаляем вопрос
                selectedQuestions.splice(index, 1);
                showAlert('Вопрос удален', 'info');
            }
            
            // Обновляем отображение
            displayQuestions();
            displaySelectedQuestions();
            updateStats();
        }
        
        // Отображение выбранных вопросов
        function displaySelectedQuestions() {
            const container = document.getElementById('selectedQuestionsList');
            const selectedCount = document.getElementById('selectedCount');
            const clearAllBtn = document.getElementById('clearAllBtn');
            
            selectedCount.textContent = selectedQuestions.length;
            clearAllBtn.disabled = selectedQuestions.length === 0;
            
            if (selectedQuestions.length === 0) {
                container.innerHTML = `
                    <div class="empty-state">
                        <i class="bi bi-journal-plus"></i>
                        <p>Добавьте вопросы из списка слева</p>
                    </div>
                `;
                return;
            }
            
            container.innerHTML = '';
            
            selectedQuestions.forEach((question, index) => {
                const itemDiv = document.createElement('div');
                itemDiv.className = 'selected-question-item';
                itemDiv.dataset.id = question.id;
                
                let noteIcon = '';
                if (question.note) {
                    noteIcon = `<i class="bi bi-info-circle selected-note-icon" title="Показать примечание"></i>`;
                }
                
                itemDiv.innerHTML = `
                    <span class="remove-btn" title="Удалить">
                        <i class="bi bi-x-circle"></i>
                    </span>
                    <span class="question-number">${index + 1}.</span>
                    <div class="question-content">
                        <span class="question-text">${escapeHtml(question.question)}</span>
                        ${noteIcon}
                        <span class="selected-play-icon" title="Озвучить">
                            <i class="bi bi-volume-up"></i>
                        </span>
                    </div>
                    <span class="topic-badge">${escapeHtml(question.topic)}</span>
                `;
                
                // Клик на вопрос для озвучки (через иконку)
                const playIcon = itemDiv.querySelector('.selected-play-icon');
                playIcon.addEventListener('click', function(e) {
                    e.stopPropagation();
                    playQuestion(question, itemDiv);
                });
                
                // Обработчик для иконки заметки
                const noteIconEl = itemDiv.querySelector('.selected-note-icon');
                if (noteIconEl) {
                    noteIconEl.addEventListener('click', function(e) {
                        e.stopPropagation();
                        showNote(question.note);
                    });
                }
                
                // Кнопка удаления
                const removeBtn = itemDiv.querySelector('.remove-btn');
                removeBtn.addEventListener('click', function(e) {
                    e.stopPropagation();
                    removeSelectedQuestion(question.id);
                });
                
                container.appendChild(itemDiv);
            });
        }
        
        // Удаление выбранного вопроса
        function removeSelectedQuestion(questionId) {
            selectedQuestions = selectedQuestions.filter(q => q.id !== questionId);
            displayQuestions();
            displaySelectedQuestions();
            updateStats();
            showAlert('Вопрос удален', 'info');
        }
        
        // Очистка всех выбранных вопросов
        function clearAllSelected() {
            if (selectedQuestions.length === 0) return;
            
            if (confirm('Очистить все выбранные вопросы?')) {
                selectedQuestions = [];
                displayQuestions();
                displaySelectedQuestions();
                updateStats();
                showAlert('Все вопросы удалены', 'info');
            }
        }
        
        // Выбор случайного вопроса
        function selectRandomQuestion() {
            if (selectedTopics.size === 0) {
                showAlert('Сначала выберите тему', 'warning');
                return;
            }
            
            const filteredQuestions = allQuestions.filter(q => selectedTopics.has(q.topic));
            const availableQuestions = filteredQuestions.filter(q => 
                !selectedQuestions.some(sq => sq.id === q.id)
            );
            
            if (availableQuestions.length === 0) {
                showAlert('Нет доступных вопросов для выбора', 'warning');
                return;
            }
            
            const randomIndex = Math.floor(Math.random() * availableQuestions.length);
            const randomQuestion = availableQuestions[randomIndex];
            
            toggleQuestionSelection(randomQuestion);
        }
        
        // Озвучивание вопроса
        function playQuestion(question, element = null) {
            if (!speechEnabled) return;
            
            // Останавливаем текущее воспроизведение
            speechSynth.cancel();
            
            // Убираем выделение с предыдущего вопроса
            document.querySelectorAll('.playing').forEach(el => {
                el.classList.remove('playing');
            });
            
            // Выделяем текущий вопрос
            if (element) {
                element.classList.add('playing');
            }
            
            const utterance = new SpeechSynthesisUtterance(question.question);
            utterance.lang = 'ru-RU';
            utterance.rate = 0.9;
            utterance.pitch = 1;
            
            const russianVoice = voices.find(voice => voice.lang.startsWith('ru'));
            if (russianVoice) {
                utterance.voice = russianVoice;
            }
            
            speechSynth.speak(utterance);
        }
        
        // Показать заметку
        function showNote(note) {
            document.getElementById('noteModalBody').textContent = note;
            const modal = new bootstrap.Modal(document.getElementById('noteModal'));
            modal.show();
        }
        
        // Обновление статистики
        function updateStats() {
            const filteredQuestions = allQuestions.filter(q => selectedTopics.has(q.topic));
            document.getElementById('filteredQuestions').textContent = filteredQuestions.length;
            document.getElementById('selectedQuestions').textContent = selectedQuestions.length;
        }
        
        // Показать/скрыть индикатор загрузки
        function showLoading(show) {
            const spinner = document.getElementById('loadingSpinner');
            if (show) {
                spinner.classList.add('show');
            } else {
                spinner.classList.remove('show');
            }
        }
        
        // Включение/выключение озвучки
        function toggleVoice() {
            const toggle = document.getElementById('voiceToggle');
            const status = document.getElementById('voiceStatus');
            const statusText = document.getElementById('voiceStatusText');
            
            speechEnabled = toggle.checked;
            
            if (speechEnabled) {
                status.className = 'status-indicator status-on';
                statusText.textContent = 'Озвучка включена';
            } else {
                status.className = 'status-indicator status-off';
                statusText.textContent = 'Озвучка отключена';
                speechSynth.cancel();
            }
        }
        
        // Тест озвучки
        function testVoice() {
            if (!speechEnabled) {
                showAlert('Сначала включите озвучку', 'warning');
                return;
            }
            
            const utterance = new SpeechSynthesisUtterance('Тестовое сообщение. Озвучка работает корректно.');
            utterance.lang = 'ru-RU';
            utterance.rate = 0.9;
            speechSynth.speak(utterance);
        }
        
        // Экранирование HTML
        function escapeHtml(text) {
            const div = document.createElement('div');
            div.textContent = text;
            return div.innerHTML;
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
            
            setTimeout(() => {
                alertDiv.remove();
            }, 3000);
        }
    </script>
</body>
</html>