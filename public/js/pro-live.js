(function () {
  'use strict';
  const panel = document.querySelector('.pro-live[data-live-url]');
  if (!panel) return;
  const endpoint = panel.dataset.liveUrl;
  const status = panel.querySelector('[data-live-status]');
  let fetching = false;

  async function refresh() {
    if (fetching || document.hidden) return;
    fetching = true;

    try {
      const response = await fetch(endpoint, {
        headers: { 'Accept': 'application/json' },
        credentials: 'same-origin',
        cache: 'no-store'
      });
      if (!response.ok) throw new Error('تعذّر التحديث: ' + response.status);
      const body = await response.json();
      const stats = body.stats || {};

      panel.querySelectorAll('[data-stat]').forEach(node => {
        const key = node.dataset.stat;
        if (Object.prototype.hasOwnProperty.call(stats, key)) {
          node.textContent = String(stats[key]);
        }
      });
      const progress = panel.querySelector('[data-progress]');
      if (progress) progress.style.width = String(Math.min(100, Math.max(0, Number(stats.percentage) || 0))) + '%';

      (stats.sessions || []).forEach((session, index) => {
        const node = panel.querySelector('[data-session="' + index + '"]');
        if (node) node.textContent = String(session.attended);
      });
      if (status) status.textContent = 'آخر تحديث: ' + new Date().toLocaleTimeString('ar-IQ');
    } catch (error) {
      if (status) status.textContent = 'الاتصال غير متاح؛ أعد فتح الصفحة عند عودة الخادم.';
    } finally {
      fetching = false;
    }
  }

  window.setInterval(refresh, 10000);
  document.addEventListener('visibilitychange', () => { if (!document.hidden) refresh(); });
})();