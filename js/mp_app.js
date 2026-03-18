/**
 * GabonMarket — mp_app.js
 */

document.addEventListener('DOMContentLoaded', () => {

    // ── Fermeture dropdown au clic extérieur ─────────────────────
    document.addEventListener('click', (e) => {
        if (!e.target.closest('.mp-nav-dropdown')) {
            document.querySelectorAll('.mp-dropdown-menu').forEach(m => m.style.display = '');
        }
    });

    // ── Flash messages auto-dismiss ───────────────────────────────
    document.querySelectorAll('.alert').forEach(el => {
        if (el.classList.contains('alert-success')) {
            setTimeout(() => {
                el.style.transition = 'opacity .3s';
                el.style.opacity = '0';
                setTimeout(() => el.remove(), 320);
            }, 4000);
        }
    });

    // ── Toast panier ──────────────────────────────────────────────
    document.querySelectorAll('form[action="panier.php"]').forEach(form => {
        form.addEventListener('submit', function(e) {
            const btn = this.querySelector('button[type="submit"]');
            if (btn) {
                const orig = btn.innerHTML;
                btn.innerHTML = '<i class="fas fa-check"></i> Ajouté !';
                btn.style.background = 'var(--green)';
                setTimeout(() => {
                    btn.innerHTML = orig;
                    btn.style.background = '';
                }, 1200);
            }
        });
    });

});

// Toast notification
function showToast(message, type = 'success') {
    let container = document.getElementById('mp-toast-container');
    if (!container) {
        container = document.createElement('div');
        container.id = 'mp-toast-container';
        container.style.cssText = 'position:fixed;bottom:1.5rem;right:1.5rem;display:flex;flex-direction:column;gap:.5rem;z-index:99999;';
        document.body.appendChild(container);
    }
    const colors = {
        success: { bg:'#ecfdf5', border:'#059669', text:'#065f46' },
        danger:  { bg:'#fef2f2', border:'#dc2626', text:'#991b1b' },
        info:    { bg:'#eff6ff', border:'#2563eb', text:'#1e40af' },
    };
    const c = colors[type] || colors.info;
    const toast = document.createElement('div');
    toast.style.cssText = `
        background:${c.bg};color:${c.text};border-left:3px solid ${c.border};
        border-radius:10px;padding:.75rem 1.1rem;font-size:.85rem;font-weight:500;
        box-shadow:0 4px 16px rgba(0,0,0,.1);max-width:300px;
        font-family:'Inter',sans-serif;
    `;
    toast.textContent = message;
    container.appendChild(toast);
    setTimeout(() => {
        toast.style.transition = 'opacity .25s';
        toast.style.opacity = '0';
        setTimeout(() => toast.remove(), 280);
    }, 3500);
}