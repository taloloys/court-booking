function escapeHtml(str) {
    return String(str)
        .replace(/&/g, '&amp;')
        .replace(/</g, '&lt;')
        .replace(/>/g, '&gt;')
        .replace(/"/g, '&quot;');
}

let toastTimer = null;
function showToast(message) {
    const toast = document.getElementById('rally-toast');
    const msg = document.getElementById('rally-toast-msg');
    if (!toast || !msg) return;
    msg.textContent = message;
    toast.classList.remove('hidden');
    clearTimeout(toastTimer);
    toastTimer = setTimeout(() => toast.classList.add('hidden'), 3200);
}

function openModal(modal) {
    if (!modal) return;
    modal.classList.remove('hidden');
    modal.classList.add('flex');
    modal.setAttribute('aria-hidden', 'false');
    document.body.classList.add('overflow-hidden');
}

function closeModal(modal) {
    if (!modal) return;
    modal.classList.add('hidden');
    modal.classList.remove('flex');
    modal.setAttribute('aria-hidden', 'true');
    document.body.classList.remove('overflow-hidden');
}

function closeMobileNav() {
    const btn = document.querySelector('[data-mobile-nav-toggle]');
    const nav = document.getElementById('public-mobile-nav');
    if (!nav) return;
    nav.classList.add('hidden');
    nav.classList.remove('flex');
    nav.setAttribute('aria-hidden', 'true');
    btn?.setAttribute('aria-expanded', 'false');
    document.body.classList.remove('overflow-hidden');
}

function closeStaffNav() {
    const btn = document.querySelector('[data-staff-nav-toggle]');
    const nav = document.getElementById('staff-mobile-nav');
    if (!nav) return;
    nav.classList.add('hidden');
    nav.classList.remove('flex');
    nav.setAttribute('aria-hidden', 'true');
    btn?.setAttribute('aria-expanded', 'false');
    document.body.classList.remove('overflow-hidden');
}

function initModalDismiss() {
    document.addEventListener('click', (e) => {
        if (e.target.matches('[data-modal-backdrop]')) {
            closeModal(e.target);
        }
        if (e.target.matches('[data-staff-nav-backdrop]')) {
            closeStaffNav();
        }
    });

    document.addEventListener('keydown', (e) => {
        if (e.key !== 'Escape') return;
        document.querySelectorAll('[data-modal-backdrop]:not(.hidden)').forEach((modal) => {
            closeModal(modal);
        });
        const publicNav = document.getElementById('public-mobile-nav');
        if (publicNav && !publicNav.classList.contains('hidden')) {
            closeMobileNav();
        }
        const staffNav = document.getElementById('staff-mobile-nav');
        if (staffNav && !staffNav.classList.contains('hidden')) {
            closeStaffNav();
        }
    });
}

function initMobileNav() {
    const btn = document.querySelector('[data-mobile-nav-toggle]');
    const closeBtn = document.querySelector('[data-mobile-nav-close]');
    const nav = document.getElementById('public-mobile-nav');
    if (btn && nav) {
        btn.addEventListener('click', () => {
            const isOpen = !nav.classList.contains('hidden');
            if (isOpen) {
                closeMobileNav();
            } else {
                nav.classList.remove('hidden');
                nav.classList.add('flex');
                nav.setAttribute('aria-hidden', 'false');
                btn.setAttribute('aria-expanded', 'true');
                document.body.classList.add('overflow-hidden');
            }
        });

        closeBtn?.addEventListener('click', closeMobileNav);
        nav.querySelectorAll('[data-mobile-nav-link]').forEach((link) => {
            link.addEventListener('click', closeMobileNav);
        });
    }

    const staffBtn = document.querySelector('[data-staff-nav-toggle]');
    const staffCloseBtn = document.querySelector('[data-staff-nav-close]');
    const staffNav = document.getElementById('staff-mobile-nav');
    if (staffBtn && staffNav) {
        staffBtn.addEventListener('click', () => {
            const isOpen = !staffNav.classList.contains('hidden');
            if (isOpen) {
                closeStaffNav();
            } else {
                staffNav.classList.remove('hidden');
                staffNav.classList.add('flex');
                staffNav.setAttribute('aria-hidden', 'false');
                staffBtn.setAttribute('aria-expanded', 'true');
                document.body.classList.add('overflow-hidden');
            }
        });

        staffCloseBtn?.addEventListener('click', closeStaffNav);
        staffNav.querySelectorAll('[data-staff-nav-link]').forEach((link) => {
            link.addEventListener('click', closeStaffNav);
        });
    }
}

function initGroupSessionPreview() {
    const page = document.querySelector('[data-page="open-play"]');
    if (!page) return;

    const queue = [
        { num: 1, name: 'Camille Mendoza', tier: 'Batch A' },
        { num: 2, name: 'Rico Villanueva', tier: 'Batch A' },
        { num: 3, name: 'Tricia Aquino', tier: 'Batch A' },
        { num: 4, name: 'Miguel Tan', tier: 'Batch A' },
        { num: 5, name: 'Jules Castillo', tier: 'Batch B' },
        { num: 6, name: 'Nadine Ramos', tier: 'Batch B' },
        { num: 7, name: 'Gelo Ocampo', tier: 'Batch B' },
        { num: 8, name: 'Katrina Uy', tier: 'Batch B' },
        { num: 9, name: 'Paolo Reyes', tier: 'Queue' },
        { num: 10, name: 'Hannah Go', tier: 'Queue' },
        { num: 11, name: 'Enzo Morales', tier: 'Queue' },
        { num: 12, name: 'Clarisse Sy', tier: 'Queue' },
    ];
    let seconds = 11 * 60 + 24;
    let waitlistCount = 3;

    function participantCard(p, sideLabel) {
        return `
            <div class="flex items-center justify-between rounded-xl border border-white/15 bg-rally-ink/90 px-3.5 py-3">
                <div class="flex items-center gap-3">
                    <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-lg bg-rally-accent font-mono text-xs font-bold text-white tabular-nums">#${p.num}</span>
                    <div>
                        <div class="text-sm font-bold text-rally-on-dark">${escapeHtml(p.name)}</div>
                        <div class="text-[11px] text-rally-on-dark-muted">${sideLabel} · ${escapeHtml(p.tier)}</div>
                    </div>
                </div>
                <span class="rounded-full bg-rally-accent/25 px-2.5 py-0.5 text-[11px] font-bold text-rally-accent-light">Active</span>
            </div>
        `;
    }

    function render() {
        const sideA = document.getElementById('openplay-side-a');
        const sideB = document.getElementById('openplay-side-b');
        const deckEl = document.getElementById('openplay-on-deck');
        const queueEl = document.getElementById('openplay-queue-list');
        if (!sideA || !sideB || !deckEl || !queueEl) return;

        sideA.innerHTML = queue.slice(0, 2).map((p) => participantCard(p, 'Slot A')).join('');
        sideB.innerHTML = queue.slice(2, 4).map((p) => participantCard(p, 'Slot B')).join('');

        deckEl.innerHTML = queue.slice(4, 8).map((p) => `
            <div class="flex items-center justify-between rounded-xl border border-rally-accent-light/35 bg-rally-ink-deep/80 px-4 py-3.5">
                <div class="flex items-center gap-3">
                    <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-lg bg-rally-accent font-mono text-xs font-bold text-white tabular-nums">#${p.num}</span>
                    <div>
                        <div class="text-sm font-bold text-rally-on-dark">${escapeHtml(p.name)}</div>
                        <div class="text-xs text-rally-on-dark-muted">${escapeHtml(p.tier)}</div>
                    </div>
                </div>
                <span class="font-mono text-xs font-bold text-rally-accent-light">Next Up</span>
            </div>
        `).join('');

        queueEl.innerHTML = queue.slice(8).map((p, idx) => `
            <li class="flex items-center justify-between py-2.5 text-sm">
                <div class="flex items-center gap-3">
                    <span class="font-mono text-xs font-bold text-rally-on-dark-muted tabular-nums">#${p.num}</span>
                    <span class="font-medium text-rally-on-dark">${escapeHtml(p.name)}</span>
                </div>
                <span class="font-mono text-xs text-rally-on-dark-muted tabular-nums">Queue +${idx + 1}</span>
            </li>
        `).join('');
    }

    document.getElementById('openplay-rotate-btn')?.addEventListener('click', () => {
        const finished = queue.splice(0, 4);
        queue.push(...finished);
        seconds = 0;
        render();
        showToast('Rotated! Next 4 participants moved into the active batch.');
    });

    const modal = document.getElementById('openplay-modal');
    document.getElementById('openplay-join-btn')?.addEventListener('click', () => openModal(modal));
    page.querySelectorAll('[data-close-openplay-modal]').forEach((b) => {
        b.addEventListener('click', () => closeModal(modal));
    });

    document.getElementById('openplay-join-form')?.addEventListener('submit', (e) => {
        e.preventDefault();
        const form = e.currentTarget;
        const name = document.getElementById('op-player-name')?.value.trim();
        if (!name) return;
        waitlistCount += 1;

        const list = document.getElementById('openplay-waitlist-items');
        const badge = document.getElementById('openplay-waitlist-badge');
        const headerPill = document.getElementById('openplay-header-pill');
        const capacitySub = document.getElementById('openplay-capacity-sub');

        if (list) {
            list.insertAdjacentHTML('beforeend', `
                <li class="flex items-center justify-between rounded-xl border border-rally-accent-light/30 bg-rally-accent/25 px-3 py-2.5">
                    <span class="font-semibold text-rally-accent-light">#${16 + waitlistCount} · ${escapeHtml(name)}</span>
                    <span class="font-mono text-rally-accent-light">Waitlist #${waitlistCount}</span>
                </li>
            `);
        }
        if (badge) badge.textContent = `${waitlistCount} IN LINE`;
        if (headerPill) headerPill.textContent = `16 / 16 FULL · ${waitlistCount} WAITLIST`;
        if (capacitySub) capacitySub.textContent = `${waitlistCount} in overflow waitlist`;

        form.reset();
        closeModal(modal);
        showToast(`${name} added to session waitlist (#${waitlistCount}).`);
    });

    setInterval(() => {
        seconds += 1;
        const clock = document.getElementById('openplay-clock');
        if (clock) {
            clock.textContent = `${String(Math.floor(seconds / 60)).padStart(2, '0')}:${String(seconds % 60).padStart(2, '0')}`;
        }
    }, 1000);

    render();
}

function initLivewireToastBridge() {
    window.addEventListener('rally-toast', (event) => {
        const message = event?.detail?.message ?? (Array.isArray(event?.detail) ? event.detail[0]?.message : null);
        if (typeof message === 'string' && message.trim() !== '') {
            showToast(message);
        }
    });
}

export function initRallyUi() {
    initModalDismiss();
    initMobileNav();
    initLivewireToastBridge();
    initGroupSessionPreview();
}
