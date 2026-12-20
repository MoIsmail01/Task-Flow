/** Shared TaskFlow browser helpers. */
const BASE_URL = document.querySelector('meta[name="base-url"]')?.content ?? '';
function getCsrfToken() { return document.querySelector('meta[name="csrf-token"]')?.content ?? ''; }
function escapeHtml(value) { const div = document.createElement('div'); div.textContent = value ?? ''; return div.innerHTML; }
async function apiRequest(url, { method = 'GET', data = null } = {}) {
  const headers = { 'X-Requested-With': 'XMLHttpRequest', 'X-CSRF-Token': getCsrfToken() };
  const options = { method, headers };
  if (data && method === 'GET') url += '?' + new URLSearchParams(data).toString();
  else if (data) { headers['Content-Type'] = 'application/x-www-form-urlencoded'; options.body = new URLSearchParams(data); }
  try { const response = await fetch(url, options); return await response.json(); }
  catch (_) { return { success: false, message: 'Network or server error. Please try again.' }; }
}
function showToast(message, type = 'info') {
  let container = document.getElementById('toastContainer');
  if (!container) { container = document.createElement('div'); container.id = 'toastContainer'; container.className = 'toast-container'; document.body.appendChild(container); }
  const toast = document.createElement('div'); toast.className = 'toast toast-' + type; toast.textContent = message; container.appendChild(toast);
  setTimeout(() => { toast.classList.add('toast-hide'); setTimeout(() => toast.remove(), 300); }, 3000);
}
function dismissAlert(box) { box.classList.add('alert-hide'); setTimeout(() => box.remove(), 300); }

// Global theme handler so the header control works even if other page scripts initialize later.
window.toggleTaskFlowTheme = function () {
  const nextTheme = document.documentElement.dataset.theme === 'light' ? 'dark' : 'light';
  document.documentElement.dataset.theme = nextTheme;
  try { localStorage.setItem('taskflow-theme', nextTheme); } catch (_) { /* storage may be disabled */ }
  const button = document.getElementById('themeToggle');
  if (button) {
    const lightActive = nextTheme === 'light';
    button.setAttribute('aria-label', lightActive ? 'Switch to dark mode' : 'Switch to light mode');
    button.title = lightActive ? 'Switch to dark mode' : 'Switch to light mode';
    const icon = button.querySelector('.theme-toggle-icon');
    if (icon) icon.textContent = lightActive ? '☾' : '☀';
  }
};
document.addEventListener('DOMContentLoaded', () => {
  // Apply server-calculated progress values without inline style attributes.
  document.querySelectorAll('[data-width]').forEach(element => {
    const value = Number.parseFloat(element.dataset.width);
    if (Number.isFinite(value)) {
      element.style.width = `${Math.min(100, Math.max(0, value))}%`;
    }
  });
  document.querySelectorAll('.alert').forEach(box => {
    box.querySelector('.alert-close')?.addEventListener('click', () => dismissAlert(box));
    if (box.classList.contains('alert-success')) setTimeout(() => dismissAlert(box), 6000);
  });
  document.querySelectorAll('form[data-confirm]').forEach(form => form.addEventListener('submit', e => { if (!window.confirm(form.dataset.confirm)) e.preventDefault(); }));
  const toggle = document.getElementById('menuToggle'); const backdrop = document.getElementById('sidebarBackdrop');
  toggle?.addEventListener('click', () => document.body.classList.toggle('sidebar-open'));
  backdrop?.addEventListener('click', () => document.body.classList.remove('sidebar-open'));

  // Restore the saved theme and synchronize the icon.
  const themeButton = document.getElementById('themeToggle');
  const activeTheme = document.documentElement.dataset.theme === 'light' ? 'light' : 'dark';
  if (themeButton) {
    themeButton.setAttribute('aria-label', activeTheme === 'light' ? 'Switch to dark mode' : 'Switch to light mode');
    themeButton.title = activeTheme === 'light' ? 'Switch to dark mode' : 'Switch to light mode';
    const icon = themeButton.querySelector('.theme-toggle-icon');
    if (icon) icon.textContent = activeTheme === 'light' ? '☾' : '☀';
  }
});
