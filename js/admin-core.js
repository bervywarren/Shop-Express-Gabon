/**
 * ShopExpress Gabon — admin-core.js
 * Script du panneau d'administration
 * Ne PAS inclure sur les pages publiques — utiliser app.js à la place
 */

document.addEventListener('DOMContentLoaded', () => {

    // ─────────────────────────────────────────────────────────────
    // 1. ANIMATION D'ENTRÉE DES CARTES ADMIN
    // ─────────────────────────────────────────────────────────────
    const adminCards = document.querySelectorAll(
        '.stat-card, .action-card, .table-container, .card, .form-section'
    );

    adminCards.forEach((card, i) => {
        card.style.opacity   = '0';
        card.style.transform = 'translateY(16px)';
        card.style.transition = `opacity .35s ease-out ${i * 80}ms, transform .35s ease-out ${i * 80}ms`;

        // Force reflow pour déclencher la transition CSS
        requestAnimationFrame(() => {
            requestAnimationFrame(() => {
                card.style.opacity   = '1';
                card.style.transform = 'translateY(0)';
            });
        });
    });

    // ─────────────────────────────────────────────────────────────
    // 2. CONFIRMATION SUPPRESSION — boutons data-confirm
    // ─────────────────────────────────────────────────────────────
    document.querySelectorAll('[data-confirm]').forEach(el => {
        el.addEventListener('click', function (e) {
            const msg = this.dataset.confirm || 'Confirmer cette action ?';
            if (!confirm(msg)) e.preventDefault();
        });
    });

    // ─────────────────────────────────────────────────────────────
    // 3. TABLEAU — ligne cliquable (si data-href présent)
    // ─────────────────────────────────────────────────────────────
    document.querySelectorAll('tr[data-href]').forEach(row => {
        row.style.cursor = 'pointer';
        row.addEventListener('click', function (e) {
            if (e.target.closest('a, button, input, select')) return;
            window.location.href = this.dataset.href;
        });
    });

    // ─────────────────────────────────────────────────────────────
    // 4. RECHERCHE EN TEMPS RÉEL dans les tableaux (data-search)
    // ─────────────────────────────────────────────────────────────
    const searchInput = document.querySelector('[data-table-search]');
    if (searchInput) {
        const targetId   = searchInput.dataset.tableSearch;
        const targetTable = document.getElementById(targetId);
        const rows        = targetTable ? targetTable.querySelectorAll('tbody tr') : [];

        searchInput.addEventListener('input', () => {
            const query = searchInput.value.toLowerCase().trim();
            let visible = 0;

            rows.forEach(row => {
                const text = row.textContent.toLowerCase();
                const show = !query || text.includes(query);
                row.style.display = show ? '' : 'none';
                if (show) visible++;
            });

            // Affiche un message "Aucun résultat" si besoin
            let noResult = targetTable.querySelector('.no-search-result');
            if (visible === 0 && rows.length > 0) {
                if (!noResult) {
                    noResult = document.createElement('tr');
                    noResult.className = 'no-search-result';
                    noResult.innerHTML = `<td colspan="100%" style="text-align:center;padding:2rem;color:#a1a1aa;font-size:.875rem;">
                        Aucun résultat pour "<strong>${escapeHtml(searchInput.value)}</strong>"
                    </td>`;
                    targetTable.querySelector('tbody').appendChild(noResult);
                }
            } else if (noResult) {
                noResult.remove();
            }
        });
    }

    // ─────────────────────────────────────────────────────────────
    // 5. SÉLECTION MASSE — checkbox "tout sélectionner"
    // ─────────────────────────────────────────────────────────────
    const selectAll = document.getElementById('select-all');
    if (selectAll) {
        const checkboxes = document.querySelectorAll('.row-checkbox');

        selectAll.addEventListener('change', function () {
            checkboxes.forEach(cb => {
                cb.checked = this.checked;
                cb.closest('tr')?.classList.toggle('selected', this.checked);
            });
            updateBulkActions();
        });

        checkboxes.forEach(cb => {
            cb.addEventListener('change', function () {
                this.closest('tr')?.classList.toggle('selected', this.checked);
                selectAll.indeterminate = [...checkboxes].some(c => c.checked) && ![...checkboxes].every(c => c.checked);
                selectAll.checked = [...checkboxes].every(c => c.checked);
                updateBulkActions();
            });
        });

        function updateBulkActions() {
            const count   = [...checkboxes].filter(c => c.checked).length;
            const toolbar = document.getElementById('bulk-toolbar');
            if (toolbar) {
                toolbar.style.display = count > 0 ? 'flex' : 'none';
                const label = toolbar.querySelector('.bulk-count');
                if (label) label.textContent = `${count} sélectionné${count > 1 ? 's' : ''}`;
            }
        }
    }

    // ─────────────────────────────────────────────────────────────
    // 6. MESSAGES FLASH ADMIN — auto-dismiss après 5 s
    // ─────────────────────────────────────────────────────────────
    document.querySelectorAll('.alert, .flash-message').forEach(alert => {
        if (alert.classList.contains('alert-success') || alert.classList.contains('flash-success')) {
            setTimeout(() => {
                alert.style.transition = 'opacity .3s ease, transform .3s ease';
                alert.style.opacity    = '0';
                alert.style.transform  = 'translateY(-6px)';
                setTimeout(() => alert.remove(), 320);
            }, 5000);
        }
    });

    // ─────────────────────────────────────────────────────────────
    // 7. MISE À JOUR DU STATUT DE COMMANDE — feedback visuel
    //    À appeler depuis les pages admin/commandes.php si besoin
    // ─────────────────────────────────────────────────────────────
    document.querySelectorAll('select[data-status-update]').forEach(sel => {
        const original = sel.value;

        sel.addEventListener('change', function () {
            const badge = this.closest('tr')?.querySelector('.status-badge');
            if (badge) {
                badge.className = `status-badge status-${this.value}`;
                badge.textContent = this.options[this.selectedIndex].text;
            }
        });
    });

    // ─────────────────────────────────────────────────────────────
    // UTILITAIRE : échappement HTML
    // ─────────────────────────────────────────────────────────────
    function escapeHtml(str) {
        return str.replace(/[&<>"']/g, c => ({
            '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#039;'
        }[c]));
    }

});

// ─────────────────────────────────────────────────────────────────
// TOAST ADMIN — même API que app.js (showToast)
// Redéfini ici pour fonctionner indépendamment si app.js n'est pas chargé
// ─────────────────────────────────────────────────────────────────
if (typeof showToast === 'undefined') {
    window.showToast = function (message, type = 'success', duration = 4000) {
        let container = document.getElementById('toast-container');
        if (!container) {
            container = document.createElement('div');
            container.id = 'toast-container';
            container.style.cssText = `
                position:fixed; bottom:1.5rem; right:1.5rem;
                display:flex; flex-direction:column; gap:.6rem;
                z-index:99999; pointer-events:none;
            `;
            document.body.appendChild(container);
        }

        const icons  = { success:'check-circle', danger:'exclamation-circle', warning:'exclamation-triangle', info:'info-circle' };
        const colors = {
            success: { bg:'#ecfdf5', border:'#059669', text:'#065f46' },
            danger:  { bg:'#fef2f2', border:'#dc2626', text:'#991b1b' },
            warning: { bg:'#fffbeb', border:'#d97706', text:'#92400e' },
            info:    { bg:'#eff6ff', border:'#3b82f6', text:'#1e40af' },
        };

        const c     = colors[type] || colors.info;
        const toast = document.createElement('div');
        toast.style.cssText = `
            display:flex; align-items:center; gap:.65rem;
            background:${c.bg}; color:${c.text};
            border-left:3px solid ${c.border}; border-radius:10px;
            padding:.75rem 1.1rem;
            font-family:'DM Sans', system-ui, sans-serif;
            font-size:.875rem; font-weight:500;
            box-shadow:0 8px 24px rgba(0,0,0,.10);
            pointer-events:auto;
            opacity:0; transform:translateX(12px);
            transition:opacity .25s ease, transform .25s ease;
            max-width:320px; min-width:220px;
        `;
        toast.innerHTML = `<i class="fas fa-${icons[type] || 'info-circle'}" style="flex-shrink:0;"></i> ${message}`;
        container.appendChild(toast);

        requestAnimationFrame(() => requestAnimationFrame(() => {
            toast.style.opacity   = '1';
            toast.style.transform = 'translateX(0)';
        }));

        setTimeout(() => {
            toast.style.opacity   = '0';
            toast.style.transform = 'translateX(12px)';
            setTimeout(() => toast.remove(), 280);
        }, duration);
    };
}