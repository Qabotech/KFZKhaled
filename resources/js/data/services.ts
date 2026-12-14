/**
 * Workshop services shown on the home page (#services) and on /leistungen.
 *
 * - `icon`: file in public/media/services/ (shown while there is no image).
 * - `image`: optional photo, e.g. '/media/services/klimaservice.jpg'. When
 *   set, /leistungen shows the photo instead of the icon. Put the file in
 *   public/media/services/ and fill in the path here.
 * - `bookingName`: exact name of the bookable service in /admin/leistungen.
 *   The "Termin buchen" button opens /termin with it preselected; if the name
 *   no longer exists, the wizard simply starts without a preselection.
 */
export interface WorkshopService {
    slug: string;
    icon: string;
    alt: string;
    title: string;
    description: string;
    image?: string;
    bookingName?: string;
}

export const services: readonly WorkshopService[] = [
    {
        slug: 'reparaturen',
        icon: 'repair.png',
        alt: 'Kfz-Reparaturen',
        title: 'Kfz-Reparaturen aller Art',
        description: 'Vom kleinen Schaden bis zur komplexen Instandsetzung – wir bringen Ihr Auto zuverlässig wieder auf die Straße.',
        bookingName: 'Kfz-Reparaturen aller Art',
    },
    {
        slug: 'diagnose',
        icon: 'battery.png',
        alt: 'Elektronische Fahrzeugdiagnose',
        title: 'Elektronische Fahrzeugdiagnose',
        description: 'Mit moderner Diagnosetechnik finden wir schnell und präzise jeden Fehler – für alle Fahrzeugtypen.',
        bookingName: 'Elektronische Fahrzeugdiagnose',
    },
    {
        slug: 'reifenservice',
        icon: 'tire.png',
        alt: 'Reifenservice',
        title: 'Reifenservice & Reifenwechsel',
        description: 'Professionelle Montage, Auswuchten und Saisonwechsel Ihrer Reifen.',
        bookingName: 'Reifenservice & Reifenwechsel',
    },
    {
        slug: 'inspektion',
        icon: 'inspection.png',
        alt: 'Inspektionen',
        title: 'Inspektionen nach Herstellervorgaben',
        description: 'Damit Ihre Herstellergarantie erhalten bleibt – fachgerecht durchgeführt und vollständig dokumentiert.',
        bookingName: 'Inspektion nach Herstellervorgaben',
    },
    {
        slug: 'klimaservice',
        icon: 'AC.png',
        alt: 'Klimaservice',
        title: 'Klimaservice',
        description: 'Wartung, Reinigung und Reparatur Ihrer Klimaanlage für ein angenehmes und frisches Fahrgefühl.',
        bookingName: 'Klimaservice',
    },
    {
        slug: 'motoreninstandsetzung',
        icon: 'motor.png',
        alt: 'Motoreninstandsetzung',
        title: 'Motoreninstandsetzung',
        description: 'Fachgerechte Reparaturen bei Motorschäden oder Verschleiß – wir sorgen dafür, dass Ihr Motor wieder rund läuft.',
        bookingName: 'Motoreninstandsetzung',
    },
    {
        slug: 'tuev',
        icon: 'tuv.png',
        alt: 'TÜV / HU & AU Service',
        title: 'TÜV / HU & AU Service',
        description: 'Keine Wartezeit, kein Stress – wir übernehmen alle Aufgaben für Sie. Vorabkontrolle und Prüfstellenfahrt inklusive.',
        bookingName: 'TÜV / HU & AU Service',
    },
    {
        slug: 'fahrzeughandel',
        icon: 'buy.png',
        alt: 'An- und Verkauf von Fahrzeugen',
        title: 'An- und Verkauf von Fahrzeugen',
        description: 'Große Auswahl an gebrauchten Fahrzeugen mit Garantie. Finanzierung, Anzahlung und Inzahlungnahme möglich.',
    },
    {
        slug: 'mehr',
        icon: 'more.png',
        alt: 'Und vieles mehr',
        title: 'Und vieles mehr',
        description: 'Auch Bremsenservice, Ölwechsel, Auspuffarbeiten und Fahrwerkswartung gehören zu unserem Angebot.',
    },
];
