<script setup lang="ts">
// New page (the legacy site had no 404 page). Reuses the legal-page layout.
</script>

<template>
    <section class="content">
        <div class="container">
            <h1>Seite nicht gefunden</h1>
            <p>Die angeforderte Seite existiert nicht.</p>
            <p><RouterLink to="/" class="btn btn-primary">Zur Startseite</RouterLink></p>
        </div>
    </section>
</template>
