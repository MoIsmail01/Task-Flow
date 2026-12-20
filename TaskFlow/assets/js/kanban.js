/**
 * kanban.js - Kanban board: load cards, drag & drop, status change without reload.
 * Mobile fallback: every movable card has a status <select>.
 */
document.addEventListener('DOMContentLoaded', () => {
    const form = document.getElementById('kanbanFilters');
    const STATUSES = { todo: 'To Do', doing: 'Doing', done: 'Done' };
    const lists = {};
    document.querySelectorAll('.kanban-list').forEach((list) => (lists[list.dataset.status] = list));
    let draggedCard = null;
    let timer = null;

    async function loadBoard() {
        const params = Object.fromEntries(new FormData(form));
        const response = await apiRequest(`${BASE_URL}/actions/tasks/list.php`, { data: params });
        if (!response.success) {
            showToast(response.message, 'error');
            return;
        }
        Object.values(lists).forEach((list) => (list.innerHTML = ''));
        response.data.tasks.forEach((task) => lists[task.status].appendChild(buildCard(task)));
        updateCounts();
    }

    function buildCard(task) {
        const card = document.createElement('article');
        card.className = 'task-card';
        card.dataset.id = task.id;
        card.dataset.status = task.status;
        card.innerHTML = `
            <a class="task-card-title" href="${BASE_URL}/pages/task-details.php?id=${task.id}">${escapeHtml(task.title)}</a>
            <div class="task-card-project">${escapeHtml(task.project_name)}</div>
            <div class="task-card-meta">
                <span class="badge badge-${task.priority}">${escapeHtml(task.priority_label)}</span>
                <span class="${task.is_overdue ? 'overdue' : 'muted'}">${task.due_date ? '📅 ' + escapeHtml(task.due_label) : 'No due date'}</span>
            </div>
            <div class="task-card-foot">
                <span>👤 ${escapeHtml(task.assignee_name || 'Unassigned')}</span>
                <span class="badge badge-${task.status} status-badge">${escapeHtml(task.status_label)}</span>
            </div>`;

        if (task.can_move) {
            card.draggable = true;
            card.classList.add('movable');
            card.addEventListener('dragstart', () => { draggedCard = card; card.classList.add('dragging'); });
            card.addEventListener('dragend', () => { draggedCard = null; card.classList.remove('dragging'); });

            const select = document.createElement('select');
            select.className = 'form-control card-status-select';
            select.setAttribute('aria-label', 'Change status');
            Object.entries(STATUSES).forEach(([value, label]) => {
                select.add(new Option(label, value, false, value === task.status));
            });
            select.addEventListener('change', () => moveCard(card, select.value));
            card.appendChild(select);
        }
        return card;
    }

    async function moveCard(card, newStatus) {
        if (card.dataset.status === newStatus) return;

        // Update the screen immediately, then confirm with the server.
        lists[newStatus].appendChild(card);
        card.dataset.status = newStatus;
        const badge = card.querySelector('.status-badge');
        badge.className = `badge badge-${newStatus} status-badge`;
        badge.textContent = STATUSES[newStatus];
        const select = card.querySelector('select');
        if (select) select.value = newStatus;
        updateCounts();

        const response = await apiRequest(`${BASE_URL}/actions/tasks/update_status.php`, {
            method: 'POST',
            data: { task_id: card.dataset.id, status: newStatus },
        });
        showToast(response.message, response.success ? 'success' : 'error');
        if (!response.success) loadBoard();   // undo: reload the real state from the server
    }

    function updateCounts() {
        Object.entries(lists).forEach(([status, list]) => {
            document.querySelector(`[data-count="${status}"]`).textContent = list.children.length;
        });
    }

    // Drop zones
    Object.entries(lists).forEach(([status, list]) => {
        list.addEventListener('dragover', (event) => { event.preventDefault(); list.classList.add('drag-over'); });
        list.addEventListener('dragleave', () => list.classList.remove('drag-over'));
        list.addEventListener('drop', (event) => {
            event.preventDefault();
            list.classList.remove('drag-over');
            if (draggedCard) moveCard(draggedCard, status);
        });
    });

    // Filters
    form.querySelector('input[name="q"]').addEventListener('input', () => {
        clearTimeout(timer);
        timer = setTimeout(loadBoard, 300);
    });
    form.querySelectorAll('select').forEach((select) => select.addEventListener('change', loadBoard));
    form.addEventListener('submit', (event) => event.preventDefault());
    document.getElementById('clearFilters').addEventListener('click', () => { form.reset(); loadBoard(); });

    loadBoard();
});
