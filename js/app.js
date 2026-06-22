// js/app.js — ORMAWA CENTER

document.addEventListener('DOMContentLoaded', function () {

  // ── Sidebar Toggle (Mobile) ───────────────────────────────
  const sidebar        = document.getElementById('sidebar');
  const sidebarOverlay = document.getElementById('sidebarOverlay');
  const sidebarToggle  = document.getElementById('sidebarToggle');

  function openSidebar() {
    sidebar?.classList.add('show');
    sidebarOverlay?.classList.add('show');
    document.body.style.overflow = 'hidden';
  }
  function closeSidebar() {
    sidebar?.classList.remove('show');
    sidebarOverlay?.classList.remove('show');
    document.body.style.overflow = '';
  }

  sidebarToggle?.addEventListener('click', openSidebar);
  sidebarOverlay?.addEventListener('click', closeSidebar);

  // ── Auto-hide alerts ──────────────────────────────────────
  setTimeout(() => {
    document.querySelectorAll('.alert-auto-dismiss').forEach(el => {
      el.style.transition = 'opacity .5s';
      el.style.opacity = '0';
      setTimeout(() => el.remove(), 500);
    });
  }, 3500);

  // ── Confirm delete ────────────────────────────────────────
  document.querySelectorAll('[data-confirm]').forEach(btn => {
    btn.addEventListener('click', function (e) {
      const msg = this.dataset.confirm || 'Apakah Anda yakin ingin menghapus data ini?';
      if (!confirm(msg)) e.preventDefault();
    });
  });

  // ── Tooltips ──────────────────────────────────────────────
  document.querySelectorAll('[data-bs-toggle="tooltip"]').forEach(el => {
    new bootstrap.Tooltip(el, { trigger: 'hover' });
  });

  // ── Table search filter ───────────────────────────────────
  const searchInput = document.getElementById('tableSearch');
  if (searchInput) {
    searchInput.addEventListener('input', function () {
      const q   = this.value.toLowerCase();
      const trs = document.querySelectorAll('#dataTable tbody tr');
      trs.forEach(tr => {
        tr.style.display = tr.textContent.toLowerCase().includes(q) ? '' : 'none';
      });
    });
  }

  // ── Chart.js global defaults ──────────────────────────────
  if (typeof Chart !== 'undefined') {
    Chart.defaults.font.family  = "'Poppins', sans-serif";
    Chart.defaults.font.size    = 12;
    Chart.defaults.color        = '#64748B';
    Chart.defaults.plugins.legend.labels.usePointStyle = true;
    Chart.defaults.plugins.legend.labels.padding = 16;
  }

  // ── Toast helper (call from inline scripts) ───────────────
  window.showToast = function (msg, type = 'success') {
    const icon = type === 'success' ? 'check-circle' : 'exclamation-circle';
    const color = type === 'success' ? '#10B981' : '#EF4444';
    const container = document.querySelector('.toast-container')
      || (() => {
        const d = document.createElement('div');
        d.className = 'toast-container position-fixed bottom-0 end-0 p-3';
        document.body.appendChild(d);
        return d;
      })();

    const toastEl = document.createElement('div');
    toastEl.className = 'toast align-items-center border-0';
    toastEl.innerHTML = `
      <div class="d-flex">
        <div class="toast-body d-flex align-items-center gap-2">
          <i class="fas fa-${icon}" style="color:${color}"></i>
          <span style="font-family:Poppins;font-size:13px">${msg}</span>
        </div>
        <button type="button" class="btn-close me-2 m-auto" data-bs-dismiss="toast"></button>
      </div>`;
    container.appendChild(toastEl);
    new bootstrap.Toast(toastEl, { delay: 3000 }).show();
    toastEl.addEventListener('hidden.bs.toast', () => toastEl.remove());
  };

  // Show toast from URL param (after redirect)
  const params = new URLSearchParams(window.location.search);
  if (params.get('success')) showToast(decodeURIComponent(params.get('success')), 'success');
  if (params.get('error'))   showToast(decodeURIComponent(params.get('error')), 'error');
});