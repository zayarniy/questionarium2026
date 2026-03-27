<?php
require_once 'config/database.php';

$slug = $_GET['user'] ?? '';

if (empty($slug)) {
    die('Пользователь не указан');
}

// Получаем пользователя по слагу
$stmt = $pdo->prepare("SELECT * FROM users WHERE public_slug = ?");
$stmt->execute([$slug]);
$user = $stmt->fetch();

if (!$user) {
    die('Пользователь не найден');
}

// Получаем ТОЛЬКО АКТИВНЫЕ опросники пользователя
$stmt = $pdo->prepare("SELECT * FROM questionnaires WHERE user_id = ? AND is_active = 1 ORDER BY created_at DESC");
$stmt->execute([$user['id']]);
$questionnaires = $stmt->fetchAll();

// Получаем метки ТОЛЬКО от активных опросников
$active_questionnaire_ids = array_column($questionnaires, 'id');
$all_labels = [];

if (!empty($active_questionnaire_ids)) {
    $placeholders = implode(',', array_fill(0, count($active_questionnaire_ids), '?'));
    
    // Получаем уникальные метки, которые используются в активных опросниках
    $stmt = $pdo->prepare("
        SELECT DISTINCT l.* FROM labels l
        JOIN questionnaire_labels ql ON l.id = ql.label_id
        WHERE ql.questionnaire_id IN ($placeholders)
        ORDER BY l.name
    ");
    $stmt->execute($active_questionnaire_ids);
    $all_labels = $stmt->fetchAll();
}

// Получаем связи опросников с метками (только для активных опросников)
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
    <title>Опросники пользователя <?php echo htmlspecialchars($user['full_name'] ?: $user['username']); ?></title>
    <link rel="icon" type="image/png" href="favicon64x64.png">
    <link rel="manifest" href="manifest.json">

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0-alpha1/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.8.1/font/bootstrap-icons.css">
    <style>
        .questionnaire-card {
            transition: transform 0.2s, box-shadow 0.2s;
            cursor: pointer;
            border: 2px solid transparent;
            height: 100%;
            display: flex;
            flex-direction: column;
        }
        .questionnaire-card:hover {
            transform: translateY(-3px);
            box-shadow: 0 0.5rem 1rem rgba(0,0,0,0.15);
        }
        .questionnaire-card.selected {
            border-color: #0d6efd;
            background-color: #f8f9ff;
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
            transition: opacity 0.2s;
        }
        .label-badge:hover {
            opacity: 0.8;
        }
        .label-badge.active {
            box-shadow: 0 0 0 2px #0d6efd;
        }
        .question-item {
            padding: 0.75rem;
            margin-bottom: 0.5rem;
            background-color: #fff;
            border-left: 3px solid #0d6efd;
            border-radius: 0.25rem;
            transition: background-color 0.2s;
        }
        .question-item:hover {
            background-color: #f8f9ff;
        }
        .question-item:last-child {
            margin-bottom: 0;
        }
        .question-note {
            font-size: 0.85rem;
            color: #6c757d;
            margin-top: 0.5rem;
            padding-top: 0.5rem;
            border-top: 1px dashed #dee2e6;
        }
        .question-note i {
            margin-right: 0.25rem;
            color: #ffc107;
        }
        .no-note {
            font-size: 0.85rem;
            color: #adb5bd;
            font-style: italic;
            margin-top: 0.5rem;
            padding-top: 0.5rem;
            border-top: 1px dashed #dee2e6;
        }
        .stats-row {
            display: flex;
            gap: 0.75rem;
            margin: 0.5rem 0;
            font-size: 0.85rem;
        }
        .stat-item {
            display: flex;
            align-items: center;
            gap: 0.25rem;
            color: #6c757d;
        }
        .stat-item i {
            color: #0d6efd;
        }
        .stat-item strong {
            color: #212529;
            margin-left: 0.25rem;
        }
        .card-footer {
            background-color: transparent;
            border-top: 1px solid rgba(0,0,0,0.125);
            margin-top: auto;
        }
        
        /* Индикатор активного фильтра */
        .active-filter-indicator {
            background-color: #e7f1ff;
            border-left: 3px solid #0d6efd;
            padding: 0.5rem 1rem;
            margin-bottom: 1rem;
            border-radius: 0.25rem;
            font-size: 0.9rem;
        }
        
        /* Кнопка сброса фильтра */
        .clear-filter-btn {
            font-size: 0.85rem;
            padding: 0.2rem 0.5rem;
        }
    </style>
</head>
<body>
    <div class="container mt-4">
        <div class="header bg-primary text-white p-4 rounded-3 mb-4">
            <h1><i class="bi bi-question-circle"></i> Опросники пользователя</h1>
            <p class="lead mb-0"><?php echo htmlspecialchars($user['full_name'] ?: $user['username']); ?></p>
        </div>

        <div class="row">
            <div class="col-md-3">
                <div class="card mb-4">
                    <div class="card-header">
                        <h5 class="mb-0"><i class="bi bi-funnel"></i> Фильтр по меткам</h5>
                        <small class="text-muted">(И - все выбранные метки)</small>
                    </div>
                    <div class="card-body">
                        <?php if (empty($all_labels)): ?>
                            <p class="text-muted mb-0">Нет доступных меток</p>
                        <?php else: ?>
                            <div id="labelsFilter">
                                <?php foreach ($all_labels as $label): ?>
                                    <div class="form-check mb-2">
                                        <input class="form-check-input label-filter" type="checkbox" 
                                               value="<?php echo $label['id']; ?>" id="label_<?php echo $label['id']; ?>">
                                        <label class="form-check-label" for="label_<?php echo $label['id']; ?>">
                                            <span class="label-badge" style="background-color: <?php echo $label['color']; ?>">
                                                <?php echo htmlspecialchars($label['name']); ?>
                                            </span>
                                        </label>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                            
                            <!-- Индикатор активных фильтров -->
                            <div id="activeFilters" class="active-filter-indicator" style="display: none;">
                                <div class="d-flex justify-content-between align-items-center">
                                    <span><i class="bi bi-funnel-fill"></i> <span id="filterCount">0</span> фильтров активно</span>
                                    <button class="btn btn-sm btn-outline-secondary clear-filter-btn" onclick="clearFilters()">
                                        <i class="bi bi-x"></i> Сбросить
                                    </button>
                                </div>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
            
            <div class="col-md-9">
                <?php if (empty($questionnaires)): ?>
                    <div class="alert alert-info">
                        <i class="bi bi-info-circle"></i> У пользователя пока нет активных опросников.
                    </div>
                <?php else: ?>
                    <!-- Информация о текущем фильтре -->
                    <div id="filterInfo" class="alert alert-light" style="display: none;">
                        <i class="bi bi-info-circle"></i> 
                        Показаны опросники, содержащие <strong>все</strong> выбранные метки.
                    </div>
                    
                    <div class="row" id="questionnairesContainer">
                        <?php foreach ($questionnaires as $q): ?>
                            <div class="col-md-6 mb-3 questionnaire-wrapper" 
                                 data-id="<?php echo $q['id']; ?>"
                                 data-labels="<?php echo implode(',', array_column($questionnaire_labels[$q['id']] ?? [], 'id')); ?>">
                                <div class="card questionnaire-card h-100" data-id="<?php echo $q['id']; ?>">
                                    <div class="card-body">
                                        <h5 class="card-title"><?php echo htmlspecialchars($q['name']); ?></h5>
                                        <p class="card-text text-muted small"><?php echo htmlspecialchars($q['description']); ?></p>
                                        
                                        <!-- Метки опросника -->
                                        <?php if (isset($questionnaire_labels[$q['id']]) && !empty($questionnaire_labels[$q['id']])): ?>
                                            <div class="mb-2">
                                                <?php foreach ($questionnaire_labels[$q['id']] as $label): ?>
                                                    <span class="label-badge" style="background-color: <?php echo $label['color']; ?>">
                                                        <?php echo htmlspecialchars($label['name']); ?>
                                                    </span>
                                                <?php endforeach; ?>
                                            </div>
                                        <?php endif; ?>
                                        
                                        <!-- Статистика вопросов и тем -->
                                        <div class="stats-row">
                                            <span class="stat-item">
                                                <i class="bi bi-question-circle"></i>
                                                Вопросов: <strong><?php echo $q['question_count']; ?></strong>
                                            </span>
                                            <span class="stat-item">
                                                <i class="bi bi-tags"></i>
                                                Тем: <strong><?php echo $q['topic_count'] ?? 0; ?></strong>
                                            </span>
                                        </div>
                                    </div>
                                    
                                    <!-- Футер карточки с кнопкой -->
                                    <div class="card-footer bg-transparent">
                                        <div class="d-flex justify-content-between align-items-center">
                                            <small class="text-muted">
                                                <i class="bi bi-calendar-plus"></i> <?php echo date('d.m.Y', strtotime($q['created_at'])); ?>
                                            </small>
                                            <button class="btn btn-sm btn-outline-primary view-questions" 
                                                    data-id="<?php echo $q['id']; ?>"
                                                    data-name="<?php echo htmlspecialchars($q['name']); ?>"
                                                    data-url="<?php echo htmlspecialchars($q['url']); ?>">
                                                <i class="bi bi-eye"></i> Просмотр
                                            </button>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>
        </div>

        <!-- Модальное окно с вопросами -->
        <div class="modal fade" id="questionsModal" tabindex="-1">
            <div class="modal-dialog modal-lg modal-dialog-scrollable">
                <div class="modal-content">
                    <div class="modal-header">
                        <h5 class="modal-title" id="modalTitle"></h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                    </div>
                    <div class="modal-body">
                        <!-- Статистика в модальном окне -->
                        <div class="alert alert-light mb-3" id="modalStats" style="display: none;">
                            <div class="d-flex justify-content-between align-items-center">
                                <span><i class="bi bi-question-circle"></i> Всего вопросов: <strong id="totalQuestionsCount">0</strong></span>
                                <span><i class="bi bi-tags"></i> Всего тем: <strong id="totalTopicsCount">0</strong></span>
                            </div>
                        </div>
                        
                        <div id="questionsList" class="mb-3">
                            <!-- Вопросы будут загружены сюда -->
                        </div>
                        <div id="loadingSpinner" class="text-center" style="display: none;">
                            <div class="spinner-border text-primary" role="status">
                                <span class="visually-hidden">Загрузка...</span>
                            </div>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Закрыть</button>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0-alpha1/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Фильтрация по меткам (режим И)
        document.querySelectorAll('.label-filter').forEach(checkbox => {
            checkbox.addEventListener('change', filterQuestionnaires);
        });

        function filterQuestionnaires() {
            const selectedLabels = Array.from(document.querySelectorAll('.label-filter:checked'))
                .map(cb => parseInt(cb.value));
            
            // Показываем/скрываем индикатор активных фильтров
            const activeFiltersDiv = document.getElementById('activeFilters');
            const filterInfoDiv = document.getElementById('filterInfo');
            
            if (selectedLabels.length > 0) {
                document.getElementById('filterCount').textContent = selectedLabels.length;
                activeFiltersDiv.style.display = 'block';
                filterInfoDiv.style.display = 'block';
            } else {
                activeFiltersDiv.style.display = 'none';
                filterInfoDiv.style.display = 'none';
            }
            
            let visibleCount = 0;
            
            document.querySelectorAll('.questionnaire-wrapper').forEach(wrapper => {
                const wrapperLabels = wrapper.dataset.labels ? wrapper.dataset.labels.split(',').map(Number) : [];
                
                if (selectedLabels.length === 0) {
                    wrapper.style.display = 'block';
                    visibleCount++;
                } else {
                    // Режим И - опросник должен содержать ВСЕ выбранные метки
                    const hasAllLabels = selectedLabels.every(labelId => 
                        wrapperLabels.includes(labelId)
                    );
                    wrapper.style.display = hasAllLabels ? 'block' : 'none';
                    if (hasAllLabels) visibleCount++;
                }
            });
            
            // Показываем сообщение, если нет результатов
            const container = document.getElementById('questionnairesContainer');
            let noResultsMsg = document.getElementById('noResultsMessage');
            
            if (visibleCount === 0 && selectedLabels.length > 0) {
                if (!noResultsMsg) {
                    noResultsMsg = document.createElement('div');
                    noResultsMsg.id = 'noResultsMessage';
                    noResultsMsg.className = 'col-12';
                    noResultsMsg.innerHTML = `
                        <div class="alert alert-warning">
                            <i class="bi bi-exclamation-triangle"></i> 
                            Нет опросников, содержащих все выбранные метки.
                        </div>
                    `;
                    container.appendChild(noResultsMsg);
                }
            } else if (noResultsMsg) {
                noResultsMsg.remove();
            }
        }

        // Сброс фильтров
        function clearFilters() {
            document.querySelectorAll('.label-filter:checked').forEach(cb => {
                cb.checked = false;
            });
            filterQuestionnaires();
        }

        // Просмотр вопросов опросника
        document.querySelectorAll('.view-questions').forEach(btn => {
            btn.addEventListener('click', function() {
                const id = this.dataset.id;
                const name = this.dataset.name;
                const url = this.dataset.url;
                
                document.getElementById('modalTitle').textContent = name;
                document.getElementById('questionsList').innerHTML = '';
                document.getElementById('loadingSpinner').style.display = 'block';
                document.getElementById('modalStats').style.display = 'none';
                
                const modal = new bootstrap.Modal(document.getElementById('questionsModal'));
                modal.show();
                
                // Загружаем вопросы из TSV
                fetch(url)
                    .then(response => {
                        if (!response.ok) {
                            throw new Error('Ошибка загрузки');
                        }
                        return response.text();
                    })
                    .then(data => {
                        const result = parseTSV(data);
                        displayQuestions(result.questions);
                        
                        // Обновляем статистику в модальном окне
                        document.getElementById('totalQuestionsCount').textContent = result.totalQuestions;
                        document.getElementById('totalTopicsCount').textContent = result.totalTopics;
                        document.getElementById('modalStats').style.display = 'block';
                    })
                    .catch(error => {
                        document.getElementById('questionsList').innerHTML = 
                            '<div class="alert alert-danger">Ошибка загрузки вопросов</div>';
                    })
                    .finally(() => {
                        document.getElementById('loadingSpinner').style.display = 'none';
                    });
            });
        });

        function parseTSV(tsvContent) {
            const lines = tsvContent.split('\n');
            const questions = [];
            const topics = new Set();
            
            // Пропускаем заголовок
            for (let i = 1; i < lines.length; i++) {
                const line = lines[i].trim();
                if (line === '') continue;
                
                const parts = line.split('\t');
                if (parts.length >= 2) {
                    const topic = parts[0].trim();
                    const question = parts[1].trim();
                    // Берем данные строго из 4 столбца (индекс 3) для примечания
                    const note = parts.length >= 4 ? parts[3].trim() : '';
                    
                    questions.push({
                        topic: topic,
                        question: question,
                        note: note
                    });
                    topics.add(topic);
                }
            }
            
            return {
                questions: questions,
                totalQuestions: questions.length,
                totalTopics: topics.size
            };
        }

        function displayQuestions(questions) {
            const container = document.getElementById('questionsList');
            container.innerHTML = '';
            
            if (questions.length === 0) {
                container.innerHTML = '<div class="alert alert-info">Нет вопросов</div>';
                return;
            }
            
            const grouped = questions.reduce((groups, q) => {
                if (!groups[q.topic]) groups[q.topic] = [];
                groups[q.topic].push(q);
                return groups;
            }, {});
            
            for (const [topic, topicQuestions] of Object.entries(grouped)) {
                const topicElement = document.createElement('div');
                topicElement.className = 'mb-3';
                topicElement.innerHTML = `
                    <h6 class="bg-light p-2 rounded d-flex justify-content-between align-items-center">
                        <span>${escapeHtml(topic)}</span>
                        <span class="badge bg-primary">${topicQuestions.length}</span>
                    </h6>
                `;
                
                topicQuestions.forEach(q => {
                    const questionDiv = document.createElement('div');
                    questionDiv.className = 'question-item';
                    
                    let noteHtml = '';
                    if (q.note) {
                        noteHtml = `<div class="question-note"><i class="bi bi-info-circle"></i> ${escapeHtml(q.note)}</div>`;
                    } else {
                        noteHtml = `<div class="no-note"><i class="bi bi-dash-circle"></i> Нет примечания</div>`;
                    }
                    
                    questionDiv.innerHTML = `
                        <strong>${escapeHtml(q.question)}</strong>
                        ${noteHtml}
                    `;
                    topicElement.appendChild(questionDiv);
                });
                
                container.appendChild(topicElement);
            }
        }
        
        // Экранирование HTML для безопасности
        function escapeHtml(text) {
            const div = document.createElement('div');
            div.textContent = text;
            return div.innerHTML;
        }
    </script>
</body>
</html>