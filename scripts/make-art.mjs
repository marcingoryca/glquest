/* GLQuest — generator deterministycznych podglądów SVG.
 *
 * Nie używamy zewnętrznych bibliotek graficznych: każdy obraz to ręcznie
 * złożona scena SVG (gradienty, siatki, cienie), która pokazuje efekt kodu
 * z danej lekcji. Skrypt uruchamiamy raz: `node scripts/make-art.mjs`.
 */

import { mkdir, writeFile } from 'node:fs/promises';
import { dirname, join } from 'node:path';
import { fileURLToPath } from 'node:url';

const ROOT = join(dirname(fileURLToPath(import.meta.url)), '..');
const OUT = join(ROOT, 'public', 'assets', 'img');

const W = 1200;
const H = 750;

const PALETTES = {
    emerald: { a: '#10b981', b: '#34d399', c: '#6ee7b7', d: '#0f766e' },
    cyan: { a: '#22d3ee', b: '#67e8f9', c: '#a5f3fc', d: '#0e7490' },
    teal: { a: '#2dd4bf', b: '#5eead4', c: '#99f6e4', d: '#115e59' },
    lime: { a: '#a3e635', b: '#bef264', c: '#d9f99d', d: '#4d7c0f' },
    amber: { a: '#fbbf24', b: '#fcd34d', c: '#fde68a', d: '#b45309' },
    rose: { a: '#fb7185', b: '#fda4af', c: '#fecdd3', d: '#9f1239' },
    violet: { a: '#a78bfa', b: '#c4b5fd', c: '#ddd6fe', d: '#5b21b6' },
};

function rng(seed) {
    let s = seed >>> 0;
    return () => {
        s |= 0;
        s = (s + 0x6d2b79f5) | 0;
        let t = Math.imul(s ^ (s >>> 15), 1 | s);
        t = (t + Math.imul(t ^ (t >>> 7), 61 | t)) ^ t;
        return ((t ^ (t >>> 14)) >>> 0) / 4294967296;
    };
}

function hash(text) {
    let h = 2166136261;
    for (let i = 0; i < text.length; i++) {
        h ^= text.charCodeAt(i);
        h = Math.imul(h, 16777619);
    }
    return h >>> 0;
}

function esc(value) {
    return String(value).replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;');
}

/* ------------------------------- scena ------------------------------- */

function frame(id, body, palette = 'emerald', extraDefs = '') {
    const p = PALETTES[palette] || PALETTES.emerald;
    return `<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 ${W} ${H}" width="${W}" height="${H}" role="img">
  <defs>
    <linearGradient id="${id}-bg" x1="0" y1="0" x2="0" y2="1">
      <stop offset="0" stop-color="#0a1512"/>
      <stop offset=".55" stop-color="#06100d"/>
      <stop offset="1" stop-color="#030806"/>
    </linearGradient>
    <radialGradient id="${id}-halo" cx="50%" cy="42%" r="58%">
      <stop offset="0" stop-color="${p.a}" stop-opacity=".30"/>
      <stop offset=".45" stop-color="${p.a}" stop-opacity=".10"/>
      <stop offset="1" stop-color="${p.a}" stop-opacity="0"/>
    </radialGradient>
    <linearGradient id="${id}-metal" x1="0" y1="0" x2="1" y2="1">
      <stop offset="0" stop-color="${p.c}"/>
      <stop offset=".5" stop-color="${p.b}"/>
      <stop offset="1" stop-color="${p.d}"/>
    </linearGradient>
    <linearGradient id="${id}-panel" x1="0" y1="0" x2="0" y2="1">
      <stop offset="0" stop-color="#14211c"/>
      <stop offset="1" stop-color="#0a1310"/>
    </linearGradient>
    <radialGradient id="${id}-sphere" cx="34%" cy="28%" r="78%">
      <stop offset="0" stop-color="${p.c}"/>
      <stop offset=".42" stop-color="${p.b}"/>
      <stop offset=".78" stop-color="${p.a}"/>
      <stop offset="1" stop-color="${p.d}"/>
    </radialGradient>
    <linearGradient id="${id}-floor" x1="0" y1="0" x2="0" y2="1">
      <stop offset="0" stop-color="${p.a}" stop-opacity="0"/>
      <stop offset="1" stop-color="${p.a}" stop-opacity=".13"/>
    </linearGradient>
    <pattern id="${id}-grid" width="46" height="46" patternUnits="userSpaceOnUse">
      <path d="M46 0H0V46" fill="none" stroke="${p.c}" stroke-opacity=".09" stroke-width="1"/>
    </pattern>
    <pattern id="${id}-checker" width="56" height="56" patternUnits="userSpaceOnUse">
      <rect width="28" height="28" fill="${p.c}" fill-opacity=".20"/>
      <rect x="28" y="28" width="28" height="28" fill="${p.c}" fill-opacity=".20"/>
      <rect x="28" width="28" height="28" fill="${p.a}" fill-opacity=".08"/>
      <rect y="28" width="28" height="28" fill="${p.a}" fill-opacity=".08"/>
    </pattern>
    <filter id="${id}-glow" x="-45%" y="-45%" width="190%" height="190%">
      <feGaussianBlur stdDeviation="16" result="blur"/>
      <feMerge><feMergeNode in="blur"/><feMergeNode in="SourceGraphic"/></feMerge>
    </filter>
    <filter id="${id}-soft" x="-30%" y="-30%" width="160%" height="160%">
      <feGaussianBlur stdDeviation="26"/>
    </filter>
    ${extraDefs}
  </defs>
  <rect width="${W}" height="${H}" fill="url(#${id}-bg)"/>
  <rect width="${W}" height="${H}" fill="url(#${id}-halo)"/>
  <rect width="${W}" height="${H}" fill="url(#${id}-grid)" opacity=".55"/>
  ${body}
  <rect x="1" y="1" width="${W - 2}" height="${H - 2}" rx="2" fill="none" stroke="${p.c}" stroke-opacity=".08"/>
</svg>`;
}

function floorBase(id, horizon = 500, palette = 'emerald') {
    const p = PALETTES[palette] || PALETTES.emerald;
    const lines = [];
    for (let i = 0; i < 9; i++) {
        const y = horizon + Math.pow(i / 8, 1.7) * (H - horizon);
        lines.push(`<line x1="0" y1="${y.toFixed(1)}" x2="${W}" y2="${y.toFixed(1)}" stroke="${p.c}" stroke-opacity="${(0.04 + i * 0.012).toFixed(3)}"/>`);
    }
    for (let i = -8; i <= 8; i++) {
        const x = W / 2 + i * 95;
        lines.push(`<line x1="${W / 2}" y1="${horizon}" x2="${x}" y2="${H}" stroke="${p.c}" stroke-opacity=".055"/>`);
    }
    return `<g>${lines.join('')}<rect y="${horizon}" width="${W}" height="${H - horizon}" fill="url(#${id}-floor)"/></g>`;
}

function sphere(id, cx, cy, r, palette = 'emerald', highlight = true) {
    const p = PALETTES[palette] || PALETTES.emerald;
    return `<g>
    <ellipse cx="${cx}" cy="${cy + r * 1.06}" rx="${r * 0.92}" ry="${r * 0.18}" fill="#000" opacity=".45" filter="url(#${id}-soft)"/>
    <circle cx="${cx}" cy="${cy}" r="${r}" fill="url(#${id}-sphere)"/>
    <circle cx="${cx}" cy="${cy}" r="${r}" fill="none" stroke="${p.c}" stroke-opacity=".35"/>
    ${highlight ? `<ellipse cx="${cx - r * 0.34}" cy="${cy - r * 0.4}" rx="${r * 0.24}" ry="${r * 0.16}" fill="#fff" opacity=".38" transform="rotate(-28 ${cx} ${cy})"/>` : ''}
  </g>`;
}

function cube(id, x, y, s, palette = 'emerald', opacity = 1) {
    const p = PALETTES[palette] || PALETTES.emerald;
    const h = s * 0.58;
    return `<g opacity="${opacity}">
    <ellipse cx="${x}" cy="${y + s * 0.78}" rx="${s * 0.82}" ry="${s * 0.2}" fill="#000" opacity=".38" filter="url(#${id}-soft)"/>
    <polygon points="${x},${y - s * 0.5} ${x + s},${y} ${x},${y + s * 0.5} ${x - s},${y}" fill="${p.b}" opacity=".92"/>
    <polygon points="${x - s},${y} ${x},${y + s * 0.5} ${x},${y + s * 0.5 + h} ${x - s},${y + h}" fill="${p.d}"/>
    <polygon points="${x + s},${y} ${x},${y + s * 0.5} ${x},${y + s * 0.5 + h} ${x + s},${y + h}" fill="${p.a}" opacity=".72"/>
    <polygon points="${x},${y - s * 0.5} ${x + s},${y} ${x},${y + s * 0.5} ${x - s},${y}" fill="none" stroke="${p.c}" stroke-opacity=".5"/>
  </g>`;
}

function wireSphere(id, cx, cy, r, palette = 'cyan', rings = 9) {
    const p = PALETTES[palette] || PALETTES.cyan;
    const parts = [`<circle cx="${cx}" cy="${cy}" r="${r}" fill="${p.a}" fill-opacity=".05" stroke="${p.b}" stroke-opacity=".55"/>`];
    for (let i = 1; i < rings; i++) {
        const y = cy - r + (i / rings) * r * 2;
        const rx = Math.sqrt(Math.max(0, r * r - (y - cy) * (y - cy)));
        parts.push(`<ellipse cx="${cx}" cy="${y.toFixed(1)}" rx="${rx.toFixed(1)}" ry="${(rx * 0.22).toFixed(1)}" fill="none" stroke="${p.b}" stroke-opacity=".3"/>`);
    }
    for (let i = 1; i < rings; i++) {
        const rx = (i / rings) * r;
        parts.push(`<ellipse cx="${cx}" cy="${cy}" rx="${rx.toFixed(1)}" ry="${r}" fill="none" stroke="${p.b}" stroke-opacity=".22"/>`);
    }
    return `<g>${parts.join('')}</g>`;
}

function lightBlob(id, x, y, r, palette = 'amber') {
    const p = PALETTES[palette] || PALETTES.amber;
    return `<g filter="url(#${id}-glow)">
    <circle cx="${x}" cy="${y}" r="${r}" fill="${p.b}" opacity=".5"/>
    <circle cx="${x}" cy="${y}" r="${r * 0.42}" fill="#fff" opacity=".85"/>
  </g>`;
}

function panel(id, x, y, w, h, title, lines, palette = 'emerald', mono = true) {
    const p = PALETTES[palette] || PALETTES.emerald;
    const rows = lines.map((line, i) => {
        if (typeof line !== 'string') {
            return `<rect x="${x + 18}" y="${y + 58 + i * 26}" width="${line.w}" height="8" rx="4" fill="${line.color || p.b}" opacity="${line.op || 0.5}"/>`;
        }
        return `<text x="${x + 18}" y="${y + 62 + i * 26}" fill="${p.c}" fill-opacity=".82" font-family="${mono ? 'ui-monospace,Consolas,monospace' : 'Arial,sans-serif'}" font-size="14">${esc(line)}</text>`;
    }).join('');
    return `<g>
    <rect x="${x}" y="${y}" width="${w}" height="${h}" rx="14" fill="url(#${id}-panel)" stroke="${p.c}" stroke-opacity=".2"/>
    <rect x="${x}" y="${y}" width="${w}" height="38" rx="14" fill="${p.a}" fill-opacity=".10"/>
    <circle cx="${x + 20}" cy="${y + 19}" r="4" fill="${p.b}"/>
    <text x="${x + 36}" y="${y + 24}" fill="${p.c}" font-family="Arial,sans-serif" font-size="13" font-weight="bold" letter-spacing="1">${esc(title)}</text>
    ${rows}
  </g>`;
}

function arrow(id, x1, y1, x2, y2, palette = 'emerald') {
    const p = PALETTES[palette] || PALETTES.emerald;
    return `<g stroke="${p.b}" stroke-opacity=".7" stroke-width="2" fill="none">
    <line x1="${x1}" y1="${y1}" x2="${x2}" y2="${y2}"/>
    <path d="M${x2 - 7} ${y2 - 5} L${x2} ${y2} L${x2 - 7} ${y2 + 5}"/>
  </g>`;
}

function label(x, y, text, palette = 'emerald', size = 15, opacity = 0.9, anchor = 'middle') {
    const p = PALETTES[palette] || PALETTES.emerald;
    return `<text x="${x}" y="${y}" fill="${p.c}" fill-opacity="${opacity}" font-family="ui-monospace,Consolas,monospace" font-size="${size}" text-anchor="${anchor}" letter-spacing="1">${esc(text)}</text>`;
}

/* ----------------------------- sceny 3D ----------------------------- */

function sceneTriangle(id, p = 'emerald') {
    return `<g filter="url(#${id}-glow)">
      <polygon points="600,140 940,600 260,600" fill="url(#${id}-metal)" opacity=".92"/>
    </g>
    <polygon points="600,140 940,600 260,600" fill="none" stroke="${PALETTES[p].c}" stroke-opacity=".8" stroke-width="2"/>
    <g fill="${PALETTES[p].c}">
      <circle cx="600" cy="140" r="7"/><circle cx="940" cy="600" r="7"/><circle cx="260" cy="600" r="7"/>
    </g>
    ${label(600, 678, 'glDrawArrays(GL_TRIANGLES, 0, 3)')}`;
}

function sceneQuad(id, p = 'teal') {
    const grad = `<linearGradient id="${id}-v" x1="0" y1="0" x2="1" y2="0">
      <stop offset="0" stop-color="#fb7185"/><stop offset=".5" stop-color="#fbbf24"/><stop offset="1" stop-color="#22d3ee"/></linearGradient>`;
    return `<rect x="0" y="0" width="0" height="0" fill="none"/>${grad ? '' : ''}
    <g>
      <ellipse cx="600" cy="640" rx="360" ry="60" fill="#000" opacity=".35" filter="url(#${id}-soft)"/>
      <polygon points="330,300 870,300 990,600 210,600" fill="url(#${id}-v)" opacity=".9"/>
      <polygon points="330,300 870,300 990,600 210,600" fill="none" stroke="#e8fff7" stroke-opacity=".5"/>
      <g fill="#052e22">
        <circle cx="330" cy="300" r="8"/><circle cx="870" cy="300" r="8"/>
        <circle cx="210" cy="600" r="8"/><circle cx="990" cy="600" r="8"/>
      </g>
      ${label(600, 666, 'EBO + interpolacja atrybutów')}
    </g>`;
}

function sceneWindow(id, p = 'emerald') {
    const body = `
    <rect x="230" y="90" width="740" height="500" rx="16" fill="#08120f" stroke="${PALETTES[p].b}" stroke-opacity=".45" stroke-width="2"/>
    <rect x="230" y="90" width="740" height="40" rx="16" fill="#0d1a16"/>
    <circle cx="260" cy="110" r="6" fill="#fb7185"/><circle cx="282" cy="110" r="6" fill="#fbbf24"/><circle cx="304" cy="110" r="6" fill="#34d399"/>
    ${label(600, 116, 'GLQuest — kontekst 4.6 Core')}
    <polygon points="600,220 810,500 390,500" fill="url(#${id}-metal)" opacity=".85" filter="url(#${id}-glow)"/>
    ${label(600, 640, 'glfwCreateWindow(1280, 720, ...)')}`;
    return body;
}

function sceneBuffers(id, p = 'cyan') {
    const blocks = [
        ['VAO', 120, 'emerald'], ['VBO', 260, 'cyan'], ['EBO', 400, 'teal'], ['Shader', 540, 'lime'],
    ];
    const body = blocks.map(([name, x, pal], i) => `
      <g>
        <rect x="${x}" y="250" width="110" height="${110 + i * 22}" rx="10" fill="${PALETTES[pal].a}" fill-opacity=".14" stroke="${PALETTES[pal].b}" stroke-opacity=".5"/>
        ${label(x + 55, 286, name, pal, 16)}
        <rect x="${x + 14}" y="310" width="82" height="8" rx="4" fill="${PALETTES[pal].b}" opacity=".35"/>
        <rect x="${x + 14}" y="328" width="60" height="8" rx="4" fill="${PALETTES[pal].b}" opacity=".25"/>
      </g>`).join('');
    return `${floorBase(id, 520, p)}${blocks.map(() => '').join('')}
    ${body}
    ${arrow(id, 230, 200, 315, 200, p)}${arrow(id, 370, 200, 455, 200, p)}${arrow(id, 510, 200, 595, 200, p)}
    ${label(600, 260, 'Obiekty OpenGL 4.6 (VAO · VBO · EBO)', p, 17)}
    ${label(600, 660, 'glCreateVertexArrays / glNamedBufferData', p, 14)}`;
}

function scenePipeline(id) {
    const steps = [
        ['Vertex', 'we/wy'], ['Tessellation', 'opcjonalnie'], ['Geometry', 'opcjonalnie'],
        ['Raster', 'fragmenty'], ['Fragment', 'kolor'], ['Blend', 'framebuffer'],
    ];
    const startX = 90;
    const gap = 178;
    const boxes = steps.map(([name, sub], i) => {
        const x = startX + i * gap;
        const pal = ['emerald', 'cyan', 'teal', 'lime', 'amber', 'violet'][i];
        return `<g>
          <rect x="${x}" y="280" width="140" height="110" rx="14" fill="${PALETTES[pal].a}" fill-opacity=".14" stroke="${PALETTES[pal].b}" stroke-opacity=".55"/>
          ${label(x + 70, 328, name, pal, 16)}
          ${label(x + 70, 356, sub, pal, 11, 0.6)}
        </g>${i < steps.length - 1 ? arrow(id, x + 140, 335, x + gap, 335, pal) : ''}`;
    }).join('');
    return `${label(600, 180, 'POTOK GRAFICZNY OPENGL 4.6', 'emerald', 24, 0.9)}
    ${label(600, 214, 'programowalne etapy + rasteryzacja', 'emerald', 13, 0.5)}
    ${boxes}
    ${label(600, 470, 'Każdy etap to osobny program GLSL lub stały etap sprzętowy.', 'cyan', 14, 0.6)}
    ${label(600, 620, '#version 460 core', 'lime', 18)}`;
}

function sceneGlsl(id, p = 'lime') {
    const code = [
        '#version 460 core',
        'layout (location = 0) in vec3 aPos;',
        'layout (location = 1) in vec2 aUv;',
        'out vec2 vUv;',
        'uniform mat4 uMvp;',
        'void main() {',
        '    vUv = aUv;',
        '    gl_Position = uMvp * vec4(aPos, 1.0);',
        '}',
    ];
    return `${panel(id, 260, 120, 680, 420, 'basic.vert — GLSL 4.60', code, p)}
    <g opacity=".85">
      ${lightBlob(id, 990, 180, 30, 'cyan')}
      ${lightBlob(id, 180, 600, 22, 'emerald')}
    </g>
    ${label(600, 620, 'atrybuty → interpolacja → fragment', p, 15, 0.7)}`;
}

function sceneUv(id, p = 'teal') {
    return `${floorBase(id, 420, p)}
    <g transform="translate(600 430) skewX(-26) scale(1 .5)">
      <rect x="-360" y="-360" width="720" height="720" fill="url(#${id}-checker)" stroke="${PALETTES[p].b}" stroke-opacity=".5"/>
      ${[0, 120, 240, 360].map((v, i) => `<line x1="-360" y1="${-360 + v}" x2="360" y2="${-360 + v}" stroke="${PALETTES[p].c}" stroke-opacity=".16"/>`).join('')}
    </g>
    ${label(600, 240, 'UV (0,0) → (1,1)', p, 20)}
    ${label(600, 690, 'wrapping: REPEAT · CLAMP_TO_EDGE · MIRRORED_REPEAT', p, 13, 0.6)}`;
}

function sceneFbo(id, p = 'violet') {
    return `${panel(id, 90, 190, 420, 330, 'SCENA', ['render do tekstury', { w: 300, op: 0.25 }], 'cyan')}
    ${arrow(id, 520, 355, 610, 355, p)}
    ${panel(id, 620, 190, 220, 330, 'FBO', ['GL_COLOR_ATTACHMENT0', 'GL_DEPTH_ATTACHMENT', { w: 150 }, { w: 110 }], p)}
    ${arrow(id, 850, 355, 940, 355, p)}
    ${panel(id, 950, 250, 200, 210, 'EKRAN', ['fullscreen quad', { w: 140 }], 'amber')}
    ${label(600, 620, 'render-to-texture → post-processing → swap buffers', p, 15, 0.7)}`;
}

function sceneSpaces(id) {
    const steps = ['Lokalna', 'Świat', 'Widok', 'Clip', 'NDC', 'Okno'];
    const boxes = steps.map((name, i) => {
        const x = 80 + i * 178;
        const pal = ['emerald', 'cyan', 'teal', 'lime', 'amber', 'violet'][i];
        return `<g><rect x="${x}" y="300" width="140" height="90" rx="12" fill="${PALETTES[pal].a}" fill-opacity=".13" stroke="${PALETTES[pal].b}" stroke-opacity=".5"/>
        ${label(x + 70, 350, name, pal, 16)}</g>${i < 5 ? arrow(id, x + 140, 345, x + 178, 345, pal) : ''}`;
    }).join('');
    const mats = ['model', 'view', 'projection', '÷ w', 'viewport'];
    return `${label(600, 200, 'PRZESTRZENIE WSPÓŁRZĘDNYCH', 'emerald', 24)}
    ${boxes}
    ${mats.map((m, i) => label(150 + i * 178, 432, m, 'cyan', 12, 0.6)).join('')}
    ${label(600, 620, 'uMVP = projection · view · model', 'lime', 18)}`;
}

function sceneCamera(id, p = 'cyan') {
    const body = `${floorBase(id, 480, p)}
    ${cube(id, 420, 480, 90, 'emerald')}
    ${cube(id, 640, 520, 70, 'teal')}
    ${cube(id, 820, 470, 55, 'lime')}
    <g>
      <ellipse cx="600" cy="620" rx="150" ry="34" fill="none" stroke="${PALETTES[p].b}" stroke-opacity=".45" stroke-dasharray="6 6"/>
      ${label(600, 700, 'kamera: lookAt(eye, target, up)', p, 15, 0.7)}
      ${lightBlob(id, 600, 610, 14, 'cyan')}
    </g>`;
    return body;
}

function sceneFrustum(id, p = 'lime') {
    return `${floorBase(id, 520, p)}
    <g opacity=".9">
      <polygon points="600,120 260,620 940,620" fill="${PALETTES[p].a}" fill-opacity=".08" stroke="${PALETTES[p].b}" stroke-opacity=".55"/>
      <polygon points="470,290 730,290 830,520 370,520" fill="none" stroke="${PALETTES[p].c}" stroke-opacity=".4"/>
      <line x1="600" y1="120" x2="600" y2="600" stroke="${PALETTES[p].c}" stroke-opacity=".3"/>
    </g>
    ${cube(id, 600, 470, 50, 'emerald', 0.7)}
    ${label(600, 690, 'fov · aspect · near · far', p, 16, 0.7)}`;
}

function sceneHierarchy(id, p = 'teal') {
    const nodes = [
        [600, 180, 'root'], [450, 320, 'torso'], [740, 320, 'head'],
        [380, 470, 'ramię L'], [520, 470, 'ramię P'], [700, 470, 'kamera'],
    ];
    const lines = [[0, 1], [0, 2], [1, 3], [1, 4], [2, 5]].map(([a, b]) =>
        `<line x1="${nodes[a][0]}" y1="${nodes[a][1]}" x2="${nodes[b][0]}" y2="${nodes[b][1]}" stroke="${PALETTES[p].b}" stroke-opacity=".35" stroke-width="2"/>`).join('');
    const dots = nodes.map(([x, y, name], i) => `<g>
      <circle cx="${x}" cy="${y}" r="26" fill="${PALETTES[p].a}" fill-opacity=".16" stroke="${PALETTES[p].b}" stroke-opacity=".6"/>
      ${label(x, y + 5, String(i), p, 15)}
      ${label(x, y + 48, name, p, 11, 0.55)}
    </g>`).join('');
    return `${lines}${dots}
    ${label(600, 660, 'macierz świata = parent.world · local', p, 15, 0.7)}`;
}

function sceneCrate(id, p = 'amber') {
    return `<g transform="translate(600 380)">
      <ellipse cx="0" cy="250" rx="250" ry="46" fill="#000" opacity=".45" filter="url(#${id}-soft)"/>
      <polygon points="0,-220 260,-90 0,40 -260,-90" fill="#b45309" opacity=".9"/>
      <polygon points="-260,-90 0,40 0,300 -260,170" fill="#78350f"/>
      <polygon points="260,-90 0,40 0,300 260,170" fill="#92400e"/>
      <g stroke="#fbbf24" stroke-opacity=".55" stroke-width="3">
        <line x1="-260" y1="-90" x2="0" y2="40"/><line x1="260" y1="-90" x2="0" y2="40"/>
        <line x1="-260" y1="40" x2="0" y2="170"/><line x1="260" y1="40" x2="0" y2="170"/>
        <line x1="0" y1="-220" x2="0" y2="40"/><line x1="0" y1="40" x2="0" y2="300"/>
      </g>
    </g>
    ${label(600, 690, 'stb_image → GL_RGBA8 + sRGB', p, 15, 0.7)}`;
}

function sceneFiltering(id, p = 'cyan') {
    const cell = 56;
    const pix = [];
    for (let y = 0; y < 7; y++) for (let x = 0; x < 9; x++) {
        const on = (x + y) % 2 === 0;
        pix.push(`<rect x="${250 + x * cell}" y="${170 + y * cell}" width="${cell}" height="${cell}" fill="${on ? PALETTES[p].b : '#0a1512'}" opacity="${on ? .8 : .8}"/>`);
    }
    return `<g>${pix.join('')}</g>
    <rect x="248" y="168" width="${cell * 9 + 4}" height="${cell * 7 + 4}" fill="none" stroke="${PALETTES[p].c}" stroke-opacity=".5"/>
    ${label(600, 620, 'NEAREST vs LINEAR + mipmapy', p, 17)}
    ${label(600, 660, 'glTextureParameteri(... GL_LINEAR_MIPMAP_LINEAR)', p, 13, 0.55)}`;
}

function sceneArray(id, p = 'violet') {
    const layers = [0, 1, 2, 3].map((i) => {
        const y = 220 + i * 92;
        return `<g transform="translate(600 ${y}) skewX(-28)">
          <rect x="-260" y="-40" width="520" height="72" rx="6" fill="${PALETTES[p].a}" fill-opacity="${0.1 + i * 0.06}" stroke="${PALETTES[p].b}" stroke-opacity=".45"/>
          ${label(0, 6, `warstwa ${i}`, p, 13, 0.7)}
        </g>`;
    }).join('');
    return `${layers}${label(600, 690, 'GL_TEXTURE_2D_ARRAY — jeden sampler, N warstw', p, 15, 0.7)}`;
}

function sceneNormalMap(id, p = 'teal') {
    const r = rng(hash('normal'));
    const bumps = Array.from({ length: 46 }, () => {
        const x = 330 + r() * 540;
        const y = 220 + r() * 320;
        const rad = 12 + r() * 26;
        return `<circle cx="${x.toFixed(0)}" cy="${y.toFixed(0)}" r="${rad.toFixed(0)}" fill="none" stroke="${PALETTES[p].c}" stroke-opacity="${(0.12 + r() * 0.25).toFixed(2)}"/>`;
    }).join('');
    return `${sphere(id, 600, 360, 230, p, true)}
    <circle cx="600" cy="360" r="230" fill="none" stroke="${PALETTES[p].c}" stroke-opacity=".18"/>
    <g clip-path="none" opacity=".55">${bumps}</g>
    ${label(600, 690, 'tangent space: T · B · N', p, 16, 0.7)}`;
}

function scenePhong(id) {
    return `${floorBase(id, 520, 'emerald')}
    ${sphere(id, 340, 400, 140, 'rose')}
    ${sphere(id, 600, 400, 140, 'emerald')}
    ${sphere(id, 860, 400, 140, 'cyan')}
    ${lightBlob(id, 600, 190, 34, 'amber')}
    ${label(600, 690, 'ambient + diffuse + specular', 'emerald', 16, 0.7)}`;
}

function sceneLights(id) {
    return `${floorBase(id, 540, 'violet')}
    ${cube(id, 400, 460, 80, 'violet')}
    ${cube(id, 650, 500, 60, 'cyan')}
    ${lightBlob(id, 300, 260, 26, 'amber')}
    ${lightBlob(id, 720, 220, 22, 'rose')}
    ${lightBlob(id, 960, 320, 18, 'cyan')}
    <g stroke="${PALETTES.amber.b}" stroke-opacity=".18">
      <line x1="300" y1="260" x2="400" y2="460"/><line x1="720" y1="220" x2="650" y2="500"/>
    </g>
    ${label(600, 690, 'directional · point · spot', 'violet', 16, 0.7)}`;
}

function sceneShadow(id, p = 'cyan') {
    return `${floorBase(id, 470, p)}
    <g>
      <ellipse cx="430" cy="620" rx="230" ry="52" fill="#000" opacity=".5" transform="skewX(-28)"/>
      <ellipse cx="760" cy="560" rx="150" ry="34" fill="#000" opacity=".45" transform="skewX(-28)"/>
    </g>
    ${cube(id, 430, 400, 95, 'emerald')}
    ${cube(id, 760, 360, 60, 'teal')}
    ${lightBlob(id, 920, 150, 34, 'amber')}
    ${label(600, 690, 'shadow map + PCF 3×3', p, 16, 0.7)}`;
}

function sceneCsm(id, p = 'lime') {
    const bands = [['#065f46', 480], ['#047857', 540], ['#059669', 600]].map(([c, y], i) =>
        `<path d="M0 ${y} L${W} ${y - 40 + i * 20} L${W} ${H} L0 ${H} Z" fill="${c}" opacity=".3"/>`).join('');
    return `${bands}${floorBase(id, 470, p)}
    ${cube(id, 300, 430, 55, 'emerald')}${cube(id, 480, 460, 45, 'teal')}
    ${cube(id, 880, 420, 40, 'lime')}${cube(id, 1040, 460, 30, 'emerald')}
    ${label(600, 690, 'kaskady 0–3 · stabilizacja · bias', p, 15, 0.7)}`;
}

function sceneModel(id, p = 'amber') {
    return `${floorBase(id, 560, p)}
    <g transform="translate(600 300)">
      <rect x="-120" y="-80" width="240" height="380" rx="6" fill="#1c1917" stroke="#fbbf24" stroke-opacity=".4"/>
      ${[0, 1, 2, 3].map((i) => `<rect x="${-70 + i * 40}" y="-40" width="18" height="300" fill="#292524" stroke="#fbbf24" stroke-opacity=".25"/>`).join('')}
      <polygon points="-170,-80 170,-80 130,-130 -130,-130" fill="#44403c" stroke="#fbbf24" stroke-opacity=".35"/>
    </g>
    ${label(600, 690, 'Assimp → Mesh → Material', p, 16, 0.7)}`;
}

function sceneInstancing(id, p = 'cyan') {
    const cubes = [];
    for (let row = 0; row < 3; row++) {
        for (let col = 0; col < 7; col++) {
            const pal = ['emerald', 'cyan', 'teal', 'lime'][(row + col) % 4];
            cubes.push(cube(id, 260 + col * 115 + row * 18, 360 + row * 95, 34, pal, 0.9));
        }
    }
    return `${floorBase(id, 470, p)}${cubes.join('')}
    ${label(600, 700, 'glDrawElementsInstanced — 21 instancji, 1 draw call', p, 14, 0.65)}`;
}

function sceneCulling(id, p = 'lime') {
    const visible = [[380, 430], [520, 470], [660, 440], [800, 490]];
    const hidden = [[150, 380], [1000, 400], [940, 210]];
    const body = visible.map(([x, y]) => cube(id, x, y, 55, 'emerald')).join('') +
        hidden.map(([x, y]) => cube(id, x, y, 40, 'rose', 0.28)).join('');
    return `${floorBase(id, 460, p)}
    <polygon points="600,140 220,640 980,640" fill="${PALETTES[p].a}" fill-opacity=".05" stroke-dasharray="8 6" stroke="${PALETTES[p].b}" stroke-opacity=".35"/>
    ${body}
    ${label(600, 700, 'frustum culling: AABB vs 6 płaszczyzn', p, 14, 0.65)}`;
}

function sceneIndirect(id, p = 'violet') {
    return `${panel(id, 90, 150, 470, 260, 'COMMAND BUFFER', [
        'count=64  instanceCount=1',
        'firstIndex=0  baseVertex=0',
        'count=128 instanceCount=1',
        { w: 300, op: 0.22 },
    ], 'violet')}
    ${panel(id, 90, 450, 470, 170, 'GPU CULLING', [
        'compute → indirect buffer',
        { w: 260, op: 0.2 },
    ], 'cyan')}
    ${arrow(id, 560, 300, 660, 300, p)}
    <g transform="translate(880 380)">
      ${[0, 1, 2].map((i) => `<rect x="${-160 + i * 110}" y="-140" width="86" height="280" rx="8" fill="${PALETTES.emerald.a}" fill-opacity=".14" stroke="${PALETTES.emerald.b}" stroke-opacity=".5"/>`).join('')}
      ${label(0, 180, 'glMultiDrawElementsIndirect', p, 12, 0.7)}
    </g>
    ${label(600, 690, 'AZDO — minimalizacja narzutu CPU', p, 14, 0.65)}`;
}

function sceneBloom(id) {
    return `<rect width="${W}" height="${H}" fill="#03070a"/>
    ${floorBase(id, 560, 'amber')}
    ${lightBlob(id, 420, 380, 90, 'amber')}
    ${lightBlob(id, 660, 330, 70, 'rose')}
    ${lightBlob(id, 850, 430, 55, 'cyan')}
    <g fill="none" stroke="${PALETTES.amber.b}" stroke-opacity=".18">
      <circle cx="420" cy="380" r="150"/><circle cx="420" cy="380" r="220"/>
    </g>
    ${label(600, 690, 'HDR → bright pass → blur → composite', 'amber', 15, 0.7)}`;
}

function sceneGBuffer(id) {
    const channels = [
        ['Albedo', 'RGB8', 'emerald'], ['Normal', 'RGB16F', 'cyan'],
        ['Position', 'RGB16F', 'teal'], ['Rough/Metal', 'RGBA8', 'lime'],
    ];
    return `${channels.map(([name, fmt, pal], i) => {
        const x = 90 + i * 264;
        return `<g>
          <rect x="${x}" y="200" width="220" height="260" rx="14" fill="${PALETTES[pal].a}" fill-opacity=".13" stroke="${PALETTES[pal].b}" stroke-opacity=".5"/>
          ${label(x + 110, 250, name, pal, 17)}
          ${label(x + 110, 280, fmt, pal, 12, 0.55)}
          <rect x="${x + 30}" y="320" width="160" height="100" rx="8" fill="#050c09" stroke="${PALETTES[pal].b}" stroke-opacity=".3"/>
          ${label(x + 110, 376, 'RT' + i, pal, 13, 0.5)}
        </g>`;
    }).join('')}
    ${arrow(id, 600, 520, 600, 570, 'cyan')}
    ${label(600, 620, 'G-buffer → deferred lighting pass', 'cyan', 16, 0.75)}`;
}

function sceneSsao(id, p = 'cyan') {
    const r = rng(hash('ssao'));
    const creases = Array.from({ length: 4 }, (_, i) => {
        const x = 320 + i * 150;
        const y = 400 + (i % 2) * 60;
        return `<rect x="${x}" y="${y}" width="86" height="70" fill="none" stroke="${PALETTES[p].c}" stroke-opacity=".35"/>
        <ellipse cx="${x + 6}" cy="${y + 70}" rx="80" ry="18" fill="#000" opacity="${(0.28 + r() * 0.3).toFixed(2)}"/>`;
    }).join('');
    return `${floorBase(id, 430, p)}${creases}
    <g stroke="${PALETTES[p].b}" stroke-opacity=".3" fill="none">
      <circle cx="600" cy="390" r="120"/><circle cx="600" cy="390" r="190"/>
      ${Array.from({ length: 12 }, (_, i) => {
        const a = (i / 12) * Math.PI * 2;
        return `<line x1="600" y1="390" x2="${600 + Math.cos(a) * 190}" y2="${390 + Math.sin(a) * 80}"/>`;
      }).join('')}
    </g>
    ${label(600, 690, 'hemisphere sampling + blur + composite', p, 15, 0.7)}`;
}

function scenePostfx(id) {
    return `<defs>
      <linearGradient id="${id}-fx" x1="0" x2="1">
        <stop offset="0" stop-color="#22d3ee"/><stop offset=".6" stop-color="#10b981"/><stop offset="1" stop-color="#a3e635"/>
      </linearGradient>
    </defs>
    <g>
      <rect x="90" y="150" width="1020" height="450" rx="18" fill="#050c09" stroke="${PALETTES.emerald.b}" stroke-opacity=".35"/>
      <circle cx="420" cy="370" r="140" fill="url(#${id}-fx)" opacity=".75"/>
      <rect x="660" y="238" width="300" height="264" fill="#0b1713" stroke="${PALETTES.cyan.b}" stroke-opacity=".45"/>
      <path d="M660 370h300" stroke="${PALETTES.cyan.c}" stroke-opacity=".3"/>
      ${label(600, 660, 'FXAA · vignette · chromatic aberration', 'lime', 16, 0.7)}
    </g>`;
}

function scenePbr(id) {
    const cols = ['rose', 'amber', 'emerald', 'cyan'];
    return `${floorBase(id, 540, 'emerald')}
    ${cols.map((pal, i) => sphere(id, 250 + i * 235, 390, 95, pal)).join('')}
    ${label(250, 560, 'rough', 'rose', 12, 0.5)}${label(485, 560, 'satin', 'amber', 12, 0.5)}
    ${label(720, 560, 'gloss', 'emerald', 12, 0.5)}${label(955, 560, 'metal', 'cyan', 12, 0.5)}
    ${label(600, 690, 'GGX · Smith · Fresnel-Schlick', 'emerald', 16, 0.7)}`;
}

function scenePbrMaps(id) {
    const maps = [
        ['Albedo', 'emerald', 0.85], ['Metallic', 'cyan', 0.35],
        ['Roughness', 'lime', 0.55], ['AO', 'amber', 0.7],
    ];
    return `${maps.map(([name, pal, op], i) => {
        const x = 90 + i * 264;
        return `<g>
          <rect x="${x}" y="170" width="220" height="300" rx="12" fill="url(#${id}-checker)" opacity=".55" stroke="${PALETTES[pal].b}" stroke-opacity=".5"/>
          <rect x="${x}" y="170" width="220" height="300" rx="12" fill="${PALETTES[pal].a}" opacity="${op * 0.25}"/>
          ${label(x + 110, 520, name, pal, 15, 0.75)}
        </g>`;
    }).join('')}
    ${label(600, 640, 'PBR: albedo · metallic · roughness · ambient occlusion', 'emerald', 15, 0.65)}
    ${label(600, 686, 'sRGB tylko dla albedo i emisji', 'cyan', 13, 0.5)}`;
}

function sceneIbl(id, p = 'cyan') {
    return `<defs>
      <radialGradient id="${id}-env" cx="50%" cy="40%" r="70%">
        <stop offset="0" stop-color="#a5f3fc"/><stop offset=".35" stop-color="#22d3ee"/>
        <stop offset=".7" stop-color="#0e7490"/><stop offset="1" stop-color="#04120f"/>
      </radialGradient>
    </defs>
    <rect x="120" y="110" width="960" height="420" rx="18" fill="url(#${id}-env)" opacity=".45"/>
    ${[0, 1, 2, 3].map((i) => `<rect x="${140 + i * 230}" y="120" width="${190 - i * 20}" height="380" rx="10" fill="#04120f" opacity="${0.1 + i * 0.12}" stroke="${PALETTES[p].c}" stroke-opacity=".15"/>`).join('')}
    ${sphere(id, 600, 360, 150, 'cyan')}
    ${label(600, 630, 'irradiance map · prefiltered env · BRDF LUT', p, 15, 0.7)}
    ${label(600, 676, 'split-sum approximation', 'emerald', 13, 0.5)}`;
}

function sceneMaterials(id) {
    return `${floorBase(id, 540, 'violet')}
    ${sphere(id, 400, 380, 120, 'violet')}
    ${sphere(id, 700, 400, 120, 'cyan')}
    <g fill="none" stroke="${PALETTES.violet.c}" stroke-opacity=".35">
      <ellipse cx="400" cy="330" rx="150" ry="38"/>
      <ellipse cx="700" cy="350" rx="150" ry="38"/>
    </g>
    ${label(400, 530, 'clearcoat', 'violet', 13, 0.6)}${label(700, 550, 'anisotropy', 'cyan', 13, 0.6)}
    ${label(600, 690, 'warstwy BRDF ponad bazowym PBR', 'violet', 15, 0.7)}`;
}

function sceneWater(id, p = 'cyan') {
    const waves = Array.from({ length: 14 }, (_, i) => {
        const y = 380 + i * 26;
        return `<path d="M0 ${y} Q 150 ${y - 18} 300 ${y} T 600 ${y} T 900 ${y} T 1200 ${y}" fill="none" stroke="${PALETTES[p].b}" stroke-opacity="${(0.32 - i * 0.017).toFixed(3)}"/>`;
    }).join('');
    return `${floorBase(id, 340, p)}
    ${Array.from({ length: 4 }, (_, i) => `<rect x="${260 + i * 220}" y="120" width="70" height="190" fill="${PALETTES.emerald.a}" opacity=".16" stroke="${PALETTES.emerald.b}" stroke-opacity=".3"/>`).join('')}
    <rect y="340" width="${W}" height="${H - 340}" fill="url(#${id}-floor)"/>
    ${waves}
    ${lightBlob(id, 880, 140, 28, 'amber')}
    ${label(600, 700, 'reflection · refraction · normal waves', p, 15, 0.7)}`;
}

function sceneParticles(id) {
    const r = rng(hash('particles'));
    const dots = Array.from({ length: 150 }, () => {
        const x = 120 + r() * 960;
        const y = 140 + r() * 480;
        const rad = 1 + r() * 4;
        const pal = ['amber', 'cyan', 'emerald', 'rose'][Math.floor(r() * 4)];
        return `<circle cx="${x.toFixed(0)}" cy="${y.toFixed(0)}" r="${rad.toFixed(1)}" fill="${PALETTES[pal].b}" opacity="${(0.3 + r() * 0.6).toFixed(2)}"/>`;
    }).join('');
    return `<rect width="${W}" height="${H}" fill="#040a08"/>
    <g filter="url(#${id}-glow)">${dots}</g>
    ${label(600, 690, 'compute shader → SSBO → glDrawArraysInstanced', 'cyan', 14, 0.65)}`;
}

function sceneGodrays(id) {
    const rays = Array.from({ length: 9 }, (_, i) => {
        const x = 480 + i * 40;
        return `<polygon points="${x},120 ${x + 60},120 ${x + 220},750 ${x - 60},750" fill="${PALETTES.amber.a}" opacity="${(0.05 + (i % 3) * 0.02).toFixed(3)}"/>`;
    }).join('');
    return `<rect width="${W}" height="${H}" fill="#050a07"/>
    ${rays}
    <g transform="translate(560 300)">
      <rect x="-120" y="0" width="240" height="320" fill="#0a1310" stroke="${PALETTES.emerald.b}" stroke-opacity=".35"/>
      ${Array.from({ length: 3 }, (_, i) => `<rect x="${-80 + i * 60}" y="60" width="26" height="260" fill="#050a07"/>`).join('')}
    </g>
    ${lightBlob(id, 600, 120, 36, 'amber')}
    ${label(600, 700, 'occlusion buffer → radial blur', 'amber', 15, 0.7)}`;
}

function sceneGrass(id) {
    const r = rng(hash('grass'));
    const blades = [];
    for (let i = 0; i < 260; i++) {
        const x = 80 + r() * 1040;
        const base = 560 + r() * 120;
        const h = 30 + r() * 80;
        const lean = (r() - 0.5) * 34;
        const pal = ['emerald', 'lime', 'teal'][Math.floor(r() * 3)];
        blades.push(`<path d="M${x.toFixed(0)} ${base.toFixed(0)} Q ${(x + lean * 0.4).toFixed(0)} ${(base - h * 0.55).toFixed(0)} ${(x + lean).toFixed(0)} ${(base - h).toFixed(0)}" stroke="${PALETTES[pal].b}" stroke-opacity="${(0.25 + r() * 0.5).toFixed(2)}" stroke-width="${(1 + r() * 2).toFixed(1)}" fill="none"/>`);
    }
    return `${floorBase(id, 520, 'lime')}
    <g>${blades.join('')}</g>
    ${label(600, 700, 'instanced quads · wiatr w vertex shaderze', 'lime', 14, 0.65)}`;
}

function sceneCompute(id) {
    return `${panel(id, 90, 150, 470, 420, 'SSBO — particles', [
        'struct Particle {', '  vec4 position;', '  vec4 velocity;', '};', { w: 260, op: 0.25 }, 'layout(std430) buffer;',
    ], 'lime')}
    ${arrow(id, 570, 330, 660, 330, 'lime')}
    ${panel(id, 670, 150, 440, 420, 'COMPUTE 64×1×1', [
        'gl_GlobalInvocationID.x', 'memoryBarrier()', { w: 300, op: 0.22 },
        'glDispatchCompute(...)',
    ], 'cyan')}
    ${label(600, 660, 'GPU-side simulation, zero round-trip do CPU', 'lime', 15, 0.7)}`;
}

function sceneGpuDriven(id) {
    return `${panel(id, 90, 140, 320, 430, 'CPU', ['scene graph', 'frustum test', 'draw list', { w: 200, op: 0.2 }], 'emerald')}
    ${arrow(id, 420, 300, 500, 300, 'lime')}
    ${panel(id, 510, 140, 300, 430, 'COMPUTE', ['cull', 'LOD select', 'compact', 'indirect'], 'cyan')}
    ${arrow(id, 820, 300, 900, 300, 'lime')}
    ${panel(id, 910, 140, 200, 430, 'GPU', ['multi draw', 'indirect', { w: 120, op: 0.2 }], 'violet')}
    ${label(600, 660, 'GPU-driven pipeline', 'lime', 16, 0.75)}`;
}

function sceneRenderGraph(id) {
    const nodes = [
        [260, 220, 'Shadow', 'amber'], [560, 160, 'GBuffer', 'cyan'], [860, 220, 'Lighting', 'emerald'],
        [460, 420, 'SSAO', 'teal'], [720, 440, 'Bloom', 'rose'], [960, 480, 'Tonemap', 'lime'],
    ];
    const edges = [[0, 1], [1, 2], [1, 3], [3, 2], [2, 4], [4, 5], [2, 5]];
    const lines = edges.map(([a, b]) => arrow(id, nodes[a][0] + 70, nodes[a][1], nodes[b][0] - 72, nodes[b][1], nodes[b][3])).join('');
    return `${lines}${nodes.map(([x, y, name, pal]) => `<g>
      <rect x="${x - 70}" y="${y - 32}" width="140" height="64" rx="12" fill="${PALETTES[pal].a}" fill-opacity=".15" stroke="${PALETTES[pal].b}" stroke-opacity=".55"/>
      ${label(x, y + 5, name, pal, 14)}
    </g>`).join('')}
    ${label(600, 660, 'passes · zasoby · zależności · aliasing', 'emerald', 15, 0.7)}`;
}

function sceneProfiling(id) {
    const bars = [
        ['Shadow', 18, 'amber'], ['GBuffer', 46, 'cyan'], ['SSAO', 22, 'teal'],
        ['Lighting', 64, 'emerald'], ['Bloom', 20, 'rose'], ['Post', 12, 'lime'],
    ];
    let x = 140;
    const rows = bars.map(([name, w, pal]) => {
        const node = `<g>
          <rect x="${x}" y="300" width="${w * 8}" height="46" rx="8" fill="${PALETTES[pal].a}" fill-opacity=".4" stroke="${PALETTES[pal].b}" stroke-opacity=".7"/>
          ${label(x + w * 4, 330, name, pal, 12)}
        </g>`;
        x += w * 8 + 14;
        return node;
    }).join('');
    return `${label(600, 180, 'GPU TIMELINE — 16.6 ms', 'cyan', 20)}
    <line x1="140" y1="380" x2="1060" y2="380" stroke="${PALETTES.cyan.b}" stroke-opacity=".3"/>
    ${rows}
    ${label(600, 560, 'glQueryCounter / timestamp query', 'cyan', 14, 0.6)}
    ${label(600, 660, 'RenderDoc · Nsight · PIX', 'emerald', 16, 0.7)}`;
}

function sceneArchitecture(id) {
    const boxes = [
        [200, 220, 240, 120, 'Renderer', 'emerald'],
        [560, 160, 220, 100, 'Asset Manager', 'cyan'],
        [560, 320, 220, 100, 'Scene / ECS', 'teal'],
        [560, 480, 220, 100, 'RHI Layer', 'lime'],
        [880, 320, 200, 100, 'GPU', 'violet'],
    ];
    const lines = [
        [440, 280, 560, 210], [440, 280, 560, 370], [580, 220, 780, 340],
        [780, 370, 880, 370], [780, 530, 880, 400], [440, 280, 780, 530],
    ].map(([a, b, c, d]) => arrow(id, a, b, c, d, 'emerald')).join('');
    return `${lines}${boxes.map(([x, y, w, h, name, pal]) => `<g>
      <rect x="${x}" y="${y}" width="${w}" height="${h}" rx="14" fill="${PALETTES[pal].a}" fill-opacity=".14" stroke="${PALETTES[pal].b}" stroke-opacity=".5"/>
      ${label(x + w / 2, y + h / 2 + 5, name, pal, 15)}
    </g>`).join('')}
    ${label(600, 680, 'warstwy · interfejsy · jednokierunkowe zależności', 'emerald', 15, 0.7)}`;
}

function sceneAssets(id) {
    const rows = Array.from({ length: 5 }, (_, i) => {
        const y = 200 + i * 82;
        return `<g>
          <rect x="200" y="${y}" width="800" height="62" rx="10" fill="${PALETTES.emerald.a}" fill-opacity=".08" stroke="${PALETTES.emerald.b}" stroke-opacity=".2"/>
          ${label(240, y + 38, `handle ${i}`, 'emerald', 13, 0.7, 'start')}
          <rect x="430" y="${y + 20}" width="${180 + i * 40}" height="20" rx="6" fill="${PALETTES.cyan.a}" fill-opacity=".28"/>
          ${label(1080, y + 38, ['mesh', 'texture', 'shader', 'material', 'env'][i], 'cyan', 12, 0.5, 'end')}
        </g>`;
    }).join('');
    return `${rows}${label(600, 690, 'pule zasobów · liczniki referencji · hot reload', 'emerald', 14, 0.65)}`;
}

function sceneOptimization(id) {
    const r = rng(hash('opt'));
    const overlays = Array.from({ length: 9 }, () => {
        const x = 220 + r() * 700;
        const y = 180 + r() * 320;
        const rad = 50 + r() * 120;
        const pal = ['rose', 'amber', 'lime', 'emerald'][Math.floor(r() * 4)];
        return `<circle cx="${x.toFixed(0)}" cy="${y.toFixed(0)}" r="${rad.toFixed(0)}" fill="${PALETTES[pal].a}" opacity=".16"/>`;
    }).join('');
    return `<rect x="120" y="120" width="960" height="460" rx="16" fill="#050c09" stroke="${PALETTES.emerald.b}" stroke-opacity=".3"/>
    ${overlays}
    ${label(600, 640, 'overdraw heatmap', 'amber', 16, 0.7)}
    ${label(600, 686, 'batched state · sorted draws · fewer targets', 'emerald', 13, 0.5)}`;
}

function sceneFinal(id) {
    const r = rng(hash('final'));
    const stars = Array.from({ length: 60 }, () => `<circle cx="${(r() * W).toFixed(0)}" cy="${(r() * 300).toFixed(0)}" r="${(0.6 + r() * 1.6).toFixed(1)}" fill="#d1fae5" opacity="${(0.2 + r() * 0.6).toFixed(2)}"/>`).join('');
    const cubes = [[300, 470, 70, 'emerald'], [470, 500, 55, 'cyan'], [900, 480, 60, 'teal'], [1030, 510, 45, 'lime']]
        .map(([x, y, s, pal]) => cube(id, x, y, s, pal)).join('');
    return `<rect width="${W}" height="${H}" fill="#03070a"/>
    ${stars}
    ${floorBase(id, 430, 'emerald')}
    ${cubes}
    ${sphere(id, 650, 380, 120, 'cyan')}
    ${lightBlob(id, 850, 180, 26, 'amber')}
    ${lightBlob(id, 400, 150, 16, 'rose')}
    <g opacity=".6">
      <rect x="120" y="560" width="260" height="90" rx="12" fill="#0a1310" stroke="${PALETTES.emerald.b}" stroke-opacity=".3"/>
      ${label(250, 594, 'FPS 144', 'emerald', 14)}
      ${label(250, 622, 'draw calls 87', 'cyan', 12, 0.6)}
    </g>
    ${label(600, 700, 'renderer 4.6 · PBR · cienie · post · compute', 'emerald', 13, 0.55)}`;
}

/* --------------------------- przypisania --------------------------- */

const SCENES = {
    window: (id) => sceneWindow(id),
    triangle: (id) => sceneTriangle(id),
    quad: (id) => sceneQuad(id),
    buffers: (id) => sceneBuffers(id),
    pipeline: (id) => scenePipeline(id),
    glsl: (id) => sceneGlsl(id),
    uv: (id) => sceneUv(id),
    fbo: (id) => sceneFbo(id),
    spaces: (id) => sceneSpaces(id),
    camera: (id) => sceneCamera(id),
    frustum: (id) => sceneFrustum(id),
    hierarchy: (id) => sceneHierarchy(id),
    crate: (id) => sceneCrate(id),
    filtering: (id) => sceneFiltering(id),
    array: (id) => sceneArray(id),
    normal: (id) => sceneNormalMap(id),
    phong: (id) => scenePhong(id),
    lights: (id) => sceneLights(id),
    shadow: (id) => sceneShadow(id),
    csm: (id) => sceneCsm(id),
    model: (id) => sceneModel(id),
    instancing: (id) => sceneInstancing(id),
    culling: (id) => sceneCulling(id),
    indirect: (id) => sceneIndirect(id),
    bloom: (id) => sceneBloom(id),
    gbuffer: (id) => sceneGBuffer(id),
    ssao: (id) => sceneSsao(id),
    postfx: (id) => scenePostfx(id),
    pbr: (id) => scenePbr(id),
    pbrmaps: (id) => scenePbrMaps(id),
    ibl: (id) => sceneIbl(id),
    materials: (id) => sceneMaterials(id),
    water: (id) => sceneWater(id),
    particles: (id) => sceneParticles(id),
    godrays: (id) => sceneGodrays(id),
    grass: (id) => sceneGrass(id),
    compute: (id) => sceneCompute(id),
    gpun: (id) => sceneGpuDriven(id),
    rendergraph: (id) => sceneRenderGraph(id),
    profiling: (id) => sceneProfiling(id),
    architecture: (id) => sceneArchitecture(id),
    assets: (id) => sceneAssets(id),
    optimization: (id) => sceneOptimization(id),
    final: (id) => sceneFinal(id),
};

const PALETTE_BY_SCENE = {
    window: 'emerald', triangle: 'emerald', quad: 'teal', buffers: 'cyan',
    pipeline: 'emerald', glsl: 'lime', uv: 'teal', fbo: 'violet',
    spaces: 'cyan', camera: 'cyan', frustum: 'lime', hierarchy: 'teal',
    crate: 'amber', filtering: 'cyan', array: 'violet', normal: 'teal',
    phong: 'emerald', lights: 'violet', shadow: 'cyan', csm: 'lime',
    model: 'amber', instancing: 'cyan', culling: 'lime', indirect: 'violet',
    bloom: 'amber', gbuffer: 'cyan', ssao: 'cyan', postfx: 'lime',
    pbr: 'emerald', pbrmaps: 'emerald', ibl: 'cyan', materials: 'violet',
    water: 'cyan', particles: 'cyan', godrays: 'amber', grass: 'lime',
    compute: 'lime', gpun: 'lime', rendergraph: 'emerald', profiling: 'cyan',
    architecture: 'emerald', assets: 'emerald', optimization: 'amber', final: 'emerald',
};

const LESSON_ART = {
    'srodowisko': 'window',
    'pierwszy-trojkat': 'triangle',
    'shadery-podstawy': 'glsl',
    'indeksy-i-bufory': 'buffers',
    'potok-graficzny': 'pipeline',
    'glsl-jezyk': 'glsl',
    'tekstury-w-shaderach': 'uv',
    'framebuffery-podstawy': 'fbo',
    'macierze': 'spaces',
    'kamera': 'camera',
    'rzut-i-perspektywa': 'frustum',
    'hierarchia-sceny': 'hierarchy',
    'ladowanie-tekstur': 'crate',
    'filtrowanie-i-uv': 'filtering',
    'atlas-i-array': 'array',
    'normal-mapping': 'normal',
    'model-phonga': 'phong',
    'wiele-swiatel': 'lights',
    'mapy-cieni': 'shadow',
    'cienie-kaskadowe': 'csm',
    'assimp': 'model',
    'instancing': 'instancing',
    'frustum-culling': 'culling',
    'batching-indirect': 'indirect',
    'hdr-bloom': 'bloom',
    'deferred-shading': 'gbuffer',
    'ssao': 'ssao',
    'efekty-ekranowe': 'postfx',
    'teoria-pbr': 'pbr',
    'pbr-tekstury': 'pbrmaps',
    'ibl': 'ibl',
    'materialy-zaawansowane': 'materials',
    'woda': 'water',
    'czastki': 'particles',
    'god-rays': 'godrays',
    'trawa': 'grass',
    'compute-shadery': 'compute',
    'gpu-driven-rendering': 'gpun',
    'render-graph': 'rendergraph',
    'profilowanie': 'profiling',
    'architektura-renderera': 'architecture',
    'zarzadzanie-zasobami': 'assets',
    'optymalizacja': 'optimization',
    'projekt-koncowy': 'final',
};

const MODULE_ART = {
    fundamenty: 'triangle',
    potok: 'pipeline',
    transformacje: 'camera',
    tekstury: 'crate',
    oswietlenie: 'shadow',
    modele: 'instancing',
    postprocessing: 'bloom',
    pbr: 'pbr',
    efekty: 'water',
    compute: 'compute',
    architektura: 'final',
};

const MODULE_PALETTE = {
    fundamenty: 'emerald',
    potok: 'emerald',
    transformacje: 'cyan',
    tekstury: 'amber',
    oswietlenie: 'violet',
    modele: 'cyan',
    postprocessing: 'amber',
    pbr: 'emerald',
    efekty: 'teal',
    compute: 'lime',
    architektura: 'emerald',
};

async function main() {
    await mkdir(OUT, { recursive: true });
    const manifest = { modules: {}, lessons: {} };

    for (const [moduleId, sceneName] of Object.entries(MODULE_ART)) {
        const id = `mod-${moduleId}`;
        const palette = MODULE_PALETTE[moduleId] || 'emerald';
        const body = SCENES[sceneName](id, palette);
        const file = `mod-${moduleId}.svg`;
        await writeFile(join(OUT, file), frame(id, body, palette), 'utf8');
        manifest.modules[moduleId] = `assets/img/${file}`;
    }

    for (const [lessonId, sceneName] of Object.entries(LESSON_ART)) {
        const id = `lesson-${lessonId}`;
        const palette = PALETTE_BY_SCENE[sceneName] || 'emerald';
        const body = SCENES[sceneName](id, palette);
        const file = `${lessonId}.svg`;
        await writeFile(join(OUT, file), frame(id, body, palette), 'utf8');
        manifest.lessons[lessonId] = `assets/img/${file}`;
    }

    /* Dodatkowe diagramy pomocnicze używane w kilku lekcjach. */
    const extras = [
        ['diagram-pipeline', 'pipeline', 'emerald'],
        ['diagram-spaces', 'spaces', 'cyan'],
        ['diagram-gbuffer', 'gbuffer', 'cyan'],
        ['diagram-render-graph', 'rendergraph', 'emerald'],
        ['diagram-architecture', 'architecture', 'emerald'],
    ];
    for (const [file, sceneName, palette] of extras) {
        const id = `extra-${file}`;
        await writeFile(join(OUT, `${file}.svg`), frame(id, SCENES[sceneName](id, palette), palette), 'utf8');
    }

    await writeFile(join(OUT, 'manifest.json'), JSON.stringify(manifest, null, 2), 'utf8');
    console.log(`Zapisano ${Object.keys(manifest.lessons).length + Object.keys(manifest.modules).length + extras.length} plików SVG w ${OUT}`);
}

main().catch((error) => {
    console.error(error);
    process.exit(1);
});
