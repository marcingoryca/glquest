/* GLQuest — podgląd kodu w CodeMirror 5 */

import { Store } from './store.js';
import { escapeHtml } from './util.js';

const MODES = {
    cpp: 'text/x-c++src',
    h: 'text/x-c++src',
    glsl: 'text/x-glsl',
    vert: 'text/x-glsl',
    frag: 'text/x-glsl',
    comp: 'text/x-glsl',
    cmake: null,
    bash: null,
    shell: null,
    text: null,
    json: { name: 'javascript', json: true },
};

const LABELS = {
    cpp: 'C++20',
    h: 'C++20',
    glsl: 'GLSL 4.60',
    vert: 'Vertex shader',
    frag: 'Fragment shader',
    comp: 'Compute shader',
    cmake: 'CMake',
    bash: 'Terminal',
    shell: 'Terminal',
    text: 'Tekst',
    json: 'JSON',
};

function configure(cm, container) {
    cm.getWrapperElement().classList.add('glq-code');
    container.classList.add('is-ready');
}

/**
 * Tworzy tylko do odczytu podgląd kodu. Uprawnienia do edycji nie są
 * potrzebne: GLQuest nie kompiluje ani nie uruchamia kodu.
 */
export function createCodeViewer(container, code, lang = 'cpp') {
    if (!container) return null;
    const text = String(code ?? '');

    if (!window.CodeMirror) {
        container.innerHTML = `<pre class="code-fallback"><code>${escapeHtml(text)}</code></pre>`;
        return null;
    }

    const mode = MODES[lang] !== undefined ? MODES[lang] : null;
    const size = Number(Store.state.profile.editorFontSize) || 13;
    const wrap = Boolean(Store.state.profile.wordWrap);

    container.innerHTML = '';
    const cm = window.CodeMirror(container, {
        value: text,
        mode,
        theme: 'glquest',
        lineNumbers: Store.state.settings.lineNumbers !== false,
        lineWrapping: wrap,
        indentUnit: 4,
        tabSize: 4,
        indentWithTabs: false,
        readOnly: true,
        cursorBlinkRate: -1,
        viewportMargin: 40,
        scrollbarStyle: 'native',
        styleActiveLine: false,
    });

    const wrapper = cm.getWrapperElement();
    wrapper.style.fontSize = `${size}px`;
    wrapper.style.maxHeight = '520px';
    configure(cm, container);
    cm.refresh();

    return {
        refresh() {
            const nextSize = Number(Store.state.profile.editorFontSize) || 13;
            wrapper.style.fontSize = `${nextSize}px`;
            cm.setOption('lineWrapping', Boolean(Store.state.profile.wordWrap));
            cm.setOption('lineNumbers', Store.state.settings.lineNumbers !== false);
            cm.refresh();
        },
        destroy() {
            cm.getWrapperElement()?.remove();
        },
    };
}

export function languageLabel(lang) {
    return LABELS[lang] || String(lang || '').toUpperCase();
}
