/* GLQuest — paleta wyszukiwania (Ctrl+K) */

import { Data } from './data.js';
import { Store } from './store.js';
import { icon } from './icons.js';
import { escapeHtml, markQuery, plural } from './util.js';

let searchOverlay = null;
let previousFocus = null;

function quickResults() {
    const next = Data.nextIncomplete((id) => Store.isComplete(id));
    return `
        <div class="search-group-label">Na skróty</div>
        ${next ? `<a class="search-result" href="#/lesson/${escapeHtml(next.id)}" data-search-item>
            <span class="search-result-icon">${icon('play')}</span>
            <span class="search-result-info"><span class="search-result-title">Kontynuuj: ${escapeHtml(next.title)}</span><span class="search-result-meta">${escapeHtml(next.moduleTitle)} · ${next.minutes} min</span></span>
        </a>` : ''}
        <a class="search-result" href="#/reference" data-search-item>
            <span class="search-result-icon">${icon('book')}</span>
            <span class="search-result-info"><span class="search-result-title">Ściągawka OpenGL</span><span class="search-result-meta">CMake, API 4.6, GLSL, macierze i debug</span></span>
        </a>
        <a class="search-result" href="#/achievements" data-search-item>
            <span class="search-result-icon">${icon('trophy')}</span>
            <span class="search-result-info"><span class="search-result-title">Osiągnięcia</span><span class="search-result-meta">Twoje odznaki i postępy</span></span>
        </a>
        <a class="search-result" href="#/settings" data-search-item>
            <span class="search-result-icon">${icon('settings')}</span>
            <span class="search-result-info"><span class="search-result-title">Ustawienia</span><span class="search-result-meta">Motyw, podgląd kodu, eksport danych</span></span>
        </a>`;
}

function resultsHtml(query) {
    if (!query.trim()) return quickResults();
    const { lessons, modules } = Data.search(query);
    if (lessons.length === 0 && modules.length === 0) {
        return `<div class="search-empty">Brak wyników dla „${escapeHtml(query)}”. Spróbuj „shader”, „PBR”, „cień” albo „kamera”.</div>`;
    }

    return `
        ${lessons.length ? `<div class="search-group-label">Lekcje (${lessons.length})</div>` : ''}
        ${lessons.slice(0, 9).map((lesson) => `
            <a class="search-result" href="#/lesson/${escapeHtml(lesson.id)}" data-search-item>
                <span class="search-result-icon">${icon('code')}</span>
                <span class="search-result-info">
                    <span class="search-result-title">${markQuery(lesson.title, query)}</span>
                    <span class="search-result-meta">${markQuery(lesson.moduleTitle, query)} · ${lesson.minutes} min · ${lesson.xp} XP</span>
                </span>
            </a>`).join('')}
        ${modules.length ? `<div class="search-group-label">Moduły (${modules.length})</div>` : ''}
        ${modules.slice(0, 4).map((module) => `
            <a class="search-result" href="#/module/${escapeHtml(module.id)}" data-search-item>
                <span class="search-result-icon">${icon(module.icon)}</span>
                <span class="search-result-info">
                    <span class="search-result-title">${markQuery(module.title, query)}</span>
                    <span class="search-result-meta">Moduł ${String(module.number).padStart(2, '0')} · ${module.lessons.length} ${plural(module.lessons.length, 'lekcja', 'lekcje', 'lekcji')}</span>
                </span>
            </a>`).join('')}`;
}

function focusItem(delta) {
    if (!searchOverlay) return;
    const items = Array.from(searchOverlay.querySelectorAll('[data-search-item]'));
    if (items.length === 0) return;
    const current = items.findIndex((item) => item.classList.contains('is-focused'));
    let next = current + delta;
    if (next < 0) next = items.length - 1;
    if (next >= items.length) next = 0;
    items.forEach((item, index) => item.classList.toggle('is-focused', index === next));
    items[next].scrollIntoView({ block: 'nearest' });
}

export function closeSearch() {
    if (!searchOverlay) return;
    const overlay = searchOverlay;
    searchOverlay = null;
    overlay.classList.remove('is-open');
    setTimeout(() => overlay.remove(), 220);
    if (previousFocus && typeof previousFocus.focus === 'function') {
        setTimeout(() => previousFocus.focus(), 40);
    }
    previousFocus = null;
}

export function openSearch() {
    if (searchOverlay) {
        searchOverlay.querySelector('input')?.focus();
        return;
    }

    previousFocus = document.activeElement;
    const overlay = document.createElement('div');
    overlay.className = 'overlay search-overlay';
    overlay.innerHTML = `
        <div class="search-box" role="dialog" aria-modal="true" aria-label="Szukaj w GLQuest">
            <div class="search-field">
                ${icon('search')}
                <input type="search" placeholder="Szukaj lekcji, modułów, funkcji OpenGL…" autocomplete="off" spellcheck="false" aria-label="Szukaj">
                <kbd class="kbd">Esc</kbd>
            </div>
            <div class="search-results" data-search-results>${quickResults()}</div>
            <div class="search-foot">
                <span><kbd class="kbd">↑</kbd> <kbd class="kbd">↓</kbd> nawigacja</span>
                <span><kbd class="kbd">Enter</kbd> otwórz</span>
                <span><kbd class="kbd">Ctrl</kbd> + <kbd class="kbd">K</kbd> zamknij</span>
            </div>
        </div>`;
    document.getElementById('overlay-root')?.appendChild(overlay);
    requestAnimationFrame(() => overlay.classList.add('is-open'));
    searchOverlay = overlay;

    const input = overlay.querySelector('input');
    const results = overlay.querySelector('[data-search-results]');

    const update = () => {
        results.innerHTML = resultsHtml(input.value);
        results.scrollTop = 0;
    };
    input?.addEventListener('input', update);

    overlay.addEventListener('mousedown', (event) => {
        if (event.target === overlay) closeSearch();
    });
    overlay.addEventListener('click', (event) => {
        if (event.target.closest('[data-search-item]')) closeSearch();
    });
    overlay.addEventListener('keydown', (event) => {
        if (event.key === 'ArrowDown') {
            event.preventDefault();
            focusItem(1);
        } else if (event.key === 'ArrowUp') {
            event.preventDefault();
            focusItem(-1);
        } else if (event.key === 'Enter') {
            const focused = overlay.querySelector('[data-search-item].is-focused') || overlay.querySelector('[data-search-item]');
            if (focused) {
                event.preventDefault();
                focused.click();
            }
        } else if (event.key === 'Escape') {
            event.preventDefault();
            closeSearch();
        }
    });

    setTimeout(() => input?.focus(), 60);
}
