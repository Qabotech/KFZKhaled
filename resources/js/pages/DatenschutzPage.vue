<script setup lang="ts">
import { business } from '../data/business';

// Content from legacy/datenschutz.html, unchanged.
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

            <h2>3. Verwendung von Cookies</h2>
            <p>Unsere Website verwendet Cookies, um die Benutzererfahrung zu verbessern. Cookies sind kleine Textdateien, die auf Ihrem Gerät gespeichert werden. Sie können die Verwendung von Cookies in den Einstellungen Ihres Browsers deaktivieren.</p>

            <h2>4. Datenweitergabe</h2>
            <p>Eine Weitergabe Ihrer personenbezogenen Daten erfolgt nur, wenn dies gesetzlich erforderlich ist oder Sie uns hierzu Ihre ausdrückliche Zustimmung erteilt haben.</p>

            <h2>5. Ihre Rechte</h2>
            <p>Sie haben das Recht, jederzeit Auskunft über die bei uns gespeicherten personenbezogenen Daten zu erhalten und die Berichtigung, Löschung oder Sperrung dieser Daten zu verlangen.</p>
        </div>
    </section>
</template>
