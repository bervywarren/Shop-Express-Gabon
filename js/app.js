/**
 * ShopExpress Gabon — app.js
 * Script principal du site public
 * Harmonisé avec le design system (style.css)
 */

document.addEventListener('DOMContentLoaded', () => {

    // ─────────────────────────────────────────────────────────────
    // 1. ANIMATION D'ENTRÉE AU SCROLL (IntersectionObserver)
    // Cible les cartes produit, livraison et les cards génériques
    // ─────────────────────────────────────────────────────────────
    const animatedEls = document.querySelectorAll(
        '.produit-card, .stat-card, .livraison-card, .card, .stat-livreur'
    );

    if (animatedEls.length > 0) {
        const observer = new IntersectionObserver((entries, obs) => {
            entries.forEach(entry => {
                if (!entry.isIntersecting) return;
                entry.target.classList.add('is-visible');
                obs.unobserve(entry.target);
            });
        }, { threshold: 0.08, rootMargin: '0px 0px -40px 0px' });

        animatedEls.forEach((el, i) => {
            // Délai échelonné selon la position dans la grille
            el.style.transitionDelay = `${Math.min(i * 60, 400)}ms`;
            el.classList.add('will-animate');
            observer.observe(el);
        });
    }

    // ─────────────────────────────────────────────────────────────
    // 2. EFFET RIPPLE SUR LES BOUTONS
    // ─────────────────────────────────────────────────────────────
    document.querySelectorAll('.btn, .btn-primary, .btn-success, .btn-danger').forEach(btn => {
        btn.addEventListener('click', function (e) {
            // Ignore les boutons désactivés
            if (this.disabled) return;

            const ripple = document.createElement('span');
            ripple.className = 'ripple-effect';

            const rect   = this.getBoundingClientRect();
            const size   = Math.max(rect.width, rect.height);
            ripple.style.cssText = `
                position:absolute; border-radius:50%; pointer-events:none;
                width:${size}px; height:${size}px;
                left:${e.clientX - rect.left - size / 2}px;
                top:${e.clientY - rect.top  - size / 2}px;
                background:rgba(255,255,255,.25);
                transform:scale(0); animation:ripple-anim .5s ease-out forwards;
            `;

            // S'assure que le bouton a position relative pour le ripple
            const prevPos = getComputedStyle(this).position;
            if (prevPos === 'static') this.style.position = 'relative';
            this.style.overflow = 'hidden';

            this.appendChild(ripple);
            setTimeout(() => ripple.remove(), 600);
        });
    });

    // ─────────────────────────────────────────────────────────────
    // 3. NAVBAR — réduction au scroll
    // ─────────────────────────────────────────────────────────────
    const header = document.querySelector('header');
    if (header) {
        let lastScroll = 0;

        window.addEventListener('scroll', () => {
            const current = window.scrollY;

            if (current > 60) {
                header.classList.add('scrolled');
            } else {
                header.classList.remove('scrolled');
            }

            lastScroll = current;
        }, { passive: true });
    }

    // ─────────────────────────────────────────────────────────────
    // 4. DROPDOWN — fermeture au clic extérieur
    // ─────────────────────────────────────────────────────────────
    document.addEventListener('click', (e) => {
        if (!e.target.closest('.dropdown')) {
            document.querySelectorAll('.dropdown-content').forEach(d => {
                d.style.display = '';
            });
        }
    });

    // ─────────────────────────────────────────────────────────────
    // 5. CARTES LIVRAISON — sélection active + scroll mobile
    // ─────────────────────────────────────────────────────────────
    const livraisonCards = document.querySelectorAll('.livraison-card');
    livraisonCards.forEach(card => {
        card.addEventListener('click', function (e) {
            // Ne pas activer si l'utilisateur clique sur un bouton ou lien
            if (e.target.closest('a, button, form')) return;

            livraisonCards.forEach(c => c.classList.remove('active'));
            this.classList.add('active');

            if (window.innerWidth < 768) {
                this.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
            }
        });
    });

    // ─────────────────────────────────────────────────────────────
    // 6. MESSAGES FLASH — fermeture automatique après 5 s
    // ─────────────────────────────────────────────────────────────
    document.querySelectorAll('.alert, .flash-message').forEach(alert => {
        // Bouton de fermeture si présent
        const closeBtn = alert.querySelector('[data-dismiss], .btn-close');
        if (closeBtn) {
            closeBtn.addEventListener('click', () => fadeOut(alert));
        }

        // Auto-dismiss après 5 s pour les succès
        if (alert.classList.contains('alert-success') || alert.classList.contains('flash-success')) {
            setTimeout(() => fadeOut(alert), 5000);
        }
    });

    // ─────────────────────────────────────────────────────────────
    // 7. CONFIRMATION DELETE — boutons data-confirm
    // ─────────────────────────────────────────────────────────────
    document.querySelectorAll('[data-confirm]').forEach(el => {
        el.addEventListener('click', function (e) {
            const msg = this.dataset.confirm || 'Confirmer cette action ?';
            if (!confirm(msg)) e.preventDefault();
        });
    });

    // ─────────────────────────────────────────────────────────────
    // UTILITAIRE : fadeOut
    // ─────────────────────────────────────────────────────────────
    function fadeOut(el) {
        el.style.transition = 'opacity .3s ease, transform .3s ease';
        el.style.opacity    = '0';
        el.style.transform  = 'translateY(-6px)';
        setTimeout(() => el.remove(), 320);
    }

});

// ─────────────────────────────────────────────────────────────────
// TOAST — accessible depuis les pages PHP via showToast()
// ─────────────────────────────────────────────────────────────────
function showToast(message, type = 'success', duration = 4000) {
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

    const icons = {
        success: 'check-circle',
        danger:  'exclamation-circle',
        warning: 'exclamation-triangle',
        info:    'info-circle',
    };

    const colors = {
        success: { bg: '#ecfdf5', border: '#059669', text: '#065f46' },
        danger:  { bg: '#fef2f2', border: '#dc2626', text: '#991b1b' },
        warning: { bg: '#fffbeb', border: '#d97706', text: '#92400e' },
        info:    { bg: '#eff6ff', border: '#3b82f6', text: '#1e40af' },
    };

    const c = colors[type] || colors.info;

    const toast = document.createElement('div');
    toast.style.cssText = `
        display:flex; align-items:center; gap:.65rem;
        background:${c.bg}; color:${c.text};
        border-left:3px solid ${c.border};
        border-radius:10px;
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

    // Animation entrée
    requestAnimationFrame(() => {
        requestAnimationFrame(() => {
            toast.style.opacity   = '1';
            toast.style.transform = 'translateX(0)';
        });
    });

    // Auto-dismiss
    setTimeout(() => {
        toast.style.opacity   = '0';
        toast.style.transform = 'translateX(12px)';
        setTimeout(() => toast.remove(), 280);
    }, duration);
}