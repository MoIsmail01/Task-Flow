/**
 * filters.js - dynamic task filtering on pages/tasks.php (no page reload).
 */
document.addEventListener('DOMContentLoaded', () => {
    const form = document.getElementById('filterForm');
    const body = document.getElementById('tasksBody');
    const counter = document.getElementById('resultCount');
    let timer = null;

    async function loadTasks() {
        const params = Object.fromEntries(new FormData(form));
        const response = await apiRequest(`${BASE_URL}/actions/tasks/list.php`, { data: params });

        if (!response.success) {
            showToast(response.message, 'error');
            return;
        }
        renderTasks(response.data.tasks);
    }

    function renderTasks(tasks) {
        counter.textContent = tasks.length === 1 ? '1 task found' : `${tasks.length} tasks found`;

        if (tasks.length === 0) {
            body.innerHTML = '<tr><td colspan="6" class="muted">No tasks match your filters.</td></tr>';
            return;
        }
        body.innerHTML = tasks.map((t) => `
            <tr>
                <td><a href="${BASE_URL}/pages/task-details.php?id=${t.id}">${escapeHtml(t.title)}</a></td>
                <td>${escapeHtml(t.project_name)}</td>
                <td>${escapeHtml(t.assignee_name || 'Unassigned')}</td>
                <td><span class="badge badge-${t.priority}">${escapeHtml(t.priority_label)}</span></td>
                <td><span class="badge badge-${t.status}">${escapeHtml(t.status_label)}</span></td>
                <td class="${t.is_overdue ? 'overdue' : ''}">${escapeHtml(t.due_label)}</td>
            </tr>`).join('');
    }

    // Search box waits 300ms after typing; selects react immediately.
    form.querySelector('input[name="q"]').addEventListener('input', () => {
        clearTimeout(timer);
        timer = setTimeout(loadTasks, 300);
    });
    form.querySelectorAll('select').forEach((select) => select.addEventListener('change', loadTasks));
    form.addEventListener('submit', (event) => event.preventDefault());

    document.getElementById('clearFilters').addEventListener('click', () => {
        form.reset();
        loadTasks();
    });

    loadTasks();
});
