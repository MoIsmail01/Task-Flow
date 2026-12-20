/**
 * notifications.js (loaded on every layout page)
 *  - refreshes the unread badge every 60 seconds
 *  - "Mark as read" buttons work through fetch (no reload) on the notifications page
 */
document.addEventListener('DOMContentLoaded', () => {
    const badge = document.getElementById('notifBadge');

    function setBadge(count) {
        if (!badge) return;
        badge.textContent = count;
        badge.hidden = count <= 0;
    }

    async function refreshBadge() {
        const response = await apiRequest(`${BASE_URL}/actions/notifications/fetch.php`);
        if (response.success) setBadge(response.data.unread);
    }
    setInterval(refreshBadge, 60000);

    function markAsRead(item) {
        item.classList.remove('unread');
        item.querySelector('.js-mark-read-form')?.remove();
    }

    document.querySelectorAll('.js-mark-read-form').forEach((form) => {
        form.addEventListener('submit', async (event) => {
            event.preventDefault();
            const response = await apiRequest(form.action, { method: 'POST', data: Object.fromEntries(new FormData(form)) });
            showToast(response.message, response.success ? 'success' : 'error');
            if (!response.success) return;

            setBadge(response.data.unread);
            if (form.dataset.all) {
                document.querySelectorAll('.notification.unread').forEach(markAsRead);
                form.remove();
            } else {
                markAsRead(form.closest('.notification'));
            }
        });
    });
});
