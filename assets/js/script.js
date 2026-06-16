// script.js - Главный скрипт для страницы задач
document.addEventListener('DOMContentLoaded', function() {
    console.log('Main script loaded');
    
    // Элементы страницы
    const addTaskBtn = document.getElementById('addTaskBtn');
    const taskModal = document.getElementById('taskModal');
    const cancelTaskBtn = document.getElementById('cancelTask');
    const modalCloseBtn = document.querySelector('.modal-close');
    const taskForm = document.getElementById('taskForm');
    const statusFilter = document.getElementById('statusFilter');
    const priorityFilter = document.getElementById('priorityFilter');
    const applyFiltersBtn = document.getElementById('applyFilters');
    
    // Инициализация
    initEventListeners();
    
    function initEventListeners() {
        // Кнопка добавления задачи
        if (addTaskBtn) {
            addTaskBtn.addEventListener('click', showAddTaskModal);
        }
        if (applyFiltersBtn) {
            applyFiltersBtn.addEventListener('click', applyFilters);
        }

    }
    
    function showAddTaskModal() {
        if (taskModal) {
            taskModal.style.display = 'flex';
            document.body.style.overflow = 'hidden';
            
            const tomorrow = new Date();
            tomorrow.setDate(tomorrow.getDate() + 1);
            const deadlineInput = document.getElementById('taskDeadline');
            if (deadlineInput) {
                deadlineInput.min = tomorrow.toISOString().split('T')[0];
            }
            
            const titleInput = document.getElementById('taskTitle');
            if (titleInput) {
                titleInput.focus();
            }
        }
    }
    
   
    
    function applyFilters() {
        const status = statusFilter ? statusFilter.value : 'all';
        const priority = priorityFilter ? priorityFilter.value : 'all';
        
        // Формируем URL с параметрами фильтрации
        const params = new URLSearchParams();
        if (status !== 'all') params.append('status', status);
        if (priority !== 'all') params.append('priority', priority);
        
        const queryString = params.toString();
        const url = queryString ? `index.php?${queryString}` : 'index.php';
        
        window.location.href = url;
    }
});

// Функция обновления статуса задачи
function updateTaskStatus(taskId, isCompleted) {
    const newStatus = isCompleted ? 'done' : 'planned';
    
    // Отправляем AJAX запрос
    const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
    fetch('index.php', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/x-www-form-urlencoded',
            'X-Requested-With': 'XMLHttpRequest'
        },
        body: new URLSearchParams({
            update_status: '1',
            task_id: taskId,
            status: newStatus,
            csrf_token: csrfToken
        })
    })
    .then(response => response.json())
    .then(data => {
        if (!data.success) {
            alert('Ошибка при обновлении статуса');
            // Возвращаем чекбокс в исходное состояние
            const checkbox = document.getElementById(`task-${taskId}`);
            if (checkbox) {
                checkbox.checked = !isCompleted;
            }
        }
    })
    .catch(error => {
        console.error('Error:', error);
        alert('Ошибка при обновлении статуса');
    });
}
// Функция удаления задачи
function deleteTask(taskId) {
    if (confirm('Вы уверены, что хотите удалить эту задачу?')) {
        // AJAX запрос на удаление
        const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
        fetch('index.php', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/x-www-form-urlencoded',
                'X-Requested-With': 'XMLHttpRequest'
            },
            body: new URLSearchParams({
                delete_task: '1',
                task_id: taskId,
                csrf_token: csrfToken
            })
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                // Удаляем карточку из DOM
                const taskCard = document.querySelector(`[data-task-id="${taskId}"]`);
                if (taskCard) {
                    taskCard.remove();
                    // Обновляем счетчики если на странице доски
                    if (typeof updateColumnCounters === 'function') {
                        updateColumnCounters();
                    }
                    notifications.success('Задача удалена!');
                }
            } else {
                notifications.error('Ошибка при удалении задачи');
            }
        })
        .catch(error => {
            console.error('Error:', error);
            notifications.error('Ошибка при удалении задачи');
        });
    }
}

// Валидация форм
function validateForm(form) {
    const inputs = form.querySelectorAll('input[required]');
    let isValid = true;
    
    inputs.forEach(input => {
        if (!input.value.trim()) {
            markAsError(input, 'Это поле обязательно');
            isValid = false;
        } else {
            clearError(input);
        }
    });
    
    return isValid;
}

function markAsError(input, message) {
    input.classList.add('error');
    
    let errorElement = input.nextElementSibling;
    if (!errorElement || !errorElement.classList.contains('error-message')) {
        errorElement = document.createElement('span');
        errorElement.className = 'error-message';
        input.parentNode.insertBefore(errorElement, input.nextSibling);
    }
    
    errorElement.textContent = message;
}

function clearError(input) {
    input.classList.remove('error');
    const errorElement = input.nextElementSibling;
    if (errorElement && errorElement.classList.contains('error-message')) {
        errorElement.remove();
    }
}
// Функции для бургер-меню
function initMobileMenu() {
    const menuToggle = document.querySelector('.menu-toggle');
    const mobileMenu = document.getElementById('mobileMenu');
    const mobileMenuClose = document.querySelector('.mobile-menu-close');
    const mobileMenuLinks = document.querySelectorAll('.mobile-nav-link');
    
    if (menuToggle && mobileMenu) {
        menuToggle.addEventListener('click', toggleMobileMenu);
    }
    
    if (mobileMenuClose) {
        mobileMenuClose.addEventListener('click', closeMobileMenu);
    }
    
    // Закрытие по клику вне меню
    if (mobileMenu) {
        mobileMenu.addEventListener('click', function(e) {
            if (e.target === mobileMenu) {
                closeMobileMenu();
            }
        });
    }
    
    // Закрытие по ESC
    document.addEventListener('keydown', function(e) {
        if (e.key === 'Escape' && mobileMenu.classList.contains('active')) {
            closeMobileMenu();
        }
    });
    
    // Закрытие при клике на ссылки
    if (mobileMenuLinks) {
        mobileMenuLinks.forEach(link => {
            link.addEventListener('click', closeMobileMenu);
        });
    }
}

function toggleMobileMenu() {
    const mobileMenu = document.getElementById('mobileMenu');
    const body = document.body;
    
    if (mobileMenu.classList.contains('active')) {
        closeMobileMenu();
    } else {
        openMobileMenu();
    }
}

function openMobileMenu() {
    const mobileMenu = document.getElementById('mobileMenu');
    const body = document.body;
    
    mobileMenu.classList.add('active');
    body.style.overflow = 'hidden';
}

function closeMobileMenu() {
    const mobileMenu = document.getElementById('mobileMenu');
    const body = document.body;
    
    mobileMenu.classList.remove('active');
    body.style.overflow = 'auto';
}

// Инициализация при загрузке
document.addEventListener('DOMContentLoaded', function() {
    initMobileMenu();
    // ... остальной ваш код
});

// Управление модальным окном
function initModal() {
    const addTaskBtn = document.getElementById('addTaskBtn');
    const taskModal = document.getElementById('taskModal');
    const cancelTaskBtn = document.getElementById('cancelTask');
    const modalCloseBtn = document.getElementById('modalClose');
    const taskForm = document.getElementById('taskForm');
    
    // Открытие модального окна
    if (addTaskBtn && taskModal) {
        addTaskBtn.addEventListener('click', function() {
            taskModal.classList.add('show');
            document.body.style.overflow = 'hidden';
            
            // Устанавливаем минимальную дату как завтра
            const tomorrow = new Date();
            tomorrow.setDate(tomorrow.getDate() + 1);
            const deadlineInput = document.getElementById('taskDeadline');
            if (deadlineInput) {
                deadlineInput.min = tomorrow.toISOString().split('T')[0];
            }
            
            // Фокусируемся на поле названия
            const titleInput = document.getElementById('taskTitle');
            if (titleInput) {
                titleInput.focus();
            }
        });
    }
    
    // Способы закрытия модального окна
    if (cancelTaskBtn) {
        cancelTaskBtn.addEventListener('click', closeModal);
    }
    if (modalCloseBtn) {
        modalCloseBtn.addEventListener('click', closeModal);
    }
    if (taskModal) {
        // Клик по подложке
        taskModal.addEventListener('click', function(e) {
            if (e.target === taskModal) {
                closeModal();
            }
        });
    }
    // Закрытие по ESC
    document.addEventListener('keydown', function(e) {
        if (e.key === 'Escape') {
            const modal = document.getElementById('taskModal');
            if (modal && (modal.classList.contains('show') || modal.style.display === 'flex')) {
                closeModal();
            }
        }
    });
    
    // Валидация формы
    if (taskForm) {
        taskForm.addEventListener('submit', function(e) {
            if (!validateTaskForm()) {
                e.preventDefault();
            }
        });
    }
}

// Валидация формы задачи
function validateTaskForm() {
    const titleInput = document.getElementById('taskTitle');
    const titleError = document.getElementById('titleError');
    let isValid = true;
    
    // Очищаем предыдущие ошибки
    if (titleError) titleError.textContent = '';
    if (titleInput) titleInput.classList.remove('error');
    
    // Проверяем название задачи
    if (titleInput && !titleInput.value.trim()) {
        titleError.textContent = 'Название задачи обязательно';
        titleInput.classList.add('error');
        isValid = false;
        titleInput.focus();
    }
    
    // Валидация дедлайна (если указан)
    const deadlineInput = document.getElementById('taskDeadline');
    if (deadlineInput && deadlineInput.value) {
        const today = new Date();
        const deadlineDate = new Date(deadlineInput.value);
        today.setHours(0, 0, 0, 0);
        
        if (deadlineDate < today) {
            alert('Срок выполнения не может быть в прошлом!');
            isValid = false;
            deadlineInput.focus();
        }
    }
    
    return isValid;
}
// Инициализация при загрузке
document.addEventListener('DOMContentLoaded', function() {
    initModal();
    console.log('Modal initialized');
});

// Функция редактирования задачи
function editTask(taskId) {
    // Открываем страницу с параметром редактирования
    window.location.href = `index.php?edit_task=${taskId}`;
}

// Обновляем функцию закрытия модального окна
function closeModal() {
    const taskModal = document.getElementById('taskModal');
    if (taskModal) {
        taskModal.classList.remove('show');
        taskModal.style.display = 'none';
        document.body.style.overflow = 'auto';
        
        // Очищаем форму только если это не редактирование
        if (!window.location.search.includes('edit_task')) {
            const taskForm = document.getElementById('taskForm');
            if (taskForm) {
                taskForm.reset();
            }
        }
    }
}

// Автоматически открываем модальное окно при редактировании
document.addEventListener('DOMContentLoaded', function() {
    // Если есть параметр редактирования, открываем модальное окно
    if (window.location.search.includes('edit_task')) {
        const taskModal = document.getElementById('taskModal');
        if (taskModal) {
            taskModal.style.display = 'flex';
            document.body.style.overflow = 'hidden';
        }
    }
});
// Автоматическое открытие модального окна при редактировании
document.addEventListener('DOMContentLoaded', function() {
    // Проверяем есть ли параметр редактирования в URL
    const urlParams = new URLSearchParams(window.location.search);
    const editTaskId = urlParams.get('edit_task');
    
    if (editTaskId) {
        console.log('Opening edit modal for task:', editTaskId);
        const taskModal = document.getElementById('taskModal');
        if (taskModal) {
            taskModal.style.display = 'flex';
            document.body.style.overflow = 'hidden';
            
            // Фокусируемся на поле названия
            const titleInput = document.getElementById('taskTitle');
            if (titleInput) {
                setTimeout(() => titleInput.focus(), 100);
            }
        }
    }
    
    // Обработчик кнопки "Добавить задачу" - очищаем параметры редактирования
    const addTaskBtn = document.getElementById('addTaskBtn');
    if (addTaskBtn) {
        addTaskBtn.addEventListener('click', function() {
            // Очищаем параметр редактирования из URL
            if (window.location.search.includes('edit_task')) {
                window.history.replaceState({}, '', 'index.php');
            }
        });
    }
});