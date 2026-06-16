// project_view.js - JavaScript для страницы просмотра проекта

document.addEventListener('DOMContentLoaded', function() {
    console.log('Project view page loaded');
    
    // Элементы
    const addTaskBtn = document.getElementById('addTaskBtn');
    const taskModal = document.getElementById('taskModal');
    const taskForm = document.getElementById('taskForm');
    
    // Открытие модального окна добавления задачи
    if (addTaskBtn) {
        addTaskBtn.addEventListener('click', openAddTaskModal);
    }
    
    // Закрытие модального окна по ESC
    document.addEventListener('keydown', function(e) {
        if (e.key === 'Escape' && taskModal && taskModal.style.display === 'flex') {
            closeTaskModal();
        }
    });
    
    // Закрытие по клику вне окна
    if (taskModal) {
        taskModal.addEventListener('click', function(e) {
            if (e.target === taskModal) {
                closeTaskModal();
            }
        });
    }
    
    // Валидация формы
    if (taskForm) {
        taskForm.addEventListener('submit', function(e) {
            const titleInput = document.getElementById('taskTitle');
            if (titleInput && !titleInput.value.trim()) {
                e.preventDefault();
                alert('Название задачи обязательно!');
                titleInput.focus();
            }
        });
    }
});

// Открыть модальное окно для добавления задачи
function openAddTaskModal() {
    const modal = document.getElementById('taskModal');
    const modalTitle = document.getElementById('taskModalTitle');
    const form = document.getElementById('taskForm');
    const formAction = document.getElementById('taskFormAction');
    const formId = document.getElementById('taskFormId');
    const submitBtn = document.getElementById('taskSubmitBtn');
    const statusGroup = document.getElementById('taskStatusGroup');
    
    if (!modal) return;
    
    // Сбрасываем форму
    if (form) form.reset();
    
    // Настраиваем для создания
    if (modalTitle) modalTitle.textContent = 'Добавить задачу';
    if (formAction) {
        formAction.name = 'create_task';
        formAction.value = '1';
    }
    if (formId) formId.value = '';
    if (submitBtn) submitBtn.textContent = 'Создать задачу';
    if (statusGroup) statusGroup.style.display = 'none';
    
    // Открываем модальное окно
    modal.style.display = 'flex';
    document.body.style.overflow = 'hidden';
    
    // Фокус на поле названия
    const titleInput = document.getElementById('taskTitle');
    if (titleInput) {
        setTimeout(() => titleInput.focus(), 100);
    }
}

// Открыть модальное окно для редактирования задачи
function editTask(task) {
    const modal = document.getElementById('taskModal');
    const modalTitle = document.getElementById('taskModalTitle');
    const formAction = document.getElementById('taskFormAction');
    const formId = document.getElementById('taskFormId');
    const titleInput = document.getElementById('taskTitle');
    const descInput = document.getElementById('taskDescription');
    const prioritySelect = document.getElementById('taskPriority');
    const statusSelect = document.getElementById('taskStatus');
    const deadlineInput = document.getElementById('taskDeadline');
    const assigneeSelect = document.getElementById('taskAssignee');
    const submitBtn = document.getElementById('taskSubmitBtn');
    const statusGroup = document.getElementById('taskStatusGroup');
    
    if (!modal) return;
    
    // Настраиваем для редактирования
    if (modalTitle) modalTitle.textContent = 'Редактировать задачу';
    if (formAction) {
        formAction.name = 'update_task';
        formAction.value = '1';
    }
    if (formId) formId.value = task.id;
    if (submitBtn) submitBtn.textContent = 'Сохранить изменения';
    if (statusGroup) statusGroup.style.display = 'block';
    
    // Заполняем форму данными
    if (titleInput) titleInput.value = task.title || '';
    if (descInput) descInput.value = task.description || '';
    if (prioritySelect) prioritySelect.value = task.priority || 'medium';
    if (statusSelect) statusSelect.value = task.status || 'planned';
    if (deadlineInput && task.deadline) {
        // Конвертируем дату в формат YYYY-MM-DD
        const date = new Date(task.deadline);
        const year = date.getFullYear();
        const month = String(date.getMonth() + 1).padStart(2, '0');
        const day = String(date.getDate()).padStart(2, '0');
        deadlineInput.value = `${year}-${month}-${day}`;
    }
    if (assigneeSelect) assigneeSelect.value = task.assigned_to || '';
    
    // Открываем модальное окно
    modal.style.display = 'flex';
    document.body.style.overflow = 'hidden';
    
    // Фокус на поле названия
    if (titleInput) {
        setTimeout(() => titleInput.focus(), 100);
    }
}

// Закрыть модальное окно задачи
function closeTaskModal() {
    const modal = document.getElementById('taskModal');
    if (modal) {
        modal.style.display = 'none';
        document.body.style.overflow = 'auto';
        
        // Сбрасываем форму
        const form = document.getElementById('taskForm');
        if (form) form.reset();
    }
}

// Изменить статус задачи (AJAX)
function changeTaskStatus(taskId, newStatus) {
    const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
    
    const formData = new FormData();
    formData.append('update_status', '1');
    formData.append('task_id', taskId);
    formData.append('status', newStatus);
    formData.append('csrf_token', csrfToken);
    
    fetch('project_view.php?id=' + getProjectIdFromUrl(), {
        method: 'POST',
        body: formData
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            // Показываем уведомление
            if (typeof notifications !== 'undefined') {
                notifications.success('Статус задачи обновлен');
            }
            
            // Перезагружаем страницу для обновления канбан-доски
            setTimeout(() => window.location.reload(), 500);
        } else {
            alert(data.message || 'Ошибка при обновлении статуса');
            // Возвращаем предыдущее значение
            window.location.reload();
        }
    })
    .catch(error => {
        console.error('Error:', error);
        alert('Ошибка при обновлении статуса');
        window.location.reload();
    });
}

// Удалить задачу
function deleteTask(taskId, taskTitle) {
    if (!confirm(`Вы уверены, что хотите удалить задачу "${taskTitle}"?`)) {
        return;
    }
    
    const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
    
    const formData = new FormData();
    formData.append('delete_task', '1');
    formData.append('task_id', taskId);
    formData.append('csrf_token', csrfToken);
    
    fetch('project_view.php?id=' + getProjectIdFromUrl(), {
        method: 'POST',
        body: formData
    })
    .then(response => response.text())
    .then(() => {
        if (typeof notifications !== 'undefined') {
            notifications.success('Задача удалена');
        }
        setTimeout(() => window.location.reload(), 500);
    })
    .catch(error => {
        console.error('Error:', error);
        alert('Ошибка при удалении задачи');
    });
}

// Получить ID проекта из URL
function getProjectIdFromUrl() {
    const urlParams = new URLSearchParams(window.location.search);
    return urlParams.get('id') || '';
}

// Модальное окно управления участниками (заглушка)
function openManageMembersModal(projectId, projectName) {
    const modal = document.getElementById('manageMembersModal');
    if (modal) {
        modal.style.display = 'flex';
        document.body.style.overflow = 'hidden';
    }
}

function closeManageMembersModal() {
    const modal = document.getElementById('manageMembersModal');
    if (modal) {
        modal.style.display = 'none';
        document.body.style.overflow = 'auto';
    }
}

