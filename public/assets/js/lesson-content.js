/* GLQuest — renderowanie treści lekcji (bloki z serwera) */

import { icon } from './icons.js';
import { createCodeViewer, languageLabel } from './editor.js';
import { escapeHtml } from './util.js';

const CALLOUT_ICONS = {
    tip: 'lightbulb',
    warning: 'alert',
    success: 'checkCircle',
    info: 'info',
    danger: 'alert',
};

function codeBlock(block) {
    const lang = block.lang || 'cpp';
    const label = block.file || block.caption || languageLabel(lang);
    return `
        <div class="code-block" data-lang="${escapeHtml(lang)}">
            <div class="code-block-head">
                <span class="dots" aria-hidden="true"><i></i><i></i><i></i></span>
                <span class="code-caption">${escapeHtml(label)}</span>
                <span class="code-lang">${escapeHtml(languageLabel(lang))}</span>
                <button class="copy-code" type="button" data-copy="self" aria-label="Kopiuj kod">${icon('copy')} Kopiuj</button>
            </div>
            <pre class="code-source" hidden><code>${escapeHtml(block.code || '')}</code></pre>
            <div class="code-view" data-code-view></div>
        </div>`;
}

function listBlock(block) {
    const tag = block.ordered ? 'ol' : 'ul';
    return `<${tag} class="theory-list">${(block.items || []).map((item) => `<li>${item}</li>`).join('')}</${tag}>`;
}

function calloutBlock(block) {
    const variant = ['warning', 'success', 'tip', 'info', 'danger'].includes(block.variant) ? block.variant : 'tip';
    return `
        <div class="callout variant-${variant}">
            ${icon(CALLOUT_ICONS[variant] || 'info')}
            <div class="callout-body">
                ${block.title ? `<div class="callout-title">${escapeHtml(block.title)}</div>` : ''}
                <div class="callout-text">${block.html || ''}</div>
            </div>
        </div>`;
}

function tableBlock(block) {
    return `
        <div class="table-wrap">
            <table class="data-table">
                <thead><tr>${(block.headers || []).map((head) => `<th>${escapeHtml(head)}</th>`).join('')}</tr></thead>
                <tbody>${(block.rows || []).map((row) => `<tr>${row.map((cell) => `<td>${cell}</td>`).join('')}</tr>`).join('')}</tbody>
            </table>
        </div>`;
}

function imageBlock(block, index) {
    return `
        <figure class="preview ${block.wide ? 'is-wide' : ''}">
            <button class="preview-zoom" type="button" data-zoom="${escapeHtml(block.src)}" aria-label="Powiększ podgląd">
                <img src="${escapeHtml(block.src)}" alt="${escapeHtml(block.alt || '')}" loading="lazy" decoding="async">
                <span class="preview-zoom-hint">${icon('maximize')} Powiększ</span>
            </button>
            ${block.caption ? `<figcaption><span class="fig-label">${icon('image')} Podgląd wyniku</span>${block.caption}</figcaption>` : ''}
        </figure>`;
}

function galleryBlock(block) {
    const images = Array.isArray(block.images) ? block.images : [];
    return `
        <div class="preview-grid">
            ${images.map((item) => `
                <figure class="preview ${images.length === 1 ? 'is-wide' : ''}">
                    <button class="preview-zoom" type="button" data-zoom="${escapeHtml(item.src)}" aria-label="Powiększ podgląd">
                        <img src="${escapeHtml(item.src)}" alt="${escapeHtml(item.alt || '')}" loading="lazy" decoding="async">
                        <span class="preview-zoom-hint">${icon('maximize')} Powiększ</span>
                    </button>
                    ${item.caption ? `<figcaption>${item.caption}</figcaption>` : ''}
                </figure>`).join('')}
        </div>`;
}

function stepsBlock(block) {
    return `
        <ol class="steps-list">
            ${(block.items || []).map((item, index) => `
                <li>
                    <span class="step-index">${index + 1}</span>
                    <div class="step-copy">${item.title ? `<strong>${escapeHtml(item.title)}</strong>` : ''}<div>${item.html || ''}</div></div>
                </li>`).join('')}
        </ol>`;
}

export function renderContent(blocks) {
    if (!Array.isArray(blocks)) return '';
    let imageIndex = 0;
    return blocks.map((block) => {
        if (!block || typeof block !== 'object') return '';
        switch (block.type) {
            case 'p':
                return `<p>${block.html || ''}</p>`;
            case 'heading':
                return `<h2>${escapeHtml(block.text || '')}</h2>`;
            case 'subheading':
                return `<h3>${escapeHtml(block.text || '')}</h3>`;
            case 'code':
                return codeBlock(block);
            case 'list':
                return listBlock(block);
            case 'callout':
                return calloutBlock(block);
            case 'table':
                return tableBlock(block);
            case 'image':
                return imageBlock(block, imageIndex++);
            case 'gallery':
                return galleryBlock(block);
            case 'steps':
                return stepsBlock(block);
            case 'quote':
                return `<blockquote>${block.html || ''}</blockquote>`;
            default:
                return block.html ? `<p>${block.html}</p>` : '';
        }
    }).join('');
}

export function mountContent(root) {
    if (!root) return;
    root.querySelectorAll('.code-block').forEach((block) => {
        const view = block.querySelector('[data-code-view]');
        const source = block.querySelector('.code-source code');
        if (!view || !source) return;
        createCodeViewer(view, source.textContent || '', block.dataset.lang || 'cpp');
    });
}

export function renderObjectives(objectives) {
    if (!Array.isArray(objectives) || objectives.length === 0) return '';
    return `
        <div class="objectives-card">
            <div class="objectives-head">${icon('target')} Czego się nauczysz</div>
            <ul class="objectives-list">
                ${objectives.map((objective) => `<li>${icon('check')} <span>${escapeHtml(objective)}</span></li>`).join('')}
            </ul>
        </div>`;
}
