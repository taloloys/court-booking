function escapeHtml(str) {
    return String(str)
        .replace(/&/g, '&amp;')
        .replace(/</g, '&lt;')
        .replace(/>/g, '&gt;')
        .replace(/"/g, '&quot;');
}

function makeCode(prefix = 'CP') {
    const chars = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789';
    let suffix = '';
    for (let i = 0; i < 4; i += 1) {
        suffix += chars[Math.floor(Math.random() * chars.length)];
    }
    return `${prefix}-20261129-${suffix}`;
}

function renderQrSvg(code) {
    const size = 11;
    let seed = 0;
    for (let i = 0; i < code.length; i += 1) seed = (seed * 31 + code.charCodeAt(i)) % 9973;

    const cells = [];
    for (let r = 0; r < size; r += 1) {
        for (let c = 0; c < size; c += 1) {
            const inCorner = (r < 3 && c < 3) || (r < 3 && c >= size - 3) || (r >= size - 3 && c < 3);
            let filled = false;
            if (inCorner) {
                const lr = r >= size - 3 ? r - (size - 3) : r;
                const lc = c >= size - 3 ? c - (size - 3) : c;
                filled = lr === 0 || lr === 2 || lc === 0 || lc === 2 || (lr === 1 && lc === 1);
            } else {
                filled = ((seed + r * 17 + c * 31 + r * c * 7) % 5) < 2;
            }
            if (filled) {
                cells.push(`<rect x="${12 + c * 12}" y="${12 + r * 12}" width="10" height="10" rx="2" fill="#173F32"/>`);
            }
        }
    }

    return `<svg viewBox="0 0 156 156" class="h-40 w-40" role="img" aria-label="Booking QR code ${escapeHtml(code)}">
        <rect width="156" height="156" rx="12" fill="#FFFFFF"/>
        ${cells.join('')}
    </svg>`;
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

function initModalDismiss() {
    document.addEventListener('click', (e) => {
        if (e.target.matches('[data-modal-backdrop]')) {
            closeModal(e.target);
        }
    });

    document.addEventListener('keydown', (e) => {
        if (e.key !== 'Escape') return;
        document.querySelectorAll('[data-modal-backdrop]:not(.hidden)').forEach((modal) => {
            closeModal(modal);
        });
        const drawer = document.getElementById('public-mobile-nav');
        if (drawer && !drawer.classList.contains('hidden')) {
            closeMobileNav();
        }
    });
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

function initMobileNav() {
    const btn = document.querySelector('[data-mobile-nav-toggle]');
    const closeBtn = document.querySelector('[data-mobile-nav-close]');
    const nav = document.getElementById('public-mobile-nav');
    if (!btn || !nav) return;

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
}

function initVenueDirectory() {
    const page = document.querySelector('[data-page="venue-directory"]');
    if (!page) return;

    const searchInput = document.getElementById('venue-search-input');
    const cards = [...page.querySelectorAll('[data-venue-card]')];
    const emptyState = document.getElementById('directory-empty');
    const countLabel = document.getElementById('venue-count-label');
    let activeEnv = 'all';

    function filterCards() {
        const query = (searchInput?.value || '').trim().toLowerCase();
        let visible = 0;

        cards.forEach((card) => {
            const matchesEnv = activeEnv === 'all' || card.dataset.environment === activeEnv;
            const matchesQuery = !query || (card.dataset.search || '').includes(query);
            const show = matchesEnv && matchesQuery;
            card.classList.toggle('hidden', !show);
            if (show) visible += 1;
        });

        emptyState?.classList.toggle('hidden', visible > 0);
        if (countLabel) {
            countLabel.textContent = `Showing ${visible} active ${visible === 1 ? 'venue' : 'venues'}`;
        }
    }

    searchInput?.addEventListener('input', filterCards);

    document.querySelectorAll('[data-directory-filter]').forEach((btn) => {
        btn.addEventListener('click', () => {
            activeEnv = btn.dataset.directoryFilter;
            document.querySelectorAll('[data-directory-filter]').forEach((b) => {
                const isActive = b.dataset.directoryFilter === activeEnv;
                b.className = isActive
                    ? 'directory-filter-btn min-h-11 rounded-full bg-rally-lime px-4 text-sm font-bold text-rally-forest transition duration-200 hover:bg-rally-lime-hover cursor-pointer'
                    : 'directory-filter-btn min-h-11 rounded-full border border-white/18 bg-white/8 px-4 text-sm font-semibold text-rally-on-dark transition duration-200 hover:bg-white/15 cursor-pointer';
            });
            filterCards();
        });
    });
}

function initVenueBooking() {
    const page = document.querySelector('[data-page="venue-booking"]');
    if (!page) return;

    const maxHours = Number(page.dataset.maxHours || 2);
    const venueName = page.dataset.venueName || 'Partner Venue';
    const passBaseUrl = page.dataset.passBaseUrl || '/bookings';
    const selected = new Map();
    let activeDate = document.getElementById('booking-active-date-label')?.textContent.trim() || 'Sun, Nov 29, 2026';

    const capPill = document.getElementById('booking-cap-pill');
    const capWarning = document.getElementById('booking-cap-warning');
    const selectedList = document.getElementById('booking-selected-list');
    const confirmCta = document.getElementById('venue-confirm-cta');
    const mobileBar = document.getElementById('mobile-sticky-bar');
    const mobileCount = document.getElementById('mobile-bar-count');
    const mobileMeta = document.getElementById('mobile-bar-meta');
    const dateLabel = document.getElementById('booking-active-date-label');

    function styleSlotTile(btn, isSelected) {
        const dot = btn.querySelector('[data-slot-dot]');
        const label = btn.querySelector('[data-slot-label]');
        const meta = btn.querySelector('[data-slot-meta]');
        const defaultMeta = btn.dataset.defaultMeta || 'Tap for instant book';

        if (isSelected) {
            btn.className = 'flex min-h-[84px] flex-col justify-between rounded-2xl border-2 border-rally-forest bg-rally-lime p-3.5 text-left transition duration-200 ease-[var(--ease-onda)] hover:bg-rally-lime-hover active:scale-[0.98] cursor-pointer';
            if (dot) dot.className = 'h-2.5 w-2.5 rounded-full bg-rally-forest';
            if (label) {
                label.className = 'text-xs font-bold text-rally-forest';
                label.textContent = 'Your Pick · 1 hr';
            }
            if (meta) {
                meta.className = 'text-[11px] font-medium text-rally-forest/80';
                meta.textContent = 'Tap again to remove';
            }
        } else {
            btn.className = 'flex min-h-[84px] flex-col justify-between rounded-2xl border border-slot-available-border bg-slot-available-bg p-3.5 text-left transition duration-200 ease-[var(--ease-onda)] hover:border-rally-forest hover:bg-rally-court-soft active:scale-[0.98] cursor-pointer';
            if (dot) dot.className = 'h-2.5 w-2.5 rounded-full bg-rally-court';
            if (label) {
                label.className = 'text-xs font-bold text-rally-court';
                label.textContent = 'Available';
            }
            if (meta) {
                meta.className = 'text-[11px] text-rally-muted';
                meta.textContent = defaultMeta;
            }
        }
    }

    function clearSelections() {
        selected.forEach((_, id) => {
            const tile = page.querySelector(`[data-slot-id="${id}"]`);
            if (tile) styleSlotTile(tile, false);
        });
        selected.clear();
        capWarning?.classList.add('hidden');
        renderSummary();
    }

    function renderSummary() {
        const items = [...selected.values()];
        if (capPill) capPill.textContent = `${items.length} / ${maxHours} hrs`;
        if (confirmCta) confirmCta.disabled = items.length === 0;

        if (mobileBar) {
            mobileBar.classList.toggle('hidden', items.length === 0);
            if (items.length > 0 && mobileCount && mobileMeta) {
                mobileCount.textContent = `${items.length} ${items.length === 1 ? 'slot' : 'slots'} selected · ${activeDate}`;
                mobileMeta.textContent = items.map((i) => `${i.court} ${i.time.split(' – ')[0]}`).join(' · ');
            }
        }

        if (!selectedList) return;
        if (items.length === 0) {
            selectedList.innerHTML = `
                <div class="rounded-2xl border border-dashed border-rally-border bg-rally-subtle px-4 py-5 text-center text-xs text-rally-muted">
                    Select 1 or ${maxHours} <strong class="font-semibold text-rally-court">Available</strong> slots to confirm immediately.
                </div>
            `;
            return;
        }

        selectedList.innerHTML = items.map((item) => `
            <div class="flex items-center justify-between gap-2 rounded-2xl border border-rally-forest/15 bg-rally-subtle px-3.5 py-2.5">
                <div class="min-w-0">
                    <div class="text-xs font-bold text-rally-forest">${escapeHtml(item.court)}</div>
                    <div class="font-mono text-xs text-rally-muted tabular-nums">${escapeHtml(item.time)}</div>
                </div>
                <button type="button" data-remove-slot="${item.id}" class="min-h-11 rounded-xl px-3 text-xs font-semibold text-slot-danger-fg transition hover:bg-slot-danger-bg cursor-pointer">
                    Remove
                </button>
            </div>
        `).join('');
    }

    page.addEventListener('click', (e) => {
        const dateBtn = e.target.closest('[data-booking-date]');
        if (dateBtn) {
            const nextDate = dateBtn.dataset.bookingDate;
            if (nextDate !== activeDate && selected.size > 0) {
                clearSelections();
                showToast(`Switched to ${nextDate}. Cleared prior date selection.`);
            }
            activeDate = nextDate;
            if (dateLabel) dateLabel.textContent = activeDate;
            page.querySelectorAll('[data-booking-date]').forEach((b) => {
                const isAct = b === dateBtn;
                b.setAttribute('aria-selected', String(isAct));
                b.className = isAct
                    ? 'booking-date-btn flex min-h-14 min-w-[76px] shrink-0 flex-col items-center justify-center rounded-xl border border-rally-forest bg-rally-lime px-3 py-1.5 font-bold text-rally-forest transition duration-200 cursor-pointer'
                    : 'booking-date-btn flex min-h-14 min-w-[76px] shrink-0 flex-col items-center justify-center rounded-xl border border-rally-border bg-rally-subtle px-3 py-1.5 text-rally-charcoal transition duration-200 hover:border-rally-court cursor-pointer';
            });
            return;
        }

        const courtFilterBtn = e.target.closest('[data-court-filter]');
        if (courtFilterBtn) {
            const target = courtFilterBtn.dataset.courtFilter;
            page.querySelectorAll('[data-court-filter]').forEach((b) => {
                const isAct = b.dataset.courtFilter === target;
                b.className = isAct
                    ? 'court-filter-btn min-h-11 rounded-full bg-rally-forest px-3.5 text-xs font-bold text-rally-lime transition cursor-pointer'
                    : 'court-filter-btn min-h-11 rounded-full border border-rally-border bg-rally-subtle px-3.5 text-xs font-semibold text-rally-charcoal transition hover:border-rally-court cursor-pointer';
            });
            page.querySelectorAll('[data-court-card]').forEach((card) => {
                const show = target === 'all' || card.dataset.courtCard === target;
                card.classList.toggle('hidden', !show);
            });
            return;
        }

        const removeBtn = e.target.closest('[data-remove-slot]');
        if (removeBtn) {
            const id = removeBtn.dataset.removeSlot;
            const tile = page.querySelector(`[data-slot-id="${id}"]`);
            selected.delete(id);
            if (tile) styleSlotTile(tile, false);
            capWarning?.classList.add('hidden');
            renderSummary();
            return;
        }

        const tile = e.target.closest('[data-slot-tile]');
        if (tile) {
            const id = tile.dataset.slotId;
            if (selected.has(id)) {
                selected.delete(id);
                styleSlotTile(tile, false);
                capWarning?.classList.add('hidden');
            } else if (selected.size >= maxHours) {
                capWarning?.classList.remove('hidden');
                showToast(`Daily cap: max ${maxHours} hours per player at ${venueName}.`);
            } else {
                selected.set(id, { id, court: tile.dataset.courtName, time: tile.dataset.slotTime });
                styleSlotTile(tile, true);
                capWarning?.classList.add('hidden');
            }
            renderSummary();
            return;
        }

        const wlTrigger = e.target.closest('[data-waitlist-trigger]');
        if (wlTrigger) {
            if (selected.size >= maxHours) {
                capWarning?.classList.remove('hidden');
                showToast(`Remove one selected slot before joining a waitlist (max ${maxHours} hrs/day).`);
                return;
            }
            const modal = document.getElementById('venue-waitlist-modal');
            const slotEl = document.getElementById('waitlist-modal-slot');
            const rankEl = document.getElementById('waitlist-modal-rank');
            const nextPos = Number(wlTrigger.dataset.queueCount || 0) + 1;
            if (slotEl) slotEl.textContent = `${venueName} · ${wlTrigger.dataset.courtName} · ${activeDate} · ${wlTrigger.dataset.slotTime}`;
            if (rankEl) rankEl.textContent = `You will be Position #${nextPos} in line for this slot.`;
            if (modal) {
                modal.dataset.court = wlTrigger.dataset.courtName;
                modal.dataset.time = wlTrigger.dataset.slotTime;
                modal.dataset.pos = String(nextPos);
                openModal(modal);
            }
            return;
        }

        if (e.target.closest('[data-close-waitlist]')) {
            closeModal(document.getElementById('venue-waitlist-modal'));
        }
    });

    document.getElementById('venue-instant-book-form')?.addEventListener('submit', (e) => {
        e.preventDefault();
        if (selected.size === 0) return;
        const items = [...selected.values()];
        const code = makeCode('CP');
        const params = new URLSearchParams({
            state: 'confirmed',
            venue: venueName,
            court: items[0].court,
            date: activeDate,
            time: items[0].time,
            slots: JSON.stringify(items.map(({ court, time }) => ({ court, time }))),
            user: document.getElementById('guest-name')?.value.trim() || 'Guest Player',
            phone: document.getElementById('guest-phone')?.value.trim() || '0917 555 0194',
        });
        window.location.href = `${passBaseUrl}/${code}?${params.toString()}`;
    });

    document.getElementById('venue-waitlist-form')?.addEventListener('submit', (e) => {
        e.preventDefault();
        const modal = document.getElementById('venue-waitlist-modal');
        const code = makeCode('CP');
        const court = modal?.dataset.court || 'Court 1';
        const time = modal?.dataset.time || '05:00 PM – 06:00 PM';
        const params = new URLSearchParams({
            state: 'waitlisted',
            pos: modal?.dataset.pos || '1',
            venue: venueName,
            court,
            date: activeDate,
            time,
            slots: JSON.stringify([{ court, time }]),
            user: document.getElementById('wl-guest-name')?.value.trim() || 'Guest Player',
            phone: document.getElementById('wl-guest-phone')?.value.trim() || '0918 230 4411',
        });
        window.location.href = `${passBaseUrl}/${code}?${params.toString()}`;
    });
}

function initBookingPass() {
    const page = document.querySelector('[data-page="booking-pass"]');
    if (!page) return;

    const qrTarget = document.getElementById('pass-qr-target');
    if (qrTarget) {
        qrTarget.innerHTML = renderQrSvg(qrTarget.dataset.qrCode || 'CP-20261129-X8F2');
    }

    const trigger = document.getElementById('self-cancel-trigger');
    const confirmBox = document.getElementById('self-cancel-confirm');
    const abortBtn = document.getElementById('cancel-abort-btn');
    const confirmBtn = document.getElementById('cancel-confirm-btn');

    trigger?.addEventListener('click', () => confirmBox?.classList.remove('hidden'));
    abortBtn?.addEventListener('click', () => confirmBox?.classList.add('hidden'));
    confirmBtn?.addEventListener('click', () => {
        const banner = document.getElementById('pass-status-banner');
        const title = document.getElementById('pass-status-title');
        const sub = document.getElementById('pass-status-subtitle');
        const livePill = document.getElementById('pass-live-pill');
        const qrWrapper = document.getElementById('pass-qr-wrapper');
        const qrCaption = document.getElementById('pass-qr-caption');

        if (banner) banner.className = 'relative overflow-hidden px-6 py-6 bg-slot-blocked-bg text-slot-blocked-fg border-b border-rally-border';
        if (title) title.textContent = 'Cancelled — Slot Released';
        if (sub) sub.textContent = 'Your reservation has been cancelled and the slot lock is now released.';
        if (livePill) livePill.textContent = 'Inactive';
        if (qrWrapper) qrWrapper.classList.add('opacity-40', 'grayscale');
        if (qrCaption) qrCaption.textContent = 'Pass cancelled — no longer valid for check-in';
        confirmBox?.classList.add('hidden');
        trigger?.classList.add('hidden');
        showToast('Booking cancelled and slot released (frontend preview).');
    });
}

function initOpenPlay() {
    const page = document.querySelector('[data-page="open-play"]');
    if (!page) return;

    const queue = [
        { num: 1, name: 'Camille Mendoza', level: '3.5 DUPR' },
        { num: 2, name: 'Rico Villanueva', level: '3.5 DUPR' },
        { num: 3, name: 'Tricia Aquino', level: '3.2 DUPR' },
        { num: 4, name: 'Miguel Tan', level: '3.8 DUPR' },
        { num: 5, name: 'Jules Castillo', level: '3.4 DUPR' },
        { num: 6, name: 'Nadine Ramos', level: '3.5 DUPR' },
        { num: 7, name: 'Gelo Ocampo', level: '3.6 DUPR' },
        { num: 8, name: 'Katrina Uy', level: '3.3 DUPR' },
        { num: 9, name: 'Paolo Reyes', level: '3.2 DUPR' },
        { num: 10, name: 'Hannah Go', level: '3.0 DUPR' },
        { num: 11, name: 'Enzo Morales', level: '3.7 DUPR' },
        { num: 12, name: 'Clarisse Sy', level: '3.4 DUPR' },
        { num: 13, name: 'Basti Herrera', level: '3.5 DUPR' },
        { num: 14, name: 'Yna Delgado', level: '3.1 DUPR' },
        { num: 15, name: 'Anton Velasquez', level: '3.6 DUPR' },
        { num: 16, name: 'Samira Flores', level: '3.3 DUPR' },
    ];
    let seconds = 11 * 60 + 24;
    let waitlistCount = 3;

    function playerCourtCard(p, sideLabel) {
        return `
            <div class="flex items-center justify-between rounded-xl border border-white/15 bg-rally-forest/90 px-3.5 py-3">
                <div class="flex items-center gap-3">
                    <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-lg bg-rally-court font-mono text-xs font-bold text-white tabular-nums">#${p.num}</span>
                    <div>
                        <div class="text-sm font-bold text-rally-on-dark">${escapeHtml(p.name)}</div>
                        <div class="text-[11px] text-rally-on-dark-muted">${sideLabel} · ${escapeHtml(p.level)}</div>
                    </div>
                </div>
                <span class="rounded-full bg-rally-lime/15 px-2.5 py-0.5 text-[11px] font-bold text-rally-lime">On Court</span>
            </div>
        `;
    }

    function render() {
        const sideA = document.getElementById('openplay-side-a');
        const sideB = document.getElementById('openplay-side-b');
        const deckEl = document.getElementById('openplay-on-deck');
        const queueEl = document.getElementById('openplay-queue-list');
        if (!sideA || !sideB || !deckEl || !queueEl) return;

        sideA.innerHTML = queue.slice(0, 2).map((p) => playerCourtCard(p, 'Side A')).join('');
        sideB.innerHTML = queue.slice(2, 4).map((p) => playerCourtCard(p, 'Side B')).join('');

        deckEl.innerHTML = queue.slice(4, 8).map((p) => `
            <div class="flex items-center justify-between rounded-xl border border-rally-lime/35 bg-rally-forest-deep/75 px-4 py-3.5">
                <div class="flex items-center gap-3">
                    <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-lg bg-rally-lime font-mono text-xs font-bold text-rally-forest tabular-nums">#${p.num}</span>
                    <div>
                        <div class="text-sm font-bold text-rally-on-dark">${escapeHtml(p.name)}</div>
                        <div class="text-xs text-rally-on-dark-muted">${escapeHtml(p.level)}</div>
                    </div>
                </div>
                <span class="font-mono text-xs font-bold text-rally-lime">Next Up</span>
            </div>
        `).join('');

        queueEl.innerHTML = queue.slice(8).map((p, idx) => `
            <li class="flex items-center justify-between py-2.5 text-sm">
                <div class="flex items-center gap-3">
                    <span class="font-mono text-xs font-bold text-rally-on-dark-muted tabular-nums">#${p.num}</span>
                    <span class="font-medium text-rally-on-dark">${escapeHtml(p.name)}</span>
                </div>
                <span class="font-mono text-xs text-rally-on-dark-muted tabular-nums">Stack +${idx + 1}</span>
            </li>
        `).join('');
    }

    document.getElementById('openplay-rotate-btn')?.addEventListener('click', () => {
        const finished = queue.splice(0, 4);
        queue.push(...finished);
        seconds = 0;
        render();
        showToast('Rotated! Next 4 players moved onto Court 1.');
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
                <li class="flex items-center justify-between rounded-xl border border-rally-lime/30 bg-rally-lime/15 px-3 py-2.5">
                    <span class="font-semibold text-rally-lime">#${16 + waitlistCount} · ${escapeHtml(name)}</span>
                    <span class="font-mono text-rally-lime">Waitlist #${waitlistCount}</span>
                </li>
            `);
        }
        if (badge) badge.textContent = `${waitlistCount} IN LINE`;
        if (headerPill) headerPill.textContent = `16 / 16 FULL · ${waitlistCount} WAITLIST`;
        if (capacitySub) capacitySub.textContent = `${waitlistCount} in overflow waitlist`;

        form.reset();
        closeModal(modal);
        showToast(`${name} added to Open Play waitlist (#${waitlistCount}).`);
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

function initStaffLogin() {
    const form = document.getElementById('staff-login-form');
    if (!form) return;
    form.addEventListener('submit', (e) => {
        e.preventDefault();
        const email = (document.getElementById('staff-email')?.value || '').toLowerCase();
        window.location.href = email.includes('admin') ? '/admin' : '/owner';
    });
}

function initOwnerAgenda() {
    const page = document.querySelector('[data-page="owner-agenda"]');
    if (!page) return;

    const courts = {
        'court-1': [
            { id: 'c1-16', time: '04:00 PM – 05:00 PM', short: '04:00 PM', status: 'available', booking: null, waitlist: [] },
            {
                id: 'c1-17',
                time: '05:00 PM – 06:00 PM',
                short: '05:00 PM',
                status: 'booked',
                booking: { code: 'CP-20261129-M3K1', user: 'Ana Santos', phone: '0917-442-1890', checkedIn: false },
                waitlist: [
                    { code: 'CP-20261129-W104', user: 'Marco Reyes', phone: '0918-230-4411' },
                    { code: 'CP-20261129-W109', user: 'Lia Cruz', phone: '0917-991-2204' },
                ],
            },
            {
                id: 'c1-18',
                time: '06:00 PM – 07:00 PM',
                short: '06:00 PM',
                status: 'available',
                booking: null,
                waitlist: [
                    { code: 'CP-20261129-W201', user: 'Marco Reyes', phone: '0918-230-4411' },
                ],
            },
            {
                id: 'c1-19',
                time: '07:00 PM – 08:00 PM',
                short: '07:00 PM',
                status: 'booked',
                booking: { code: 'CP-20261129-R8P2', user: 'Diego Navarro', phone: '0917-810-3321', checkedIn: true },
                waitlist: [
                    { code: 'CP-20261129-W312', user: 'Bea Lim', phone: '0919-605-8812' },
                ],
            },
            { id: 'c1-20', time: '08:00 PM – 09:00 PM', short: '08:00 PM', status: 'walk_in_blocked', booking: null, waitlist: [] },
            { id: 'c1-21', time: '09:00 PM – 10:00 PM', short: '09:00 PM', status: 'available', booking: null, waitlist: [] },
        ],
        'court-2': [
            { id: 'c2-16', time: '04:00 PM – 05:00 PM', short: '04:00 PM', status: 'available', booking: null, waitlist: [] },
            { id: 'c2-17', time: '05:00 PM – 06:00 PM', short: '05:00 PM', status: 'available', booking: null, waitlist: [] },
            {
                id: 'c2-18',
                time: '06:00 PM – 07:00 PM',
                short: '06:00 PM',
                status: 'booked',
                booking: { code: 'CP-20261129-T700', user: 'Ormoc Open Doubles (Tournament)', phone: 'Tournament Block', checkedIn: false },
                waitlist: [],
            },
            { id: 'c2-19', time: '07:00 PM – 08:00 PM', short: '07:00 PM', status: 'available', booking: null, waitlist: [] },
            { id: 'c2-20', time: '08:00 PM – 09:00 PM', short: '08:00 PM', status: 'available', booking: null, waitlist: [] },
            { id: 'c2-21', time: '09:00 PM – 10:00 PM', short: '09:00 PM', status: 'available', booking: null, waitlist: [] },
        ],
    };

    let activeCourt = 'court-1';
    let activeDate = 'Today · Nov 29';
    let viewMode = 'grid';

    function findSlotAcrossCourts(id) {
        for (const key of Object.keys(courts)) {
            const match = courts[key].find((s) => s.id === id);
            if (match) return { courtKey: key, slot: match };
        }
        return null;
    }

    function renderLiveCourtStrip() {
        const container = document.getElementById('owner-live-courts');
        if (!container) return;

        const cards = [
            { key: 'court-1', name: 'Court 1', currentSlot: courts['court-1'][1], nextSlot: courts['court-1'][2], pct: 42 },
            { key: 'court-2', name: 'Court 2', currentSlot: courts['court-2'][1], nextSlot: courts['court-2'][2], pct: 0 },
        ];

        container.innerHTML = cards.map((c) => {
            const inUse = c.currentSlot.status === 'booked' || c.currentSlot.status === 'walk_in_blocked';
            const statusText = inUse
                ? (c.currentSlot.booking ? `In Use · ${c.currentSlot.booking.user}` : 'Walk-In Active')
                : 'Open Now · Ready for Walk-In';
            const nextText = c.nextSlot.booking
                ? `Next: ${c.nextSlot.booking.user} at ${c.nextSlot.short}`
                : (c.nextSlot.waitlist.length > 0 ? `Next: ${c.nextSlot.waitlist.length} waiting for ${c.nextSlot.short}` : `Next: Open at ${c.nextSlot.short}`);

            return `
                <div class="rounded-2xl border border-rally-border bg-rally-surface p-4 shadow-[var(--shadow-rally-card)]">
                    <div class="flex items-center justify-between gap-2">
                        <div class="flex items-center gap-2">
                            <span class="h-2.5 w-2.5 rounded-full ${inUse ? 'bg-rally-court' : 'bg-rally-lime ring-1 ring-rally-forest/30'}"></span>
                            <span class="text-sm font-bold text-rally-forest">${c.name}</span>
                        </div>
                        <span class="font-mono text-[11px] font-semibold text-rally-muted tabular-nums">${inUse ? '35 min left' : 'Available'}</span>
                    </div>
                    <div class="mt-1.5 text-xs font-semibold text-rally-charcoal">${escapeHtml(statusText)}</div>
                    <div class="mt-2.5 h-1.5 w-full overflow-hidden rounded-full bg-rally-border/70">
                        <div class="h-full rounded-full ${inUse ? 'bg-rally-court' : 'bg-rally-lime'}" style="width: ${inUse ? c.pct : 100}%"></div>
                    </div>
                    <div class="mt-2 flex items-center justify-between text-[11px] text-rally-muted">
                        <span class="truncate">${escapeHtml(nextText)}</span>
                        <button type="button" data-owner-court-tab="${c.key}" class="shrink-0 font-semibold text-rally-court hover:underline cursor-pointer">Inspect →</button>
                    </div>
                </div>
            `;
        }).join('');
    }

    function renderNeedsAttention() {
        const container = document.getElementById('owner-needs-attention');
        const countEl = document.getElementById('owner-attention-count');
        if (!container) return;

        const items = [];
        Object.entries(courts).forEach(([courtKey, slots]) => {
            const courtLabel = courtKey === 'court-1' ? 'Court 1' : 'Court 2';
            slots.forEach((slot) => {
                if (slot.status === 'available' && slot.waitlist.length > 0) {
                    items.push({ type: 'promote', courtLabel, slot, next: slot.waitlist[0] });
                } else if (slot.status === 'booked' && slot.booking && !slot.booking.checkedIn) {
                    items.push({ type: 'checkin', courtLabel, slot });
                }
            });
        });

        if (countEl) countEl.textContent = String(items.length);

        if (items.length === 0) {
            container.innerHTML = `
                <div class="rounded-2xl border border-dashed border-rally-border bg-rally-subtle p-5 text-center text-xs text-rally-muted">
                    All caught up! No pending check-ins or waiting queues right now.
                </div>
            `;
            return;
        }

        container.innerHTML = items.map((item) => {
            if (item.type === 'promote') {
                return `
                    <div class="rounded-2xl border border-rally-forest/30 bg-rally-subtle p-3.5">
                        <div class="flex items-center justify-between gap-2 text-[11px]">
                            <span class="font-bold text-slot-waitlist-fg">Open Slot · Queue Ready</span>
                            <span class="font-mono font-bold text-rally-forest tabular-nums">${item.courtLabel} · ${item.slot.short}</span>
                        </div>
                        <p class="mt-1 text-xs font-semibold text-rally-charcoal">#1 ${escapeHtml(item.next.user)} waiting (${item.slot.waitlist.length} total)</p>
                        <button type="button" data-promote="${item.slot.id}" class="mt-3 min-h-11 w-full rounded-xl bg-rally-lime px-3 text-xs font-bold text-rally-forest transition hover:bg-rally-lime-hover cursor-pointer">
                            Promote #1 ${escapeHtml(item.next.user)}
                        </button>
                    </div>
                `;
            }

            return `
                <div class="rounded-2xl border border-rally-border bg-rally-subtle p-3.5">
                    <div class="flex items-center justify-between gap-2 text-[11px]">
                        <span class="font-bold text-rally-court">Awaiting Check-In</span>
                        <span class="font-mono font-bold text-rally-forest tabular-nums">${item.courtLabel} · ${item.slot.short}</span>
                    </div>
                    <p class="mt-1 text-xs font-semibold text-rally-charcoal">${escapeHtml(item.slot.booking.user)}</p>
                    <p class="font-mono text-[11px] text-rally-muted">${escapeHtml(item.slot.booking.code)}</p>
                    <button type="button" data-checkin="${item.slot.id}" class="mt-3 min-h-11 w-full rounded-xl bg-rally-forest px-3 text-xs font-bold text-rally-on-dark transition hover:bg-rally-forest-deep cursor-pointer">
                        1-Tap Check In
                    </button>
                </div>
            `;
        }).join('');
    }

    function renderTimeline() {
        const container = document.getElementById('owner-timeline-grid');
        const dateEl = document.getElementById('owner-timeline-date-label');
        if (!container) return;
        if (dateEl) dateEl.textContent = `${activeDate} · Side-by-side hourly view`;

        const rows = courts['court-1'].map((c1, idx) => {
            const c2 = courts['court-2'][idx];
            const isNow = idx === 1;

            const renderCell = (slot) => {
                if (slot.status === 'walk_in_blocked') {
                    return `
                        <div class="flex items-center justify-between gap-2 rounded-xl border border-dashed border-rally-muted/45 bg-slot-blocked-bg px-3 py-2.5 text-xs">
                            <span class="font-semibold text-slot-blocked-fg">Walk-In Blocked</span>
                            <button type="button" data-unblock="${slot.id}" class="font-bold text-rally-forest hover:underline cursor-pointer">Unblock</button>
                        </div>
                    `;
                }
                if (slot.status === 'booked') {
                    return `
                        <div class="rounded-xl border border-rally-court/35 bg-rally-court-soft/60 px-3 py-2.5 text-xs">
                            <div class="flex items-center justify-between gap-2">
                                <span class="font-bold text-rally-forest truncate">${escapeHtml(slot.booking.user)}</span>
                                <span class="shrink-0 rounded-full px-2 py-0.5 text-[10px] font-bold ${slot.booking.checkedIn ? 'bg-slot-checked-bg text-slot-checked-fg' : 'bg-white text-rally-court'}">
                                    ${slot.booking.checkedIn ? 'Checked In' : 'Confirmed'}
                                </span>
                            </div>
                            <div class="mt-1 flex items-center justify-between text-[11px] text-rally-muted">
                                <span class="font-mono">${escapeHtml(slot.booking.code)}</span>
                                ${slot.waitlist.length > 0 ? `<span class="font-bold text-slot-waitlist-fg">${slot.waitlist.length} queued</span>` : ''}
                            </div>
                        </div>
                    `;
                }
                if (slot.waitlist.length > 0) {
                    return `
                        <button type="button" data-promote="${slot.id}" class="flex min-h-11 w-full items-center justify-between rounded-xl border border-rally-forest bg-rally-lime px-3 py-2 text-left text-xs font-bold text-rally-forest cursor-pointer">
                            <span>Promote #1 ${escapeHtml(slot.waitlist[0].user)}</span>
                            <span class="font-mono">Queue ${slot.waitlist.length}</span>
                        </button>
                    `;
                }
                return `
                    <button type="button" data-block="${slot.id}" class="flex min-h-11 w-full items-center justify-between rounded-xl border border-rally-border bg-rally-subtle px-3 py-2 text-xs font-semibold text-rally-muted transition hover:border-rally-forest hover:text-rally-forest cursor-pointer">
                        <span>Open</span>
                        <span>+ Walk-In</span>
                    </button>
                `;
            };

            return `
                <div class="relative grid min-w-[560px] grid-cols-12 items-center gap-3 border-t border-rally-border py-3 ${isNow ? 'bg-rally-lime/10' : ''}">
                    ${isNow ? '<span class="pointer-events-none absolute inset-x-0 top-1/2 h-0.5 bg-rally-court/50" aria-hidden="true"></span>' : ''}
                    <div class="relative col-span-2 font-mono text-xs font-bold ${isNow ? 'text-rally-court' : 'text-rally-muted'} tabular-nums">
                        ${c1.short}
                        ${isNow ? '<span class="block text-[10px] font-bold uppercase text-rally-court">Now</span>' : ''}
                    </div>
                    <div class="relative col-span-5">${renderCell(c1)}</div>
                    <div class="relative col-span-5">${renderCell(c2)}</div>
                </div>
            `;
        }).join('');

        container.innerHTML = `
            <div class="grid min-w-[560px] grid-cols-12 gap-3 pb-2 text-xs font-bold text-rally-forest">
                <div class="col-span-2">Time</div>
                <div class="col-span-5">Court 1</div>
                <div class="col-span-5">Court 2</div>
            </div>
            ${rows}
        `;
    }

    function render() {
        const list = document.getElementById('owner-agenda-cards');
        const timelineWrap = document.getElementById('owner-timeline-view');
        if (!list) return;

        const slots = courts[activeCourt];
        const bookedCount = slots.filter((s) => s.status === 'booked').length;
        const queueCount = slots.reduce((sum, s) => sum + s.waitlist.length, 0);
        const walkInCount = slots.filter((s) => s.status === 'walk_in_blocked').length;
        const setTxt = (id, v) => { const el = document.getElementById(id); if (el) el.textContent = String(v); };
        setTxt('owner-stat-booked', bookedCount);
        setTxt('owner-stat-queue', queueCount);
        setTxt('owner-stat-walkin', walkInCount);

        list.classList.toggle('hidden', viewMode !== 'grid');
        timelineWrap?.classList.toggle('hidden', viewMode !== 'timeline');

        renderLiveCourtStrip();
        renderNeedsAttention();
        renderTimeline();

        list.innerHTML = slots.map((slot) => {
            if (slot.status === 'available' && slot.waitlist.length > 0) {
                const next = slot.waitlist[0];
                return `
                    <article class="rounded-3xl border-2 border-rally-forest bg-rally-surface p-5 shadow-[var(--shadow-rally-card)]">
                        <div class="flex flex-wrap items-center justify-between gap-2">
                            <span class="font-mono text-base font-bold text-rally-forest tabular-nums">${slot.time}</span>
                            <span class="rounded-full bg-slot-waitlist-bg px-3 py-1 text-xs font-bold text-slot-waitlist-fg">Open · ${slot.waitlist.length} in Waitlist</span>
                        </div>
                        <p class="mt-2 text-sm text-rally-muted">
                            Next in queue: <strong class="font-bold text-rally-charcoal">#1 ${escapeHtml(next.user)}</strong> · <span class="font-mono text-xs">${escapeHtml(next.phone)}</span>
                        </p>
                        <div class="mt-4 flex flex-col gap-2.5 sm:flex-row">
                            <button type="button" data-promote="${slot.id}" class="min-h-12 flex-1 rounded-xl bg-rally-lime px-4 text-sm font-bold text-rally-forest transition hover:bg-rally-lime-hover cursor-pointer">
                                Promote Next in Queue (#1 · ${escapeHtml(next.user)})
                            </button>
                            <button type="button" data-block="${slot.id}" class="min-h-12 rounded-xl border border-rally-border bg-rally-subtle px-4 text-xs font-semibold text-rally-charcoal hover:bg-rally-border/50 cursor-pointer">
                                1-Tap Walk-In
                            </button>
                        </div>
                    </article>
                `;
            }

            if (slot.status === 'available') {
                return `
                    <article class="flex flex-col justify-between gap-3 rounded-3xl border border-rally-border bg-rally-surface p-5 sm:flex-row sm:items-center">
                        <div>
                            <span class="font-mono text-base font-bold text-rally-forest tabular-nums">${slot.time}</span>
                            <div class="mt-1">
                                <span class="rounded-full bg-slot-available-bg px-2.5 py-0.5 text-xs font-semibold text-rally-court">Available Open Slot</span>
                            </div>
                        </div>
                        <button type="button" data-block="${slot.id}" class="min-h-12 rounded-xl bg-rally-forest px-5 text-sm font-bold text-rally-on-dark transition hover:bg-rally-forest-deep cursor-pointer">
                            1-Tap Quick Block (Walk-In)
                        </button>
                    </article>
                `;
            }

            if (slot.status === 'walk_in_blocked') {
                return `
                    <article class="flex flex-col justify-between gap-3 rounded-3xl border border-dashed border-rally-muted/45 bg-slot-blocked-bg p-5 sm:flex-row sm:items-center">
                        <div>
                            <div class="flex items-center gap-2.5">
                                <span class="font-mono text-base font-bold text-slot-blocked-fg tabular-nums">${slot.time}</span>
                                <span class="rounded-full bg-white/80 px-2.5 py-0.5 text-xs font-semibold text-slot-blocked-fg">Walk-In Blocked</span>
                            </div>
                            <p class="mt-1 text-xs text-rally-muted">Locked on-site by caretaker desk</p>
                        </div>
                        <button type="button" data-unblock="${slot.id}" class="min-h-11 rounded-xl border border-rally-border bg-rally-surface px-4 text-xs font-bold text-rally-charcoal hover:border-rally-forest cursor-pointer">
                            Unblock Slot
                        </button>
                    </article>
                `;
            }

            return `
                <article class="rounded-3xl border border-rally-border bg-rally-surface p-5 shadow-[var(--shadow-rally-card)]">
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <span class="font-mono text-base font-bold text-rally-forest tabular-nums">${slot.time}</span>
                        <div class="flex items-center gap-2">
                            ${slot.waitlist.length > 0 ? `<span class="rounded-full bg-slot-waitlist-bg px-2.5 py-0.5 font-mono text-xs font-bold text-slot-waitlist-fg">Queue: ${slot.waitlist.length}</span>` : ''}
                            <span class="rounded-full px-2.5 py-0.5 text-xs font-semibold ${slot.booking.checkedIn ? 'bg-slot-checked-bg text-slot-checked-fg' : 'bg-slot-available-bg text-rally-court'}">
                                ${slot.booking.checkedIn ? 'Checked In' : 'Confirmed Online'}
                            </span>
                        </div>
                    </div>
                    <div class="mt-2">
                        <div class="text-sm font-bold text-rally-charcoal">${escapeHtml(slot.booking.user)}</div>
                        <div class="font-mono text-xs text-rally-muted">${escapeHtml(slot.booking.code)} · ${escapeHtml(slot.booking.phone)}</div>
                    </div>
                    <div class="mt-4 flex flex-col gap-2.5 sm:flex-row">
                        ${!slot.booking.checkedIn ? `
                            <button type="button" data-checkin="${slot.id}" class="min-h-11 flex-1 rounded-xl bg-rally-court px-4 text-xs font-bold text-white transition hover:bg-rally-forest cursor-pointer">
                                Check In Player
                            </button>
                        ` : ''}
                        <button type="button" data-noshow="${slot.id}" class="min-h-11 flex-1 rounded-xl border border-slot-danger-fg/30 bg-slot-danger-bg px-4 text-xs font-bold text-slot-danger-fg transition hover:bg-slot-danger-fg hover:text-white cursor-pointer">
                            Mark No-Show / Cancel
                        </button>
                    </div>
                </article>
            `;
        }).join('');
    }

    page.addEventListener('click', (e) => {
        const courtTab = e.target.closest('[data-owner-court-tab]');
        if (courtTab) {
            activeCourt = courtTab.dataset.ownerCourtTab;
            page.querySelectorAll('.owner-court-tab').forEach((b) => {
                const act = b.dataset.ownerCourtTab === activeCourt;
                b.className = act
                    ? 'owner-court-tab min-h-11 rounded-lg bg-rally-forest text-xs font-bold text-rally-lime transition cursor-pointer'
                    : 'owner-court-tab min-h-11 rounded-lg text-xs font-semibold text-rally-muted transition hover:text-rally-forest cursor-pointer';
            });
            render();
            return;
        }

        const viewBtn = e.target.closest('[data-owner-view-mode]');
        if (viewBtn) {
            viewMode = viewBtn.dataset.ownerViewMode;
            page.querySelectorAll('.owner-view-btn').forEach((b) => {
                const act = b.dataset.ownerViewMode === viewMode;
                b.className = act
                    ? 'owner-view-btn min-h-10 rounded-full bg-rally-lime px-4 text-xs font-bold text-rally-forest transition duration-200 cursor-pointer'
                    : 'owner-view-btn min-h-10 rounded-full px-4 text-xs font-semibold text-rally-on-dark-muted transition duration-200 hover:text-rally-on-dark cursor-pointer';
            });
            render();
            return;
        }

        const dateBtn = e.target.closest('[data-owner-date]');
        if (dateBtn) {
            activeDate = dateBtn.dataset.ownerDate;
            page.querySelectorAll('[data-owner-date]').forEach((b) => {
                const act = b === dateBtn;
                b.className = act
                    ? 'owner-date-btn min-h-11 shrink-0 rounded-xl border border-rally-forest bg-rally-lime px-3.5 text-xs font-bold text-rally-forest transition cursor-pointer'
                    : 'owner-date-btn min-h-11 shrink-0 rounded-xl border border-rally-border bg-rally-subtle px-3.5 text-xs font-bold text-rally-charcoal transition hover:border-rally-court cursor-pointer';
            });
            render();
            return;
        }

        const blockBtn = e.target.closest('[data-block]');
        if (blockBtn) {
            const found = findSlotAcrossCourts(blockBtn.dataset.block);
            if (found) {
                found.slot.status = 'walk_in_blocked';
                found.slot.booking = null;
                showToast(`Walk-in block locked for ${found.slot.time}.`);
                render();
            }
            return;
        }

        const unblockBtn = e.target.closest('[data-unblock]');
        if (unblockBtn) {
            const found = findSlotAcrossCourts(unblockBtn.dataset.unblock);
            if (found) {
                found.slot.status = 'available';
                showToast(`Unblocked ${found.slot.time}.`);
                render();
            }
            return;
        }

        const checkInBtn = e.target.closest('[data-checkin]');
        if (checkInBtn) {
            const found = findSlotAcrossCourts(checkInBtn.dataset.checkin);
            if (found && found.slot.booking) {
                found.slot.booking.checkedIn = true;
                showToast(`Checked in ${found.slot.booking.user}.`);
                render();
            }
            return;
        }

        const noShowBtn = e.target.closest('[data-noshow]');
        if (noShowBtn) {
            const found = findSlotAcrossCourts(noShowBtn.dataset.noshow);
            if (found) {
                found.slot.status = 'available';
                found.slot.booking = null;
                showToast(found.slot.waitlist.length > 0 ? 'Slot released — tap Promote Next in Queue!' : `Marked No-Show for ${found.slot.time}.`);
                render();
            }
            return;
        }

        const promoteBtn = e.target.closest('[data-promote]');
        if (promoteBtn) {
            const found = findSlotAcrossCourts(promoteBtn.dataset.promote);
            if (found && found.slot.waitlist.length > 0) {
                const next = found.slot.waitlist.shift();
                found.slot.status = 'booked';
                found.slot.booking = { code: next.code, user: next.user, phone: next.phone, checkedIn: false };
                showToast(`Promoted #1 ${next.user} to Confirmed!`);
                render();
            }
        }
    });

    render();
}

function initOwnerCheckIn() {
    const page = document.querySelector('[data-page="owner-checkin"]');
    if (!page) return;

    const sampleBookings = {
        'CP-20261129-M3K1': { user: 'Ana Santos', court: 'Court 1', time: '05:00 PM – 06:00 PM' },
        'CP-20261129-X8F2': { user: 'Camille Mendoza', court: 'Court 2', time: '07:00 PM – 08:00 PM' },
        'CP-20261129-R8P2': { user: 'Diego Navarro', court: 'Court 1', time: '07:00 PM – 08:00 PM' },
    };

    const checkedCodes = new Set(['CP-20261129-R8P2']);
    const resultBox = document.getElementById('checkin-result-box');
    const recentList = document.getElementById('recent-checkins-list');

    function verifyCode(raw) {
        const code = raw.trim().toUpperCase();
        const found = sampleBookings[code];
        if (!resultBox) return;

        resultBox.classList.remove('hidden');
        if (found && checkedCodes.has(code)) {
            resultBox.className = 'mt-5 rounded-2xl border border-slot-checked-fg/30 bg-slot-checked-bg p-4';
            resultBox.innerHTML = `
                <div class="text-xs font-bold text-slot-checked-fg">Already Checked In</div>
                <div class="mt-1 text-sm font-bold text-rally-forest">${escapeHtml(found.user)}</div>
                <div class="font-mono text-xs text-rally-muted">${escapeHtml(code)} · ${escapeHtml(found.court)} · ${escapeHtml(found.time)}</div>
            `;
            showToast(`${found.user} is already checked in.`);
            return;
        }

        if (found) {
            checkedCodes.add(code);
            resultBox.className = 'mt-5 rounded-2xl border border-slot-available-border bg-slot-available-bg p-4';
            resultBox.innerHTML = `
                <div class="text-xs font-bold text-rally-court">Verified · Marked Checked In</div>
                <div class="mt-1 text-sm font-bold text-rally-forest">${escapeHtml(found.user)}</div>
                <div class="font-mono text-xs text-rally-muted">${escapeHtml(code)} · ${escapeHtml(found.court)} · ${escapeHtml(found.time)}</div>
            `;
            recentList?.insertAdjacentHTML('afterbegin', `
                <li data-checked-code="${escapeHtml(code)}" class="flex items-center justify-between rounded-xl border border-rally-border bg-rally-subtle px-3 py-2.5">
                    <div>
                        <span class="font-semibold text-rally-charcoal">${escapeHtml(found.user)}</span>
                        <span class="ml-1.5 font-mono text-rally-muted">${escapeHtml(code)}</span>
                    </div>
                    <span class="rounded-full bg-slot-checked-bg px-2.5 py-0.5 text-xs font-semibold text-slot-checked-fg">${escapeHtml(found.court)}</span>
                </li>
            `);
            showToast(`Checked in ${found.user}!`);
        } else {
            resultBox.className = 'mt-5 rounded-2xl border border-slot-danger-fg/30 bg-slot-danger-bg p-4';
            resultBox.innerHTML = `
                <div class="text-xs font-bold text-slot-danger-fg">Code Not Found</div>
                <p class="mt-1 text-xs text-slot-danger-fg/90">No active reservation matched <span class="font-mono font-bold">${escapeHtml(code)}</span> at Ormoc Pickleball Hub today.</p>
            `;
        }
    }

    document.getElementById('manual-checkin-form')?.addEventListener('submit', (e) => {
        e.preventDefault();
        const input = document.getElementById('checkin-code-input');
        if (input?.value) verifyCode(input.value);
    });

    document.getElementById('simulate-qr-scan-btn')?.addEventListener('click', () => {
        const input = document.getElementById('checkin-code-input');
        if (input) input.value = 'CP-20261129-M3K1';
        verifyCode('CP-20261129-M3K1');
    });
}

function initOwnerSettings() {
    document.getElementById('owner-settings-form')?.addEventListener('submit', (e) => {
        e.preventDefault();
        showToast('Venue settings updated (frontend preview — persisted in Phase D).');
    });
}

function initAdminPages() {
    const dash = document.querySelector('[data-page="admin-dashboard"]');
    if (dash) {
        const venueSel = document.getElementById('admin-filter-venue');
        const statusSel = document.getElementById('admin-filter-status');
        const rows = [...dash.querySelectorAll('[data-admin-row]')];
        const emptyRow = document.getElementById('admin-empty-row');
        const dockBtns = [...dash.querySelectorAll('[data-admin-dock-status]')];

        function syncDock(status) {
            dockBtns.forEach((btn) => {
                const isAct = btn.dataset.adminDockStatus === status;
                btn.className = isAct
                    ? 'admin-dock-btn min-h-10 rounded-full bg-rally-lime px-3.5 text-xs font-bold text-rally-forest transition duration-200 cursor-pointer'
                    : 'admin-dock-btn min-h-10 rounded-full px-3.5 text-xs font-semibold text-rally-on-dark-muted transition duration-200 hover:text-rally-on-dark cursor-pointer';
            });
        }

        function applyFilters() {
            const v = venueSel?.value || 'all';
            const s = statusSel?.value || 'all';
            let visible = 0;

            rows.forEach((row) => {
                const okVenue = v === 'all' || row.dataset.venue === v;
                const okStatus = s === 'all' || row.dataset.status === s;
                const show = okVenue && okStatus;
                row.classList.toggle('hidden', !show);
                if (show) visible += 1;
            });

            emptyRow?.classList.toggle('hidden', visible > 0);
            syncDock(s);
        }

        venueSel?.addEventListener('change', applyFilters);
        statusSel?.addEventListener('change', applyFilters);
        dockBtns.forEach((btn) => {
            btn.addEventListener('click', () => {
                if (statusSel) statusSel.value = btn.dataset.adminDockStatus;
                applyFilters();
            });
        });
    }

    const venuesPage = document.querySelector('[data-page="admin-venues"]');
    if (venuesPage) {
        const modal = document.getElementById('onboard-venue-modal');
        document.getElementById('open-onboard-venue-btn')?.addEventListener('click', () => openModal(modal));
        venuesPage.querySelectorAll('[data-close-onboard-modal]').forEach((btn) => {
            btn.addEventListener('click', () => closeModal(modal));
        });

        document.getElementById('onboard-venue-form')?.addEventListener('submit', (e) => {
            e.preventDefault();
            const form = e.currentTarget;
            const name = document.getElementById('new-venue-name')?.value.trim();
            const address = document.getElementById('new-venue-address')?.value.trim();
            const environment = document.getElementById('new-venue-environment')?.value || 'Indoor';
            const cap = document.getElementById('new-venue-cap')?.value;
            const owner = document.getElementById('new-venue-owner')?.value.trim();
            const list = document.getElementById('admin-venues-list');

            if (list && name) {
                list.insertAdjacentHTML('beforeend', `
                    <article class="rounded-3xl border-2 border-rally-court bg-rally-surface p-6 shadow-[var(--shadow-rally-card)]">
                        <div class="flex items-start justify-between gap-4">
                            <div>
                                <div class="flex flex-wrap items-center gap-2">
                                    <h2 class="text-xl font-bold tracking-tight text-rally-forest">${escapeHtml(name)}</h2>
                                    <span class="rounded-full bg-rally-lime px-2.5 py-0.5 text-xs font-bold text-rally-forest">Preview Added</span>
                                </div>
                                <p class="mt-1 text-xs text-rally-muted">${escapeHtml(address)} · Pickleball (${escapeHtml(environment)})</p>
                            </div>
                        </div>
                        <div class="mt-4 grid grid-cols-1 gap-3 rounded-2xl border border-rally-border bg-rally-subtle p-4 text-xs sm:grid-cols-3">
                            <div><div class="text-rally-muted">Operating Hours</div><div class="mt-0.5 font-mono font-bold">06:00 AM – 10:00 PM</div></div>
                            <div><div class="text-rally-muted">Daily Player Cap</div><div class="mt-0.5 font-mono font-bold text-rally-forest">${escapeHtml(cap)} hrs / day</div></div>
                            <div><div class="text-rally-muted">Assigned Owner</div><div class="mt-0.5 truncate font-semibold">${escapeHtml(owner)}</div></div>
                        </div>
                        <div class="rally-divider my-5" aria-hidden="true"></div>
                        <div>
                            <h3 class="text-xs font-bold text-rally-forest">Configured Courts (1)</h3>
                            <ul class="mt-2.5 divide-y divide-rally-border rounded-2xl border border-rally-border">
                                <li class="flex items-center justify-between px-4 py-3 text-xs">
                                    <div>
                                        <span class="font-bold text-rally-charcoal">Court 1</span>
                                        <span class="ml-2 text-rally-muted">Pickleball · ${escapeHtml(environment)}</span>
                                    </div>
                                    <span class="rounded-full bg-slot-available-bg px-2.5 py-1 text-xs font-semibold text-rally-court">Active</span>
                                </li>
                            </ul>
                        </div>
                    </article>
                `);
            }
            form.reset();
            closeModal(modal);
            showToast(`${name} added to partner venues (frontend preview).`);
        });
    }
}

export function initRallyUi() {
    initModalDismiss();
    initMobileNav();
    initVenueDirectory();
    initVenueBooking();
    initBookingPass();
    initOpenPlay();
    initStaffLogin();
    initOwnerAgenda();
    initOwnerCheckIn();
    initOwnerSettings();
    initAdminPages();
}
