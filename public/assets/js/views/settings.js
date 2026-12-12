/* GLQuest — ustawienia i dane */

import { Data } from '../data.js';
import { Store } from '../store.js';
import { icon } from '../icons.js';
import {
    confirmDialog,
    downloadFile,
    escapeHtml,
    formatNumber,
    initials,
    toast,
} from '../util.js';

const THEMES = [
    { id: 'dark', label: 'Ciemny', icon: 'moon' },
    { id: 'light', label: 'Jasny', icon: 'sun' },
    { id: 'system', label: 'Systemowy', icon: 'monitor' },
];

function switchRow(id, title, desc, checked) {
    return `
        <div class="switch-row">
            <div class="switch-copy">
                <strong>${escapeHtml(title)}</strong>
                <span>${escapeHtml(desc)}</span>
            </div>
            <button class="switch ${checked ? 'is-on' : ''}" type="button" role="switch" aria-checked="${checked}" aria-label="${escapeHtml(title)}" data-switch="${id}"></button>
        </div>`;
}

export function settingsView() {
    const { profile, settings, stats } = Store.state;
    const meta = window.GLQUEST || {};
    const totals = Data.totals;
    const done = Store.completedCount();
    const xp = Store.totalXp();
    const notes = Object.values(Store.state.notes).filter((text) => String(text).trim().length > 0).length;

    return `
        <div class="page">
            <div class="playground-hero">
                <div>
                    <span class="eyebrow">${icon('settings')} Personalizacja</span>
                    <h1>Ustawienia</h1>
                    <p>Dostosuj wygląd i podgląd kodu. Wszystkie dane — postęp, notatki i ustawienia — trzymamy wyłącznie w <code>localStorage</code> tej przeglądarki.</p>
                </div>
            </div>

            <div class="settings-grid">
                <div>
                    <section class="setting-card">
                        <h2>${icon('user')} Profil</h2>
                        <p>Imię pojawia się na pulpicie i w powitaniach.</p>
                        <div class="profile-summary">
                            <span class="avatar" data-avatar>${escapeHtml(initials(profile.name))}</span>
                            <div class="profile-summary-info">
                                <strong data-profile-name>${escapeHtml(profile.name)}</strong>
                                <span data-profile-meta>Poziom ${Store.levelInfo().level} · ${formatNumber(xp)} XP · ${done} ukończonych lekcji</span>
                            </div>
                        </div>
                        <div class="field">
                            <label for="profile-name">Nazwa wyświetlana</label>
                            <input class="input" id="profile-name" type="text" maxlength="40" value="${escapeHtml(profile.name)}" autocomplete="nickname" data-name-input>
                            <span class="hint">Zmień i kliknij poza polem — zapisujemy automatycznie.</span>
                        </div>
                    </section>

                    <section class="setting-card">
                        <h2>${icon('sun')} Wygląd</h2>
                        <p>Motyw zapisuje się natychmiast i obowiązuje przy następnym otwarciu.</p>
                        <div class="segmented" style="margin-top:15px" role="group" aria-label="Motyw">
                            ${THEMES.map((theme) => `<button type="button" class="${profile.theme === theme.id ? 'is-active' : ''}" data-theme-choice="${theme.id}">${icon(theme.icon)} ${theme.label}</button>`).join('')}
                        </div>
                        ${switchRow('confetti', 'Konfetti', 'Świętuj ukończone lekcje animacją.', settings.confetti)}
                        ${switchRow('reduceMotion', 'Ogranicz animacje', 'Wyłącza animacje interfejsu poza niezbędnymi.', settings.reduceMotion)}
                    </section>

                    <section class="setting-card">
                        <h2>${icon('code')} Podgląd kodu</h2>
                        <p>Ustawienia dotyczą listingów C++ i GLSL w lekcjach oraz ściągawce.</p>
                        <div class="field">
                            <label for="font-size">Rozmiar czcionki</label>
                            <select class="select" id="font-size" data-font-size>
                                ${[12, 13, 14, 15, 16, 17, 18].map((size) => `<option value="${size}" ${profile.editorFontSize === size ? 'selected' : ''}>${size} px</option>`).join('')}
                            </select>
                        </div>
                        <div class="field">
                            <label for="tab-size">Szerokość wcięcia</label>
                            <select class="select" id="tab-size" data-tab-size>
                                ${[2, 4, 8].map((size) => `<option value="${size}" ${profile.tabSize === size ? 'selected' : ''}>${size} spacje</option>`).join('')}
                            </select>
                        </div>
                        ${switchRow('wordWrap', 'Zawijanie linii', 'Długie linie będą łamane w listingach.', profile.wordWrap)}
                        ${switchRow('lineNumbers', 'Numery linii', 'Pokaż numerację po lewej stronie kodu.', settings.lineNumbers)}
                        ${switchRow('autosave', 'Autozapis notatek', 'Zapisuj notatki lekcji podczas pisania.', settings.autosave)}
                    </section>
                </div>

                <div>
                    <section class="setting-card">
                        <h2>${icon('save')} Twoje dane</h2>
                        <p>Zrób kopię postępów albo przenieś je na inną przeglądarkę.</p>
                        <div class="data-actions">
                            <button class="btn btn-soft" type="button" data-export>${icon('download')} Eksportuj JSON</button>
                            <button class="btn btn-soft" type="button" data-import>${icon('upload')} Importuj</button>
                            <input type="file" accept="application/json,.json" hidden data-import-file>
                        </div>
                        <div class="about-list">
                            <div class="about-row"><span>Ukończone lekcje</span><strong>${done} / ${totals.lessons}</strong></div>
                            <div class="about-row"><span>Punkty XP</span><strong>${formatNumber(xp)}</strong></div>
                            <div class="about-row"><span>Notatki</span><strong>${notes}</strong></div>
                            <div class="about-row"><span>Odwiedzone lekcje</span><strong>${formatNumber(stats.visits || 0)}</strong></div>
                        </div>
                    </section>

                    <section class="setting-card danger-zone">
                        <h2>${icon('alert')} Strefa ryzyka</h2>
                        <p>Operacje nieodwracalne — najpierw zrób eksport, jeśli chcesz zachować postęp.</p>
                        <div class="data-actions">
                            <button class="btn btn-soft" type="button" data-reset-progress>${icon('rotate')} Wyczyść postęp</button>
                            <button class="btn btn-danger" type="button" data-reset-all>${icon('trash')} Usuń wszystko</button>
                        </div>
                    </section>

                    <section class="setting-card">
                        <h2>${icon('info')} O platformie</h2>
                        <p>GLQuest 1.0 — statyczna akademia grafiki 3D z podglądem kodu i renderów. Bez kompilatora i bez wykonywania kodu w przeglądarce.</p>
                        <div class="about-list">
                            <div class="about-row"><span>Standard</span><strong>${escapeHtml(meta.standard || 'OpenGL 4.6 Core')}</strong></div>
                            <div class="about-row"><span>Shadery</span><strong>GLSL 4.60</strong></div>
                            <div class="about-row"><span>Język projektów</span><strong>C++20</strong></div>
                            <div class="about-row"><span>Zawartość</span><strong>${totals.modules} modułów · ${totals.lessons} lekcji</strong></div>
                            <div class="about-row"><span>Listingi kodu</span><strong>${totals.codeBlocks || 0}</strong></div>
                            <div class="about-row"><span>Zapis postępu</span><strong>localStorage</strong></div>
                            <div class="about-row"><span>Wersja</span><strong>1.0.0</strong></div>
                        </div>
                    </section>
                </div>
            </div>
        </div>`;
}

export function mountSettings(root) {
    const nameInput = root.querySelector('[data-name-input]');
    const saveName = () => {
        const value = (nameInput?.value || '').trim() || 'Kursant';
        if (nameInput) nameInput.value = value;
        Store.setProfile({ name: value });
        const name = root.querySelector('[data-profile-name]');
        const avatar = root.querySelector('[data-avatar]');
        if (name) name.textContent = value;
        if (avatar) avatar.textContent = initials(value);
        document.dispatchEvent(new CustomEvent('glq:progress'));
        toast('Profil zapisany', '', 'success', 1800);
    };
    nameInput?.addEventListener('blur', saveName);
    nameInput?.addEventListener('keydown', (event) => {
        if (event.key === 'Enter') {
            event.preventDefault();
            nameInput.blur();
        }
    });

    root.querySelectorAll('[data-theme-choice]').forEach((button) => {
        button.addEventListener('click', () => {
            const theme = button.dataset.themeChoice;
            Store.setTheme(theme);
            root.querySelectorAll('[data-theme-choice]').forEach((item) => item.classList.toggle('is-active', item === button));
            document.dispatchEvent(new CustomEvent('glq:progress'));
        });
    });

    root.querySelector('[data-font-size]')?.addEventListener('change', (event) => {
        Store.setProfile({ editorFontSize: Number(event.target.value) || 13 });
        toast('Rozmiar czcionki zapisany', 'Zadziała przy następnym otwarciu lekcji.', 'info', 2400);
    });

    root.querySelector('[data-tab-size]')?.addEventListener('change', (event) => {
        Store.setProfile({ tabSize: Number(event.target.value) || 4 });
        toast('Wcięcie zapisane', '', 'success', 1800);
    });

    const switchMap = {
        confetti: { group: 'settings', key: 'confetti', label: 'Konfetti' },
        reduceMotion: { group: 'settings', key: 'reduceMotion', label: 'Ograniczenie animacji' },
        wordWrap: { group: 'profile', key: 'wordWrap', label: 'Zawijanie linii' },
        lineNumbers: { group: 'settings', key: 'lineNumbers', label: 'Numery linii' },
        autosave: { group: 'settings', key: 'autosave', label: 'Autozapis notatek' },
    };

    root.querySelectorAll('[data-switch]').forEach((button) => {
        button.addEventListener('click', () => {
            const id = button.dataset.switch;
            const config = switchMap[id];
            if (!config) return;
            const next = !button.classList.contains('is-on');
            button.classList.toggle('is-on', next);
            button.setAttribute('aria-checked', String(next));
            if (config.group === 'settings') {
                Store.setSettings({ [config.key]: next });
            } else {
                Store.setProfile({ [config.key]: next });
            }
            document.dispatchEvent(new CustomEvent('glq:progress'));
            toast(`${config.label}: ${next ? 'włączone' : 'wyłączone'}`, '', 'info', 1700);
        });
    });

    root.querySelector('[data-export]')?.addEventListener('click', () => {
        const stamp = new Date().toISOString().slice(0, 10);
        downloadFile(`glquest-postep-${stamp}.json`, Store.exportData());
        toast('Eksport gotowy', 'Plik JSON został pobrany.', 'success');
    });

    const fileInput = root.querySelector('[data-import-file]');
    root.querySelector('[data-import]')?.addEventListener('click', () => fileInput?.click());
    fileInput?.addEventListener('change', async () => {
        const file = fileInput.files?.[0];
        if (!file) return;
        try {
            const text = await file.text();
            const ok = await confirmDialog({
                title: 'Importować postęp?',
                message: 'Obecne postępy w tej przeglądarce zostaną zastąpione danymi z pliku. Zrób eksport, jeśli chcesz je zachować.',
                confirmLabel: 'Importuj',
                iconName: 'upload',
            });
            if (!ok) return;
            Store.importData(text);
            toast('Import zakończony', 'Odświeżamy aplikację…', 'success');
            setTimeout(() => location.reload(), 700);
        } catch (error) {
            toast('Nie udało się zaimportować', error.message, 'error');
        } finally {
            fileInput.value = '';
        }
    });

    root.querySelector('[data-reset-progress]')?.addEventListener('click', async () => {
        const ok = await confirmDialog({
            title: 'Wyczyścić postęp?',
            message: 'Usuniemy ukończone lekcje, XP, serię dni, osiągnięcia i notatki. Profil i ustawienia zostaną zachowane.',
            confirmLabel: 'Wyczyść postęp',
            danger: true,
            iconName: 'rotate',
        });
        if (!ok) return;
        Store.resetProgress();
        toast('Postęp wyczyszczony', 'Zaczynasz od nowa.', 'success');
        setTimeout(() => location.reload(), 600);
    });

    root.querySelector('[data-reset-all]')?.addEventListener('click', async () => {
        const ok = await confirmDialog({
            title: 'Usunąć wszystkie dane?',
            message: 'To usunie postęp, notatki, profil i ustawienia z tej przeglądarki. Operacja jest nieodwracalna.',
            confirmLabel: 'Usuń wszystko',
            danger: true,
            iconName: 'trash',
        });
        if (!ok) return;
        Store.resetAll();
        toast('Dane usunięte', 'Przywracamy ustawienia domyślne.', 'success');
        setTimeout(() => location.reload(), 600);
    });
}
