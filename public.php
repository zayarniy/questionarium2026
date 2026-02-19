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

// Получаем опросники пользователя
$stmt = $pdo->prepare("SELECT * FROM questionnaires WHERE user_id = ? AND is_active=1 ORDER BY created_at DESC");
$stmt->execute([$user['id']]);
$questionnaires = $stmt->fetchAll();

// Получаем все метки пользователя
$stmt = $pdo->prepare("SELECT * FROM labels WHERE user_id = ? ORDER BY name");
$stmt->execute([$user['id']]);
$all_labels = $stmt->fetchAll();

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
    <title>Опросники пользователя <?php echo htmlspecialchars($user['full_name'] ?: $user['username']); ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0-alpha1/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.8.1/font/bootstrap-icons.css">
    <style>
        .questionnaire-card {
            transition: transform 0.2s, box-shadow 0.2s;
            cursor: pointer;
            border: 2px solid transparent;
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
        }
        .question-item:last-child {
            margin-bottom: 0;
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
                    </div>
                    <div class="card-body">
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
                    </div>
                </div>
            </div>
            
            <div class="col-md-9">
                <div class="row" id="questionnairesContainer">
                    <?php foreach ($questionnaires as $q): ?>
                        <div class="col-md-6 mb-3 questionnaire-wrapper" 
                             data-id="<?php echo $q['id']; ?>"
                             data-labels="<?php echo implode(',', array_column($questionnaire_labels[$q['id']] ?? [], 'id')); ?>">
                            <div class="card questionnaire-card" data-id="<?php echo $q['id']; ?>">
                                <div class="card-body">
                                    <h5 class="card-title"><?php echo htmlspecialchars($q['name']); ?></h5>
                                    <p class="card-text text-muted small"><?php echo htmlspecialchars($q['description']); ?></p>
                                    
                                    <div class="mb-2">
                                        <?php if (isset($questionnaire_labels[$q['id']])): ?>
                                            <?php foreach ($questionnaire_labels[$q['id']] as $label): ?>
                                                <span class="label-badge" style="background-color: <?php echo $label['color']; ?>">
                                                    <?php echo htmlspecialchars($label['name']); ?>
                                                </span>
                                            <?php endforeach; ?>
                                        <?php endif; ?>
                                    </div>
                                    
                                    <div class="d-flex justify-content-between align-items-center">
                                        <span class="badge bg-primary">
                                            <i class="bi bi-question-circle"></i> 
                                            <span class="question-count"><?php echo $q['question_count']; ?></span> вопросов
                                        </span>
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
            </div>
        </div>

        <!-- Модальное окно с вопросами -->
        <div class="modal fade" id="questionsModal" tabindex="-1">
            <div class="modal-dialog modal-lg">
                <div class="modal-content">
                    <div class="modal-header">
                        <h5 class="modal-title" id="modalTitle"></h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                    </div>
                    <div class="modal-body">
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
        // Фильтрация по меткам
        document.querySelectorAll('.label-filter').forEach(checkbox => {
            checkbox.addEventListener('change', filterQuestionnaires);
        });

        function filterQuestionnaires() {
            const selectedLabels = Array.from(document.querySelectorAll('.label-filter:checked'))
                .map(cb => cb.value);
            
            document.querySelectorAll('.questionnaire-wrapper').forEach(wrapper => {
                const wrapperLabels = wrapper.dataset.labels.split(',');
                
                if (selectedLabels.length === 0) {
                    wrapper.style.display = 'block';
                } else {
                    const hasSelectedLabel = selectedLabels.some(label => 
                        wrapperLabels.includes(label)
                    );
                    wrapper.style.display = hasSelectedLabel ? 'block' : 'none';
                }
            });
        }

        // Просмотр вопросов опросника
        document.querySelectorAll('.view-questions').forEach(btn => {
            btn.addEventListener('click', function() {
                const id = this.dataset.id;
                const name = this.dataset.name;
                const url = this.dataset.url;
                
                document.getElementById('modalTitle').textContent = name + ' - вопросы';
                document.getElementById('questionsList').innerHTML = '';
                document.getElementById('loadingSpinner').style.display = 'block';
                
                const modal = new bootstrap.Modal(document.getElementById('questionsModal'));
                modal.show();
                
                // Загружаем вопросы из TSV
                fetch(url)
                    .then(response => response.text())
                    .then(data => {
                        const questions = parseTSV(data);
                        displayQuestions(questions);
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
            
            for (let i = 1; i < lines.length; i++) {
                const line = lines[i].trim();
                if (line === '') continue;
                
                const parts = line.split('\t');
                if (parts.length >= 2) {
                    questions.push({
                        topic: parts[0],
                        question: parts[1],
                        note: parts[2] || ''
                    });
                }
            }
            
            return questions;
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
                    <h6 class="bg-light p-2 rounded">
                        <span class="badge bg-primary">${topicQuestions.length}</span>
                        ${topic}
                    </h6>
                `;
                
                topicQuestions.forEach(q => {
                    const questionDiv = document.createElement('div');
                    questionDiv.className = 'question-item';
                    questionDiv.innerHTML = `
                        <strong>${q.question}</strong>
                        ${q.note ? `<div class="text-muted small mt-1">${q.note}</div>` : ''}
                    `;
                    topicElement.appendChild(questionDiv);
                });
                
                container.appendChild(topicElement);
            }
        }
    </script>
</body>
</html>