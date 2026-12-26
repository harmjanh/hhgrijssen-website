export interface ContentSection {
    id: string;
    title: string;
    html: string;
}

export interface ParsedContent {
    /** De volledige inhoud, met echte koppen */
    html: string;
    /** Alles vóór de eerste kop */
    intro: string;
    sections: ContentSection[];
}

const slugify = (text: string) =>
    text
        .normalize('NFD')
        .replace(/[\u0300-\u036f]/g, '')
        .toLowerCase()
        .replace(/&[a-z]+;/g, ' ')
        .replace(/[^a-z0-9]+/g, '-')
        .replace(/^-+|-+$/g, '') || 'onderdeel';

const BR = '(?:<br\\s*/?>|&nbsp;|\\s)*';

// In de beheeromgeving worden koppen vaak als vetgedrukte eerste regel van een
// alinea getypt: <p><strong>Kop</strong><br>Tekst</p>.
const BOLD_HEADING = new RegExp(
    `<p[^>]*>${BR}(?:<a\\s[^>]*?\\b(?:id="|href="#)([^"]+)"[^>]*>)?<strong>${BR}([^<]{2,80}?)(${BR})</strong>(?:</a>)?(${BR})(</p>)?`,
    'gi',
);

const EMPTY_PARAGRAPH = new RegExp(`<p[^>]*>${BR}</p>`, 'gi');
const TRAILING_BREAKS = /(?:<br\s*\/?>|&nbsp;|\s)+<\/p>/gi;

const promoteBoldHeadings = (html: string) =>
    html.replace(BOLD_HEADING, (match, id, title, inner, outer, close) => {
        const standsAlone = close || /<br/i.test(inner + outer);

        // Een vetgedrukte zin is geen kop
        if (!standsAlone || /[.!?,]$/.test(title.trim())) {
            return match;
        }

        const idAttribute = id ? ` id="${id}"` : '';

        return `<h2${idAttribute}>${title.trim()}</h2>${close ? '' : '<p>'}`;
    });

export const parseContent = (content?: string | null): ParsedContent => {
    const prepared = promoteBoldHeadings(content ?? '')
        .replace(TRAILING_BREAKS, '</p>')
        .replace(EMPTY_PARAGRAPH, '');

    const usedIds = new Set<string>();
    const sections: ContentSection[] = [];

    const html = prepared.replace(
        /<h2([^>]*)>([\s\S]*?)<\/h2>/gi,
        (_match, attributes: string, inner: string) => {
            const title = inner.replace(/<[^>]+>/g, '').trim();
            const existing = attributes.match(/\bid="([^"]+)"/)?.[1];
            const base = existing ?? slugify(title);

            let id = base;
            for (let i = 2; usedIds.has(id); i++) {
                id = `${base}-${i}`;
            }
            usedIds.add(id);
            sections.push({ id, title, html: '' });

            const rest = attributes.replace(/\s*\bid="[^"]*"/, '');

            return `<h2${rest} id="${id}">${inner}</h2>`;
        },
    );

    const [intro, ...bodies] = html.split(/<h2[^>]*>[\s\S]*?<\/h2>/i);
    bodies.forEach((body, index) => {
        sections[index].html = body;
    });

    return { html, intro, sections };
};
