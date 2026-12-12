/* GLQuest — pulpit */

import { Data } from '../data.js';
import { Store } from '../store.js';
import { icon } from '../icons.js';
import { escapeHtml, formatMinutes, formatNumber, pct, renderProgress } from '../util.js';
import { activityCard, lessonRow, moduleCard, statCard } from '../components.js';

const STACK = ['OpenGL 4.6 Core', 'GLSL 4.60', 'C++20', 'GLFW', 'GLM', 'Assimp', 'stb_image'];

export function dashboardView() {
    const done = Store.completedCount();
    const total = Data.totals.lessons || Data.lessons.length;
    const xp = Store.totalXp();
    const level = Store.levelInfo();
    const streak = Store.currentStreak();
    const minutes = Store.completedMinutes();
    const name = (Store.state.profile.name || 'Kursant').trim().split(/\s+/)[0] || 'Kursant';
    const next = Data.nextIncomplete((id) => Store.isComplete(id));
    const allDone = !next && total > 0;
    const nextModule = next ? Data.module(next.moduleId) : null;
    const moduleProgress = nextModule ? Store.moduleProgress(nextModule.id) : null;

    const continueCard = allDone ? `
        <div class="next-card">
            <div class="next-top">
                <span class="next-label">${icon('crown')} Komplet</span>
                <span class="next-module">Cała ścieżka</span>
            </div>
            <h2 class="next-title">Masz za sobą cały kurs OpenGL! 🎉</h2>
            <p class="next-desc">Ukończone ${total} lekcji, ${formatNumber(xp)} XP i ${formatMinutes(minutes)} nauki. Wracaj do ściągawki i buduj własne sceny w Visual Studio.</p>
            <div class="next-foot">
                <a class="btn btn-primary" href="#/reference">${icon('book')} Otwórz ściągawkę</a>
                <a class="btn btn-soft" href="#/achievements">${icon('trophy')} Zobacz osiągnięcia</a>
            </div>
        </div>` : `
        <div class="next-card">
            <div class="next-top">
                <span class="next-label">${icon('play')} ${done === 0 ? 'Zacznij tutaj' : 'Kontynuuj naukę'}</span>
                <span class="next-module">${escapeHtml(nextModule.title)} · ${next.moduleNumber}/${Data.modules.length}</span>
            </div>
            <h2 class="next-title">${escapeHtml(next.title)}</h2>
            <p class="next-desc">${escapeHtml(next.summary)}</p>
            <div class="next-meta">
                <span class="meta-chip">${icon('clock')} <strong>${next.minutes} min</strong></span>
                <span class="meta-chip">${icon('bolt')} <strong>${next.xp} XP</strong></span>
                <span class="meta-chip">${icon('code')} <strong>${next.content.filter((block) => block.type === 'code').length}</strong> listingów</span>
                <span class="meta-chip">${icon('image')} <strong>${next.content.filter((block) => block.type === 'image' || block.type === 'gallery').length}</strong> podglądów</span>
            </div>
            <div class="next-foot">
                <a class="btn btn-primary" href="#/lesson/${escapeHtml(next.id)}">${icon('play')} ${done === 0 ? 'Rozpocznij lekcję' : 'Wróć do lekcji'}</a>
                <div class="next-progress">
                    ${renderProgress(moduleProgress.pct)}
                    <div class="progress-meta"><span>Moduł: ${moduleProgress.done}/${moduleProgress.total} lekcji</span><span>${moduleProgress.pct}%</span></div>
                </div>
            </div>
        </div>`;

    return `
        <div class="page">
            <section class="hero glq-hero">
                <div class="hero-copy">
                    <span class="eyebrow">${icon('sparkles')} Nowoczesny OpenGL 4.6 Core</span>
                    <h1 class="hero-title">Cześć, ${escapeHtml(name)}. <span class="grad">Zbuduj własny renderer.</span></h1>
                    <p class="hero-sub">${done === 0
                        ? `${total} lekcji o prawdziwej grafice 3D: od pierwszego trójkąta i shaderów, przez PBR, cienie i post-processing, aż po compute shadery i architekturę silnika. Zero kompilatora w przeglądarce — kod uruchamiasz w Visual Studio.`
                        : `Masz za sobą <strong>${done} z ${total}</strong> lekcji. Do kolejnego poziomu zostało ${Math.max(0, level.next - xp)} XP. Każda lekcja to gotowy kod i podgląd efektu, który możesz odtworzyć lokalnie.`}</p>
                    <div class="hero-actions">
                        <a class="btn btn-primary" href="${allDone ? '#/reference' : `#/lesson/${escapeHtml(next.id)}`}">${icon(allDone ? 'book' : 'play')} ${allDone ? 'Otwórz ściągawkę' : (done === 0 ? 'Zacznij od trójkąta' : 'Kontynuuj naukę')}</a>
                        <a class="btn btn-soft" href="#/modules">${icon('modules')} Przeglądaj moduły</a>
                    </div>
                    <div class="stack-strip" aria-label="Technologie kursu">
                        ${STACK.map((item) => `<span>${escapeHtml(item)}</span>`).join('')}
                    </div>
                </div>
                <div class="hero-art" aria-hidden="true">
                    <div class="hero-render">
                        <img src="assets/img/mod-fundamenty.svg" alt="">
                        <div class="hero-render-grid"></div>
                        <span class="orbit-chip c1">${icon('checkCircle')} ${done}/${total} lekcji</span>
                        <span class="orbit-chip c2">${icon('bolt')} ${formatNumber(xp)} XP</span>
                        <span class="orbit-chip c3">${icon('flame')} ${streak} dni serii</span>
                    </div>
                </div>
            </section>

            <div class="stats-grid">
                ${statCard('book', `${done}<small>/ ${total}</small>`, 'Ukończone lekcje', 'green')}
                ${statCard('bolt', formatNumber(xp), 'Punkty doświadczenia')}
                ${statCard('flame', `${streak}<small>${streak === 1 ? ' dzień' : ' dni'}</small>`, 'Seria nauki', 'orange')}
                ${statCard('clock', formatMinutes(minutes), 'Czas z lekcjami', 'cyan')}
            </div>

            <div class="dash-grid">
                ${continueCard}
                ${activityCard()}
            </div>

            <section class="section">
                <div class="section-head">
                    <div>
                        <h2 class="section-title">${icon('modules')} Twoja ścieżka</h2>
                        <p class="section-sub">${Data.modules.length} modułów — od konfiguracji Visual Studio po zaawansowane techniki GPU.</p>
                    </div>
                    <a class="link-more" href="#/modules">Wszystkie moduły ${icon('arrowRight')}</a>
                </div>
                <div class="cards-grid">
                    ${Data.modules.slice(0, 6).map(moduleCard).join('')}
                </div>
            </section>

            <section class="section">
                <div class="section-head">
                    <div>
                        <h2 class="section-title">${icon('gpu')} Jak wygląda droga?</h2>
                        <p class="section-sub">Trzy etapy, które prowadzą od pojedynczego trójkąta do kompletnej sceny.</p>
                    </div>
                </div>
                <div class="path-grid">
                    <div class="path-card">
                        <span class="path-step">01</span>
                        <h3>Fundamenty</h3>
                        <p>Okno, kontekst 4.6, VAO/VBO, shadery, macierze, kamera i tekstury. Wszystko od zera, bez ukrywania kodu.</p>
                        <span class="path-tags">OpenGL · GLSL · GLM</span>
                    </div>
                    <div class="path-card">
                        <span class="path-step">02</span>
                        <h3>Efekty</h3>
                        <p>Oświetlenie, cienie, HDR i bloom, deferred shading, PBR, IBL, SSAO, woda i cząsteczki na GPU.</p>
                        <span class="path-tags">Framebuffery · Compute · PBR</span>
                    </div>
                    <div class="path-card">
                        <span class="path-step">03</span>
                        <h3>Produkcja</h3>
                        <p>Architektura renderera, render graph, zasoby, profilowanie i projekt końcowy z checklistą optymalizacji.</p>
                        <span class="path-tags">Render graph · Debug · AZDO</span>
                    </div>
                </div>
            </section>

            <section class="section">
                <div class="section-head">
                    <div>
                        <h2 class="section-title">${icon('glasses')} Twój poziom: ${level.level} — ${escapeHtml(level.title)}</h2>
                        <p class="section-sub">${level.into} / ${level.needed} XP do poziomu ${level.level + 1}. XP zdobywasz tylko za pierwsze ukończenie lekcji.</p>
                    </div>
                    <a class="link-more" href="#/achievements">Osiągnięcia ${icon('arrowRight')}</a>
                </div>
                <div class="card level-card">
                    ${renderProgress(level.pct)}
                    <div class="progress-meta"><span>${formatNumber(xp)} XP łącznie</span><span>Poziom ${level.level}</span></div>
                </div>
            </section>

            ${done > 0 ? `
            <section class="section">
                <div class="section-head">
                    <div>
                        <h2 class="section-title">${icon('clock')} Ostatnio ukończone</h2>
                        <p class="section-sub">Powtórka nigdy nie boli — wróć do dowolnego tematu.</p>
                    </div>
                </div>
                <div class="module-lesson-list">
                    ${Data.lessons.filter((lesson) => Store.isComplete(lesson.id)).slice(-4).reverse().map((lesson) => lessonRow(lesson)).join('')}
                </div>
            </section>` : ''}
        </div>`;
}
