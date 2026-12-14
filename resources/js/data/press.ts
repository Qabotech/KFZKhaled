/**
 * Press coverage shown on /ueber-uns. Link + short teaser only: the articles
 * are the publishers' copyrighted texts. Add `date` (YYYY-MM-DD) and `teaser`
 * once known; both are optional and only rendered when set.
 */
export interface PressArticle {
    title: string;
    source: string;
    url: string;
    date?: string;
    teaser?: string;
}

export const press: readonly PressArticle[] = [
    {
        // Headline taken from the article URL (the page could not be read automatically).
        title: 'Vom Flüchtling zum Kfz-Meister in Waldkappel: Khaled ist angekommen',
        source: 'HNA – Lokales Eschwege',
        url: 'https://www.hna.de/lokales/witzenhausen/eschwege-ort28660/vom-fluechtling-zum-kfz-meister-in-waldkappel-khaled-ist-angekommen-94454186.html',
    },
];
