import seo from './data/seo.json';

/**
 * Keeps the document head in sync with resources/js/data/seo.json on
 * client-side navigation. The server renders the same values on first load.
 */

interface PageMeta {
    path: string | null;
    title: string;
    description: string;
    ogTitle?: string;
    ogDescription?: string;
    robots?: string;
}

export type PageKey = keyof typeof seo.pages;

const pages: Record<PageKey, PageMeta> = seo.pages;
const baseUrl = seo.baseUrl.replace(/\/$/, '');

function setMeta(attribute: 'name' | 'property', key: string, content: string | null): void {
    let element = document.head.querySelector<HTMLMetaElement>(`meta[${attribute}="${key}"]`);

    if (content === null) {
        element?.remove();
        return;
    }

    if (!element) {
        element = document.createElement('meta');
        element.setAttribute(attribute, key);
        document.head.appendChild(element);
    }

    element.setAttribute('content', content);
}

function setCanonical(href: string | null): void {
    let element = document.head.querySelector<HTMLLinkElement>('link[rel="canonical"]');

    if (href === null) {
        element?.remove();
        return;
    }

    if (!element) {
        element = document.createElement('link');
        element.rel = 'canonical';
        document.head.appendChild(element);
    }

    element.href = href;
}

export function applySeo(page: PageKey): void {
    const meta = pages[page];
    const canonical = meta.path !== null ? baseUrl + meta.path : null;

    document.title = meta.title;
    setMeta('name', 'description', meta.description);
    setMeta('name', 'robots', meta.robots ?? null);
    setCanonical(canonical);
    setMeta('property', 'og:title', meta.ogTitle ?? meta.title);
    setMeta('property', 'og:description', meta.ogDescription ?? meta.description);
    setMeta('property', 'og:url', canonical);
}
