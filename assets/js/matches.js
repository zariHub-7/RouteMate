/**
 * assets/js/matches.js
 * The filter bar on matches.php submits as normal GET query params
 * (?min_score=&transport=&gender=&verified=&sort=) so filtering is
 * backed by a real server-side query, not decorative JS. This file
 * just auto-submits the filter form on change for a smoother feel,
 * and wires the Send Request buttons to the AJAX endpoint.
 */
(function () {
  const filterForm = document.getElementById('match-filters');
  if (filterForm) {
    filterForm.querySelectorAll('select').forEach((el) => {
      el.addEventListener('change', () => filterForm.submit());
    });
  }

  document.addEventListener('click', async (e) => {
    const btn = e.target.closest('[data-send-request]');
    if (!btn) return;
    e.preventDefault();
    btn.disabled = true;
    const result = await apiPost('actions/partner-request-action.php', {
      op: 'send',
      match_id: btn.dataset.matchId,
      receiver_id: btn.dataset.receiverId,
    });
    showToast(result.message, result.success ? 'success' : 'error');
    if (result.success) {
      btn.textContent = 'Request sent';
    } else {
      btn.disabled = false;
    }
  });
})();
