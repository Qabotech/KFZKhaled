<script setup lang="ts">
import { business } from '../data/business';

// Content from legacy/datenschutz.html; section 3 (Kundenkonto) added with the customer accounts.
</script>

<template>
    <section class="content">
        <div class="container">
            <h1>Datenschutz</h1>

            <h2>1. Verantwortlicher</h2>
            <p>Verantwortlicher für die Datenverarbeitung ist:<br> {{ business.owner }}<br> {{ business.name }}<br> {{ business.address.street }}, {{ business.address.zipCity }}<br> {{ business.address.country }}
            </p>

            <h2>2. Erhebung und Verarbeitung von personenbezogenen Daten</h2>
            <p>Personenbezogene Daten werden nur dann erhoben, wenn Sie uns diese freiwillig mitteilen, z. B. durch das Ausfüllen von Formularen oder die Buchung eines Termins. Diese Daten werden ausschließlich zur Bearbeitung Ihrer Anfrage verwendet.</p>
            <p>Für die Online-Terminbuchung benötigen wir ein Foto oder einen Scan Ihres Fahrzeugscheins (Zulassungsbescheinigung Teil I). Ohne diese Datei ist eine Online-Buchung nicht möglich; Sie können einen Termin aber auch telefonisch vereinbaren. Wir verwenden den Fahrzeugschein nur zur Vorbereitung Ihres Termins, z. B. um passende Teile zu bestellen. Die Datei wird nicht öffentlich gespeichert, nur an unsere Werkstatt-E-Mail-Adresse übermittelt und gelöscht, sobald Sie den Termin stornieren oder der Termin nach Ablauf der Aufbewahrungsfrist gelöscht wird. Rechtsgrundlage ist Art. 6 Abs. 1 lit. b DSGVO.</p>

            <p>Wenn Sie uns über das Kontaktformular schreiben, verwenden wir Ihren Namen, Ihre E-Mail-Adresse, optional Ihre Telefonnummer und Ihre Nachricht ausschließlich zur Beantwortung Ihrer Anfrage. Die Angaben werden per E-Mail an uns übermittelt und nicht in einer Datenbank gespeichert. Rechtsgrundlage ist Art. 6 Abs. 1 lit. b DSGVO (Anfragen zu Leistungen) bzw. Art. 6 Abs. 1 lit. f DSGVO (berechtigtes Interesse an der Beantwortung von Anfragen).</p>

            <h2>3. Kundenkonto</h2>
            <p>Sie können freiwillig ein Kundenkonto anlegen, um Ihre gebuchten Termine einzusehen. Dafür speichern wir Ihren Namen, Ihre E-Mail-Adresse, optional Ihre Telefonnummer sowie Ihr Passwort in verschlüsselter Form (Hash). Im Konto zeigen wir die Termine an, die mit Ihrer E-Mail-Adresse gebucht wurden – erst nachdem Sie die Adresse über den Link in unserer E-Mail bestätigt haben. Rechtsgrundlage ist Art. 6 Abs. 1 lit. b DSGVO.</p>
            <p>Sie können Ihr Konto jederzeit unter „Mein Konto“ selbst löschen. Konten, deren E-Mail-Adresse nicht innerhalb von 7 Tagen bestätigt wird, löschen wir automatisch. Gebuchte Termine sind vom Konto unabhängig und werden nach den für Termine geltenden Fristen gelöscht.</p>
            <p>Sobald Sie sich anmelden oder registrieren, setzen wir technisch notwendige Cookies (Sitzungs-Cookie und ein Cookie zum Schutz vor gefälschten Anfragen). Bei „Angemeldet bleiben“ kommt ein Cookie hinzu, das Sie bis zur Abmeldung angemeldet hält. Diese Cookies sind für das Kundenkonto erforderlich (§ 25 Abs. 2 Nr. 2 TDDDG) und werden nicht zu anderen Zwecken verwendet.</p>

            <h2>4. Verwendung von Cookies</h2>
            <p>Unsere Website verwendet Cookies, um die Benutzererfahrung zu verbessern. Cookies sind kleine Textdateien, die auf Ihrem Gerät gespeichert werden. Sie können die Verwendung von Cookies in den Einstellungen Ihres Browsers deaktivieren.</p>

            <h2>5. Datenweitergabe</h2>
            <p>Eine Weitergabe Ihrer personenbezogenen Daten erfolgt nur, wenn dies gesetzlich erforderlich ist oder Sie uns hierzu Ihre ausdrückliche Zustimmung erteilt haben.</p>

            <h2>6. Ihre Rechte</h2>
            <p>Sie haben das Recht, jederzeit Auskunft über die bei uns gespeicherten personenbezogenen Daten zu erhalten und die Berichtigung, Löschung oder Sperrung dieser Daten zu verlangen.</p>
        </div>
    </section>
</template>
