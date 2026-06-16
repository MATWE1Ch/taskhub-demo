const defaultTasks = [
  {
    id: 1,
    title: "Подготовить финальный макет дашборда",
    description: "Проверить карточки статистики, состояния пустых списков и мобильную версию.",
    priority: "high",
    status: "progress",
    deadline: "Сегодня",
  },
  {
    id: 2,
    title: "Созвон с командой разработки",
    description: "Синхронизация по API, авторизации и задачам релиза.",
    priority: "medium",
    status: "planned",
    deadline: "Завтра",
  },
  {
    id: 3,
    title: "Описать правила проекта",
    description: "Собрать README, onboarding и чеклист перед запуском.",
    priority: "low",
    status: "done",
    deadline: "Пятница",
  },
  {
    id: 4,
    title: "Проверить уведомления о дедлайнах",
    description: "Сценарии daily/weekly digest и настройки пользователя.",
    priority: "high",
    status: "planned",
    deadline: "18 июня",
  },
  {
    id: 5,
    title: "Разобрать заявки в друзья",
    description: "Принять участников команды и добавить их в проекты.",
    priority: "medium",
    status: "progress",
    deadline: "На неделе",
  },
];

const priorityLabels = {
  high: "Высокий",
  medium: "Средний",
  low: "Низкий",
};

const statusLabels = {
  planned: "В плане",
  progress: "В работе",
  done: "Готово",
};

let tasks = [...defaultTasks];

const views = document.querySelectorAll(".view");
const navButtons = document.querySelectorAll("[data-view]");
const taskList = document.getElementById("taskList");
const priorityFilter = document.getElementById("priorityFilter");
const kanbanBoard = document.getElementById("kanbanBoard");
const taskModal = document.getElementById("taskModal");
const taskForm = document.getElementById("taskForm");
const toastContainer = document.getElementById("toastContainer");

function openView(viewId) {
  views.forEach((view) => view.classList.toggle("active", view.id === viewId));
  navButtons.forEach((button) => button.classList.toggle("active", button.dataset.view === viewId));
  window.location.hash = viewId;
}

function createTaskCard(task, compact = false) {
  const card = document.createElement("article");
  card.className = compact ? "kanban-card" : "task-card";
  card.dataset.priority = task.priority;
  card.dataset.taskId = task.id;

  if (compact) {
    card.draggable = true;
    card.innerHTML = `
      <h3 class="task-title">${task.title}</h3>
      <p class="task-description">${task.description}</p>
      <div class="task-meta">
        <span class="task-priority priority-${task.priority}">${priorityLabels[task.priority]}</span>
        <span><i class="bx bx-calendar"></i> ${task.deadline}</span>
      </div>
    `;
    card.addEventListener("dragstart", (event) => {
      event.dataTransfer.setData("text/plain", String(task.id));
    });
    return card;
  }

  card.innerHTML = `
    <div>
      <h3 class="task-title">${task.title}</h3>
      <p class="task-description">${task.description}</p>
      <div class="task-meta">
        <span class="task-priority priority-${task.priority}">${priorityLabels[task.priority]}</span>
        <span><i class="bx bx-columns"></i> ${statusLabels[task.status]}</span>
        <span><i class="bx bx-calendar"></i> ${task.deadline}</span>
      </div>
    </div>
    <div class="task-actions">
      <button class="icon-btn" title="В работу" data-action="progress"><i class="bx bx-play"></i></button>
      <button class="icon-btn" title="Готово" data-action="done"><i class="bx bx-check"></i></button>
    </div>
  `;

  card.querySelectorAll("[data-action]").forEach((button) => {
    button.addEventListener("click", () => {
      task.status = button.dataset.action;
      render();
      showToast(`Задача «${task.title}» перенесена: ${statusLabels[task.status]}`);
    });
  });

  return card;
}

function renderTasks() {
  const selectedPriority = priorityFilter.value;
  const visibleTasks =
    selectedPriority === "all"
      ? tasks
      : tasks.filter((task) => task.priority === selectedPriority);

  taskList.innerHTML = "";

  if (!visibleTasks.length) {
    taskList.innerHTML = `<div class="task-card"><p>По этому фильтру задач нет.</p></div>`;
    return;
  }

  visibleTasks.forEach((task) => taskList.append(createTaskCard(task)));
}

function renderBoard() {
  kanbanBoard.querySelectorAll(".kanban-column").forEach((column) => {
    const status = column.dataset.status;
    const content = column.querySelector(".column-content");
    const columnTasks = tasks.filter((task) => task.status === status);

    content.innerHTML = "";
    column.querySelector(".column-header b").textContent = columnTasks.length;
    columnTasks.forEach((task) => content.append(createTaskCard(task, true)));
  });
}

function render() {
  document.getElementById("tasksTotal").textContent = tasks.length;
  renderTasks();
  renderBoard();
}

function showToast(message) {
  const toast = document.createElement("div");
  toast.className = "toast";
  toast.textContent = message;
  toastContainer.append(toast);
  window.setTimeout(() => toast.remove(), 2600);
}

function showTaskModal() {
  taskModal.classList.add("show");
  taskModal.setAttribute("aria-hidden", "false");
  taskForm.title.focus();
}

function hideTaskModal() {
  taskModal.classList.remove("show");
  taskModal.setAttribute("aria-hidden", "true");
  taskForm.reset();
}

navButtons.forEach((button) => {
  button.addEventListener("click", () => openView(button.dataset.view));
});

priorityFilter.addEventListener("change", renderTasks);

document.querySelectorAll("#openTaskModal, #openTaskModal2").forEach((button) => {
  button.addEventListener("click", showTaskModal);
});

document.getElementById("closeTaskModal").addEventListener("click", hideTaskModal);
document.getElementById("cancelTask").addEventListener("click", hideTaskModal);

taskModal.addEventListener("click", (event) => {
  if (event.target === taskModal) {
    hideTaskModal();
  }
});

taskForm.addEventListener("submit", (event) => {
  event.preventDefault();
  const formData = new FormData(taskForm);
  const title = String(formData.get("title")).trim();

  if (!title) {
    return;
  }

  tasks = [
    {
      id: Date.now(),
      title,
      description: String(formData.get("description")).trim() || "Без описания",
      priority: String(formData.get("priority")),
      status: "planned",
      deadline: "Без дедлайна",
    },
    ...tasks,
  ];

  hideTaskModal();
  render();
  showToast("Задача добавлена в демо-режиме");
});

kanbanBoard.querySelectorAll(".column-content").forEach((content) => {
  content.addEventListener("dragover", (event) => {
    event.preventDefault();
    content.classList.add("drag-over");
  });

  content.addEventListener("dragleave", () => {
    content.classList.remove("drag-over");
  });

  content.addEventListener("drop", (event) => {
    event.preventDefault();
    content.classList.remove("drag-over");
    const taskId = Number(event.dataTransfer.getData("text/plain"));
    const status = content.closest(".kanban-column").dataset.status;
    tasks = tasks.map((task) => (task.id === taskId ? { ...task, status } : task));
    render();
    showToast(`Статус обновлен: ${statusLabels[status]}`);
  });
});

document.getElementById("resetBoard").addEventListener("click", () => {
  tasks = [...defaultTasks];
  render();
  showToast("Демо-данные восстановлены");
});

document.querySelectorAll("[data-toast]").forEach((button) => {
  button.addEventListener("click", () => showToast(button.dataset.toast));
});

const initialView = window.location.hash.replace("#", "") || "tasks";
openView(document.getElementById(initialView) ? initialView : "tasks");
render();
