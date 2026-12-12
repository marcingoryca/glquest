/* GLQuest — lista modułów i widok modułu */

import { Data } from '../data.js';
import { Store } from '../store.js';
import { icon } from '../icons.js';
import { escapeHtml, formatMinutes, formatNumber, plural, renderProgress } from '../util.js';
import { breadcrumbs, lessonRow, moduleCard } from '../components.js';

export function modulesView() {
    const done = Store.completedCount();
    const total = Data.totals.lessons || Data.lessons.length;
    const minutes = Data.totals.minutes || Data.modules.reduce((sum, m) => sum + (m.totalMinutes || 0), 0);
    const xp = Data.totals.xp || Data.lessons.reduce((sum, lesson) => sum + lesson.xp, 0);
    const codeBlocks = Data.totals.codeBlocks || 0;
    const images = Data.totals.images || 0;

    return `
        <div class="page">
            <div class="playground-hero">
                <div>
                    <span class="eyebrow">${icon('modules')} Program nauczania</span>
                    <h1>Wszystkie moduły</h1>
                    <p>Kompletny kurs nowoczesnego OpenGL: kontekst 4.6 i pierwszy trójkąt, potok graficzny, macierze i kamera, tekstury, oświetlenie, cienie, modele, framebuffery, PBR, IBL, SSAO, woda, compute shadery i architektura silnika. Każda lekcja zawiera gotowy kod C++/GLSL oraz podgląd efektu.</p>
                </div>
                <div class="hero-actions">
                    <span class="pill pill-xp">${icon('bolt')} ${formatNumber(xp)} XP do zdobycia</span>
                    <span class="pill">${icon('clock')} ${formatMinutes(minutes)}</span>
                    <span class="pill">${icon('code')} ${codeBlocks} listingów</span>
                </div>
            </div>

            <div class="stats-grid stats-grid--3">
                <div class="stat-card">
                    <span class="stat-icon green">${icon('checkCircle')}</span>
                    <div class="stat-body"><div class="stat-value">${done}<small>/ ${total}</small></div><div class="stat-label">Ukończone lekcje</div></div>
                </div>
                <div class="stat-card">
                    <span class="stat-icon">${icon('layers')}</span>
                    <div class="stat-body"><div class="stat-value">${Data.modules.length}</div><div class="stat-label">Modułów tematycznych</div></div>
                </div>
                <div class="stat-card">
                    <span class="stat-icon cyan">${icon('image')}</span>
                    <div class="stat-body"><div class="stat-value">${images}</div><div class="stat-label">Podglądów wyników</div></div>
                </div>
            </div>

            <div class="filter-row" style="margin-top:22px">
                <button class="chip is-active" type="button" data-module-filter="all">Wszystkie</button>
                <button class="chip" type="button" data-module-filter="Początkujący">Początkujący</button>
                <button class="chip" type="button" data-module-filter="Średni">Średni</button>
                <button class="chip" type="button" data-module-filter="Zaawansowany">Zaawansowany</button>
                <button class="chip" type="button" data-module-filter="Ekspert">Ekspert</button>
                <span class="spacer"></span>
                <a class="link-more" href="#/dashboard">${icon('dashboard')} Pulpit</a>
            </div>

            <div class="cards-grid" style="margin-top:14px" data-module-grid>
                ${Data.modules.map((module) => `<div data-module-level="${escapeHtml(module.level)}">${moduleCard(module)}</div>`).join('')}
            </div>
        </div>`;
}

export function mountModules(root) {
    const grid = root.querySelector('[data-module-grid]');
    if (!grid) return;
    const chips = Array.from(root.querySelectorAll('[data-module-filter]'));
    chips.forEach((chip) => {
        chip.addEventListener('click', () => {
            chips.forEach((item) => item.classList.toggle('is-active', item === chip));
            const level = chip.dataset.moduleFilter;
            Array.from(grid.children).forEach((wrapper) => {
                const matches = level === 'all' || wrapper.dataset.moduleLevel === level;
                wrapper.style.display = matches ? '' : 'none';
            });
        });
    });
}

export function moduleView(moduleId) {
    const module = Data.module(moduleId);
    if (!module) return null;
    const progress = Store.moduleProgress(module.id);
    const index = Data.modules.findIndex((item) => item.id === module.id);
    const previous = index > 0 ? Data.modules[index - 1] : null;
    const next = index >= 0 && index < Data.modules.length - 1 ? Data.modules[index + 1] : null;
    const nextLesson = module.lessons.find((lesson) => !Store.isComplete(lesson.id)) || module.lessons[0];

    return `
        <div class="page">
            <div class="crumbs" style="margin-bottom:16px">${breadcrumbs([
                { label: 'Pulpit', href: '#/dashboard' },
                { label: 'Moduły', href: '#/modules' },
                { label: `Moduł ${module.number}` },
            ])}</div>

            <section class="module-hero" style="--module-color:${escapeHtml(module.color)}">
                <div class="module-hero-inner">
                    <div class="module-hero-copy">
                        <span class="module-hero-icon">${icon(module.icon)}</span>
                        <span class="eyebrow" style="color:${escapeHtml(module.color)}">Moduł ${String(module.number).padStart(2, '0')} · ${escapeHtml(module.level)}</span>
                        <h1>${escapeHtml(module.title)}</h1>
                        <p class="module-hero-desc">${escapeHtml(module.description)}</p>
                        <div class="module-hero-stats">
                            <span class="meta-chip">${icon('book')} <strong>${module.lessons.length}</strong> ${plural(module.lessons.length, 'lekcja', 'lekcje', 'lekcji')}</span>
                            <span class="meta-chip">${icon('clock')} <strong>${formatMinutes(module.totalMinutes)}</strong></span>
                            <span class="meta-chip">${icon('bolt')} <strong>${formatNumber(module.totalXp)} XP</strong></span>
                            ${progress.complete ? `<span class="status-badge done">${icon('checkCircle')} Moduł ukończony</span>` : ''}
                        </div>
                        <div class="module-hero-progress">
                            ${renderProgress(progress.pct)}
                            <div class="progress-meta"><span>${progress.done} z ${progress.total} lekcji</span><span>${progress.pct}%</span></div>
                        </div>
                        <div class="module-stack">
                            ${(module.stack || []).map((tag) => `<span>${escapeHtml(tag)}</span>`).join('')}
                        </div>
                    </div>
                    <div class="module-hero-media">
                        <img src="${escapeHtml(module.image)}" alt="Podgląd efektu modułu: ${escapeHtml(module.title)}" loading="lazy">
                    </div>
                </div>
                <div class="module-outcome">${icon('target')} <strong>Efekt modułu:</strong> ${escapeHtml(module.outcome)}</div>
            </section>

            <div class="section-head" style="margin-top:26px">
                <div>
                    <h2 class="section-title">${icon('book')} Lekcje w module</h2>
                    <p class="section-sub">${escapeHtml(module.subtitle)}</p>
                </div>
                <a class="btn btn-primary" href="#/lesson/${escapeHtml(nextLesson.id)}">${icon(progress.done > 0 ? 'play' : 'arrowRight')} ${progress.done > 0 ? 'Kontynuuj moduł' : 'Zacznij moduł'}</a>
            </div>

            <div class="module-lesson-list">
                ${module.lessons.map((lesson) => lessonRow(lesson)).join('')}
            </div>

            <div class="lesson-nav">
                ${previous ? `<a class="lesson-nav-link" href="#/module/${escapeHtml(previous.id)}"><span class="dir">${icon('arrowLeft')}</span><span class="lesson-nav-text"><span class="lesson-nav-label">Poprzedni moduł</span><span class="lesson-nav-title">${escapeHtml(previous.title)}</span></span></a>` : `<span class="lesson-nav-link is-empty"></span>`}
                ${next ? `<a class="lesson-nav-link next" href="#/module/${escapeHtml(next.id)}"><span class="lesson-nav-text"><span class="lesson-nav-label">Następny moduł</span><span class="lesson-nav-title">${escapeHtml(next.title)}</span></span><span class="dir">${icon('arrowRight')}</span></a>` : `<span class="lesson-nav-link is-empty"></span>`}
            </div>
        </div>`;
}
