/**
 * assets/js/main.js
 * Small, dependency-free helpers shared by every page: toast
 * notifications, a reusable confirm dialog for destructive actions,
 * and a generic JSON-fetch wrapper used by messages.js / matches.js /
 * any inline AJAX call.
 */

/** Shows a toast instead of relying on browser alert() for feedback. */
function showToast(message, type = 'info') {
  const stack = document.getElementById('toast-stack');
  if (!stack) return;
  const icon = type === 'success' ? 'fa-circle-check' : type === 'error' ? 'fa-circle-exclamation' : 'fa-circle-info';
  const el = document.createElement('div');
  el.className = `toast ${type}`;
  el.innerHTML = `<i class="fa-solid ${icon}"></i><span>${message}</span>`;
  stack.appendChild(el);
  setTimeout(() => el.remove(), 3500);
}

/**
 * Wraps fetch() for our JSON API endpoints. Always sends the CSRF
 * token from the page's meta tag and expects { success, message }.
 */
async function apiPost(url, data = {}) {
  const token = document.querySelector('meta[name="csrf-token"]')?.content || '';
  const body = new URLSearchParams({ ...data, csrf_token: token });
  const res = await fetch(url, {
    method: 'POST',
    headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
    body,
  });
  return res.json();
}

/**
 * Reusable "are you sure?" modal for destructive actions (cancel
 * request, block user, delete account, etc.) so we never rely on the
 * ugly native confirm().
 * Usage: confirmAction({title, desc, confirmLabel, danger:true}).then(ok => ...)
 */
function confirmAction({ title, desc, confirmLabel = 'Confirm', danger = false }) {
  return new Promise((resolve) => {
    const overlay = document.createElement('div');
    overlay.className = 'modal-overlay';
    overlay.innerHTML = `
      <div class="modal-box">
        <h3>${title}</h3>
        <p class="text-secondary">${desc}</p>
        <div style="display:flex;gap:10px;justify-content:flex-end;">
          <button class="btn btn-secondary btn-sm" data-act="cancel">Cancel</button>
          <button class="btn ${danger ? 'btn-danger' : 'btn-primary'} btn-sm" data-act="ok">${confirmLabel}</button>
        </div>
      </div>`;
    document.body.appendChild(overlay);
    overlay.addEventListener('click', (e) => {
      if (e.target === overlay || e.target.dataset.act === 'cancel') {
        overlay.remove();
        resolve(false);
      }
      if (e.target.dataset.act === 'ok') {
        overlay.remove();
        resolve(true);
      }
    });
  });
}

// Generic handler: any button with [data-confirm] triggers the modal,
// then submits its closest form (used for cancel/block/delete buttons
// across the app without repeating this wiring on every page).
document.addEventListener('click', async (e) => {
  const btn = e.target.closest('[data-confirm]');
  if (!btn) return;
  e.preventDefault();
  const ok = await confirmAction({
    title: btn.dataset.confirmTitle || 'Are you sure?',
    desc: btn.dataset.confirm,
    confirmLabel: btn.dataset.confirmLabel || 'Confirm',
    danger: btn.dataset.danger === 'true',
  });
  if (ok) {
    const form = btn.closest('form');
    if (form) form.submit();
    else if (btn.dataset.href) window.location.href = btn.dataset.href;
  }
});

// Transportation card picker (create-request.php): clicking a card
// checks its hidden radio input and highlights it.
document.addEventListener('click', (e) => {
  const card = e.target.closest('.transport-card');
  if (!card) return;
  const input = card.querySelector('input[type="radio"]');
  if (!input) return;
  document.querySelectorAll('.transport-card').forEach((c) => c.classList.remove('selected'));
  card.classList.add('selected');
  input.checked = true;
});

// Simple show/hide for the mobile nav toggle button in navbar.php.
document.addEventListener('click', (e) => {
  if (e.target.closest('.navbar__toggle')) {
    document.querySelector('.navbar__links')?.classList.toggle('open');
  }
});
