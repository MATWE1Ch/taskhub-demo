// projects.js - Логика для страницы проектов
document.addEventListener('DOMContentLoaded', function() {
    console.log('Projects JS loaded');
    
    // Элементы страницы
    const addProjectBtn = document.getElementById('addProjectBtn');
    const projectModal = document.getElementById('projectModal');
    const cancelProjectBtn = document.getElementById('cancelProject');
    const modalCloseBtn = document.querySelector('.modal-close');
    const projectForm = document.getElementById('projectForm');
    // Edit modal elements
    const editModal = document.getElementById('editProjectModal');
    const editForm = document.getElementById('editProjectForm');
    const editCancelBtn = document.getElementById('editCancelProject');
    const editCloseBtn = document.querySelector('[data-edit-close]');
    
    // Инициализация
    initEventListeners();
    
    function initEventListeners() {
        // Кнопка добавления проекта
        if (addProjectBtn) {
            addProjectBtn.addEventListener('click', showProjectModal);
        }
        
        // Закрытие модального окна
        if (cancelProjectBtn) {
            cancelProjectBtn.addEventListener('click', closeModal);
        }
        
        if (modalCloseBtn) {
            modalCloseBtn.addEventListener('click', closeModal);
        }
        
        if (projectModal) {
            projectModal.addEventListener('click', function(e) {
                if (e.target === projectModal) closeModal();
            });
        }
        if (editModal) {
            editModal.addEventListener('click', function(e) {
                if (e.target === editModal) closeEditModal();
            });
        }
        
        
        // Валидация формы
        if (projectForm) {
            projectForm.addEventListener('submit', function(e) {
                if (!validateProjectForm()) {
                    e.preventDefault();
                }
            });
        }
        
        // Закрытие по ESC
        document.addEventListener('keydown', function(e) {
            if (e.key === 'Escape') {
                if (projectModal && projectModal.style.display === 'flex') closeModal();
                if (editModal && editModal.style.display === 'flex') closeEditModal();
            }
        });

        if (editCancelBtn) editCancelBtn.addEventListener('click', closeEditModal);
        if (editCloseBtn) editCloseBtn.addEventListener('click', closeEditModal);
        if (editForm) {
            editForm.addEventListener('submit', function(e) {
                const nameInput = document.getElementById('editProjectName');
                if (nameInput && !nameInput.value.trim()) {
                    e.preventDefault();
                    alert('Название проекта обязательно!');
                    nameInput.focus();
                }
            });
        }
    }
    
    function showProjectModal() {
        if (projectModal) {
            projectModal.style.display = 'flex';
            document.body.style.overflow = 'hidden';
            
            // Фокусируемся на поле названия
            const nameInput = document.getElementById('projectName');
            if (nameInput) {
                nameInput.focus();
            }
        }
    }
    
    function openEdit(projectId, name, description) {
        if (!editModal) return;
        const idInput = document.getElementById('editProjectId');
        const nameInput = document.getElementById('editProjectName');
        const descInput = document.getElementById('editProjectDescription');
        if (idInput) idInput.value = String(projectId);
        if (nameInput) nameInput.value = name || '';
        if (descInput) descInput.value = description || '';
        editModal.style.display = 'flex';
        document.body.style.overflow = 'hidden';
        if (nameInput) nameInput.focus();
    }

    function closeEditModal() {
        if (!editModal) return;
        editModal.style.display = 'none';
        document.body.style.overflow = 'auto';
        if (editForm) editForm.reset();
    }

    // expose to global
    window.openEditProjectModal = openEdit;
    function closeModal() {
        if (projectModal) {
            projectModal.style.display = 'none';
            document.body.style.overflow = 'auto';
            
            // Очищаем форму
            if (projectForm) {
                projectForm.reset();
            }
        }
    }
    
    function validateProjectForm() {
        const nameInput = document.getElementById('projectName');
        let isValid = true;
        
        clearErrors();
        
        if (!nameInput.value.trim()) {
            markAsError(nameInput, 'Название проекта обязательно');
            isValid = false;
        } else {
            clearError(nameInput);
        }
        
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
    
    function clearErrors() {
        const errorElements = document.querySelectorAll('.error-message');
        errorElements.forEach(element => element.remove());
        
        const errorInputs = document.querySelectorAll('.error');
        errorInputs.forEach(input => input.classList.remove('error'));
    }
});


// Функция удаления проекта
function deleteProject(projectId, projectName) {
    if (confirm(`Вы уверены, что хотите удалить проект "${projectName}"?`)) {
        // Создаем форму для отправки
        const formData = new FormData();
        formData.append('delete_project', '1');
        formData.append('project_id', projectId);
        const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
        formData.append('csrf_token', csrfToken);
        
        fetch('projects.php', {
            method: 'POST',
            body: formData
        })
        .then(response => response.text())
        .then(html => {
            // Перезагружаем страницу для обновления списка
            window.location.reload();
        })
        .catch(error => {
            console.error('Error:', error);
            alert('Ошибка при удалении проекта');
        });
    }
}

// Функция просмотра проекта
function viewProject(projectId) {
    // Переход на страницу просмотра проекта
    window.location.href = 'project_view.php?id=' + projectId;
}

// ===================================
// УПРАВЛЕНИЕ УЧАСТНИКАМИ ПРОЕКТА
// ===================================

let currentProjectId = null;
let currentProjectMembers = [];

// Открыть модальное окно управления участниками
function openManageMembersModal(projectId, projectName) {
    currentProjectId = projectId;
    
    const modal = document.getElementById('manageMembersModal');
    const modalTitle = document.getElementById('membersModalTitle');
    const projectIdInput = document.getElementById('addMemberProjectId');
    
    if (modal) {
        if (modalTitle) {
            modalTitle.textContent = `Участники проекта: ${projectName}`;
        }
        
        if (projectIdInput) {
            projectIdInput.value = projectId;
        }
        
        // Загружаем список текущих участников
        loadProjectMembers(projectId);
        
        modal.style.display = 'flex';
        document.body.style.overflow = 'hidden';
    }
}

// Закрыть модальное окно управления участниками
function closeManageMembersModal() {
    const modal = document.getElementById('manageMembersModal');
    if (modal) {
        modal.style.display = 'none';
        document.body.style.overflow = 'auto';
        
        // Сбрасываем форму
        const form = document.getElementById('addMemberForm');
        if (form) {
            form.reset();
        }
        
        currentProjectId = null;
        currentProjectMembers = [];
    }
}

// Загрузить список участников проекта
function loadProjectMembers(projectId) {
    const membersList = document.getElementById('membersList');
    
    if (!membersList) return;
    
    membersList.innerHTML = '<p>Загрузка...</p>';
    
    // Создаем форму для отправки
    const formData = new FormData();
    formData.append('get_members', '1');
    formData.append('project_id', projectId);
    const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
    formData.append('csrf_token', csrfToken);
    
    fetch('get_project_members.php', {
        method: 'POST',
        body: formData
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            currentProjectMembers = data.members;
            displayMembers(data.members);
        } else {
            membersList.innerHTML = '<p>Ошибка загрузки участников</p>';
        }
    })
    .catch(error => {
        console.error('Error:', error);
        membersList.innerHTML = '<p>Участников пока нет</p>';
    });
}

// Отобразить список участников
function displayMembers(members) {
    const membersList = document.getElementById('membersList');
    
    if (!membersList) return;
    
    if (members.length === 0) {
        membersList.innerHTML = '<p style="color: #666;">Участников пока нет</p>';
        return;
    }
    
    let html = '<div class="members-list-container">';
    members.forEach(member => {
        const isCoOwner = member.role === 'co-owner';
        const roleClass = isCoOwner ? 'co-owner-badge' : 'member-badge';
        const roleText = isCoOwner ? 'Соавладелец' : 'Участник';
        
        html += `
            <div class="member-item" style="display: flex; justify-content: space-between; align-items: center; padding: 12px; border: 1px solid #e5e7eb; border-radius: 8px; margin-bottom: 10px; ${isCoOwner ? 'background: linear-gradient(135deg, rgba(124,58,237,0.05), rgba(6,182,212,0.05));' : ''}">
                <div class="member-info" style="flex: 1;">
                    <strong>${escapeHtml(member.first_name)} ${escapeHtml(member.last_name)}</strong>
                    <span style="color: #666; font-size: 14px;">(ID: ${member.id})</span>
                    <br>
                    <span class="${roleClass}" style="display: inline-block; margin-top: 5px; padding: 3px 8px; border-radius: 4px; font-size: 11px; font-weight: 600;">
                        ${roleText}
                    </span>
                    ${member.position ? `<br><small style="color: #999;">${escapeHtml(member.position)}</small>` : ''}
                </div>
                <div style="display: flex; gap: 5px; flex-direction: column;">
                    ${!isCoOwner ? `
                        <button type="button" class="btn btn-primary btn-sm" onclick="setCoOwner(${member.id}, '${escapeHtml(member.first_name)} ${escapeHtml(member.last_name)}')">
                            <i class='bx bx-crown'></i> Сделать соавладельцем
                        </button>
                    ` : `
                        <button type="button" class="btn btn-secondary btn-sm" onclick="removeCoOwner(${member.id}, '${escapeHtml(member.first_name)} ${escapeHtml(member.last_name)}')">
                            <i class='bx bx-x'></i> Снять роль
                        </button>
                    `}
                    <button type="button" class="btn btn-danger btn-sm" onclick="removeMember(${member.id}, '${escapeHtml(member.first_name)} ${escapeHtml(member.last_name)}')">
                        <i class='bx bx-trash'></i> Удалить
                    </button>
                </div>
            </div>
        `;
    });
    html += '</div>';
    
    membersList.innerHTML = html;
}

// Назначить соавладельца
function setCoOwner(memberId, memberName) {
    if (!confirm(`Назначить ${memberName} соавладельцем проекта?`)) {
        return;
    }
    
    const formData = new FormData();
    formData.append('set_co_owner', '1');
    formData.append('project_id', currentProjectId);
    formData.append('member_id', memberId);
    const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
    formData.append('csrf_token', csrfToken);
    
    fetch('projects.php', {
        method: 'POST',
        body: formData
    })
    .then(response => response.text())
    .then(() => {
        // Перезагружаем список участников
        loadProjectMembers(currentProjectId);
        
        if (typeof notifications !== 'undefined') {
            notifications.success('Соавладелец назначен');
        }
        
        // Перезагружаем страницу для обновления
        setTimeout(() => window.location.reload(), 1000);
    })
    .catch(error => {
        console.error('Error:', error);
        alert('Ошибка при назначении соавладельца');
    });
}

// Снять роль соавладельца
function removeCoOwner(memberId, memberName) {
    if (!confirm(`Снять роль соавладельца у ${memberName}?`)) {
        return;
    }
    
    const formData = new FormData();
    formData.append('remove_co_owner', '1');
    formData.append('project_id', currentProjectId);
    formData.append('member_id', memberId);
    const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
    formData.append('csrf_token', csrfToken);
    
    fetch('projects.php', {
        method: 'POST',
        body: formData
    })
    .then(response => response.text())
    .then(() => {
        // Перезагружаем список участников
        loadProjectMembers(currentProjectId);
        
        if (typeof notifications !== 'undefined') {
            notifications.success('Роль соавладельца снята');
        }
        
        // Перезагружаем страницу для обновления
        setTimeout(() => window.location.reload(), 1000);
    })
    .catch(error => {
        console.error('Error:', error);
        alert('Ошибка при снятии роли');
    });
}

// Удалить участника из проекта
function removeMember(memberId, memberName) {
    if (!confirm(`Удалить ${memberName} из проекта?`)) {
        return;
    }
    
    const formData = new FormData();
    formData.append('remove_member', '1');
    formData.append('project_id', currentProjectId);
    formData.append('member_id', memberId);
    const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
    formData.append('csrf_token', csrfToken);
    
    fetch('projects.php', {
        method: 'POST',
        body: formData
    })
    .then(response => response.text())
    .then(html => {
        // Перезагружаем список участников
        loadProjectMembers(currentProjectId);
        
        // Показываем уведомление
        if (typeof notifications !== 'undefined') {
            notifications.success('Участник удален из проекта');
        }
        
        // Перезагружаем страницу через секунду для обновления карточек
        setTimeout(() => window.location.reload(), 1000);
    })
    .catch(error => {
        console.error('Error:', error);
        alert('Ошибка при удалении участника');
    });
}

// Утилита для экранирования HTML
function escapeHtml(text) {
    const map = {
        '&': '&amp;',
        '<': '&lt;',
        '>': '&gt;',
        '"': '&quot;',
        "'": '&#039;'
    };
    return String(text).replace(/[&<>"']/g, m => map[m]);
}

