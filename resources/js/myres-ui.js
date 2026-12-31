const prefersReducedMotion = () =>
    window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;

const OVERLAY_CLOSE_MS = 220;

/* =====================================================================
   Top-Left SweetAlert-Style Notification Stack + Web Audio Sound Chimes
===================================================================== */
let audioCtx = null;

function readMigratedStorage(newKey, oldKey) {
    try {
        const current = localStorage.getItem(newKey);
        if (current !== null) return current;
        const legacy = localStorage.getItem(oldKey);
        if (legacy !== null) {
            localStorage.setItem(newKey, legacy);
            localStorage.removeItem(oldKey);
        }
        return legacy;
    } catch {
        return null;
    }
}

function migrateLegacyStorageKeys() {
    readMigratedStorage('myres-sound-muted', 'rally-sound-muted');
    readMigratedStorage('myres-theme-preset', 'rally-theme-preset');
    readMigratedStorage('myres-theme', 'rally-theme');
}

function isSoundMuted() {
    return readMigratedStorage('myres-sound-muted', 'rally-sound-muted') === '1';
}

function setSoundMuted(muted) {
    try {
        localStorage.setItem('myres-sound-muted', muted ? '1' : '0');
    } catch {
        // Ignore restricted storage
    }
}

function getAudioContext() {
    const AudioCtor = window.AudioContext || window.webkitAudioContext;
    if (!AudioCtor) return null;
    if (!audioCtx) {
        audioCtx = new AudioCtor();
    }
    if (audioCtx.state === 'suspended') {
        audioCtx.resume().catch(() => {});
    }
    return audioCtx;
}

function playNotificationSound(type = 'success') {
    if (isSoundMuted()) return;

    try {
        const ctx = getAudioContext();
        if (!ctx) return;

        const now = ctx.currentTime + 0.015;
        const notes =
            type === 'welcome'
                ? [
                      { freq: 523.25, offset: 0.0, dur: 0.24, gain: 0.09, wave: 'triangle' },
                      { freq: 659.25, offset: 0.08, dur: 0.26, gain: 0.09, wave: 'triangle' },
                      { freq: 783.99, offset: 0.16, dur: 0.34, gain: 0.1, wave: 'sine' },
                      { freq: 1046.5, offset: 0.24, dur: 0.45, gain: 0.08, wave: 'sine' },
                  ]
                : type === 'error'
                  ? [
                        { freq: 330.0, offset: 0.0, dur: 0.16, gain: 0.09, wave: 'triangle' },
                        { freq: 246.94, offset: 0.13, dur: 0.28, gain: 0.09, wave: 'sine' },
                    ]
                  : type === 'warning'
                    ? [
                          { freq: 440.0, offset: 0.0, dur: 0.14, gain: 0.08, wave: 'triangle' },
                          { freq: 392.0, offset: 0.12, dur: 0.24, gain: 0.08, wave: 'sine' },
                      ]
                    : type === 'info'
                      ? [
                            { freq: 659.25, offset: 0.0, dur: 0.24, gain: 0.08, wave: 'sine' },
                            { freq: 880.0, offset: 0.09, dur: 0.3, gain: 0.06, wave: 'triangle' },
                        ]
                      : [
                            // Default crisp success chime
                            { freq: 587.33, offset: 0.0, dur: 0.2, gain: 0.085, wave: 'triangle' },
                            { freq: 880.0, offset: 0.085, dur: 0.34, gain: 0.09, wave: 'sine' },
                        ];

        notes.forEach((n) => {
            const osc = ctx.createOscillator();
            const gainNode = ctx.createGain();
            osc.type = n.wave;
            osc.frequency.setValueAtTime(n.freq, now + n.offset);

            gainNode.gain.setValueAtTime(0.0001, now + n.offset);
            gainNode.gain.exponentialRampToValueAtTime(n.gain, now + n.offset + 0.018);
            gainNode.gain.exponentialRampToValueAtTime(0.0001, now + n.offset + n.dur);

            osc.connect(gainNode);
            gainNode.connect(ctx.destination);
            osc.start(now + n.offset);
            osc.stop(now + n.offset + n.dur + 0.02);
        });
    } catch {
        // Gracefully ignore if browser blocks autoplay before gesture
    }
}

function inferNotificationMeta(message, explicitType = null, explicitTitle = null) {
    const text = String(message || '').trim();
    const lower = text.toLowerCase();

    let type = explicitType;
    if (!type) {
        if (/\b(failed|invalid|error|unable|cannot|denied|blocked|duplicate|paused|no longer|max \d+)\b/.test(lower)) {
            type = 'error';
        } else if (/\b(suspended|rejected|declined|cancelled|canceled|removed|deleted|no-show|disapproved)\b/.test(lower)) {
            type = 'warning';
        } else if (/\b(welcome back|logged in|signed in)\b/.test(lower)) {
            type = 'welcome';
        } else if (/\b(copied|signed out|checking)\b/.test(lower)) {
            type = 'info';
        } else {
            type = 'success';
        }
    }

    let title = explicitTitle;
    if (!title) {
        if (type === 'welcome') title = 'Welcome Back';
        else if (type === 'error') title = 'Action Needed';
        else if (type === 'warning') title = 'Updated Status';
        else if (type === 'info') title = 'Notification';
        else if (/\b(onboarded|created|added|assigned)\b/.test(lower)) title = 'Added Successfully';
        else if (/\b(updated|saved|moved|extended|recorded)\b/.test(lower)) title = 'Changes Saved';
        else if (/\b(approved|confirmed|promoted|checked in|reactivated)\b/.test(lower)) title = 'Confirmed';
        else title = 'Success';
    }

    return { type, title, message: text };
}

function buildSwalIconMarkup(type) {
    if (type === 'error') {
        return {
            ringClass: 'bg-[#F43F5E]/18 text-[#FDA4AF]',
            barClass: 'bg-gradient-to-r from-[#E11D48] to-[#FDA4AF]',
            svg: '<svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round"><path d="M15 9l-6 6M9 9l6 6"/></svg>',
        };
    }
    if (type === 'warning') {
        return {
            ringClass: 'bg-[#F59E0B]/18 text-[#FCD34D]',
            barClass: 'bg-gradient-to-r from-[#D97706] to-[#FCD34D]',
            svg: '<svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round"><path d="M12 8v5"/><circle cx="12" cy="16.5" r="1" fill="currentColor" stroke="none"/></svg>',
        };
    }
    if (type === 'info') {
        return {
            ringClass: 'bg-[#9B5699]/24 text-[#E2BBE6]',
            barClass: 'bg-gradient-to-r from-[#7E3F7D] to-[#E2BBE6]',
            svg: '<svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><path d="M18 8a6 6 0 0 0-12 0c0 7-3 9-3 9h18s-3-2-3-9"/><path d="M13.73 21a2 2 0 0 1-3.46 0"/></svg>',
        };
    }
    // success or welcome
    return {
        ringClass: type === 'welcome' ? 'bg-[#9B5699]/28 text-[#E2BBE6]' : 'bg-[#10B981]/20 text-[#6EE7B7]',
        barClass:
            type === 'welcome'
                ? 'bg-gradient-to-r from-[#7E3F7D] via-[#B872B7] to-[#E8C7EC]'
                : 'bg-gradient-to-r from-[#10B981] to-[#6EE7B7]',
        svg: '<svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.6" stroke-linecap="round" stroke-linejoin="round"><path class="myres-swal-check" d="M5 13l4.5 4.5L19 7.5"/></svg>',
    };
}

function showToast(payload, options = {}) {
    const stack = document.getElementById('myres-toast-stack');
    if (!stack) return;

    const raw = typeof payload === 'string' ? { message: payload, ...options } : { ...(payload || {}), ...options };
    const { type, title, message } = inferNotificationMeta(raw.message, raw.type, raw.title);
    if (!message) return;

    const duration = Number(raw.duration) || (type === 'welcome' ? 5200 : 4400);
    const visual = buildSwalIconMarkup(type);

    // Keep max 4 stacked alerts visible
    while (stack.children.length >= 4) {
        stack.firstElementChild?.remove();
    }

    const card = document.createElement('div');
    card.className = 'myres-swal-toast px-4 py-3.5';
    card.style.setProperty('--toast-duration', `${duration}ms`);
    card.setAttribute('role', type === 'error' ? 'alert' : 'status');

    const mutedNow = isSoundMuted();
    card.innerHTML = `
        <div class="flex items-start gap-3">
            <span class="myres-swal-icon-ring ${visual.ringClass}" aria-hidden="true">${visual.svg}</span>
            <div class="min-w-0 flex-1 pt-0.5">
                <div class="flex items-center justify-between gap-2">
                    <p class="font-display text-xs font-bold tracking-wide text-[#FAF4FC] uppercase"></p>
                    <div class="flex shrink-0 items-center gap-1">
                        <button type="button" data-toast-mute class="inline-flex h-7 w-7 cursor-pointer items-center justify-center rounded-lg text-[#CBB6D1] transition hover:bg-white/10 hover:text-white" title="${mutedNow ? 'Unmute notification sound' : 'Mute notification sound'}" aria-label="${mutedNow ? 'Unmute notification sound' : 'Mute notification sound'}">
                            <svg class="h-3.5 w-3.5" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round">
                                ${mutedNow ? '<path d="M9 5 5.5 8H3v4h2.5L9 15V5Z"/><path d="m14 8 4 4m0-4-4 4"/>' : '<path d="M9 5 5.5 8H3v4h2.5L9 15V5Z"/><path d="M13 7.5a4 4 0 0 1 0 5M15.5 5a7.5 7.5 0 0 1 0 10"/>'}
                            </svg>
                        </button>
                        <button type="button" data-toast-close class="inline-flex h-7 w-7 cursor-pointer items-center justify-center rounded-lg text-[#CBB6D1] transition hover:bg-white/10 hover:text-white" aria-label="Dismiss notification">
                            <svg class="h-3.5 w-3.5" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><path d="M6 6l8 8M14 6l-8 8"/></svg>
                        </button>
                    </div>
                </div>
                <p data-toast-body class="mt-0.5 text-xs leading-relaxed text-[#E7D8EC]"></p>
            </div>
        </div>
        <div class="myres-swal-progress ${visual.barClass}" aria-hidden="true"></div>
    `;

    card.querySelector('p.font-display').textContent = title;
    card.querySelector('[data-toast-body]').textContent = message;

    stack.appendChild(card);
    playNotificationSound(type);

    requestAnimationFrame(() => {
        card.dataset.open = 'true';
    });

    let remaining = duration;
    let startTime = Date.now();
    let timer = null;

    const dismiss = () => {
        if (card.dataset.leaving === 'true') return;
        clearTimeout(timer);
        card.dataset.leaving = 'true';
        window.setTimeout(() => card.remove(), prefersReducedMotion() ? 60 : 250);
    };

    const startTimer = () => {
        startTime = Date.now();
        timer = window.setTimeout(dismiss, remaining);
    };

    card.addEventListener('mouseenter', () => {
        clearTimeout(timer);
        remaining = Math.max(400, remaining - (Date.now() - startTime));
    });

    card.addEventListener('mouseleave', () => {
        if (card.dataset.leaving !== 'true') {
            startTimer();
        }
    });

    card.querySelector('[data-toast-close]')?.addEventListener('click', dismiss);
    card.querySelector('[data-toast-mute]')?.addEventListener('click', (e) => {
        const nextMuted = !isSoundMuted();
        setSoundMuted(nextMuted);
        const btn = e.currentTarget;
        btn.title = nextMuted ? 'Unmute notification sound' : 'Mute notification sound';
        btn.setAttribute('aria-label', btn.title);
        btn.innerHTML = `<svg class="h-3.5 w-3.5" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round">${
            nextMuted
                ? '<path d="M9 5 5.5 8H3v4h2.5L9 15V5Z"/><path d="m14 8 4 4m0-4-4 4"/>'
                : '<path d="M9 5 5.5 8H3v4h2.5L9 15V5Z"/><path d="M13 7.5a4 4 0 0 1 0 5M15.5 5a7.5 7.5 0 0 1 0 10"/>'
        }</svg>`;
        if (!nextMuted) playNotificationSound('info');
    });

    startTimer();
}

function openOverlay(el) {
    if (!el) return;
    clearTimeout(el._myresCloseTimer);
    el.classList.remove('hidden');
    el.classList.add('flex');
    el.setAttribute('aria-hidden', 'false');
    document.body.classList.add('overflow-hidden');

    requestAnimationFrame(() => {
        el.dataset.open = 'true';
    });
}

function closeOverlay(el) {
    if (!el || el.classList.contains('hidden')) return;
    el.dataset.open = 'false';
    el.setAttribute('aria-hidden', 'true');
    document.body.classList.remove('overflow-hidden');

    const delay = prefersReducedMotion() ? 40 : OVERLAY_CLOSE_MS;
    clearTimeout(el._myresCloseTimer);
    el._myresCloseTimer = setTimeout(() => {
        if (el.dataset.open !== 'true') {
            el.classList.add('hidden');
            el.classList.remove('flex');
        }
    }, delay);
}

function closeMobileNav() {
    const btn = document.querySelector('[data-mobile-nav-toggle]');
    const nav = document.getElementById('public-mobile-nav');
    if (!nav) return;
    closeOverlay(nav);
    btn?.setAttribute('aria-expanded', 'false');
}

function closeStaffNav() {
    const btn = document.querySelector('[data-staff-nav-toggle]');
    const nav = document.getElementById('staff-mobile-nav');
    if (!nav) return;
    closeOverlay(nav);
    btn?.setAttribute('aria-expanded', 'false');
}

function initModalDismiss() {
    document.addEventListener('click', (e) => {
        if (e.target.matches('[data-modal-backdrop]')) {
            closeOverlay(e.target);
        }
        if (e.target.matches('[data-staff-nav-backdrop]')) {
            closeStaffNav();
        }
        if (e.target.matches('[data-theme-drawer-backdrop]')) {
            closeThemeDrawer();
        }
    });

    document.addEventListener('keydown', (e) => {
        if (e.key !== 'Escape') return;
        document.querySelectorAll('[data-modal-backdrop]:not(.hidden)').forEach((modal) => {
            closeOverlay(modal);
        });
        const publicNav = document.getElementById('public-mobile-nav');
        if (publicNav && !publicNav.classList.contains('hidden')) {
            closeMobileNav();
        }
        const staffNav = document.getElementById('staff-mobile-nav');
        if (staffNav && !staffNav.classList.contains('hidden')) {
            closeStaffNav();
        }
        const themeDrawer = document.getElementById('myres-theme-drawer');
        if (themeDrawer && !themeDrawer.classList.contains('hidden')) {
            closeThemeDrawer();
        }
    });
}

function initMobileNav() {
    const btn = document.querySelector('[data-mobile-nav-toggle]');
    const closeBtn = document.querySelector('[data-mobile-nav-close]');
    const nav = document.getElementById('public-mobile-nav');
    if (btn && nav) {
        btn.addEventListener('click', () => {
            const isOpen = nav.dataset.open === 'true' && !nav.classList.contains('hidden');
            if (isOpen) {
                closeMobileNav();
            } else {
                openOverlay(nav);
                btn.setAttribute('aria-expanded', 'true');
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
            const isOpen = staffNav.dataset.open === 'true' && !staffNav.classList.contains('hidden');
            if (isOpen) {
                closeStaffNav();
            } else {
                openOverlay(staffNav);
                staffBtn.setAttribute('aria-expanded', 'true');
            }
        });

        staffCloseBtn?.addEventListener('click', closeStaffNav);
        staffNav.querySelectorAll('[data-staff-nav-link]').forEach((link) => {
            link.addEventListener('click', closeStaffNav);
        });
    }
}

function initLivewireToastBridge() {
    // Unlock Web Audio cleanly on first pointer/keyboard interaction
    const unlockAudio = () => {
        getAudioContext();
        window.removeEventListener('pointerdown', unlockAudio);
        window.removeEventListener('keydown', unlockAudio);
    };
    window.addEventListener('pointerdown', unlockAudio, { passive: true });
    window.addEventListener('keydown', unlockAudio, { passive: true });

    // Show any session-flashed SweetAlert (e.g., "Successfully Logged In — Welcome back!")
    const stack = document.getElementById('myres-toast-stack');
    if (stack?.dataset.initialAlert) {
        try {
            const parsed = JSON.parse(stack.dataset.initialAlert);
            if (parsed && typeof parsed.message === 'string' && parsed.message.trim() !== '') {
                window.setTimeout(() => showToast(parsed), 180);
            }
        } catch {
            // Ignore malformed JSON
        }
        delete stack.dataset.initialAlert;
    }

    window.addEventListener('myres-toast', (event) => {
        const detail = Array.isArray(event?.detail) ? event.detail[0] : event?.detail;
        if (detail && typeof detail.message === 'string' && detail.message.trim() !== '') {
            showToast(detail);
        }
    });
}

/* =====================================================================
   Topbar Smooth Scroll + Sliding Active Indicator + Scroll-Spy
===================================================================== */
function getStickyHeaderOffset() {
    const header = document.querySelector('header.sticky');
    return header ? header.getBoundingClientRect().height + 16 : 84;
}

function scrollToTargetElement(target, { pulse = false } = {}) {
    if (!target) return;
    const offset = getStickyHeaderOffset();
    const targetTop = Math.max(0, window.scrollY + target.getBoundingClientRect().top - offset);

    window.scrollTo({
        top: targetTop,
        behavior: prefersReducedMotion() ? 'auto' : 'smooth',
    });

    if (pulse && !prefersReducedMotion()) {
        const pulseSurface = target.querySelector('[data-anchor-surface]') || target;
        pulseSurface.classList.remove('myres-anchor-arrived');
        void pulseSurface.offsetWidth;
        pulseSurface.classList.add('myres-anchor-arrived');
    }
}

function initTopbarNavigation() {
    const navTrack = document.querySelector('[data-nav-track]');
    const indicator = navTrack?.querySelector('[data-nav-indicator]');
    const navLinks = Array.from(document.querySelectorAll('[data-nav-section]'));
    const mobileLinks = Array.from(document.querySelectorAll('[data-mobile-nav-section]'));

    let manualLockUntil = 0;
    let currentSection = null;

    function moveIndicatorTo(link) {
        if (!navTrack || !indicator || !link) return;
        const trackRect = navTrack.getBoundingClientRect();
        const linkRect = link.getBoundingClientRect();
        if (linkRect.width === 0) return;

        indicator.style.setProperty('--indicator-x', `${linkRect.left - trackRect.left}px`);
        indicator.style.setProperty('--indicator-w', `${linkRect.width}px`);
        indicator.dataset.ready = 'true';
    }

    function setActiveSection(sectionId) {
        if (!sectionId || currentSection === sectionId) {
            const existing = navLinks.find((el) => el.dataset.navSection === sectionId);
            if (existing) moveIndicatorTo(existing);
            return;
        }
        currentSection = sectionId;

        navLinks.forEach((link) => {
            const active = link.dataset.navSection === sectionId;
            link.setAttribute('aria-current', active ? 'location' : 'false');
            link.classList.toggle('text-white', active);
            link.classList.toggle('font-bold', active);
            link.classList.toggle('text-myres-on-dark-muted', !active);
            link.classList.toggle('hover:text-myres-on-dark', !active);
            if (active) {
                moveIndicatorTo(link);
            }
        });

        mobileLinks.forEach((link) => {
            const active = link.dataset.mobileNavSection === sectionId;
            link.classList.toggle('text-myres-accent-light', active);
            link.classList.toggle('text-myres-on-dark', !active);
        });
    }

    // Smooth-scroll handler for any same-page anchor links
    document.addEventListener('click', (e) => {
        const anchor = e.target.closest('a[href*="#"]');
        if (!anchor) return;
        if (e.metaKey || e.ctrlKey || e.shiftKey || e.altKey) return;

        let url;
        try {
            url = new URL(anchor.href, window.location.origin);
        } catch {
            return;
        }

        const samePage =
            url.origin === window.location.origin &&
            url.pathname.replace(/\/+$/, '') === window.location.pathname.replace(/\/+$/, '');

        if (!samePage) return;

        const hash = url.hash;
        if (!hash || hash === '#') {
            e.preventDefault();
            window.scrollTo({ top: 0, behavior: prefersReducedMotion() ? 'auto' : 'smooth' });
            return;
        }

        const id = hash.slice(1);
        const target = document.getElementById(id);
        if (!target) return;

        e.preventDefault();
        closeMobileNav();

        if (id === 'book-a-slot') {
            window.scrollTo({ top: 0, behavior: prefersReducedMotion() ? 'auto' : 'smooth' });
            setActiveSection('book-a-slot');
        } else {
            const isFromTopbar = anchor.hasAttribute('data-nav-section') || anchor.hasAttribute('data-mobile-nav-section');
            scrollToTargetElement(target, { pulse: isFromTopbar });
            const matchedSection =
                id === 'booking-pass' || id === 'for-business-owners' || id === 'book-a-slot'
                    ? id
                    : 'book-a-slot';
            setActiveSection(matchedSection);
        }

        manualLockUntil = Date.now() + 750;
        if (window.history && typeof window.history.replaceState === 'function') {
            window.history.replaceState(null, '', id === 'book-a-slot' ? window.location.pathname : `#${id}`);
        }
    });

    // Determine initial active pill on load
    const homeSections = ['book-a-slot', 'booking-pass', 'for-business-owners']
        .map((id) => document.getElementById(id))
        .filter(Boolean);

    if (homeSections.length > 0) {
        const initialHash = window.location.hash.replace('#', '');
        if (initialHash && document.getElementById(initialHash)) {
            const initialTarget = document.getElementById(initialHash);
            const activeId =
                initialHash === 'booking-pass' || initialHash === 'for-business-owners'
                    ? initialHash
                    : 'book-a-slot';
            setActiveSection(activeId);
            requestAnimationFrame(() => {
                scrollToTargetElement(initialTarget, { pulse: false });
            });
        } else {
            setActiveSection('book-a-slot');
        }

        // Scroll-spy for home landing page sections
        let rafPending = false;
        const evaluateScrollSpy = () => {
            rafPending = false;
            if (Date.now() < manualLockUntil) return;

            const pivotY = getStickyHeaderOffset() + window.innerHeight * 0.28;
            let activeId = 'book-a-slot';

            for (const sec of homeSections) {
                const rect = sec.getBoundingClientRect();
                if (rect.top <= pivotY) {
                    activeId = sec.id;
                }
            }

            // If scrolled to the very bottom, activate the final section
            if (window.innerHeight + window.scrollY >= document.documentElement.scrollHeight - 24) {
                activeId = homeSections[homeSections.length - 1].id;
            }

            setActiveSection(activeId);
        };

        window.addEventListener(
            'scroll',
            () => {
                if (!rafPending) {
                    rafPending = true;
                    requestAnimationFrame(evaluateScrollSpy);
                }
            },
            { passive: true },
        );
    } else {
        // Non-home public pages: position indicator on server-marked active link
        const activeLink = navLinks.find((link) => link.dataset.navActive === 'true');
        if (activeLink) {
            moveIndicatorTo(activeLink);
        }
    }

    // Re-measure sliding indicator on resize and font load
    const remeasure = () => {
        const active =
            navLinks.find((l) => l.dataset.navSection === currentSection) ||
            navLinks.find((l) => l.dataset.navActive === 'true');
        if (active) moveIndicatorTo(active);
    };

    window.addEventListener('resize', remeasure, { passive: true });
    window.addEventListener('orientationchange', () => {
        window.setTimeout(remeasure, 120);
    }, { passive: true });
    if (document.fonts && document.fonts.ready) {
        document.fonts.ready.then(remeasure);
    }
}

/* =====================================================================
   Progressive Bidirectional Scroll Reveal (In & Out on Scroll)
   Content stays visible by default when JS is absent or reduced motion is on.
===================================================================== */
let revealObserver = null;
const observedRevealNodes = new WeakSet();
let livewireRevealHooksRegistered = false;

function observeRevealElements(root = document) {
    // Auto-stagger children inside any [data-stagger] container
    const staggerContainers = Array.from(root.querySelectorAll('[data-stagger]'));
    if (root instanceof Element && root.matches('[data-stagger]')) {
        staggerContainers.unshift(root);
    }

    staggerContainers.forEach((container) => {
        const step = Number(container.dataset.stagger) || 70;
        const variant = container.dataset.staggerVariant || 'scale';
        Array.from(container.children).forEach((child, idx) => {
            if (!child.hasAttribute('data-reveal')) {
                child.setAttribute('data-reveal', '');
            }
            if (!child.hasAttribute('data-reveal-variant')) {
                child.setAttribute('data-reveal-variant', variant);
            }
            child.style.setProperty('--reveal-delay', `${(idx % 6) * step}ms`);
        });
    });

    const targets = Array.from(root.querySelectorAll('[data-reveal]'));
    if (root instanceof Element && root.matches('[data-reveal]')) {
        targets.unshift(root);
    }
    if (targets.length === 0) return;

    if (prefersReducedMotion() || typeof IntersectionObserver === 'undefined') {
        targets.forEach((el) => {
            el.dataset.reveal = 'visible';
        });
        return;
    }

    if (!revealObserver) {
        revealObserver = new IntersectionObserver(
            (entries) => {
                entries.forEach((entry) => {
                    const el = entry.target;
                    if (entry.isIntersecting) {
                        el.dataset.reveal = 'visible';
                    } else {
                        // Directional exit: out-up when scrolled past top, out-down when below viewport
                        el.dataset.reveal = entry.boundingClientRect.top < 0 ? 'out-up' : 'out-down';
                    }
                });
            },
            {
                rootMargin: '0px 0px -2% 0px',
                threshold: 0,
            },
        );
    }

    targets.forEach((el) => {
        const alreadyObserved = observedRevealNodes.has(el);
        if (alreadyObserved && el.dataset.reveal) return;

        const rect = el.getBoundingClientRect();
        if (rect.top < window.innerHeight * 0.96 && rect.bottom > 0) {
            el.dataset.reveal = 'visible';
        } else {
            el.dataset.reveal = rect.top < 0 ? 'out-up' : 'out-down';
        }

        if (!alreadyObserved) {
            observedRevealNodes.add(el);
            revealObserver.observe(el);
        }
    });
}

function registerLivewireRevealHooks() {
    if (livewireRevealHooksRegistered) return;
    if (!window.Livewire || typeof window.Livewire.hook !== 'function') return;

    livewireRevealHooksRegistered = true;

    window.Livewire.hook('morph.updating', ({ el, toEl }) => {
        if (!(el instanceof HTMLElement) || !(toEl instanceof HTMLElement)) return;

        if (el.hasAttribute('data-reveal') && el.dataset.reveal) {
            if (toEl.hasAttribute('data-reveal') && !toEl.dataset.reveal) {
                toEl.dataset.reveal = el.dataset.reveal;
            } else if (el.parentElement?.hasAttribute('data-stagger') && !toEl.hasAttribute('data-reveal')) {
                toEl.dataset.reveal = el.dataset.reveal;
                if (el.dataset.revealVariant && !toEl.hasAttribute('data-reveal-variant')) {
                    toEl.dataset.revealVariant = el.dataset.revealVariant;
                }
                const delay = el.style.getPropertyValue('--reveal-delay');
                if (delay && !toEl.style.getPropertyValue('--reveal-delay')) {
                    toEl.style.setProperty('--reveal-delay', delay);
                }
            }
        }
    });

    window.Livewire.hook('morphed', ({ el }) => {
        observeRevealElements(el instanceof Element ? el : document);
    });
}

function initScrollReveals() {
    if (!prefersReducedMotion()) {
        document.documentElement.classList.add('myres-js');
    }
    observeRevealElements(document);

    // Ensure Livewire-morphed elements and rotated mobile viewports reveal cleanly
    document.addEventListener('livewire:navigated', () => observeRevealElements(document));
    window.addEventListener('orientationchange', () => {
        window.setTimeout(() => observeRevealElements(document), 150);
    }, { passive: true });

    // Livewire's synchronous script typically finishes initializing before deferred Vite modules run
    registerLivewireRevealHooks();
    document.addEventListener('livewire:init', registerLivewireRevealHooks);
    document.addEventListener('livewire:initialized', registerLivewireRevealHooks);
}

/* =====================================================================
   Revenue Calculator — Live Range Track + Smooth Preset Number Morph
===================================================================== */
function syncRangeProgress(input) {
    if (!input) return;
    const min = Number(input.min || 0);
    const max = Number(input.max || 100);
    const val = Number(input.value || 0);
    const pct = max > min ? ((val - min) / (max - min)) * 100 : 0;
    input.style.setProperty('--range-progress', `${Math.max(0, Math.min(100, pct))}%`);
}

function animateCurrencyValue(el, targetValue, prefix = '₱', suffix = '') {
    if (!el) return;
    const prevValue = Number(el.dataset.numValue);

    if (prefersReducedMotion() || Number.isNaN(prevValue) || prevValue === targetValue) {
        el.dataset.numValue = String(targetValue);
        el.textContent = `${prefix}${targetValue.toLocaleString()}${suffix}`;
        return;
    }

    cancelAnimationFrame(el._myresTween);
    const start = performance.now();
    const duration = 260;

    const tick = (now) => {
        const progress = Math.min(1, (now - start) / duration);
        const eased = 1 - Math.pow(1 - progress, 3);
        const current = Math.round(prevValue + (targetValue - prevValue) * eased);
        el.textContent = `${prefix}${current.toLocaleString()}${suffix}`;

        if (progress < 1) {
            el._myresTween = requestAnimationFrame(tick);
        } else {
            el.dataset.numValue = String(targetValue);
            el.textContent = `${prefix}${targetValue.toLocaleString()}${suffix}`;
        }
    };

    el._myresTween = requestAnimationFrame(tick);
}

function updateRevenueCalculator(calc, activePresetId = null, { animate = false } = {}) {
    const rateInput = calc.querySelector('[data-calc-rate]');
    const slotsInput = calc.querySelector('[data-calc-slots]');
    if (!rateInput || !slotsInput) return;

    syncRangeProgress(rateInput);
    syncRangeProgress(slotsInput);

    const rate = Math.max(1, Number(rateInput.value) || 0);
    const slots = Math.max(1, Number(slotsInput.value) || 0);
    const monthlyGross = rate * slots * 4;
    const netProfit = Math.max(0, monthlyGross - 700);
    const breakEven = Math.max(1, Math.ceil(700 / rate));

    const rateOut = calc.querySelector('[data-calc-rate-output]');
    const slotsOut = calc.querySelector('[data-calc-slots-output]');
    const monthlyOut = calc.querySelector('[data-calc-monthly]');
    const netOut = calc.querySelector('[data-calc-net]');
    const breakEvenOut = calc.querySelector('[data-calc-breakeven]');

    if (rateOut) rateOut.textContent = `₱${rate.toLocaleString()}`;
    if (slotsOut) slotsOut.textContent = `${slots} ${slots === 1 ? 'booking' : 'bookings'} / wk`;

    if (animate) {
        animateCurrencyValue(monthlyOut, monthlyGross, '₱');
        animateCurrencyValue(netOut, netProfit, '₱');
    } else {
        if (monthlyOut) {
            monthlyOut.dataset.numValue = String(monthlyGross);
            monthlyOut.textContent = `₱${monthlyGross.toLocaleString()}`;
        }
        if (netOut) {
            netOut.dataset.numValue = String(netProfit);
            netOut.textContent = `₱${netProfit.toLocaleString()}`;
        }
    }

    if (breakEvenOut) {
        breakEvenOut.textContent = `${breakEven} ${breakEven === 1 ? 'booking' : 'bookings'}`;
    }

    const keepBar = calc.querySelector('[data-calc-keep-bar]');
    const keepPctOut = calc.querySelector('[data-calc-keep-pct]');
    const keepPct = monthlyGross > 0 ? Math.max(0, Math.min(100, Math.round((netProfit / monthlyGross) * 100))) : 0;
    if (keepBar) {
        keepBar.style.width = `${keepPct}%`;
    }
    if (keepPctOut) {
        keepPctOut.textContent = `${keepPct}% kept`;
    }

    const activeClasses = ['bg-myres-accent', 'text-white', 'border-myres-accent', 'shadow-xs'];
    const inactiveClasses = [
        'border-myres-border',
        'bg-myres-surface',
        'text-myres-charcoal',
        'hover:border-myres-accent/40',
        'hover:bg-myres-accent-soft/50',
    ];

    calc.querySelectorAll('[data-calc-preset]').forEach((btn) => {
        const isSelected = activePresetId !== null && btn.dataset.calcPreset === activePresetId;
        btn.setAttribute('aria-pressed', isSelected ? 'true' : 'false');
        if (isSelected) {
            btn.classList.remove(...inactiveClasses);
            btn.classList.add(...activeClasses);
        } else {
            btn.classList.remove(...activeClasses);
            btn.classList.add(...inactiveClasses);
        }
    });
}

function initRevenueCalculators() {
    document.querySelectorAll('[data-revenue-calculator]').forEach((calc) => {
        const activeBtn = calc.querySelector('[data-calc-preset][aria-pressed="true"]');
        updateRevenueCalculator(calc, activeBtn?.dataset.calcPreset ?? null, { animate: false });
    });

    document.addEventListener('input', (e) => {
        if (!e.target.matches('[data-calc-rate], [data-calc-slots]')) return;
        const calc = e.target.closest('[data-revenue-calculator]');
        if (!calc) return;
        updateRevenueCalculator(calc, null, { animate: false });
    });

    document.addEventListener('click', (e) => {
        const presetBtn = e.target.closest('[data-calc-preset]');
        if (presetBtn) {
            const calc = presetBtn.closest('[data-revenue-calculator]');
            if (!calc) return;
            const rateInput = calc.querySelector('[data-calc-rate]');
            const slotsInput = calc.querySelector('[data-calc-slots]');
            if (rateInput && presetBtn.dataset.rate) rateInput.value = presetBtn.dataset.rate;
            if (slotsInput && presetBtn.dataset.slots) slotsInput.value = presetBtn.dataset.slots;
            updateRevenueCalculator(calc, presetBtn.dataset.calcPreset, { animate: true });
            return;
        }

        const openTrigger = e.target.closest('[data-trial-modal-open]');
        if (openTrigger) {
            const modal = document.getElementById(openTrigger.dataset.trialModalOpen);
            openOverlay(modal);
            return;
        }

        const closeTrigger = e.target.closest('[data-trial-modal-close]');
        if (closeTrigger) {
            const modal = document.getElementById(closeTrigger.dataset.trialModalClose);
            closeOverlay(modal);
            return;
        }

        const copyTrigger = e.target.closest('[data-copy-text]');
        if (copyTrigger) {
            const value = copyTrigger.dataset.copyText;
            if (value) {
                const onCopied = () => {
                    if (!copyTrigger.dataset.copyOriginalLabel) {
                        copyTrigger.dataset.copyOriginalLabel = (copyTrigger.textContent || 'Copy').trim();
                    }
                    if (copyTrigger._myresCopyTimer) {
                        clearTimeout(copyTrigger._myresCopyTimer);
                    }
                    copyTrigger.textContent = 'Copied!';
                    const customMessage = (copyTrigger.dataset.copyMessage || '').trim();
                    showToast(customMessage || `Copied ${value} to clipboard.`);
                    copyTrigger._myresCopyTimer = setTimeout(() => {
                        copyTrigger.textContent = copyTrigger.dataset.copyOriginalLabel || 'Copy';
                        delete copyTrigger._myresCopyTimer;
                    }, 2200);
                };

                const fallbackCopy = () => {
                    try {
                        const ta = document.createElement('textarea');
                        ta.value = value;
                        ta.setAttribute('readonly', '');
                        ta.style.position = 'fixed';
                        ta.style.opacity = '0';
                        document.body.appendChild(ta);
                        ta.select();
                        const ok = document.execCommand('copy');
                        document.body.removeChild(ta);
                        if (ok) {
                            onCopied();
                        } else {
                            showToast({ type: 'error', title: 'Copy Failed', message: 'Press and hold to copy manually.' });
                        }
                    } catch {
                        showToast({ type: 'error', title: 'Copy Failed', message: 'Press and hold to copy manually.' });
                    }
                };

                if (navigator.clipboard && typeof navigator.clipboard.writeText === 'function') {
                    navigator.clipboard.writeText(value).then(onCopied).catch(fallbackCopy);
                } else {
                    fallbackCopy();
                }
            }
        }
    });
}

function closeThemeDrawer() {
    const drawer = document.getElementById('myres-theme-drawer');
    const trigger = document.querySelector('[data-theme-drawer-open]');
    if (!drawer) return;
    closeOverlay(drawer);
    trigger?.setAttribute('aria-expanded', 'false');
}

async function persistThemePreference(payload) {
    const drawer = document.getElementById('myres-theme-drawer');
    if (!drawer || drawer.dataset.authenticated !== 'true') return false;
    const url = drawer.dataset.saveUrl;
    const csrf = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content');
    if (!url || !csrf) return false;

    try {
        const res = await fetch(url, {
            method: 'POST',
            credentials: 'same-origin',
            headers: {
                'Content-Type': 'application/json',
                Accept: 'application/json',
                'X-CSRF-TOKEN': csrf,
            },
            body: JSON.stringify(payload),
        });
        return res.ok;
    } catch {
        return false;
    }
}

function syncThemeCustomizerUi() {
    const isDark = document.documentElement.classList.contains('dark');
    const currentPreset = document.documentElement.dataset.themePreset || 'plum';

    document.querySelectorAll('[data-theme-mode-choice]').forEach((btn) => {
        const active = (btn.dataset.themeModeChoice === 'dark') === isDark;
        btn.setAttribute('aria-pressed', active ? 'true' : 'false');
        btn.classList.toggle('border-myres-accent', active);
        btn.classList.toggle('bg-myres-accent-soft', active);
        btn.classList.toggle('text-myres-accent', active);
        btn.classList.toggle('border-myres-border', !active);
        btn.classList.toggle('bg-myres-subtle', !active);
    });

    document.querySelectorAll('[data-theme-preset-choice]').forEach((btn) => {
        const active = btn.dataset.themePresetChoice === currentPreset;
        btn.setAttribute('aria-pressed', active ? 'true' : 'false');
        btn.classList.toggle('border-myres-accent', active);
        btn.classList.toggle('bg-myres-accent-soft', active);
        btn.classList.toggle('border-myres-border', !active);
        const check = btn.querySelector('[data-preset-check]');
        if (check) {
            check.classList.toggle('hidden', !active);
            check.classList.toggle('inline-flex', active);
        }
    });

    const drawer = document.getElementById('myres-theme-drawer');
    const applyPublicBtn = drawer?.querySelector('[data-apply-public-landing-theme]');
    if (drawer && applyPublicBtn) {
        const liveLandingPreset = drawer.dataset.publicLandingPreset || 'plum';
        const alreadyLive = liveLandingPreset === currentPreset;
        const syncBadge = drawer.querySelector('[data-public-landing-sync-badge]');
        const btnText = drawer.querySelector('[data-apply-public-landing-text]');

        applyPublicBtn.disabled = alreadyLive;
        if (syncBadge) {
            syncBadge.classList.toggle('hidden', !alreadyLive);
        }
        if (btnText) {
            btnText.textContent = alreadyLive
                ? 'Already Live on Public Landing Page (/)'
                : 'Apply Selected Theme to Public Landing Page';
        }
    }
}

async function applyThemeToPublicLanding() {
    const drawer = document.getElementById('myres-theme-drawer');
    const url = drawer?.dataset.publicLandingUrl;
    const csrf = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content');
    const applyBtn = drawer?.querySelector('[data-apply-public-landing-theme]');
    const currentPreset = document.documentElement.dataset.themePreset || 'plum';

    if (!drawer || !url || !csrf || !applyBtn) return;

    applyBtn.disabled = true;
    const btnText = drawer.querySelector('[data-apply-public-landing-text]');
    if (btnText) {
        btnText.textContent = 'Applying to Public Landing Page…';
    }

    try {
        const response = await fetch(url, {
            method: 'POST',
            credentials: 'same-origin',
            headers: {
                'Content-Type': 'application/json',
                Accept: 'application/json',
                'X-CSRF-TOKEN': csrf,
            },
            body: JSON.stringify({ theme_preset: currentPreset }),
        });

        if (!response.ok) {
            throw new Error('Failed to update public landing page theme.');
        }

        const data = await response.json();
        const savedPreset = data.public_landing_theme_preset || currentPreset;
        const savedLabel = data.label || savedPreset;

        drawer.dataset.publicLandingPreset = savedPreset;

        const labelEl = drawer.querySelector('[data-public-landing-label]');
        if (labelEl) {
            labelEl.textContent = savedLabel;
        }

        const swatchesEl = drawer.querySelector('[data-public-landing-swatches]');
        if (swatchesEl && Array.isArray(data.swatches) && data.swatches.length === 3) {
            const dots = swatchesEl.querySelectorAll('span');
            data.swatches.forEach((hex, idx) => {
                if (dots[idx]) {
                    dots[idx].style.backgroundColor = hex;
                }
            });
        }

        syncThemeCustomizerUi();

        showToast({
            type: 'success',
            title: 'Public Landing Page Updated',
            message: `Visitors on / now see ${savedLabel}. Individual business storefronts are unchanged.`,
        });
    } catch {
        syncThemeCustomizerUi();
        showToast({
            type: 'error',
            title: 'Update Failed',
            message: 'Could not update the public landing page theme. Please try again.',
        });
    }
}

async function applyThemePreset(preset, { persist = true, notify = false, label = null } = {}) {
    if (!preset) return;
    document.documentElement.dataset.themePreset = preset;

    let savedToAccount = false;
    if (persist) {
        try {
            localStorage.setItem('myres-theme-preset', preset);
        } catch {
            // Ignore restricted storage
        }
        savedToAccount = await persistThemePreference({ theme_preset: preset });
    }

    syncThemeCustomizerUi();

    if (notify) {
        showToast({
            type: 'info',
            title: 'Theme Updated',
            message: savedToAccount
                ? `Switched to ${label || preset} and saved to your account.`
                : `Switched to ${label || preset} on this browser.`,
        });
    }
}

function syncThemeToggleButtons() {
    const isDark = document.documentElement.classList.contains('dark');
    document.querySelectorAll('[data-theme-toggle]').forEach((btn) => {
        btn.setAttribute('aria-pressed', isDark ? 'true' : 'false');
        btn.setAttribute('aria-label', isDark ? 'Switch to light mode' : 'Switch to dark mode');
        btn.setAttribute('title', isDark ? 'Switch to light mode' : 'Switch to dark mode');
    });
    syncThemeCustomizerUi();
}

function resolveThemeTransitionOrigin(triggerOrEvent) {
    if (triggerOrEvent && typeof triggerOrEvent.getBoundingClientRect === 'function') {
        const rect = triggerOrEvent.getBoundingClientRect();
        if (rect.width > 0 || rect.height > 0) {
            return {
                x: Math.round(rect.left + rect.width / 2),
                y: Math.round(rect.top + rect.height / 2),
            };
        }
    }
    return {
        x: Math.round(window.innerWidth / 2),
        y: Math.round(window.innerHeight / 2),
    };
}

function spawnThemeWaveRing(x, y, endRadius) {
    const existing = document.querySelector('.myres-theme-wave-ring');
    if (existing) existing.remove();

    const ring = document.createElement('div');
    ring.className = 'myres-theme-wave-ring';
    ring.setAttribute('aria-hidden', 'true');
    ring.style.setProperty('--theme-x', `${x}px`);
    ring.style.setProperty('--theme-y', `${y}px`);
    ring.style.setProperty('--theme-ring-scale', String(Math.max(40, Math.ceil((endRadius * 2) / 18))));
    document.body.appendChild(ring);

    window.setTimeout(() => ring.remove(), 1050);
}

let themeFadeTimer = null;

function runAnimatedThemeSwap(isDark, originEl = null) {
    const html = document.documentElement;
    const currentlyDark = html.classList.contains('dark');

    if (currentlyDark === isDark || prefersReducedMotion() || !originEl) {
        html.classList.toggle('dark', isDark);
        return;
    }

    const { x, y } = resolveThemeTransitionOrigin(originEl);
    const vw = Math.max(window.innerWidth || 0, document.documentElement.clientWidth || 0);
    const vh = Math.max(window.innerHeight || 0, document.documentElement.clientHeight || 0);
    const endRadius = Math.hypot(
        Math.max(x, vw - x),
        Math.max(y, vh - y),
    );

    spawnThemeWaveRing(x, y, endRadius);

    if (typeof document.startViewTransition === 'function') {
        html.classList.add('myres-theme-transitioning');

        try {
            const transition = document.startViewTransition(() => {
                html.classList.toggle('dark', isDark);
            });

            transition.ready
                .then(() => {
                    document.documentElement.animate(
                        {
                            clipPath: [
                                `circle(0px at ${x}px ${y}px)`,
                                `circle(${Math.ceil(endRadius)}px at ${x}px ${y}px)`,
                            ],
                        },
                        {
                            duration: 960,
                            easing: 'cubic-bezier(0.22, 1, 0.36, 1)',
                            pseudoElement: '::view-transition-new(root)',
                        },
                    );
                })
                .catch(() => {});

            transition.finished.finally(() => {
                html.classList.remove('myres-theme-transitioning');
            });
            return;
        } catch {
            html.classList.remove('myres-theme-transitioning');
        }
    }

    // Smooth slow cross-fade fallback
    clearTimeout(themeFadeTimer);
    html.classList.add('myres-theme-fade');
    html.classList.toggle('dark', isDark);
    themeFadeTimer = window.setTimeout(() => {
        html.classList.remove('myres-theme-fade');
    }, 980);
}

async function applyTheme(theme, { persist = true, notify = false, originEl = null } = {}) {
    const isDark = theme === 'dark';
    runAnimatedThemeSwap(isDark, originEl);
    syncThemeToggleButtons();

    let savedToAccount = false;
    if (persist) {
        try {
            localStorage.setItem('myres-theme', isDark ? 'dark' : 'light');
        } catch {
            // Ignore storage errors in restricted browsing modes
        }
        savedToAccount = await persistThemePreference({ theme_mode: isDark ? 'dark' : 'light' });
    }

    if (notify) {
        showToast({
            type: 'info',
            title: isDark ? 'Dark Mode Enabled' : 'Light Mode Enabled',
            message: savedToAccount
                ? 'Display mode saved to your account.'
                : 'Display mode updated on this browser.',
        });
    }
}

function initThemeToggle() {
    syncThemeToggleButtons();

    document.addEventListener('click', (e) => {
        const trigger = e.target.closest('[data-theme-toggle]');
        if (trigger) {
            const nextTheme = document.documentElement.classList.contains('dark') ? 'light' : 'dark';
            applyTheme(nextTheme, { persist: true, originEl: trigger });
            return;
        }

        const openDrawerBtn = e.target.closest('[data-theme-drawer-open]');
        if (openDrawerBtn) {
            const drawer = document.getElementById('myres-theme-drawer');
            if (drawer) {
                syncThemeCustomizerUi();
                openOverlay(drawer);
                openDrawerBtn.setAttribute('aria-expanded', 'true');
            }
            return;
        }

        if (e.target.closest('[data-theme-drawer-close]')) {
            closeThemeDrawer();
            return;
        }

        const modeBtn = e.target.closest('[data-theme-mode-choice]');
        if (modeBtn) {
            const chosenMode = modeBtn.dataset.themeModeChoice;
            if (chosenMode === 'light' || chosenMode === 'dark') {
                applyTheme(chosenMode, { persist: true, notify: true, originEl: modeBtn });
            }
            return;
        }

        const presetBtn = e.target.closest('[data-theme-preset-choice]');
        if (presetBtn) {
            applyThemePreset(presetBtn.dataset.themePresetChoice, {
                persist: true,
                notify: true,
                label: presetBtn.dataset.presetLabel,
            });
            return;
        }

        if (e.target.closest('[data-apply-public-landing-theme]')) {
            applyThemeToPublicLanding();
        }
    });

    const mediaQuery = window.matchMedia && window.matchMedia('(prefers-color-scheme: dark)');
    if (mediaQuery && typeof mediaQuery.addEventListener === 'function') {
        mediaQuery.addEventListener('change', (e) => {
            if (readMigratedStorage('myres-theme', 'rally-theme')) return;
            applyTheme(e.matches ? 'dark' : 'light', { persist: false });
        });
    }
}

function initHeroSpotlight() {
    if (prefersReducedMotion()) return;

    const layers = new WeakMap();

    const scheduleSpot = (region, xPct, yPct) => {
        const layer = region.querySelector('[data-hero-spotlight-layer]');
        if (!layer) return;

        let state = layers.get(region);
        if (!state) {
            state = { rafId: null, x: 72, y: 28 };
            layers.set(region, state);
        }

        state.x = xPct;
        state.y = yPct;

        if (!state.rafId) {
            state.rafId = requestAnimationFrame(() => {
                state.rafId = null;
                layer.style.setProperty('--spot-x', `${state.x.toFixed(1)}%`);
                layer.style.setProperty('--spot-y', `${state.y.toFixed(1)}%`);
            });
        }
    };

    document.addEventListener(
        'pointermove',
        (e) => {
            if (e.pointerType === 'touch') return;
            const region = e.target?.closest?.('[data-hero-spotlight]');
            if (!region) return;
            const rect = region.getBoundingClientRect();
            if (rect.width <= 0 || rect.height <= 0) return;
            const xPct = Math.max(0, Math.min(100, ((e.clientX - rect.left) / rect.width) * 100));
            const yPct = Math.max(0, Math.min(100, ((e.clientY - rect.top) / rect.height) * 100));
            scheduleSpot(region, xPct, yPct);
        },
        { passive: true },
    );
}

function sanitizeDigitsInput(el, rawValue, isPaste = false) {
    let cleaned = String(rawValue ?? '').replace(/\D/g, '');

    if (el.hasAttribute('data-ph-mobile')) {
        if (cleaned.startsWith('639')) {
            cleaned = '0' + cleaned.slice(2);
        } else if (isPaste && cleaned.length === 10 && cleaned.startsWith('9')) {
            cleaned = '0' + cleaned;
        }
        return cleaned.slice(0, 11);
    }

    const maxLen = Number(el.dataset.maxDigits || el.getAttribute('maxlength')) || 0;
    if (maxLen > 0) {
        cleaned = cleaned.slice(0, maxLen);
    }
    return cleaned;
}

function initDigitsOnlyInputs() {
    const allowedKeys = new Set([
        'Backspace',
        'Delete',
        'Tab',
        'Escape',
        'Enter',
        'ArrowLeft',
        'ArrowRight',
        'ArrowUp',
        'ArrowDown',
        'Home',
        'End',
    ]);

    document.addEventListener('keydown', (e) => {
        const input = e.target;
        if (!(input instanceof HTMLInputElement) || !input.hasAttribute('data-digits-only')) return;
        if (e.ctrlKey || e.metaKey || e.altKey || allowedKeys.has(e.key)) return;
        if (e.key.length === 1 && !/^\d$/.test(e.key)) {
            e.preventDefault();
        }
    });

    document.addEventListener('paste', (e) => {
        const input = e.target;
        if (!(input instanceof HTMLInputElement) || !input.hasAttribute('data-digits-only')) return;
        const pasted = e.clipboardData?.getData('text') || '';
        const start = input.selectionStart ?? input.value.length;
        const end = input.selectionEnd ?? input.value.length;
        const combined = input.value.slice(0, start) + pasted + input.value.slice(end);
        const cleaned = sanitizeDigitsInput(input, combined, true);

        e.preventDefault();
        if (cleaned !== input.value) {
            input.value = cleaned;
            input.dispatchEvent(new Event('input', { bubbles: true }));
        }
    });

    document.addEventListener('input', (e) => {
        const input = e.target;
        if (!(input instanceof HTMLInputElement) || !input.hasAttribute('data-digits-only')) return;
        const cleaned = sanitizeDigitsInput(input, input.value, false);
        if (cleaned !== input.value) {
            input.value = cleaned;
            input.dispatchEvent(new Event('input', { bubbles: true }));
        }
    });
}

function initScrollProgress() {
    if (prefersReducedMotion() || document.querySelector('.myres-scroll-progress')) return;

    const bar = document.createElement('div');
    bar.className = 'myres-scroll-progress';
    bar.setAttribute('aria-hidden', 'true');
    document.body.prepend(bar);

    let rafId = null;
    const update = () => {
        rafId = null;
        const maxScroll = Math.max(0, document.documentElement.scrollHeight - window.innerHeight);
        const progress = maxScroll > 0 ? Math.min(1, Math.max(0, window.scrollY / maxScroll)) : 0;
        bar.style.transform = `scaleX(${progress.toFixed(4)})`;
    };

    const schedule = () => {
        if (!rafId) rafId = requestAnimationFrame(update);
    };

    window.addEventListener('scroll', schedule, { passive: true });
    window.addEventListener('resize', schedule, { passive: true });
    update();
}

function initScrollParallax() {
    if (prefersReducedMotion() || window.innerWidth < 768) return;
    const nodes = Array.from(document.querySelectorAll('[data-parallax]'));
    if (nodes.length === 0) return;

    let rafId = null;
    const tick = () => {
        rafId = null;
        const vh = window.innerHeight || 800;
        for (const el of nodes) {
            const speed = Number(el.dataset.parallax) || 0.14;
            const rect = el.getBoundingClientRect();
            if (rect.bottom < -120 || rect.top > vh + 120) continue;
            const centerOffset = (rect.top + rect.height * 0.5 - vh * 0.5) / vh;
            const shiftY = Math.max(-44, Math.min(44, centerOffset * speed * 140));
            el.style.transform = `translate3d(0, ${shiftY.toFixed(1)}px, 0)`;
        }
    };

    const schedule = () => {
        if (!rafId) rafId = requestAnimationFrame(tick);
    };

    window.addEventListener('scroll', schedule, { passive: true });
    window.addEventListener('resize', schedule, { passive: true });
    tick();
}

function initCardTiltSheen() {
    if (prefersReducedMotion()) return;
    let activeCard = null;
    let rafId = null;
    let lastEvent = null;

    const applyTilt = () => {
        rafId = null;
        if (!activeCard || !lastEvent) return;
        const rect = activeCard.getBoundingClientRect();
        if (rect.width <= 0 || rect.height <= 0) return;
        const rx = (lastEvent.clientX - rect.left) / rect.width;
        const ry = (lastEvent.clientY - rect.top) / rect.height;
        const tiltY = (rx - 0.5) * 4.2;
        const tiltX = (0.5 - ry) * 3.6;

        activeCard.style.setProperty('--mx', `${(rx * 100).toFixed(1)}%`);
        activeCard.style.setProperty('--my', `${(ry * 100).toFixed(1)}%`);
        activeCard.style.setProperty('--tilt-x', `${tiltX.toFixed(2)}deg`);
        activeCard.style.setProperty('--tilt-y', `${tiltY.toFixed(2)}deg`);
    };

    document.addEventListener(
        'pointermove',
        (e) => {
            if (e.pointerType === 'touch') return;
            const card = e.target?.closest?.('.myres-card-interactive');
            if (card !== activeCard) {
                if (activeCard) {
                    activeCard.style.setProperty('--tilt-x', '0deg');
                    activeCard.style.setProperty('--tilt-y', '0deg');
                }
                activeCard = card;
            }
            if (!activeCard) return;
            lastEvent = e;
            if (!rafId) rafId = requestAnimationFrame(applyTilt);
        },
        { passive: true },
    );

    document.addEventListener(
        'pointerout',
        (e) => {
            if (!activeCard) return;
            if (!e.relatedTarget || !activeCard.contains(e.relatedTarget)) {
                activeCard.style.setProperty('--tilt-x', '0deg');
                activeCard.style.setProperty('--tilt-y', '0deg');
                activeCard = null;
            }
        },
        { passive: true },
    );
}

function initPageExitTransition() {
    if (prefersReducedMotion()) return;

    window.addEventListener('pageshow', () => {
        document.documentElement.classList.remove('myres-page-leaving');
    });

    document.addEventListener('click', (e) => {
        if (e.defaultPrevented || e.button !== 0) return;
        if (e.metaKey || e.ctrlKey || e.shiftKey || e.altKey) return;

        const link = e.target?.closest?.('a[href]');
        if (!link) return;
        if (link.hasAttribute('download') || link.target === '_blank' || link.hasAttribute('wire:navigate')) return;

        const href = link.getAttribute('href') || '';
        if (href.startsWith('#') || href.startsWith('mailto:') || href.startsWith('tel:') || href.startsWith('javascript:')) {
            return;
        }

        let url;
        try {
            url = new URL(link.href, window.location.origin);
        } catch {
            return;
        }

        if (url.origin !== window.location.origin) return;
        if (url.pathname === window.location.pathname && url.search === window.location.search && url.hash) return;

        e.preventDefault();
        document.documentElement.classList.add('myres-page-leaving');
        window.setTimeout(() => {
            window.location.href = url.href;
        }, 165);
        window.setTimeout(() => {
            document.documentElement.classList.remove('myres-page-leaving');
        }, 1600);
    });
}

function initPageEntranceLock() {
    window.setTimeout(() => {
        document.documentElement.classList.add('myres-entered');
    }, 900);
}

export function initMyresUi() {
    migrateLegacyStorageKeys();
    initThemeToggle();
    initPageEntranceLock();
    initScrollProgress();
    initPageExitTransition();
    initModalDismiss();
    initMobileNav();
    initLivewireToastBridge();
    initTopbarNavigation();
    initScrollReveals();
    initScrollParallax();
    initCardTiltSheen();
    initHeroSpotlight();
    initRevenueCalculators();
    initDigitsOnlyInputs();
}
