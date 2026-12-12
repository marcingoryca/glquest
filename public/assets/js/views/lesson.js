/* GLQuest — strona lekcji z materiałem, kodem i podglądem wyników */

import { Data } from '../data.js';
import { Store } from '../store.js';
import { icon } from '../icons.js';
import { mountContent, renderContent, renderObjectives } from '../lesson-content.js';
import {
    attachCopyButtons,
    closeModal,
    confetti,
    confirmDialog,
    debounce,
    escapeHtml,
    openModal,
    toast,
} from '../util.js';
import { breadcrumbs, lessonStatusBadge, modulePill } from '../components.js';

function completionCard(lesson) {
    const complete = Store.isComplete(lesson.id);
    if (complete) {
        return `
            <div class="completion-inner is-done">
                <span class="completion-icon">${icon('checkCircle')}</span>
                <div class="completion-copy">
                    <h2>Lekcja ukończona</h2>
                    <p>Materiał odhaczony. XP przyznajemy tylko raz — możesz wrócić do lekcji i skopiować kod w dowolnym momencie.</p>
                </div>
                <div class="completion-actions">
                    <span class="completion-xp">+${lesson.xp} XP</span>
                    <button class="btn btn-ghost btn-sm" type="button" data-undo>${icon('rotate')} Cofnij ukończenie</button>
                </div>
            </div>`;
    }
    return `
        <div class="completion-inner">
            <span class="completion-icon">${icon('target')}</span>
            <div class="completion-copy">
                <h2>Materiał opanowany?</h2>
                <p>Przeczytaj lekcję, przeanalizuj kod i przetestuj go w Visual Studio. Gdy wszystko działa, odhacz temat i odbierz XP.</p>
            </div>
            <div class="completion-actions">
                <span class="completion-xp">+${lesson.xp} XP</span>
                <button class="btn btn-primary" type="button" data-complete>${icon('check')} Oznacz jako ukończone</button>
            </div>
        </div>`;
}

function fileIcon(file) {
    if (/\.(vert|frag|comp|geom|tesc|tese|glsl)$/i.test(file)) return 'code';
    if (/\.(h|hpp)$/i.test(file)) return 'file';
    if (/\.(cpp|cc|cxx)$/i.test(file)) return 'code';
    return 'file';
}

function buildHtml(lesson, module) {
    const { previous, next } = Data.neighbors(lesson.id);
    const indexInModule = module.lessons.findIndex((item) => item.id === lesson.id) + 1;
    const files = Array.isArray(lesson.files) ? lesson.files : [];
    const stack = Array.isArray(module.stack) && module.stack.length
        ? module.stack
        : ['OpenGL 4.6', 'GLSL 4.60', 'C++20'];

    return `
        <div class="page page-wide lesson-page">
            <div class="crumbs lesson-crumbs">${breadcrumbs([
                { label: 'Pulpit', href: '#/dashboard' },
                { label: module.title, href: `#/module/${module.id}` },
                { label: lesson.title },
            ])}</div>

            <header class="lesson-hero" style="--module-color:${escapeHtml(module.color)}">
                <div class="lesson-hero-copy">
                    <div class="lesson-kicker">
                        ${modulePill(module)}
                        <span>Lekcja ${indexInModule} z ${module.lessons.length}</span>
                        <span>·</span>
                        <span>${escapeHtml(module.level)}</span>
                    </div>
                    <h1>${escapeHtml(lesson.title)}</h1>
                    <p class="lesson-summary">${escapeHtml(lesson.summary)}</p>
                    <div class="lesson-meta-row" data-lesson-status>
                        ${lessonStatusBadge(lesson.id)}
                        <span class="meta-chip">${icon('clock')} <strong>${lesson.minutes} min</strong></span>
                        <span class="meta-chip">${icon('bolt')} <strong>${lesson.xp} XP</strong></span>
                        <span class="meta-chip">${icon('gpu')} <strong>OpenGL 4.6</strong></span>
                        <span class="meta-chip">${icon('code')} <strong>${lesson.content.filter((block) => block.type === 'code').length}</strong> listingów</span>
                    </div>
                </div>
                <div class="lesson-hero-media" aria-hidden="true">
                    <img src="${escapeHtml(module.image)}" alt="">
                    <span class="hero-media-label">${icon('image')} Efekt końcowy modułu</span>
                </div>
            </header>

            ${renderObjectives(lesson.objectives)}

            <div class="lesson-layout">
                <article class="theory">
                    ${renderContent(lesson.content)}
                </article>

                <aside class="lesson-aside">
                    <div class="aside-card module-aside" style="--module-color:${escapeHtml(module.color)}">
                        <div class="aside-card-head">${icon('box')} W tym module</div>
                        <p>${escapeHtml(module.outcome)}</p>
                        <div class="aside-stack">
                            ${stack.map((tag) => `<span>${escapeHtml(tag)}</span>`).join('')}
                        </div>
                    </div>

                    ${files.length ? `
                    <div class="aside-card">
                        <div class="aside-card-head">${icon('file')} Pliki w projekcie</div>
                        <ul class="file-list">
                            ${files.map((file) => `<li>${icon(fileIcon(file))} <code>${escapeHtml(file)}</code></li>`).join('')}
                        </ul>
                    </div>` : ''}

                    <div class="aside-card">
                        <div class="aside-card-head">${icon('monitor')} Uruchom w Visual Studio</div>
                        <ol class="mini-steps">
                            <li>Otwórz projekt CMake z manifestem <code>vcpkg.json</code>.</li>
                            <li>Poczekaj na konfigurację i instalację pakietów.</li>
                            <li>Ustaw konfigurację <code>x64 Debug</code> i naciśnij <kbd class="kbd">F5</kbd>.</li>
                        </ol>
                        <p class="aside-note">Kod z lekcji wklejaj do plików projektu z lekcji <a href="#/lesson/srodowisko">1.1 — Środowisko</a>.</p>
                    </div>

                    <div class="aside-card note-card">
                        <div class="aside-card-head">${icon('save')} Notatnik lekcji <span class="note-state" data-note-state>Zapis lokalny</span></div>
                        <textarea class="note-input" data-note rows="5" placeholder="Co chcesz sprawdzić w Visual Studio? Zapisz tutaj swoje wnioski…"></textarea>
                    </div>
                </aside>
            </div>

            <section class="completion-card" data-completion>
                ${completionCard(lesson)}
            </section>

            <nav class="lesson-nav">
                ${previous
                    ? `<a class="lesson-nav-link" href="#/lesson/${escapeHtml(previous.id)}"><span class="dir">${icon('arrowLeft')}</span><span class="lesson-nav-text"><span class="lesson-nav-label">Poprzednia lekcja</span><span class="lesson-nav-title">${escapeHtml(previous.title)}</span></span></a>`
                    : `<span class="lesson-nav-link is-empty"></span>`}
                ${next
                    ? `<a class="lesson-nav-link next" href="#/lesson/${escapeHtml(next.id)}"><span class="lesson-nav-text"><span class="lesson-nav-label">Następna lekcja</span><span class="lesson-nav-title">${escapeHtml(next.title)}</span></span><span class="dir">${icon('arrowRight')}</span></a>`
                    : `<a class="lesson-nav-link next" href="#/modules"><span class="lesson-nav-text"><span class="lesson-nav-label">Koniec ścieżki</span><span class="lesson-nav-title">Wróć do modułów</span></span><span class="dir">${icon('check')}</span></a>`}
            </nav>
        </div>`;
}

export function lessonView(lessonId) {
    const lesson = Data.lesson(lessonId);
    if (!lesson) return null;
    const module = Data.module(lesson.moduleId);
    const html = buildHtml(lesson, module);

    function mount(root) {
        Store.markVisited(lesson.id);

        mountContent(root);
        attachCopyButtons(root);

        const status = root.querySelector('[data-lesson-status]');
        if (status) status.innerHTML = lessonStatusBadge(lesson.id);

        root.querySelectorAll('[data-zoom]').forEach((button) => {
            button.addEventListener('click', () => {
                const src = button.dataset.zoom;
                const img = button.querySelector('img');
                openModal({
                    title: 'Podgląd wyniku',
                    subtitle: img?.alt || '',
                    iconName: 'image',
                    size: 'modal-lg',
                    body: `<img class="lightbox-img" src="${escapeHtml(src)}" alt="${escapeHtml(img?.alt || '')}">`,
                    foot: `<button class="btn btn-soft" type="button" data-modal-close>${icon('x')} Zamknij</button>`,
                    onMount(node) {
                        node.querySelectorAll('[data-modal-close]').forEach((btn) => btn.addEventListener('click', closeModal));
                    },
                });
            });
        });

        /* ----------------------------- notatnik ----------------------------- */
        const note = root.querySelector('[data-note]');
        const noteState = root.querySelector('[data-note-state]');
        if (note) {
            note.value = Store.noteFor(lesson.id);
            const saveNote = debounce(() => {
                Store.saveNote(lesson.id, note.value);
                if (noteState) {
                    noteState.textContent = 'Zapisano';
                    setTimeout(() => { noteState.textContent = 'Zapis lokalny'; }, 1600);
                }
                const earned = Store.evaluateAchievements();
                earned.forEach((achievement) => toast('Nowe osiągnięcie!', achievement.title, 'success', 4800));
                document.dispatchEvent(new CustomEvent('glq:progress'));
            }, 500);
            note.addEventListener('input', () => {
                if (noteState) noteState.textContent = 'Pisanie…';
                saveNote();
            });
        }

        /* --------------------------- ukończenie --------------------------- */
        const completion = root.querySelector('[data-completion]');

        function bindCompletion() {
            if (!completion) return;
            completion.querySelector('[data-complete]')?.addEventListener('click', () => {
                const result = Store.completeLesson(lesson);
                if (status) status.innerHTML = lessonStatusBadge(lesson.id);
                completion.innerHTML = completionCard(lesson);

                if (result.firstTime) {
                    confetti({ amount: 120, y: 0.4 });
                    toast('Lekcja ukończona!', `+${result.xp} XP · ${Store.levelInfo().title}`, 'success');
                    if (result.leveledUp) {
                        setTimeout(() => toast(`Nowy poziom ${result.level}`, `Awansujesz na: ${Store.levelInfo().title}`, 'info', 5200), 480);
                    }
                    const moduleProgress = Store.moduleProgress(module.id);
                    if (moduleProgress.complete) {
                        setTimeout(() => toast('Moduł ukończony!', module.title, 'success', 5600), 900);
                    }
                    result.achievements.forEach((achievement, index) => {
                        setTimeout(() => toast('Nowe osiągnięcie!', achievement.title, 'success', 5200), 700 + index * 420);
                    });
                }
                document.dispatchEvent(new CustomEvent('glq:progress'));
                bindCompletion();
            });

            completion.querySelector('[data-undo]')?.addEventListener('click', async () => {
                const ok = await confirmDialog({
                    title: 'Cofnąć ukończenie?',
                    message: 'Lekcja wróci do stanu „w toku”, a XP z tej lekcji zniknie z licznika. Osiągnięcia już zdobyte zostaną zachowane.',
                    confirmLabel: 'Cofnij ukończenie',
                    iconName: 'rotate',
                });
                if (!ok) return;
                Store.uncompleteLesson(lesson.id);
                if (status) status.innerHTML = lessonStatusBadge(lesson.id);
                completion.innerHTML = completionCard(lesson);
                bindCompletion();
                document.dispatchEvent(new CustomEvent('glq:progress'));
                toast('Ukończenie cofnięte', 'Możesz wrócić do materiału w dowolnym momencie.', 'info');
            });
        }

        bindCompletion();
    }

    return { html, mount };
}
