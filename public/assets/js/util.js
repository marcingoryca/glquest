/* JSQuest — narzędzia wspólne */

import { icon } from './icons.js';

export const $ = (sel, root = document) => root.querySelector(sel);
export const $$ = (sel, root = document) => Array.from(root.querySelectorAll(sel));

export function escapeHtml(value) {
    return String(value ?? '')
        .replaceAll('&', '&amp;')
        .replaceAll('<', '&lt;')
        .replaceAll('>', '&gt;')
        .replaceAll('"', '&quot;')
        .replaceAll("'", '&#39;');
}

export function escapeAttr(value) {
    return escapeHtml(value).replaceAll('`', '&#96;');
}

export function debounce(fn, wait = 200) {
    let timer = 0;
    return (...args) => {
        clearTimeout(timer);
        timer = setTimeout(() => fn(...args), wait);
    };
}

export function plural(n, one, few, many) {
    const abs = Math.abs(n) | 0;
    if (abs === 1) return one;
    const mod10 = abs % 10;
    const mod100 = abs % 100;
    if (mod10 >= 2 && mod10 <= 4 && (mod100 < 12 || mod100 > 14)) return few;
    return many;
}

export function formatMinutes(total) {
    const minutes = Math.max(0, Math.round(Number(total) || 0));
    if (minutes < 60) return `${minutes} min`;
    const hours = Math.floor(minutes / 60);
    const rest = minutes % 60;
    return rest === 0 ? `${hours} h` : `${hours} h ${rest} min`;
}

export function formatDuration(ms) {
    if (ms < 1000) return `${Math.max(1, Math.round(ms))} ms`;
    return `${(ms / 1000).toFixed(2).replace('.', ',')} s`;
}

export function formatNumber(n) {
    return new Intl.NumberFormat('pl-PL').format(Number(n) || 0);
}

export function dateKey(date = new Date()) {
    const d = new Date(date);
    const y = d.getFullYear();
    const m = String(d.getMonth() + 1).padStart(2, '0');
    const day = String(d.getDate()).padStart(2, '0');
    return `${y}-${m}-${day}`;
}

export function dayDiff(a, b) {
    const first = new Date(`${a}T00:00:00`);
    const second = new Date(`${b}T00:00:00`);
    return Math.round((second - first) / 86400000);
}

export function formatDate(iso) {
    if (!iso) return '';
    try {
        return new Intl.DateTimeFormat('pl-PL', { day: 'numeric', month: 'long', year: 'numeric' }).format(new Date(iso));
    } catch {
        return '';
    }
}

export function formatShortDate(iso) {
    if (!iso) return '';
    try {
        return new Intl.DateTimeFormat('pl-PL', { day: '2-digit', month: '2-digit', year: 'numeric' }).format(new Date(iso));
    } catch {
        return '';
    }
}

export function relativeDay(iso) {
    if (!iso) return '—';
    const diff = dayDiff(dateKey(new Date(iso)), dateKey());
    if (diff === 0) return 'dziś';
    if (diff === 1) return 'wczoraj';
    if (diff > 1 && diff < 7) return `${diff} dni temu`;
    return formatShortDate(iso);
}

export function initials(name) {
    const clean = String(name || 'Kursant').trim();
    const parts = clean.split(/\s+/).filter(Boolean);
    if (parts.length === 0) return 'P';
    if (parts.length === 1) return parts[0].slice(0, 2).toUpperCase();
    return (parts[0][0] + parts[1][0]).toUpperCase();
}

export function hashCode(text) {
    let hash = 0;
    const str = String(text);
    for (let i = 0; i < str.length; i++) {
        hash = (hash * 31 + str.charCodeAt(i)) | 0;
    }
    return Math.abs(hash);
}

export function go(hash) {
    if (location.hash === hash) {
        window.dispatchEvent(new HashChangeEvent('hashchange'));
        return;
    }
    location.hash = hash;
}

export function scrollTop(smooth = false) {
    window.scrollTo({ top: 0, behavior: smooth ? 'smooth' : 'auto' });
}

export function clamp(n, min, max) {
    return Math.min(max, Math.max(min, n));
}

export function pct(part, total) {
    if (!total) return 0;
    return clamp(Math.round((part / total) * 100), 0, 100);
}

export function downloadFile(name, content, type = 'application/json') {
    const blob = new Blob([content], { type });
    const url = URL.createObjectURL(blob);
    const a = document.createElement('a');
    a.href = url;
    a.download = name;
    document.body.appendChild(a);
    a.click();
    a.remove();
    setTimeout(() => URL.revokeObjectURL(url), 1500);
}

export async function copyText(text) {
    try {
        if (navigator.clipboard && window.isSecureContext) {
            await navigator.clipboard.writeText(text);
            return true;
        }
    } catch {
        /* fallback niżej */
    }
    try {
        const area = document.createElement('textarea');
        area.value = text;
        area.style.position = 'fixed';
        area.style.opacity = '0';
        document.body.appendChild(area);
        area.select();
        const ok = document.execCommand('copy');
        area.remove();
        return ok;
    } catch {
        return false;
    }
}

/* ------------------------------- toasty ------------------------------- */

const TOAST_ICONS = {
    success: 'checkCircle',
    error: 'xCircle',
    warning: 'alert',
    info: 'info',
};

export function toast(title, message = '', type = 'info', timeout = 4200) {
    const root = document.getElementById('toast-root');
    if (!root) return () => {};
    const node = document.createElement('div');
    node.className = `toast ${type}`;
    node.setAttribute('role', 'status');
    node.innerHTML = `
        <span class="toast-icon">${icon(TOAST_ICONS[type] || 'info')}</span>
        <div class="toast-copy">
            <div class="toast-title">${escapeHtml(title)}</div>
            ${message ? `<div class="toast-msg">${escapeHtml(message)}</div>` : ''}
        </div>
        <button class="toast-close" type="button" aria-label="Zamknij powiadomienie">${icon('x')}</button>`;
    root.appendChild(node);

    let closed = false;
    const close = () => {
        if (closed) return;
        closed = true;
        node.classList.add('is-leaving');
        setTimeout(() => node.remove(), 240);
    };
    node.querySelector('.toast-close')?.addEventListener('click', close);
    if (timeout > 0) setTimeout(close, timeout);
    return close;
}

/* ------------------------------- modale ------------------------------- */

let activeModal = null;

export function closeModal() {
    if (!activeModal) return;
    const { overlay, restoreFocus } = activeModal;
    activeModal = null;
    overlay.classList.remove('is-open');
    document.body.style.overflow = '';
    setTimeout(() => overlay.remove(), 230);
    if (restoreFocus && typeof restoreFocus.focus === 'function') {
        setTimeout(() => restoreFocus.focus(), 30);
    }
}

export function openModal(options = {}) {
    closeModal();
    const {
        title = '',
        subtitle = '',
        iconName = 'sparkles',
        body = '',
        foot = '',
        size = '',
        onMount = null,
        dismissible = true,
        onClose = null,
    } = options;

    const overlay = document.createElement('div');
    overlay.className = 'overlay';
    overlay.innerHTML = `
        <div class="modal ${size}" role="dialog" aria-modal="true" aria-label="${escapeAttr(title)}">
            <div class="modal-head">
                <span class="modal-head-icon">${icon(iconName)}</span>
                <div class="modal-head-copy">
                    <div class="modal-title">${escapeHtml(title)}</div>
                    ${subtitle ? `<div class="modal-sub">${escapeHtml(subtitle)}</div>` : ''}
                </div>
                <button class="icon-btn modal-close" type="button" data-modal-close aria-label="Zamknij okno">${icon('x')}</button>
            </div>
            <div class="modal-body">${body}</div>
            ${foot ? `<div class="modal-foot">${foot}</div>` : ''}
        </div>`;

    document.getElementById('modal-root')?.appendChild(overlay);
    requestAnimationFrame(() => overlay.classList.add('is-open'));
    document.body.style.overflow = 'hidden';

    const previous = document.activeElement;
    activeModal = {
        overlay,
        restoreFocus: previous instanceof HTMLElement ? previous : null,
    };

    overlay.addEventListener('mousedown', (event) => {
        if (dismissible && event.target === overlay) closeModal();
    });
    overlay.querySelectorAll('[data-modal-close]').forEach((btn) => btn.addEventListener('click', closeModal));

    const keyHandler = (event) => {
        if (!activeModal || activeModal.overlay !== overlay) return;
        if (event.key === 'Escape' && dismissible) {
            closeModal();
        }
    };
    document.addEventListener('keydown', keyHandler);
    const observer = new MutationObserver(() => {
        if (!document.body.contains(overlay)) {
            document.removeEventListener('keydown', keyHandler);
            observer.disconnect();
            if (typeof onClose === 'function') onClose();
        }
    });
    observer.observe(document.getElementById('modal-root') || document.body, { childList: true });

    if (typeof onMount === 'function') {
        onMount(overlay);
    }
    setTimeout(() => {
        const focusable = overlay.querySelector('input, select, textarea, button.btn-primary, button.btn-danger, button.btn-soft');
        focusable?.focus();
    }, 60);
    return overlay;
}

export function confirmDialog(options = {}) {
    const {
        title = 'Potwierdź akcję',
        message = '',
        confirmLabel = 'Potwierdź',
        cancelLabel = 'Anuluj',
        danger = false,
        iconName = 'alert',
    } = options;

    return new Promise((resolve) => {
        let settled = false;
        const finish = (value) => {
            if (settled) return;
            settled = true;
            closeModal();
            resolve(value);
        };

        const overlay = openModal({
            title,
            iconName,
            size: 'modal-sm',
            body: `<p>${escapeHtml(message)}</p>`,
            foot: `
                <button class="btn btn-ghost" type="button" data-cancel>${escapeHtml(cancelLabel)}</button>
                <button class="btn ${danger ? 'btn-danger' : 'btn-primary'}" type="button" data-confirm>${escapeHtml(confirmLabel)}</button>`,
            onMount(root) {
                root.querySelector('[data-confirm]')?.addEventListener('click', () => finish(true));
                root.querySelector('[data-cancel]')?.addEventListener('click', () => finish(false));
                root.querySelector('.modal-close')?.addEventListener('click', () => finish(false));
                root.addEventListener('mousedown', (event) => {
                    if (event.target === root) finish(false);
                });
            },
            onClose() {
                if (!settled) {
                    settled = true;
                    resolve(false);
                }
            },
        });
        // jeśli Escape zamknie modal, onClose rozwiąże Promise
        if (!overlay) finish(false);
    });
}

/* ------------------------------ konfetti ------------------------------ */

let confettiFrame = 0;

export function confetti(options = {}) {
    if (document.documentElement.dataset.confetti === 'off') return;
    const canvas = document.getElementById('confetti-canvas');
    if (!canvas) return;
    const ctx = canvas.getContext('2d');
    if (!ctx) return;

    const dpr = Math.min(window.devicePixelRatio || 1, 2);
    const width = window.innerWidth;
    const height = window.innerHeight;
    canvas.width = width * dpr;
    canvas.height = height * dpr;
    ctx.setTransform(dpr, 0, 0, dpr, 0, 0);

    const colors = ['#8b5cf6', '#a78bfa', '#22d3ee', '#34d399', '#fbbf24', '#fb7185'];
    const amount = options.amount || 140;
    const originX = width * (options.x ?? 0.5);
    const originY = height * (options.y ?? 0.35);
    const pieces = Array.from({ length: amount }, () => ({
        x: originX + (Math.random() - 0.5) * 120,
        y: originY + (Math.random() - 0.5) * 40,
        vx: (Math.random() - 0.5) * 11,
        vy: -Math.random() * 11 - 3,
        size: 4 + Math.random() * 6,
        color: colors[(Math.random() * colors.length) | 0],
        rot: Math.random() * Math.PI,
        vr: (Math.random() - 0.5) * 0.35,
        life: 1,
    }));

    cancelAnimationFrame(confettiFrame);
    const started = performance.now();

    const tick = (now) => {
        const elapsed = now - started;
        ctx.clearRect(0, 0, width, height);
        let alive = false;
        for (const piece of pieces) {
            piece.vy += 0.32;
            piece.vx *= 0.995;
            piece.x += piece.vx;
            piece.y += piece.vy;
            piece.rot += piece.vr;
            piece.life = Math.max(0, 1 - elapsed / 2600);
            if (piece.y < height + 40 && piece.life > 0) alive = true;
            ctx.save();
            ctx.globalAlpha = piece.life;
            ctx.translate(piece.x, piece.y);
            ctx.rotate(piece.rot);
            ctx.fillStyle = piece.color;
            ctx.fillRect(-piece.size / 2, -piece.size / 4, piece.size, piece.size / 2);
            ctx.restore();
        }
        if (alive) {
            confettiFrame = requestAnimationFrame(tick);
        } else {
            ctx.clearRect(0, 0, width, height);
        }
    };
    confettiFrame = requestAnimationFrame(tick);
}

/* --------------------------- drobne pomocniki --------------------------- */

export function renderProgress(value, extra = '') {
    const v = clamp(Math.round(value), 0, 100);
    return `<div class="progress ${extra}" role="progressbar" aria-valuenow="${v}" aria-valuemin="0" aria-valuemax="100"><span class="progress-fill" style="width:${v}%"></span></div>`;
}

export function markQuery(text, query) {
    const safe = escapeHtml(text);
    const q = String(query || '').trim();
    if (!q) return safe;
    const escaped = q.replace(/[.*+?^${}()|[\]\\]/g, '\\$&');
    try {
        return safe.replace(new RegExp(`(${escaped})`, 'ig'), '<mark>$1</mark>');
    } catch {
        return safe;
    }
}

export function attachCopyButtons(root) {
    root.querySelectorAll('[data-copy]').forEach((btn) => {
        if (btn.dataset.copyReady) return;
        btn.dataset.copyReady = '1';
        btn.addEventListener('click', async () => {
            const target = btn.getAttribute('data-copy');
            const source = target === 'self'
                ? btn.closest('.code-block')?.querySelector('code')?.textContent || ''
                : target;
            const ok = await copyText(source || '');
            toast(ok ? 'Skopiowano' : 'Nie udało się skopiować', ok ? 'Kod jest w schowku.' : 'Zaznacz kod ręcznie.', ok ? 'success' : 'error', 2200);
        });
    });
}

export function emptyState(iconName, title, text) {
    return `<div class="empty">${icon(iconName)}<strong>${escapeHtml(title)}</strong><span>${escapeHtml(text)}</span></div>`;
}
