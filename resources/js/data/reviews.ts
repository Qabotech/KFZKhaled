/**
 * Customer reviews on the home page (#reviews), copied verbatim from the
 * workshop's Google Maps listing. The section stays hidden while the list is
 * empty.
 *
 * - `author`: first name + initial of the last name (data protection), e.g. 'Markus T.'
 * - `text`: the review text exactly as written on Google (no edits – § 5b UWG).
 * - `date`: when it was written, as shown on Google, e.g. 'Oktober 2026'.
 * - `url`: optional link to the review on Google Maps (share link).
 */
export interface CustomerReview {
    author: string;
    rating: 1 | 2 | 3 | 4 | 5;
    text: string;
    date?: string;
    url?: string;
}

export const reviews: readonly CustomerReview[] = [];

/** "Alle Bewertungen auf Google" – the listing on Google Maps. */
export const reviewsUrl = 'https://www.google.com/maps?cid=9482941280537664894';
