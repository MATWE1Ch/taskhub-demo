<?php
// task_card_template.php - Шаблон карточки задачи для проекта
// Используется внутри project_view.php
// Переменные: $task, $is_owner, $user
?>
<div class="task-card-kanban" data-task-id="<?php echo $task['id']; ?>" data-priority="<?php echo $task['priority']; ?>">
    <div class="task-card-header">
        <span class="task-priority-badge priority-<?php echo $task['priority']; ?>">
            <?php 
            $priority_names = ['high' => 'Высокий', 'medium' => 'Средний', 'low' => 'Низкий'];
            echo $priority_names[$task['priority']];
            ?>
        </span>
        <?php if ($task['deadline']): ?>
            <?php 
            $is_overdue = (strtotime($task['deadline']) < time() && $task['status'] != 'done');
            $deadline_class = $is_overdue ? 'deadline-overdue' : '';
            ?>
            <span class="task-deadline-badge <?php echo $deadline_class; ?>">
                <i class='bx bx-calendar'></i>
                <?php echo date('d.m.Y', strtotime($task['deadline'])); ?>
            </span>
        <?php endif; ?>
    </div>
    
    <h4 class="task-card-title"><?php echo htmlspecialchars($task['title']); ?></h4>
    
    <?php if (!empty($task['description'])): ?>
        <p class="task-card-description"><?php echo htmlspecialchars(mb_substr($task['description'], 0, 100)); ?><?php if (mb_strlen($task['description']) > 100) echo '...'; ?></p>
    <?php endif; ?>
    
    <?php if ($task['assigned_to']): ?>
        <div class="task-assignee-info">
            <i class='bx bx-user'></i>
            <span><?php echo htmlspecialchars($task['first_name'] . ' ' . $task['last_name']); ?></span>
        </div>
    <?php else: ?>
        <div class="task-assignee-info" style="color: var(--muted);">
            <i class='bx bx-user-x'></i>
            <span>Не назначена</span>
        </div>
    <?php endif; ?>
    
    <div class="task-card-actions">
        <?php if ($is_owner || $task['assigned_to'] == $user['id']): ?>
            <!-- Переключение статуса -->
            <select class="task-status-select" onchange="changeTaskStatus(<?php echo $task['id']; ?>, this.value)">
                <option value="planned" <?php echo $task['status'] === 'planned' ? 'selected' : ''; ?>>Запланирована</option>
                <option value="progress" <?php echo $task['status'] === 'progress' ? 'selected' : ''; ?>>В работе</option>
                <option value="done" <?php echo $task['status'] === 'done' ? 'selected' : ''; ?>>Готово</option>
            </select>
        <?php endif; ?>
        
        <?php if ($is_owner): ?>
            <button class="btn-icon" title="Редактировать" onclick="editTask(<?php echo htmlspecialchars(json_encode($task)); ?>)">
                <i class='bx bx-edit'></i>
            </button>
        <?php endif; ?>
        
        <?php if ($is_owner || $task['assigned_to'] == $user['id']): ?>
            <button class="btn-icon btn-icon-danger" title="Удалить" onclick="deleteTask(<?php echo $task['id']; ?>, '<?php echo htmlspecialchars($task['title']); ?>')">
                <i class='bx bx-trash'></i>
            </button>
        <?php endif; ?>
    </div>
</div>

