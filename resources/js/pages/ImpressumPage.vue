<script setup lang="ts">
import { business } from '../data/business';

// Content from legacy/impressum.html. Address updated from Nordstraße 8 to the
// current location (owner decision, Phase 2).
</script>

<template>
    <section class="content">
        <div class="container">
            <h1>Impressum</h1>

            <h2>Angaben gemäß § 5 TMG</h2>
            <p>Inhaber: {{ business.owner }}<br> {{ business.name }}<br> {{ business.address.street }}, {{ business.address.zipCity }}<br> {{ business.address.country }}
            </p>

            <h2>Kontakt</h2>
            <p>Telefon: {{ business.landline }}<br> Mobil: {{ business.phone }}<br> E-Mail: {{ business.email }}</p>

            <h2>Umsatzsteuer-ID</h2>
            <p>USt.-ID Nr.: {{ business.vatId }}</p>

            <h2>Verantwortlich für den Inhalt</h2>
            <p>{{ business.owner }}</p>
        </div>
    </section>
</template>
