/**
 * Where a comment points in a draft. Everything here reads the draft's document, it never changes it.
 * Anchors come back from the server as foreign text: only compared and shown as text, never inserted as HTML.
 */
export type Anchor = {
    /** shortest unique selector, from the nearest unique id or else from body */
    selector: string;
    /** opening tag, at most 300 characters */
    html: string;
    /** the element's text, spaces collapsed, at most 120 characters, may be empty */
    text: string;
    /** where in the element, 0 to 1 */
    x: number;
    y: number;
    /** width of the frame in px when it was marked */
    viewport: number;
};

/** Laravel trims input, so texts are compared collapsed and trimmed; cut by code points, a half emoji would break the JSON. */
const clip = (s: string, max: number) => Array.from(s).slice(0, max).join('').trim();
export const normalize = (s: string | null | undefined) => clip((s ?? '').replace(/\s+/g, ' ').trim(), 120);

const tagOf = (html: string) => /^<([a-z0-9-]+)/i.exec(html)?.[1].toLowerCase() ?? '';

/** A click inside an SVG means the outermost <svg>: its paths have no selector worth keeping. */
export function target(element: Element): Element {
    let el = element;
    // no instanceof: the element lives in the frame's window, not in ours
    while ((el as SVGElement).ownerSVGElement) el = (el as SVGElement).ownerSVGElement!;
    return el;
}

/** The anchor for a click at clientX/clientY (coordinates of the draft's window) on element. */
export function describe(element: Element, clientX: number, clientY: number, viewport: number): Anchor {
    const el = target(element);
    const rect = el.getBoundingClientRect();
    const share = (v: number, size: number) => (size > 0 ? Math.min(1, Math.max(0, Math.round((v / size) * 1000) / 1000)) : 0);
    const attrs = Array.from(el.attributes, (a) => ` ${a.name}="${a.value}"`).join('');

    return {
        selector: selectorOf(el),
        html: clip(`<${el.localName}${attrs}>`, 300),
        text: normalize(el.textContent),
        x: share(clientX - rect.left, rect.width),
        y: share(clientY - rect.top, rect.height),
        viewport: Math.round(viewport),
    };
}

function selectorOf(el: Element): string {
    const doc = el.ownerDocument;
    const unique = (sel: string) => {
        const found = doc.querySelectorAll(sel);
        return found.length === 1 && found[0] === el;
    };
    const parts: string[] = [];
    for (let cur: Element | null = el; cur; cur = cur.parentElement) {
        if (cur.id && doc.querySelectorAll(`#${CSS.escape(cur.id)}`).length === 1) {
            parts.unshift(`#${CSS.escape(cur.id)}`);
            return parts.join(' > ');
        }
        if (cur.localName === 'body' || cur.localName === 'html') {
            parts.unshift(cur.localName);
            return parts.join(' > ');
        }
        const sameTag = Array.from(cur.parentElement?.children ?? []).filter((c) => c.localName === cur!.localName);
        parts.unshift(`${CSS.escape(cur.localName)}:nth-of-type(${sameTag.indexOf(cur) + 1})`);
        if (unique(parts.join(' > '))) return parts.join(' > ');
    }
    return parts.join(' > ');
}

/**
 * The element an anchor points at, or null.
 * 1. selector hits, same tag and text. 2. exactly one element with the same tag and the same non-empty text.
 * 3. selector hits, same tag. Invalid selectors (foreign text) do not throw.
 */
export function find(doc: Document, anchor: Anchor): Element | null {
    const tag = tagOf(anchor.html);
    const text = normalize(anchor.text);
    let hit: Element | null = null;
    try {
        hit = doc.querySelector(anchor.selector);
    } catch {
        hit = null;
    }
    const sameTag = hit && hit.localName.toLowerCase() === tag ? hit : null;
    if (sameTag && normalize(sameTag.textContent) === text) return sameTag;
    if (text && tag) {
        const same = Array.from(doc.getElementsByTagName(tag)).filter((e) => normalize(e.textContent) === text);
        if (same.length === 1) return same[0];
    }
    return sameTag;
}

/**
 * The page of the draft a location shows, relative to the site: "./", "./about.html?x=1", "./#/route".
 * index.html is dropped, the hash only counts for hash routing (else a jump link would hide the pins).
 * null for everything not under siteUrl: other origins, another site, the admin.
 */
export function pageOf(location: { href: string }, siteUrl: string): string | null {
    let url: URL;
    let base: URL;
    try {
        url = new URL(location.href);
        base = new URL(siteUrl);
    } catch {
        return null;
    }
    const root = base.pathname.endsWith('/') ? base.pathname : `${base.pathname}/`;
    if (url.origin !== base.origin || !url.pathname.startsWith(root)) return null;
    const path = url.pathname.slice(root.length).replace(/(^|\/)index\.html$/, '$1');
    const hash = /^#!?\//.test(url.hash) ? url.hash : '';
    // always "./…": a segment like "a:b" would otherwise read as a URL scheme
    return `./${path}${url.search}${hash}`;
}

/** The URL to load for a stored page, or null when it would leave the draft (`javascript:…`, `../../`, another host). */
export function urlOf(page: string, siteUrl: string): string | null {
    try {
        const url = new URL(page, siteUrl);
        return url.href.startsWith(siteUrl) && pageOf(url, siteUrl) !== null ? url.href : null;
    } catch {
        return null;
    }
}
