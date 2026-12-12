/* GLQuest — powłoka aplikacji, routing i bootstrap */

import { bootstrap } from './api.js';
import { Data } from './data.js';
import { Store } from './store.js';
import { icon, brandMark } from './icons.js';
import { dashboardView } from './views/dashboard.js';
import { modulesView, mountModules, moduleView } from './views/modules.js';
import { lessonView } from './views/lesson.js';
import { referenceView, mountReference } from './views/reference.js';
import { achievementsView } from './views/achievements.js';
import { settingsView, mountSettings } from './views/settings.js';
import { openSearch, closeSearch } from './search.js';
import { escapeHtml, formatNumber, scrollTop } from './util.js';

const app = document.getElementById('app');
let currentRoute = '';

function navLink(route, label, iconName, badge = '') {
    return `<a class="nav-link" href="#/${route}" data-nav="${route}">${icon(iconName)}<span>${label}</span>${badge ? `<span class="nav-badge">${badge}</span>` : ''}</a>`;
}

function shellHtml() {
    const done = Store.completedCount();
    const total = Data.totals.lessons || 44;
    const xp = Store.totalXp();
    const streak = Store.currentStreak();
    const pct = Math.round((done / total) * 100);
    return `
    <div class="app-shell">
        <div class="sidebar-scrim" data-scrim></div>
        <aside class="sidebar" data-sidebar aria-label="Nawigacja główna">
            <a class="brand" href="#/dashboard">
                ${brandMark()}
                <span class="brand-text">
                    <span class="brand-name">GLQuest</span>
                    <span class="brand-tag">Akademia OpenGL</span>
                </span>
            </a>
            <nav class="nav">
                <div class="nav-section">Nauka</div>
                ${navLink('dashboard', 'Pulpit', 'dashboard')}
                ${navLink('modules', 'Moduły', 'modules', String(Data.modules.length))}
                ${navLink('reference', 'Ściągawka', 'reference')}
                <div class="nav-section">Postęp</div>
                ${navLink('achievements', 'Osiągnięcia', 'trophy')}
                ${navLink('settings', 'Ustawienia', 'settings')}
            </nav>
            <div class="sidebar-foot">
                <div class="sidebar-progress">
                    <div class="sidebar-progress-head">
                        <span>Twój postęp</span>
                        <strong data-side-pct>${pct}%</strong>
                    </div>
                    <div class="progress" role="progressbar" aria-valuenow="${pct}" aria-valuemin="0" aria-valuemax="100">
                        <span class="progress-fill" data-side-bar style="width:${pct}%"></span>
                    </div>
                    <div class="sidebar-progress-foot">
                        <span data-side-lessons>${done} / ${total} lekcji</span>
                        <span data-side-xp>${formatNumber(xp)} XP</span>
                    </div>
                </div>
                <div class="sidebar-theme">
                    <span class="sidebar-theme-label">${icon('sun')} <span>Motyw</span></span>
                    <button class="icon-btn" type="button" data-theme-toggle aria-label="Przełącz motyw">${icon('moon')}</button>
                </div>
                <div class="tiny muted sidebar-signature">GLQuest 1.0 · ${total} lekcji · OpenGL 4.6</div>
            </div>
        </aside>

        <div class="main-wrap">
            <header class="topbar">
                <div class="topbar-left">
                    <button class="icon-btn menu-btn" type="button" data-menu aria-label="Otwórz menu">${icon('menu')}</button>
                    <div class="crumbs" data-crumbs>
                        <span class="current">Pulpit</span>
                    </div>
                </div>
                <div class="topbar-right">
                    <button class="search-trigger" type="button" data-search aria-label="Szukaj (Ctrl+K)">
                        ${icon('search')}
                        <span>Szukaj…</span>
                        <kbd class="kbd">Ctrl K</kbd>
                    </button>
                    <span class="pill pill-streak" title="Seria dni nauki">${icon('flame')} <span data-streak>${streak}</span></span>
                    <span class="pill pill-xp" title="Punkty doświadczenia">${icon('bolt')} <span data-xp>${formatNumber(xp)} XP</span></span>
                    <a class="icon-btn" href="#/settings" aria-label="Profil i ustawienia">${icon('user')}</a>
                </div>
            </header>
            <main id="main-content" class="main" tabindex="-1" data-view></main>
        </div>
    </div>`;
}

function updateNav(route) {
    document.querySelectorAll('[data-nav]').forEach((link) => {
        const key = link.dataset.nav;
        const active = route === key
            || (route === 'lesson' && key === 'modules')
            || (route === 'module' && key === 'modules');
        link.classList.toggle('is-active', active);
    });
}

function updateCrumbs(items) {
    const crumbs = document.querySelector('[data-crumbs]');
    if (!crumbs) return;
    crumbs.innerHTML = items.map((item, index) => {
        const last = index === items.length - 1;
        if (last) return `<span class="current">${escapeHtml(item.label)}</span>`;
        return item.href
            ? `<a href="${escapeHtml(item.href)}">${escapeHtml(item.label)}</a><span class="sep">/</span>`
            : `<span>${escapeHtml(item.label)}</span><span class="sep">/</span>`;
    }).join('');
}

export function refreshShell() {
    const done = Store.completedCount();
    const total = Data.totals.lessons || 44;
    const xp = Store.totalXp();
    const streak = Store.currentStreak();
    const pct = Math.round((done / total) * 100);

    const set = (selector, value) => {
        const node = document.querySelector(selector);
        if (node) node.textContent = value;
    };
    set('[data-side-pct]', `${pct}%`);
    set('[data-side-lessons]', `${done} / ${total} lekcji`);
    set('[data-side-xp]', `${formatNumber(xp)} XP`);
    set('[data-xp]', `${formatNumber(xp)} XP`);
    set('[data-streak]', String(streak));
    const bar = document.querySelector('[data-side-bar]');
    if (bar) bar.style.width = `${pct}%`;
    const progress = bar?.closest('.progress');
    if (progress) progress.setAttribute('aria-valuenow', String(pct));

    const themeButton = document.querySelector('[data-theme-toggle]');
    if (themeButton) {
        const resolved = document.documentElement.dataset.theme;
        themeButton.innerHTML = icon(resolved === 'light' ? 'sun' : 'moon');
    }
}

function notFoundView(message = 'Nie znaleźliśmy tej strony.') {
    return `
        <div class="page">
            <div class="error-card">
                <div class="error-icon">${icon('compass')}</div>
                <h1>Zabłądziliśmy w potoku graficznym</h1>
                <p>${escapeHtml(message)}</p>
                <a class="btn btn-primary" href="#/dashboard">${icon('dashboard')} Wróć na pulpit</a>
            </div>
        </div>`;
}

function route() {
    const main = document.querySelector('[data-view]');
    if (!main) return;
    const hash = location.hash.replace(/^#\/?/, '');
    const [name, param] = hash.split('/');
    const routeName = name || 'dashboard';
    currentRoute = routeName;

    let view = '';
    let title = 'GLQuest — akademia OpenGL 4.6';
    let crumbs = [{ label: 'Pulpit' }];

    switch (routeName) {
        case 'dashboard':
            view = dashboardView();
            crumbs = [{ label: 'Pulpit' }];
            break;

        case 'modules':
            view = modulesView();
            title = 'Moduły — GLQuest';
            crumbs = [{ label: 'Pulpit', href: '#/dashboard' }, { label: 'Moduły' }];
            break;

        case 'module': {
            view = moduleView(param) || notFoundView('Taki moduł nie istnieje w programie.');
            const module = Data.module(param);
            if (module) {
                title = `${module.title} — GLQuest`;
                crumbs = [{ label: 'Pulpit', href: '#/dashboard' }, { label: 'Moduły', href: '#/modules' }, { label: module.title }];
            }
            break;
        }

        case 'lesson': {
            view = lessonView(param) || notFoundView('Ta lekcja nie istnieje. Może adres jest nieaktualny?');
            const lesson = Data.lesson(param);
            if (lesson) {
                title = `${lesson.title} — GLQuest`;
                crumbs = [{ label: 'Pulpit', href: '#/dashboard' }, { label: lesson.moduleTitle, href: `#/module/${lesson.moduleId}` }, { label: lesson.title }];
            }
            break;
        }

        case 'reference':
            view = referenceView();
            title = 'Ściągawka OpenGL — GLQuest';
            crumbs = [{ label: 'Pulpit', href: '#/dashboard' }, { label: 'Ściągawka' }];
            break;

        case 'achievements':
            view = achievementsView();
            title = 'Osiągnięcia — GLQuest';
            crumbs = [{ label: 'Pulpit', href: '#/dashboard' }, { label: 'Osiągnięcia' }];
            break;

        case 'settings':
            view = settingsView();
            title = 'Ustawienia — GLQuest';
            crumbs = [{ label: 'Pulpit', href: '#/dashboard' }, { label: 'Ustawienia' }];
            break;

        default:
            view = notFoundView();
            crumbs = [{ label: 'Nie znaleziono' }];
    }

    document.title = title;
    updateNav(routeName);
    updateCrumbs(crumbs);
    document.querySelector('[data-sidebar]')?.classList.remove('is-open');
    document.querySelector('[data-scrim]')?.classList.remove('is-open');
    closeSearch();

    if (view && typeof view === 'object' && typeof view.html === 'string') {
        main.innerHTML = view.html;
        if (typeof view.mount === 'function') view.mount(main);
    } else {
        main.innerHTML = typeof view === 'string' ? view : notFoundView();
    }

    if (routeName === 'modules') mountModules(main);
    if (routeName === 'reference') mountReference(main);
    if (routeName === 'settings') mountSettings(main);

    scrollTop(false);
}

function bindShell() {
    document.querySelector('[data-search]')?.addEventListener('click', openSearch);
    document.querySelector('[data-menu]')?.addEventListener('click', () => {
        document.querySelector('[data-sidebar]')?.classList.add('is-open');
        document.querySelector('[data-scrim]')?.classList.add('is-open');
    });
    document.querySelector('[data-scrim]')?.addEventListener('click', () => {
        document.querySelector('[data-sidebar]')?.classList.remove('is-open');
        document.querySelector('[data-scrim]')?.classList.remove('is-open');
    });
    document.querySelector('[data-theme-toggle]')?.addEventListener('click', () => {
        const current = document.documentElement.dataset.theme;
        Store.setTheme(current === 'light' ? 'dark' : 'light');
        refreshShell();
    });

    document.addEventListener('keydown', (event) => {
        const key = event.key.toLowerCase();
        if ((event.ctrlKey || event.metaKey) && key === 'k') {
            event.preventDefault();
            openSearch();
        }
        if ((event.ctrlKey || event.metaKey) && event.shiftKey && key === 'l') {
            event.preventDefault();
            const current = document.documentElement.dataset.theme;
            Store.setTheme(current === 'light' ? 'dark' : 'light');
            refreshShell();
        }
        if (event.key === 'Escape') {
            document.querySelector('[data-sidebar]')?.classList.remove('is-open');
            document.querySelector('[data-scrim]')?.classList.remove('is-open');
        }
    });

    window.addEventListener('hashchange', route);
}

function renderError(message) {
    app.innerHTML = `
        <div class="page">
            <div class="error-card">
                <div class="error-icon">${icon('alert')}</div>
                <h1>Nie udało się wczytać GLQuest</h1>
                <p>${escapeHtml(message)}</p>
                <p class="tiny muted">Sprawdź, czy serwer PHP działa i czy plik <code>public/api.php</code> odpowiada. Odśwież stronę, aby spróbować ponownie.</p>
                <button class="btn btn-primary" type="button" data-retry>${icon('refresh')} Spróbuj ponownie</button>
            </div>
        </div>`;
    app.classList.remove('is-booting');
    app.removeAttribute('aria-busy');
    app.querySelector('[data-retry]')?.addEventListener('click', () => location.reload());
}

async function boot() {
    try {
        const data = await bootstrap();
        window.GLQUEST = {
            server: data.server || null,
            totals: data.curriculum?.totals || null,
            standard: data.curriculum?.standard || 'OpenGL 4.6',
        };
        Data.load(data.curriculum);
        Store.load();
        if (!location.hash) {
            location.replace('#/dashboard');
        }
        app.innerHTML = shellHtml();
        app.classList.remove('is-booting');
        app.removeAttribute('aria-busy');
        bindShell();
        refreshShell();
        Store.subscribe(() => refreshShell());
        document.addEventListener('glq:progress', () => refreshShell());
        route();
    } catch (error) {
        renderError(error.message || 'Nieznany błąd.');
    }
}

boot();
