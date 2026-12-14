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

export const reviews: readonly CustomerReview[] = [
    {
        author: 'Patricia P.',
        rating: 5,
        url: 'https://maps.app.goo.gl/a8MvcKp3jniQLcm77',
        text: `⭐⭐⭐⭐⭐ Absolut empfehlenswerte Werkstatt!
Ich bin wirklich begeistert! Da die Werkstatt erst seit dem 01. Oktober hier im Ort ist, möchte ich gerne meine durchweg positive Erfahrung teilen.
Ich habe sehr kurzfristig einen Termin zum Ölwechsel bekommen. Der Chef hat mich sogar persönlich nach Hause gefahren und mir angeboten, mich nach Fertigstellung meines Autos wieder abzuholen.
Ein Service, der heutzutage alles andere als selbstverständlich ist!
Bei der Durchsicht wurde festgestellt, dass meine hinteren Bremsen nur noch etwa 20 % Restkapazität hatten. Daraufhin wurde mir direkt für den nächsten Tag ein Termin zur Erneuerung angeboten. Auch das ging schnell und unkompliziert.
Als wäre das nicht schon genug, wurde mein Auto sogar von innen und außen gereinigt und der Innenraum zusätzlich poliert. Damit hatte ich überhaupt nicht gerechnet! Auch preislich war alles absolut fair und transparent.
Man merkt, dass hier Kundenzufriedenheit und guter Service wirklich großgeschrieben werden. Freundlich, zuverlässig, kundenorientiert und dazu eine tolle Arbeit! Ich kann diese Werkstatt uneingeschränkt weiterempfehlen und wünsche dem Team einen erfolgreichen Start und ganz viel Erfolg für die Zukunft!
Von mir gibt es verdiente 5 Sterne! ⭐⭐⭐⭐⭐`,
    },
    {
        author: 'Emin H.',
        rating: 5,
        url: 'https://maps.app.goo.gl/LbsDq9W9o6yDE1KM6',
        text: `Ich bin absolut begeistert von dieser Werkstatt! Ich war zum ersten Mal dort und von Anfang an sehr zufrieden. Ein Fehler an meinem Auto, den eine andere Werkstatt nicht finden konnten, wurde hier schnell gefunden und fachgerecht behoben.

Die Anfahrt von Kassel hat etwa 30 bis 40 Minuten gedauert und hat sich definitiv gelohnt. Ich bin auf Empfehlung hingefahren, weil ich nur Gutes über die Werkstatt gehört hatte und meine Erwartungen wurden sogar übertroffen.

Der Kfz-Meister ist sehr freundlich, kompetent und nimmt sich Zeit für seine Kunden. Man fühlt sich ehrlich beraten und bestens aufgehoben. Auch die Gastfreundschaft hat einen sehr positiven Eindruck hinterlassen.

Für mich steht fest: Wenn künftig etwas mit meinem Auto sein sollte, komme ich auf jeden Fall wieder. Ich werde definitiv Stammkunde und kann diese Werkstatt uneingeschränkt weiterempfehlen. Vielen Dank für den tollen Service!`,
    },
    {
        author: 'Jasmin S.',
        rating: 5,
        url: 'https://maps.app.goo.gl/sx4uZ9EoAo7ta8SCA',
        text: `Ich bin wirklich begeistert! Ein super nettes und lustiges Kerlchen, bei dem man sich direkt gut aufgehoben fühlt. 😊

Eigentlich wollte ich nur meine Reifen wechseln lassen. Zum Glück wurde ich aber angerufen und darauf hingewiesen, dass meine Bremsen völlig verrostet und dringend erneuerungsbedürftig waren. Als Laie bekommt man so etwas schließlich nicht unbedingt mit! Dazu hatte mein Cockpit auch noch ein bisschen weihnachtlich geblinkt. 😆

Es wurde sich um alles gekümmert und innerhalb weniger Stunden war mein Auto wieder fit – und das zu einem wirklich fairen Preis!

Vielen, vielen Dank für die schnelle, unkomplizierte und freundliche Hilfe. Ich habe mich bei euch richtig wohl und gut aufgehoben gefühlt. So wünscht man sich eine Werkstatt! Absolute Empfehlung! 😊`,
    },
    {
        author: 'Lisa Z.',
        rating: 5,
        url: 'https://maps.app.goo.gl/WYhWetFuhUyA8Gpj7',
        text: `Ich war mit meinem VW beim KFZ Betrieb Khaled in Bischhausen, da die Wasserpumpe ausgetauscht werden musste, und bin wirklich mehr als zufrieden! Ich habe super spontan noch einen Termin bekommen, alles wurde vorab unkompliziert organisiert und das Preis-Leistungs-Verhältnis ist wirklich top. Und als wäre das nicht schon genug, habe ich sogar noch ein sauberes Auto zurückbekommen! 😍
Super freundlicher Service, schnelle und unkomplizierte Abwicklung und tolle Arbeit. Da kommt man gerne wieder! Absolute Empfehlung und vielen Dank! 😊`,
    },
];

/**
 * Overall rating shown on Google Maps (badge above the reviews). Keep it in
 * sync with Google: showing a better rating than the real one is misleading
 * advertising. `count`: number of reviews on Google, or null to hide it.
 */
export const googleRating: { average: number; count: number | null } = {
    average: 5.0,
    count: null,
};

/** "Alle Bewertungen auf Google" – the listing on Google Maps. */
export const reviewsUrl = 'https://www.google.com/maps?cid=9482941280537664894';
