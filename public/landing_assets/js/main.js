/**
 * Manmohan Memorial Polytechnic (Estd. 2065 B.S.)
 * Client Application Logic & UI Interactions
 */

document.addEventListener('DOMContentLoaded', () => {

    // 0a. Desktop Navigation - Cult UI AnimatedBackground SegmentedControl Pill Engine
    const mainNavList = document.querySelector('.main-nav-list');
    if (mainNavList) {
        let navTabBg = mainNavList.querySelector('.nav-tab-bg');
        if (!navTabBg) {
            navTabBg = document.createElement('div');
            navTabBg.className = 'nav-tab-bg';
            mainNavList.appendChild(navTabBg);
        }

        const navLinks = mainNavList.querySelectorAll('.main-nav-link');
        const activeNavLink = mainNavList.querySelector('.main-nav-link.active') || navLinks[0];

        function positionNavTabBg(target) {
            if (!target || !navTabBg || !mainNavList) return;
            const targetRect = target.getBoundingClientRect();
            const parentRect = mainNavList.getBoundingClientRect();

            const left = targetRect.left - parentRect.left;
            const top = targetRect.top - parentRect.top;
            const width = targetRect.width;
            const height = targetRect.height;

            navTabBg.style.transform = `translate3d(${left}px, ${top}px, 0)`;
            navTabBg.style.width = `${width}px`;
            navTabBg.style.height = `${height}px`;
            navTabBg.style.opacity = '1';

            navLinks.forEach(link => {
                if (link === target) {
                    link.classList.add('nav-pill-active');
                } else {
                    link.classList.remove('nav-pill-active');
                }
            });
        }

        // Initial active tab positioning
        if (activeNavLink) {
            setTimeout(() => positionNavTabBg(activeNavLink), 50);
            window.addEventListener('load', () => positionNavTabBg(activeNavLink));
            window.addEventListener('resize', () => {
                const currentActive = mainNavList.querySelector('.main-nav-link.active') || activeNavLink;
                positionNavTabBg(currentActive);
            });
        }

        // Click-driven sliding transition (liquid glass pill glides on click/switch, NOT cursor hover)
        navLinks.forEach(link => {
            link.addEventListener('click', () => {
                navLinks.forEach(l => l.classList.remove('active'));
                link.classList.add('active');
                positionNavTabBg(link);
            });
        });
    }

    // 0b. Mobile Bottom Dock: Labels stay visible for instant touch comprehension (no auto-collapse hiding)
    // 1. Immediate content rendering (no scroll-animation visibility stalls)
    document.querySelectorAll('.scroll-anim, .scroll-reveal').forEach(el => {
        el.classList.add('in-view', 'visible');
    });

    // 2. Display Metric Counters Immediately (fast operational display)
    document.querySelectorAll('.counter-val').forEach(counter => {
        const raw = counter.getAttribute('data-target') || '';
        const target = raw.includes('.') ? parseFloat(raw) : parseInt(raw, 10);
        if (!isNaN(target)) {
            counter.textContent = target.toLocaleString();
        }
    });

    // 3. Live Event Keyword Search Filtering on events.php
    const eventSearchInput = document.getElementById('eventSearchInput');
    const eventCards = document.querySelectorAll('.event-card-item');

    if (eventSearchInput && eventCards.length > 0) {
        eventSearchInput.addEventListener('input', (e) => {
            const term = e.target.value.toLowerCase().trim();
            eventCards.forEach(card => {
                const title = card.querySelector('h3').textContent.toLowerCase();
                const desc = card.querySelector('p').textContent.toLowerCase();
                const cat = card.getAttribute('data-category').toLowerCase();

                if (!term || title.includes(term) || desc.includes(term) || cat.includes(term)) {
                    card.style.display = 'block';
                } else {
                    card.style.display = 'none';
                }
            });
        });
    }

    // 4. Notice Date / Keyword Filtering on notices.php
    const noticeSearchInput = document.getElementById('noticeSearchInput');
    const noticeMonthSelect = document.getElementById('noticeMonthSelect');
    const noticeCards = document.querySelectorAll('.notice-item-card');

    function filterNotices() {
        const term = noticeSearchInput ? noticeSearchInput.value.toLowerCase().trim() : '';
        const month = noticeMonthSelect ? noticeMonthSelect.value : '';

        noticeCards.forEach(card => {
            const title = card.querySelector('h3').textContent.toLowerCase();
            const desc = card.querySelector('p').textContent.toLowerCase();
            const dateStr = card.dataset.date || '';

            const matchesText = !term || title.includes(term) || desc.includes(term);
            const matchesMonth = !month || dateStr.includes(month);

            if (matchesText && matchesMonth) {
                card.style.display = 'flex';
            } else {
                card.style.display = 'none';
            }
        });
    }

    if (noticeSearchInput) noticeSearchInput.addEventListener('input', filterNotices);
    if (noticeMonthSelect) noticeMonthSelect.addEventListener('change', filterNotices);

    // 5. Global Modal Handlers (with focus management, Tab trap, and Escape close)
    let lastModalOpener = null;

    function getFocusable(container) {
        return Array.from(container.querySelectorAll(
            'a[href], button:not([disabled]), textarea:not([disabled]), input:not([disabled]), select:not([disabled]), [tabindex]:not([tabindex="-1"])'
        )).filter(el => el.offsetParent !== null);
    }

    window.openModal = function(title, contentHtml) {
        const backdrop = document.getElementById('modalBackdrop');
        const modal = document.getElementById('modalWindow');
        const modalBody = document.getElementById('modalBody');

        if (backdrop && modal && modalBody) {
            lastModalOpener = document.activeElement;
            modal.setAttribute('role', 'dialog');
            modal.setAttribute('aria-modal', 'true');
            modal.setAttribute('aria-label', title || 'Dialog');
            modalBody.innerHTML = `
                <div style="display: flex; justify-content: space-between; align-items: flex-start; margin-bottom: 1.25rem;">
                    <h2 style="font-size: 1.35rem; font-weight: 800; color: var(--primary-navy);">${title}</h2>
                    <button type="button" onclick="closeModal()" aria-label="Close dialog" style="background: none; border: none; font-size: 1.6rem; cursor: pointer; color: var(--text-muted); line-height: 1; min-width: 44px; min-height: 44px; margin: -0.5rem -0.5rem 0 0;">&times;</button>
                </div>
                <div>${contentHtml}</div>
            `;
            backdrop.classList.add('active');
            modal.classList.add('active');

            const focusables = getFocusable(modal);
            if (focusables.length) {
                focusables[0].focus();
            }
        }
    };

    window.closeModal = function() {
        const backdrop = document.getElementById('modalBackdrop');
        const modal = document.getElementById('modalWindow');
        if (backdrop && modal) {
            backdrop.classList.remove('active');
            modal.classList.remove('active');
            if (lastModalOpener && typeof lastModalOpener.focus === 'function') {
                lastModalOpener.focus();
                lastModalOpener = null;
            }
        }
    };

    document.addEventListener('keydown', function(e) {
        const modal = document.getElementById('modalWindow');
        if (!modal || !modal.classList.contains('active')) return;

        if (e.key === 'Escape') {
            e.preventDefault();
            window.closeModal();
            return;
        }

        if (e.key === 'Tab') {
            const focusables = getFocusable(modal);
            if (!focusables.length) return;
            const first = focusables[0];
            const last = focusables[focusables.length - 1];
            if (e.shiftKey && document.activeElement === first) {
                e.preventDefault();
                last.focus();
            } else if (!e.shiftKey && document.activeElement === last) {
                e.preventDefault();
                first.focus();
            }
        }
    });
});
