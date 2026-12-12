/* GLQuest — osiągnięcia */

import { Store } from '../store.js';
import { icon } from '../icons.js';
import { escapeHtml, formatNumber, formatDate, pct, renderProgress } from '../util.js';

export function achievementsView() {
    const achievements = Store.achievements();
    const earned = achievements.filter((achievement) => achievement.earned);
    const percent = pct(earned.length, achievements.length);
    const level = Store.levelInfo();
    const streak = Store.currentStreak();

    return `
        <div class="page">
            <div class="playground-hero">
                <div>
                    <span class="eyebrow">${icon('trophy')} Twoje trofea</span>
                    <h1>Osiągnięcia</h1>
                    <p>Kamienie milowe nauki, serie dni i dowody na to, że renderer nie wygrywa pierwszym błędem. Odznaki przyznajemy automatycznie na podstawie postępów zapisanych w tej przeglądarce.</p>
                </div>
                <a class="btn btn-soft" href="#/dashboard">${icon('dashboard')} Wróć na pulpit</a>
            </div>

            <section class="achievements-hero" style="margin-top:22px">
                <div class="achievement-ring" style="--pct:${percent}"><span>${percent}%</span></div>
                <div class="achievements-hero-copy">
                    <h2>${earned.length} z ${achievements.length} odznak</h2>
                    <p>Poziom ${level.level} — ${escapeHtml(level.title)} · ${formatNumber(level.xp)} XP · seria ${streak} ${streak === 1 ? 'dnia' : 'dni'}</p>
                </div>
                <div style="margin-left:auto;display:flex;gap:8px;flex-wrap:wrap">
                    <span class="pill pill-xp">${icon('bolt')} ${formatNumber(level.xp)} XP</span>
                    <span class="pill pill-streak">${icon('flame')} ${streak}</span>
                </div>
            </section>

            <div class="achievement-grid">
                ${achievements.map((achievement) => `
                    <article class="achievement ${achievement.earned ? 'is-earned' : 'is-locked'}">
                        <span class="ach-icon">${icon(achievement.earned ? achievement.icon : 'lock')}</span>
                        <div class="ach-copy">
                            <div class="ach-title">
                                ${escapeHtml(achievement.title)}
                                ${achievement.earned ? `<span title="Zdobyte">${icon('checkCircle')}</span>` : ''}
                            </div>
                            <p class="ach-desc">${escapeHtml(achievement.desc)}</p>
                            ${achievement.earned
                                ? `<div class="ach-date">${icon('check')} ${formatDate(achievement.earnedAt)}</div>`
                                : `<div class="ach-progress">${renderProgress(achievement.pct)}<span>${achievement.displayValue}/${achievement.target}</span></div>`}
                        </div>
                    </article>`).join('')}
            </div>

            <section class="section">
                <div class="achievements-hero">
                    <span class="stat-icon amber" style="width:52px;height:52px">${icon('bolt')}</span>
                    <div class="achievements-hero-copy">
                        <h2>Jak zdobywać XP?</h2>
                        <p>XP przyznajemy wyłącznie za pierwsze ukończenie lekcji. Powtórki są bezpłatne i nie zabierają punktów. Osiągnięcia sprawdzają się przy każdym odhaczeniu lekcji oraz zapisie notatki.</p>
                    </div>
                </div>
            </section>
        </div>`;
}
